<?php
/**
 * cron/cancelar_pagos_vencidos.php
 *
 * Cancela automaticamente cualquier pago que lleve MAS DE 5 DIAS en estado
 * PENDIENTE (por ejemplo, un pago por QR que nunca se confirmo): el pago
 * pasa a RECHAZADO, el pedido pasa a "Cancelado", el stock de cada producto
 * del pedido se devuelve, y se notifica al cliente por correo. El
 * administrador se entera desde el propio panel (ver la nueva notificacion
 * "pedidos cancelados por pago vencido" en ajax_panel.php).
 *
 * COMO SE EJECUTA (tres formas, no excluyentes):
 *   1) A mano: entrando a esta URL desde el navegador estando logueado
 *      como administrador (ej. http://localhost/DeportivosMicel/cron/cancelar_pagos_vencidos.php).
 *   2) Programado de verdad: con el "Programador de tareas" de Windows,
 *      apuntando al PHP de XAMPP, ej. una vez por hora:
 *        C:\xampp\php\php.exe C:\xampp\htdocs\DeportivosMicel\cron\cancelar_pagos_vencidos.php
 *   3) Automatico sin configurar nada: index.php (el panel principal) llama
 *      a procesar_pagos_vencidos_con_limite() en cada visita del administrador,
 *      con un limite de una vez cada 10 minutos -- asi funciona igual aunque
 *      nunca se programe la tarea de Windows.
 */

/**
 * Hace el trabajo real: busca, cancela, devuelve stock, notifica.
 * Devuelve cuantos pagos se cancelaron (para poder mostrarlo si se quiere).
 */
function procesar_pagos_vencidos(mysqli $conexion): int {
    require_once __DIR__ . '/../modelo/pagos_resultado.php';
    $pagos_vencidos = $conexion->query(
        // Un pedido en efectivo (contra entrega) que YA salio (Despacho / En Ruta) no vence: el pago llega al
        // entregarlo. Cancelarlo devolveria al inventario unidades que van en camino.
        "SELECT pg.ID FROM pagos pg
         JOIN pedidos pe ON pe.ID = pg.ID_PEDIDO
         LEFT JOIN metodo_pagos mp ON mp.ID = pe.ID_METODO_PAGO
         LEFT JOIN envios en ON en.ID_PEDIDO = pe.ID
         WHERE pg.ESTADO_PAGO = 'PENDIENTE' AND pg.FECHA_PAGO < DATE_SUB(NOW(), INTERVAL 5 DAY)
           AND NOT (LOWER(mp.NOMBRE) LIKE '%efectivo%' AND en.ESTADO_ACTUAL IN ('Despacho', 'En Ruta'))"
    )->fetch_all(MYSQLI_ASSOC);

    $procesados = 0;
    foreach ($pagos_vencidos as $pv) {
        // Misma logica que cancelar a mano desde el panel: pago RECHAZADO, pedido Cancelado,
        // stock devuelto y correo al cliente (modelo/pagos_resultado.php).
        try {
            $r = pagos_cambiar_estado_manual($conexion, (int)$pv['ID'], 'RECHAZADO',
                '[Sistema] Cancelado automáticamente: pago pendiente vencido (más de 5 días sin confirmarse).');
            if ($r['resultado'] === 'aplicado') {
                $procesados++;
            }
        } catch (Throwable $e) {
            error_log('Error cancelando automaticamente el pago ' . $pv['ID'] . ': ' . $e->getMessage());
        }
    }
    return $procesados;
}

/**
 * Version con limite de frecuencia: para llamarse desde index.php en cada
 * visita del administrador sin recorrer la tabla de pagos cientos de veces
 * al dia. Usa un archivo marcador con la hora de la ultima revision real.
 */
function procesar_pagos_vencidos_con_limite(mysqli $conexion, int $minutos_entre_revisiones = 10): int {
    $marca = __DIR__ . '/.ultima_verificacion_pagos_vencidos';
    if (is_file($marca) && (time() - filemtime($marca)) < ($minutos_entre_revisiones * 60)) {
        return 0; // ya se reviso hace poco, no hace falta repetir
    }
    touch($marca);
    return procesar_pagos_vencidos($conexion);
}

// Si este archivo se abre DIRECTAMENTE (a mano, o desde el Programador de
// tareas de Windows) -- y no simplemente se incluye desde index.php --
// se conecta a la base de datos por su cuenta y corre la revision completa,
// sin el limite de frecuencia (para que un "Ejecutar ahora" manual siempre
// haga el trabajo real).
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    // Por linea de comandos (el Programador de tareas de Windows corre asi)
    // no hay PHP_SAPI de tipo navegador, asi que se deja pasar directo. Si
    // en cambio alguien entra por el navegador, se exige sesion de
    // administrador -- para que no cualquiera pueda dispararlo desde afuera.
    if (php_sapi_name() !== 'cli') {
        require_once __DIR__ . '/../config/seguridad.php';
        require_once __DIR__ . '/../modelo/sesion.php';
        require_once __DIR__ . '/../config/db.php';
        validar_sesion_segura($conn, '../login.php');
        bloquear_clientes();
        bloquear_no_administradores();
    } else {
        require_once __DIR__ . '/../config/db.php';
    }
    $total = procesar_pagos_vencidos($conn);
    echo $total . " pago(s) pendiente(s) vencido(s) cancelado(s).\n";
}
