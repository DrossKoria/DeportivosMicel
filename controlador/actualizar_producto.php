<?php
/** @var mysqli $conexion */
// controlador/actualizar_producto.php
// RF3: edicion de un producto con todas sus tallas y colores (las filas de "productos" con el mismo nombre y
// marca). Post/Redirect/Get en las dos ramas (exito y error).
//   - Nombre, categoria, marca, descripcion, precio y personalizacion: se aplican a todas las variantes.
//   - Tallas/colores marcados: las combinaciones nuevas se crean (con el stock "de cada combinacion nueva") y las
//     de una talla o color desmarcado se dan de baja (baja logica, como el boton de borrar: los pedidos las conservan).
//   - Stock y SKU: uno por variante (tabla). El stock guarda solo el CAMBIO hecho (escrito - mostrado), asi una venta
//     hecha mientras el formulario estaba abierto no se pierde.
//   - Foto: la nueva reemplaza la de todas las variantes que usaban la misma foto (o ninguna).

require_once __DIR__ . '/../modelo/validaciones.php';
require_once __DIR__ . '/../modelo/medios.php';

if (!empty($_POST["btnactualizar_producto"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD

    $id = val_id($_POST["id"] ?? '');
    $volver = "modificar_producto.php?id=" . $id;
    $error_flash = function (string $texto, string $clase = 'bg-error-container text-on-error-container') use ($volver) {
        $_SESSION['flash'] = ['clase' => $clase, 'texto' => $texto];
        header("Location: " . $volver);
        exit();
    };

    $sql = $conexion->prepare("SELECT NOMBRE, ID_MARCA, IMAGEN_URL FROM productos WHERE ID = ?");
    $sql->bind_param("i", $id);
    $sql->execute();
    $actual = $id ? $sql->get_result()->fetch_assoc() : null;
    if (!$actual) {
        flash_validacion('El producto a modificar no es válido.');
        header("Location: productos.php");
        exit();
    }

    // Validacion completa en modelo/validaciones.php (nombre, ids, tallas, colores, stock de las nuevas, precio...).
    [$error, $d] = validar_producto_post($conexion, $id, true);
    if ($error !== null) {
        flash_validacion($error);
        header("Location: " . $volver);
        exit();
    }

    $id_categoria = $d['id_categoria'];
    $id_marca = $d['id_marca'];
    $nombre = $d['nombre'];
    $descripcion = $d['descripcion'];
    $precio = $d['precio'];
    $permite_personalizar = isset($_POST["permite_personalizar"]) ? 1 : 0;
    // RF: el estampado solo aplica a la categoria "Ropa" -- se refuerza aqui por si manipulan el formulario.
    if ($permite_personalizar) {
        $catNombre = $conexion->query("SELECT NOMBRE FROM categoria WHERE ID = " . (int)$id_categoria)->fetch_assoc()['NOMBRE'] ?? '';
        if (mb_strtolower(trim($catNombre)) !== 'ropa') { $permite_personalizar = 0; }
    }

    // Variantes activas del producto, tal como estaban.
    $sql = $conexion->prepare("SELECT ID, ID_TAMAÑOS, ID_COLOR, IMAGEN_URL FROM productos WHERE NOMBRE = ? AND ID_MARCA = ? AND PRODUCTO_ACTIVO = 1");
    $sql->bind_param("si", $actual['NOMBRE'], $actual['ID_MARCA']);
    $sql->execute();
    $variantes = $sql->get_result()->fetch_all(MYSQLI_ASSOC);

    // Renombrar no puede juntarlo con OTRO producto que ya tenga ese nombre y marca.
    if ($nombre !== $actual['NOMBRE'] || $id_marca !== (int)$actual['ID_MARCA']) {
        $sql = $conexion->prepare("SELECT 1 FROM productos WHERE NOMBRE = ? AND ID_MARCA = ? AND PRODUCTO_ACTIVO = 1
                                   AND NOT (NOMBRE = ? AND ID_MARCA = ?) LIMIT 1"); // cambiar solo mayusculas no choca consigo mismo
        $sql->bind_param("sisi", $nombre, $id_marca, $actual['NOMBRE'], $actual['ID_MARCA']);
        $sql->execute();
        if ($sql->get_result()->fetch_row()) {
            flash_validacion('Ya existe otro producto con ese nombre y marca. Usa otro nombre.');
            header("Location: " . $volver);
            exit();
        }
    }

    // Stock y SKU de cada variante que se queda (las que salen no se envian).
    $cambios = []; // id => [sku, cambio de stock]
    foreach ($variantes as $v) {
        $vid = (int)$v['ID'];
        $sale = !in_array((int)$v['ID_TAMAÑOS'], $d['tallas'], true) || !in_array((int)$v['ID_COLOR'], $d['colores'], true);
        if ($sale || !isset($_POST['stock_v'][$vid])) { continue; } // si alguien la agrego mientras tanto, no se toca
        $sku = val_codigo_normalizar($_POST['sku_v'][$vid] ?? '');
        $stock = $original = null;
        $e = primer_error(
            validar_sku($sku),
            val_entero((string)$_POST['stock_v'][$vid], 0, 1000000, 'El stock', $stock),
            val_entero((string)($_POST['stock_original_v'][$vid] ?? ''), 0, 1000000, 'El stock original', $original) === null ? null
                : 'El formulario está desactualizado. Vuelve a abrir el producto e inténtalo de nuevo.'
        );
        if ($e === null && $sku !== '' && val_existe_duplicado($conexion, 'productos', 'SKU_CODIGO', $sku, $vid)) {
            $e = 'El SKU ' . $sku . ' ya está registrado en otro producto.';
        }
        if ($e !== null) {
            flash_validacion($e);
            header("Location: " . $volver);
            exit();
        }
        $cambios[$vid] = [$sku !== '' ? $sku : null, $stock - $original];
    }

    $foto_nueva = null;
    try {
        // Galeria y foto: se revisan antes de guardar nada (en la galeria se cuentan las que quedan).
        $quitar = array_map('strval', (array)($_POST['quitar_medio'] ?? []));
        $quedan = count(array_filter(medios_producto($conexion, $actual['NOMBRE'], (int)$actual['ID_MARCA']),
            fn($m) => !in_array((string)$m['ID'], $quitar, true)));
        $galeria = medios_validar_subidos('galeria', $quedan);
        $imagen_actual = $actual['IMAGEN_URL'];
        $imagen = $imagen_actual;
        if (!empty($_POST['quitar_imagen'])) {
            $imagen = null;
        } elseif (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            [, $foto_nueva] = guardar_archivo_producto(validar_archivo_producto($_FILES['imagen'], false));
            $imagen = $foto_nueva;
        }

        $conexion->begin_transaction();
        // 1) Datos comunes en todas las variantes (tambien las dadas de baja: asi la galeria, que cuelga de cualquiera
        //    de ellas, sigue al producto si se renombra).
        //    La oferta del producto va por nombre y marca: el procedimiento la mueve con el producto.
        db_llamar($conexion, 'sp_producto_actualizar', [$actual['NOMBRE'], (int)$actual['ID_MARCA'], (int)$id_categoria, (int)$id_marca,
            $nombre, $descripcion, (int)$permite_personalizar, (float)$precio]);
        // 2) Foto: cambia en las variantes que tenian la misma foto (o ninguna, si se pone una).
        if ($imagen !== $imagen_actual) {
            db_llamar($conexion, 'sp_producto_cambiar_foto', [$nombre, (int)$id_marca, $imagen, $imagen_actual]);
        }
        // 3) Stock y SKU de cada variante.
        foreach ($cambios as $vid => [$sku, $cambio]) {
            db_llamar($conexion, 'sp_producto_variante_actualizar', [(int)$vid, $sku, (int)$cambio]);
        }
        // 4) Bajas: variantes de una talla o color desmarcado.
        $quitadas = 0;
        $hay = [];
        foreach ($variantes as $v) {
            if (in_array((int)$v['ID_TAMAÑOS'], $d['tallas'], true) && in_array((int)$v['ID_COLOR'], $d['colores'], true)) {
                $hay[$v['ID_TAMAÑOS'] . '-' . $v['ID_COLOR']] = true;
                continue;
            }
            db_llamar($conexion, 'sp_producto_variante_desactivar', [(int)$v['ID']]);
            $quitadas++;
        }
        // 5) Altas: combinaciones marcadas que no existian.
        $agregadas = 0;
        foreach ($d['colores'] as $id_color) {
            foreach ($d['tallas'] as $id_tamano) {
                if (isset($hay[$id_tamano . '-' . $id_color])) { continue; }
                db_llamar($conexion, 'sp_producto_insertar', [(int)$id_categoria, (int)$id_tamano, (int)$id_color, (int)$id_marca,
                    null, $nombre, $descripcion, $imagen, (int)$permite_personalizar, (int)$d['stock'], (float)$precio]);
                $agregadas++;
            }
        }
        $conexion->commit();

        // Galeria (ya validada) y foto anterior, si nadie la usa ya.
        if ($quitar) { medios_quitar($conexion, $nombre, $id_marca, $quitar); }
        medios_guardar($conexion, $id, $galeria);
        if ($imagen !== $imagen_actual && $imagen_actual) {
            $sql = $conexion->prepare("SELECT 1 FROM productos WHERE IMAGEN_URL = ? LIMIT 1");
            $sql->bind_param("s", $imagen_actual);
            $sql->execute();
            if (!$sql->get_result()->fetch_row()) { borrar_archivo_producto($imagen_actual); }
        }

        $texto = 'Producto actualizado.';
        if ($agregadas) { $texto .= ' Se ' . ($agregadas === 1 ? 'agregó 1 combinación' : 'agregaron ' . $agregadas . ' combinaciones') . ' de talla y color.'; }
        if ($quitadas) { $texto .= ' Se ' . ($quitadas === 1 ? 'quitó 1' : 'quitaron ' . $quitadas) . ' de la tienda.'; }
        auditar($conexion, 'EDITAR', 'productos', $id, $nombre . ($agregadas ? " +$agregadas combinaciones" : '') . ($quitadas ? " -$quitadas combinaciones" : ''));
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => $texto];
        header("Location: productos.php");
        exit();

    } catch (mysqli_sql_exception $e) {
        try { $conexion->rollback(); } catch (Throwable $t) {}
        if ($foto_nueva) { borrar_archivo_producto($foto_nueva); }
        if ($e->getCode() == 1062) { $error_flash('Uno de los SKU ya está registrado en otro producto.'); }
        error_log($e->getMessage());
        $error_flash('Error al modificar el producto.');
    } catch (Exception $e) {
        if ($foto_nueva) { borrar_archivo_producto($foto_nueva); }
        $error_flash($e->getMessage(), 'bg-secondary-container text-on-secondary-container');
    }
}
