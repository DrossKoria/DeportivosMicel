<?php
/** @var mysqli $conexion */
// controlador/ofertas.php -- crear/reemplazar ofertas y terminarlas (pagina ofertas.php, solo administrador).
require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST['btnguardar_oferta'])) {
    validar_csrf();
    $ids = array_values(array_unique(array_filter(array_map('val_id', (array)($_POST['productos'] ?? [])))));
    $porcentaje = trim((string)($_POST['porcentaje'] ?? ''));
    $inicio = trim((string)($_POST['inicio'] ?? ''));
    $fin = trim((string)($_POST['fin'] ?? ''));
    $_SESSION['form_oferta'] = ['productos' => $ids, 'porcentaje' => $porcentaje, 'inicio' => $inicio, 'fin' => $fin];

    $error = count($ids) === 0 ? 'Elige al menos un producto.' : (count($ids) > 500 ? 'Elige como máximo 500 productos a la vez.' : null);
    $error = $error ?? oferta_validar($porcentaje, $inicio, $fin, ofertas_ahora($conexion));
    $productos = [];
    if ($error === null) {
        // Se toma el nombre y la marca de la BD (nunca del formulario) y solo de productos activos.
        $huecos = implode(',', array_fill(0, count($ids), '?'));
        $s = $conexion->prepare("SELECT DISTINCT NOMBRE, ID_MARCA FROM productos WHERE ID IN ($huecos) AND PRODUCTO_ACTIVO = 1");
        $s->bind_param(str_repeat('i', count($ids)), ...$ids);
        $s->execute();
        $productos = $s->get_result()->fetch_all(MYSQLI_ASSOC);
        if (count($productos) === 0) $error = 'Los productos elegidos ya no están activos.';
    }

    if ($error !== null) {
        flash_validacion($error);
    } else {
        $usuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
        $conexion->begin_transaction();
        try {
            $guardadas = [];
            foreach ($productos as $p) {
                $guardadas[] = [oferta_guardar($conexion, $p['NOMBRE'], (int)$p['ID_MARCA'], (int)$porcentaje, $inicio, $fin, $usuario), $p['NOMBRE']];
            }
            $conexion->commit();
            foreach ($guardadas as [$id, $nombre]) {
                auditar($conexion, 'CREAR', 'ofertas', $id, "-$porcentaje % a $nombre, de $inicio a $fin");
            }
            unset($_SESSION['form_oferta']);
            $n = count($guardadas);
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container',
                'texto' => $n === 1 ? 'Oferta guardada.' : "Oferta guardada en $n productos."];
        } catch (mysqli_sql_exception $e) {
            $conexion->rollback();
            error_log('[ofertas] ' . $e->getMessage());
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'No se pudo guardar la oferta. Intenta de nuevo.'];
        }
    }
    header('Location: ofertas.php');
    exit();
}

// Envio gratis: desde cuanto suman los productos y cuanto cuesta el envio si no llegan (modelo/envio_costo.php).
if (!empty($_POST['btnguardar_envio'])) {
    validar_csrf();
    $desde = envio_validar_pesos((string)($_POST['envio_gratis_desde'] ?? ''), 'El valor para envío gratis');
    $costo = envio_validar_pesos((string)($_POST['envio_costo'] ?? ''), 'El costo del envío');
    if (is_string($desde) || is_string($costo)) {
        $_SESSION['form_envio'] = ['desde' => $_POST['envio_gratis_desde'] ?? '', 'costo' => $_POST['envio_costo'] ?? ''];
        flash_validacion(is_string($desde) ? $desde : $costo);
    } else {
        $antes = envio_reglas($conexion);
        ajuste_guardar($conexion, 'envio_gratis_desde', (string)$desde);
        ajuste_guardar($conexion, 'envio_costo', (string)$costo);
        $f = fn($v) => '$' . number_format($v, 0, ',', '.');
        auditar($conexion, 'EDITAR', 'ajustes_tienda', null, "Envío gratis desde {$f($antes['gratis_desde'])} -> {$f($desde)}; costo {$f($antes['costo'])} -> {$f($costo)}");
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container',
            'texto' => $desde === 0 ? 'Listo: el envío ahora es gratis en todos los pedidos.' : 'Listo: envío gratis desde ' . $f($desde) . '; si no llega, cuesta ' . $f($costo) . '.'];
    }
    header('Location: ofertas.php');
    exit();
}

if (!empty($_POST['terminar_oferta'])) {
    validar_csrf();
    $id = val_id($_POST['terminar_oferta']);
    $s = $conexion->prepare("SELECT NOMBRE, PORCENTAJE FROM ofertas WHERE ID = ?");
    $s->bind_param('i', $id);
    $s->execute();
    $oferta = $s->get_result()->fetch_assoc();
    if ($oferta) {
        $s = $conexion->prepare("DELETE FROM ofertas WHERE ID = ?");
        $s->bind_param('i', $id);
        $s->execute();
        auditar($conexion, 'ELIMINAR', 'ofertas', $id, "Quitada la oferta de -{$oferta['PORCENTAJE']} % a {$oferta['NOMBRE']}");
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Oferta quitada: el producto vuelve a su precio normal.'];
    }
    header('Location: ofertas.php');
    exit();
}
