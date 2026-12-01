<?php
/** @var mysqli $conexion */
// controlador/registrar_movimiento_contable.php
// RF Reportes: genera un registro de contabilidad de entrada (INGRESO) o
// salida (SALIDA) manual, no ligado a un pedido/pago automatico (ej. compra
// de insumos, pago de arriendo, ingreso por venta en tienda fisica, etc.)
require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnregistrar_movimiento"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $tipo = (string)($_POST["tipo"] ?? '');   // antes: cualquier valor distinto de SALIDA se guardaba como INGRESO
    $monto = null;
    $concepto = val_limpiar($_POST["concepto"] ?? '');

    $error = primer_error(
        in_array($tipo, ['INGRESO', 'SALIDA'], true) ? null : 'Selecciona el tipo de movimiento (Ingreso o Salida).',
        val_dinero((string)($_POST["monto"] ?? ''), 0.01, 999999999, 'El monto', $monto),
        validar_texto_libre($concepto, 'El concepto', 150, 3, true, 3) // la BD guarda maximo 150
    );

    if ($error !== null) {
        flash_validacion($error);
    } else {
        $sql = $conexion->prepare(
            "INSERT INTO contabilidad (ID_PEDIDO, ID_PAGO, ID_M_P, TIPO_MOVIMIENTO, CONCEPTO, MONTO) VALUES (NULL, NULL, NULL, ?, ?, ?)"
        );
        $sql->bind_param("ssd", $tipo, $concepto, $monto);
        $sql->execute();
        auditar($conexion, 'CREAR', 'contabilidad', $conexion->insert_id, $tipo . ' $' . number_format((float)$monto, 0, ',', '.') . ' ' . $concepto);
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Movimiento de ' . ($tipo === 'INGRESO' ? 'entrada' : 'salida') . ' registrado.'];
    }

    header("Location: reportes.php");
    exit();
}
