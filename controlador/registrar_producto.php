<?php
/** @var mysqli $conexion */
// controlador/registrar_producto.php
// RF3: alta de un producto. Usa Post/Redirect/Get: guarda el resultado en
// sesion como "flash" y redirige, para que el navegador nunca guarde este
// POST en el historial (evita el aviso de "reenviar formulario").
//
// Se marcan las tallas y colores en que viene el producto y se crea una variante (una fila de "productos") por
// cada combinacion, con el mismo nombre, marca, precio y foto: asi la tienda ofrece elegir talla y color. Si una
// combinacion ya existia (mismo nombre, marca, talla y color) se deja como esta: sirve para agregar tallas o
// colores nuevos a un producto que ya existe.

require_once __DIR__ . '/../modelo/validaciones.php';
require_once __DIR__ . '/../modelo/medios.php';

if (!empty($_POST["btnregistrar_producto"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD

    // Validacion completa en modelo/validaciones.php (nombre, SKU, ids, tallas, colores, stock, precio...).
    [$error, $d] = validar_producto_post($conexion, 0, true);

    if ($error !== null) {
        flash_validacion($error);
    } else {
        $id_categoria = $d['id_categoria'];
        $id_marca = $d['id_marca'];
        $nombre = $d['nombre'];
        $descripcion = $d['descripcion'];
        $permite_personalizar = isset($_POST["permite_personalizar"]) ? 1 : 0;
        // RF: el estampado solo aplica a la categoria "Ropa" -- se refuerza aqui
        // por si alguien manipula el formulario para marcarlo en otra categoria.
        if ($permite_personalizar) {
            $catNombre = $conexion->query("SELECT NOMBRE FROM categoria WHERE ID = " . (int)$id_categoria)->fetch_assoc()['NOMBRE'] ?? '';
            if (mb_strtolower(trim($catNombre)) !== 'ropa') { $permite_personalizar = 0; }
        }
        $stock = $d['stock'];
        $precio = $d['precio'];
        $varias = count($d['tallas']) * count($d['colores']) > 1;
        $creados = [];
        $imagen_url = null;

        try {
            // Galeria (fotos y videos extra): se revisa ANTES de guardar nada.
            $existentes = medios_producto($conexion, $nombre, $id_marca);
            $galeria = medios_validar_subidos('galeria', count($existentes));
            $imagen_url = procesar_imagen_subida('imagen', null); // producto nuevo: no hay imagen previa

            $nombres_talla = array_column($conexion->query("SELECT ID, TAMAÑOS FROM tamaños")->fetch_all(MYSQLI_ASSOC), 'TAMAÑOS', 'ID');
            $nombres_color = array_column($conexion->query("SELECT ID, NOMBRE FROM colores")->fetch_all(MYSQLI_ASSOC), 'NOMBRE', 'ID');
            $existe = $conexion->prepare("SELECT 1 FROM productos WHERE NOMBRE = ? AND ID_MARCA = ? AND ID_TAMAÑOS = ? AND ID_COLOR = ? AND PRODUCTO_ACTIVO = 1 LIMIT 1");
            $omitidas = 0;
            $conexion->begin_transaction();
            foreach ($d['colores'] as $id_color) {
                foreach ($d['tallas'] as $id_tamano) {
                    $existe->bind_param("siii", $nombre, $id_marca, $id_tamano, $id_color);
                    $existe->execute();
                    if ($existe->get_result()->fetch_row()) { $omitidas++; continue; }
                    // Con varias combinaciones cada variante necesita su propio SKU: SKU-TALLA-COLOR.
                    $sku = $d['sku'];
                    if ($sku !== null && $varias) {
                        $base = $sku . '-' . $nombres_talla[$id_tamano] . '-' . $nombres_color[$id_color];
                        $sku = trim(substr(preg_replace('/[^A-Z0-9]+/', '-', strtoupper(@iconv('UTF-8', 'ASCII//TRANSLIT', $base) ?: $base)), 0, 50), '-');
                    }
                    $creados[] = db_llamar_id($conexion, 'sp_producto_insertar', [(int)$id_categoria, (int)$id_tamano, (int)$id_color,
                        (int)$id_marca, $sku, $nombre, $descripcion, $imagen_url, (int)$permite_personalizar, (int)$stock, (float)$precio]);
                }
            }
            $conexion->commit();

            if ($creados) {
                medios_guardar($conexion, $creados[0], $galeria);
                $texto = count($creados) === 1 ? 'Producto registrado correctamente.' : 'Producto registrado con ' . count($creados) . ' combinaciones de talla y color.';
                if ($omitidas) { $texto .= ' ' . $omitidas . ($omitidas === 1 ? ' ya existía y no se repitió.' : ' ya existían y no se repitieron.'); }
                $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => $texto];
                auditar($conexion, 'CREAR', 'productos', $creados[0], $nombre . ' (' . count($creados) . ' combinaciones de talla y color)');
            } else {
                if ($imagen_url) { borrar_archivo_producto($imagen_url); }
                $_SESSION['flash'] = ['clase' => 'bg-secondary-container text-on-secondary-container', 'texto' => 'Ese producto ya existe en todas las tallas y colores que marcaste; no se creó nada nuevo.'];
            }

        } catch (mysqli_sql_exception $e) {
            try { $conexion->rollback(); } catch (Throwable $t) {}
            if ($imagen_url) { borrar_archivo_producto($imagen_url); }
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ese SKU ya está registrado.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al registrar el producto.'];
            }
        } catch (Exception $e) {
            // errores de los archivos (formato/tamaño invalido, demasiados en la galeria)
            if ($imagen_url && !$creados) { borrar_archivo_producto($imagen_url); }
            $_SESSION['flash'] = ['clase' => 'bg-secondary-container text-on-secondary-container', 'texto' => $e->getMessage()];
        }
    }

    header("Location: productos.php");
    exit();
}
