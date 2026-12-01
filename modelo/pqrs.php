<?php
// modelo/pqrs.php
// Canal de Peticiones, Quejas, Reclamos y Sugerencias (PQRS). La Ley 2439 de 2024 exige a las
// tiendas en linea un canal de atencion en el mismo medio de venta que entregue numero de radicado,
// fecha y hora, y permita hacer seguimiento. Tambien es el canal para garantias, retractos y
// solicitudes sobre datos personales (Ley 1581 de 2012).
// Tabla: pqrs (ver sql/2026-10-legal.sql).

require_once __DIR__ . '/validaciones.php';
require_once __DIR__ . '/../config/legal.php';

const PQRS_TIPOS = ['Petición', 'Queja', 'Reclamo', 'Sugerencia', 'Garantía', 'Retracto', 'Datos personales'];
const PQRS_ESTADOS = ['Recibida', 'En trámite', 'Resuelta'];
const PQRS_MSG_SIN_TABLA = 'El canal PQRS aún no está activo: falta importar sql/2026-10-legal.sql en la base de datos. Mientras tanto, escríbenos a ' . LEGAL_CORREO . '.';

/** Dias habiles de respuesta que se informan segun el tipo. */
function pqrs_dias_respuesta(string $tipo): int {
    return $tipo === 'Datos personales' ? LEGAL_DIAS_CONSULTA_DATOS : LEGAL_DIAS_RECLAMO;
}

/**
 * Registra una PQRS. $d: nombre, correo, telefono, tipo, id_pedido (texto), mensaje.
 * Si hay sesion, $id_usuario es el cliente y el pedido debe ser suyo.
 * @return array [?string $error, ?array $pqrs]  $pqrs = ['radicado', 'creado_en', 'tipo', 'correo']
 */
function pqrs_crear(mysqli $conexion, array $d, ?int $id_usuario): array {
    $nombre = val_limpiar($d['nombre'] ?? '');
    $correo = val_limpiar($d['correo'] ?? '');
    $telefono = val_limpiar($d['telefono'] ?? '');
    $tipo = (string)($d['tipo'] ?? '');
    $pedido_txt = trim((string)($d['id_pedido'] ?? ''));
    $mensaje = val_limpiar_multilinea($d['mensaje'] ?? '');
    $id_pedido = null;

    $error = primer_error(
        validar_nombre_usuario($nombre),
        validar_correo($correo) ?? validar_correo_dominio($correo),
        validar_telefono($telefono),
        in_array($tipo, PQRS_TIPOS, true) ? null : 'Selecciona el tipo de solicitud.',
        validar_texto_libre($mensaje, 'El mensaje', 2000, 10, true, 5)
    );
    if ($error === null && $pedido_txt !== '') {
        $error = val_entero(ltrim($pedido_txt, '#'), 1, 999999999, 'El número de pedido', $id_pedido);
    }
    if ($error === null && $tipo === 'Retracto' && $id_pedido === null) {
        $error = 'Para pedir el retracto indica el número del pedido.';
    }
    if ($error === null && $id_pedido !== null) {
        // Con sesion, el pedido debe ser del cliente. Sin sesion, debe ser de la cuenta que tiene ESE correo:
        // asi nadie radica un retracto o una garantia sobre el pedido de otra persona.
        $sql = $conexion->prepare('SELECT p.ID_USUARIO, u.CORREO FROM pedidos p JOIN usuarios u ON u.ID = p.ID_USUARIO WHERE p.ID = ?');
        $sql->bind_param('i', $id_pedido);
        $sql->execute();
        $p = $sql->get_result()->fetch_assoc();
        $es_suyo = $p && ($id_usuario !== null
            ? (int)$p['ID_USUARIO'] === $id_usuario
            : strcasecmp((string)$p['CORREO'], $correo) === 0);
        if (!$es_suyo) {
            $error = 'No encontramos el pedido #' . $id_pedido . ($id_usuario !== null ? ' en tu cuenta.' : ' a nombre de ese correo. Si es tuyo, inicia sesión y radica la solicitud desde Mis compras.');
        }
    }
    if ($error === null) {
        $error = pqrs_limite_superado($conexion, $correo, $id_usuario);
    }
    if ($error !== null) {
        return [$error, null];
    }

    try {
        $tel = $telefono !== '' ? $telefono : null;
        // Crea la PQRS y le asigna su radicado PQRS-AAAA-00000 (procedimiento almacenado).
        $fila = db_llamar($conexion, 'sp_pqrs_insertar', [$id_usuario !== null ? (int)$id_usuario : null, $nombre, $correo, $tel,
            $tipo, $id_pedido !== null ? (int)$id_pedido : null, $mensaje])[0];
        $radicado = $fila['RADICADO'];
        $creado = $fila['CREADO_EN'];
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1146) { // la tabla no existe todavia
            return [PQRS_MSG_SIN_TABLA, null];
        }
        throw $e;
    }

    $pqrs = ['radicado' => $radicado, 'creado_en' => $creado, 'tipo' => $tipo, 'correo' => $correo];
    pqrs_correo($correo, $nombre, 'Recibimos tu solicitud ' . $radicado,
        '<p>Hola ' . htmlspecialchars($nombre) . ',</p><p>Recibimos tu solicitud de tipo <b>' . htmlspecialchars($tipo) . '</b>.</p>'
        . '<p>Número de radicado: <b>' . $radicado . '</b><br>Fecha y hora: ' . htmlspecialchars($creado) . '</p>'
        . '<p>Te responderemos en máximo ' . pqrs_dias_respuesta($tipo) . ' días hábiles. Puedes consultar el estado en la sección PQRS de la tienda con tu radicado y este correo.</p>');
    return [null, $pqrs];
}

/**
 * Limite de solicitudes (cada una manda un correo desde la cuenta de la tienda, y Gmail permite unos 500 al dia):
 * maximo 3 por correo en una hora y, sin iniciar sesion, maximo 20 por hora en total. Asi nadie puede gastar el
 * cupo de correos de la tienda (y dejar sin enviar facturas y enlaces de recuperacion) ni usarla para mandar spam.
 */
const PQRS_MAX_POR_CORREO_HORA = 3;
const PQRS_MAX_ANONIMAS_HORA = 20;
function pqrs_limite_superado(mysqli $conexion, string $correo, ?int $id_usuario): ?string {
    try {
        $sql = $conexion->prepare('SELECT COUNT(*) FROM pqrs WHERE CORREO = ? AND CREADO_EN > NOW() - INTERVAL 1 HOUR');
        $sql->bind_param('s', $correo);
        $sql->execute();
        if ((int)$sql->get_result()->fetch_row()[0] >= PQRS_MAX_POR_CORREO_HORA) {
            return 'Ya recibimos varias solicitudes de este correo en la última hora. Espera un poco o escríbenos a ' . LEGAL_CORREO . '.';
        }
        if ($id_usuario === null
            && (int)$conexion->query('SELECT COUNT(*) FROM pqrs WHERE ID_USUARIO IS NULL AND CREADO_EN > NOW() - INTERVAL 1 HOUR')->fetch_row()[0] >= PQRS_MAX_ANONIMAS_HORA) {
            return 'En este momento recibimos muchas solicitudes. Inicia sesión para radicar la tuya o escríbenos a ' . LEGAL_CORREO . '.';
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1146) { throw $e; } // sin tabla: pqrs_crear() ya muestra el aviso
    }
    return null;
}

/** Busca una PQRS por radicado + correo (los dos deben coincidir, asi nadie ve casos ajenos). */
function pqrs_buscar(mysqli $conexion, string $radicado, string $correo): ?array {
    $radicado = strtoupper(val_limpiar($radicado));
    $sql = $conexion->prepare('SELECT * FROM pqrs WHERE RADICADO = ? AND CORREO = ?');
    $sql->bind_param('ss', $radicado, $correo);
    $sql->execute();
    return $sql->get_result()->fetch_assoc() ?: null;
}

/**
 * Respuesta del personal: cambia el estado, guarda la respuesta y avisa al cliente por correo.
 * @return ?string error, o null si se guardo
 */
function pqrs_responder(mysqli $conexion, int $id, string $estado, string $respuesta, int $id_personal): ?string {
    $respuesta = val_limpiar_multilinea($respuesta);
    $error = primer_error(
        in_array($estado, PQRS_ESTADOS, true) ? null : 'Selecciona un estado válido.',
        validar_texto_libre($respuesta, 'La respuesta', 2000, 5, $estado === 'Resuelta', 3)
    );
    if ($error !== null) {
        return $error;
    }
    $sql = $conexion->prepare('SELECT RADICADO, NOMBRE, CORREO, TIPO FROM pqrs WHERE ID = ?');
    $sql->bind_param('i', $id);
    $sql->execute();
    $p = $sql->get_result()->fetch_assoc();
    if (!$p) {
        return 'Esa PQRS no existe.';
    }
    $resp = $respuesta !== '' ? $respuesta : null;
    db_llamar($conexion, 'sp_pqrs_responder', [(int)$id, $estado, $resp, (int)$id_personal]);

    pqrs_correo($p['CORREO'], $p['NOMBRE'], 'Actualización de tu solicitud ' . $p['RADICADO'],
        '<p>Hola ' . htmlspecialchars($p['NOMBRE']) . ',</p><p>Tu solicitud <b>' . htmlspecialchars($p['RADICADO']) . '</b> ahora está: <b>'
        . htmlspecialchars($estado) . '</b>.</p>'
        . ($resp !== null ? '<p><b>Nuestra respuesta:</b><br>' . nl2br(htmlspecialchars($resp)) . '</p>' : ''));
    return null;
}

/** Correo al cliente; si falla, la PQRS igual queda registrada (el cliente ve el radicado en pantalla). */
function pqrs_correo(string $correo, string $nombre, string $asunto, string $html): void {
    try {
        require_once __DIR__ . '/../config/correo.php';
        enviar_correo($correo, $nombre, $asunto . ' · Deportivos MICEL', correo_plantilla($asunto, $html));
    } catch (Throwable $e) {
        error_log('[pqrs] no se pudo enviar el correo a ' . $correo . ': ' . $e->getMessage());
    }
}
