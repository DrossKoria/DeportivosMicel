<?php
/** @var mysqli $conexion */
// controlador/registrar_entrada_inventario.php
require_once __DIR__ . '/../modelo/validaciones.php';
// RF1: ingreso de mercancia. Suma a productos.STOCK_ACTUAL y deja registro
// en entradas_producto, en una sola transaccion (sincronizacion inmediata).

if (!empty($_POST["btnregistrar_entrada"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id_producto = val_id($_POST["id_producto"] ?? '');
    $cantidad = null;
    $motivo = val_limpiar($_POST["motivo"] ?? '');

    $error = primer_error(
        validar_id_existe($conexion, 'productos', $id_producto, 'el producto'),
        val_entero((string)($_POST["cantidad"] ?? ''), 1, 100000, 'La cantidad', $cantidad), // solo enteros: "12abc" o "3.7" ya no pasan
        validar_texto_libre($motivo, 'El motivo', 150, 3, false, 2) // la BD guarda maximo 150
    );

    if ($error === null) {
        $motivo = $motivo !== '' ? $motivo : "Ingreso de mercancía";
        $id_usuario = $_SESSION['usuario_id'];

        $conexion->begin_transaction();
        try {
            $sql = $conexion->prepare("UPDATE productos SET STOCK_ACTUAL = STOCK_ACTUAL + ? WHERE ID = ?");
            $sql->bind_param("ii", $cantidad, $id_producto);
            $sql->execute();

            $sql = $conexion->prepare(
                "INSERT INTO entradas_producto (ID_PRODUCTO, CANTIDAD, MOTIVO, ID_USUARIO) VALUES (?, ?, ?, ?)"
            );
            $sql->bind_param("iisi", $id_producto, $cantidad, $motivo, $id_usuario);
            $sql->execute();

            $conexion->commit();
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Entrada registrada. Stock sincronizado automáticamente.'];
            auditar($conexion, 'ENTRADA', 'productos', $id_producto, '+' . $cantidad . ' unidades: ' . $motivo);

        } catch (mysqli_sql_exception $e) {
            $conexion->rollback();
            error_log($e->getMessage());
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al registrar la entrada de inventario.'];
        }

    } else {
        flash_validacion($error);
    }

    header("Location: inventario.php");
    exit();
}
