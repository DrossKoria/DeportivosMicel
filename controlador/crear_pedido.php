<?php
/** @var mysqli $conexion */
// controlador/crear_pedido.php
// RF4: se elige el producto (que ya trae su talla/color) + un estampado de personalizacion.
// RF1: al confirmar, cada item descuenta productos.STOCK_ACTUAL (sincronizado en la misma transaccion).
// Las 3 acciones (agregar, quitar, confirmar) redirigen al final (Post/Redirect/Get)
// para que ninguna quede guardada como POST en el historial del navegador.

require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php';
require_once __DIR__ . '/../modelo/validaciones.php';

if (!isset($_SESSION['carrito_pedido'])) {
    $_SESSION['carrito_pedido'] = [];
}

// A donde volver despues de agregar/quitar un item del carrito: a la MISMA
// pagina desde la que se hizo (producto, catalogo, la propia pantalla de
// Personalizacion y Pedidos...), para que agregar algo al carrito no saque a
// nadie de donde estaba -- aplica igual a clientes con sesion e invitados. La
// unica excepcion es el boton "Comprar ahora" de un cliente con sesion, que
// si lo lleva a pedidos.php para seguir directo al pago.
function destino_tras_carrito(bool $comprar_ahora = false): string {
    if ($comprar_ahora && isset($_SESSION['usuario_id'])) {
        return 'pedidos.php#pagar'; // "Comprar ahora": directo al paso de pago (antes quedaba en la seleccion de producto)
    }
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    // Solo se usa si es una ruta del propio sitio (mismo host), para evitar
    // que alguien manipule el Referer y redirija a otro dominio.
    if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]) {
        return $referer;
    }
    return (defined('MICEL_ENVUELTO') ? '' : 'cliente/') . 'catalogo.php'; // respaldo si no hay Referer valido
}

// agregar un item personalizado al carrito (RF4)
if (!empty($_POST["btnagregar_item"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id_producto = val_id($_POST["id_producto"] ?? '');
    $cantidad = null;
    $error_item = primer_error(
        $id_producto > 0 ? null : 'Selecciona un producto.',
        val_entero((string)($_POST["cantidad"] ?? ''), 1, 999, 'La cantidad', $cantidad) // solo enteros de 1 a 999
    );
    $id_estampado = null;
    if ($error_item === null && trim((string)($_POST["id_estampado"] ?? '')) !== '') {
        $id_estampado = val_id($_POST["id_estampado"]);
        $chkEst = $conexion->prepare("SELECT 1 FROM estampado WHERE ID = ? AND ACTIVO = 1");
        $chkEst->bind_param("i", $id_estampado);
        $chkEst->execute();
        if ($id_estampado === 0 || $chkEst->get_result()->num_rows === 0) {
            $error_item = 'El estampado seleccionado no existe o ya no está disponible.';
        }
        $chkEst->close();
    }

    if ($error_item !== null) {
        flash_validacion($error_item);
    } else {

        $sql = $conexion->prepare(
            "SELECT p.ID, p.NOMBRE, " . oferta_sql_columnas() . ", p.STOCK_ACTUAL, t.TAMAÑOS, c.NOMBRE AS COLOR
             FROM productos p
             JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
             JOIN colores c ON p.ID_COLOR = c.ID
             " . oferta_sql_join() . "
             WHERE p.ID = ? AND p.PRODUCTO_ACTIVO = 1"
        );
        $sql->bind_param("i", $id_producto);
        $sql->execute();
        $producto = $sql->get_result()->fetch_assoc();

        // Unidades de este mismo producto que ya estan en el carrito: el stock se compara contra el
        // total (antes se podia agregar 5 + 5 de un producto con 8 en stock y fallaba al confirmar).
        $ya_en_carrito = 0;
        foreach ($_SESSION['carrito_pedido'] as $item_existente) {
            if ($producto && (int)$item_existente['id_producto'] === (int)$producto['ID']) {
                $ya_en_carrito += (int)$item_existente['cantidad'];
            }
        }

        if (!$producto) {
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ese producto no existe o está inactivo.'];
        } elseif ((int)$producto['STOCK_ACTUAL'] <= 0) {
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => $producto['NOMBRE'] . ' está agotado en esa talla y color.'];
        } elseif ((int)$producto['STOCK_ACTUAL'] < $cantidad + $ya_en_carrito) {
            $disponible_para_agregar = max(0, (int)$producto['STOCK_ACTUAL'] - $ya_en_carrito);
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' =>
                'Stock insuficiente: hay ' . (int)$producto['STOCK_ACTUAL'] . ' unidades disponibles'
                . ($ya_en_carrito > 0 ? ' y ya tienes ' . $ya_en_carrito . ' en el carrito' : '')
                . '. Puedes agregar como máximo ' . $disponible_para_agregar . '.'];
            $_SESSION['ultimo_producto_seleccionado'] = $producto['NOMBRE'];
        } else {
            $estampado_nombre = null;
            if ($id_estampado) {
                $sql2 = $conexion->prepare("SELECT NOMBRE FROM estampado WHERE ID = ?");
                $sql2->bind_param("i", $id_estampado);
                $sql2->execute();
                $e = $sql2->get_result()->fetch_assoc();
                $estampado_nombre = $e['NOMBRE'] ?? null;
            }
            $_SESSION['carrito_pedido'][] = [
                'id_producto' => $producto['ID'],
                'nombre' => $producto['NOMBRE'],
                'talla' => $producto['TAMAÑOS'],
                'color' => $producto['COLOR'],
                'precio' => (float)$producto['PRECIO'],
                'cantidad' => $cantidad,
                'id_estampado' => $id_estampado,
                'estampado_nombre' => $estampado_nombre,
            ];
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Agregado al pedido: ' . $producto['NOMBRE'] . '.'];
            // Para que al volver a pedidos.php el selector muestre ESTE
            // producto (y no siempre el primero de la lista).
            $_SESSION['ultimo_producto_seleccionado'] = $producto['NOMBRE'];
        }
    }

    header("Location: " . destino_tras_carrito((string)($_POST['btnagregar_item'] ?? '') === '2'));
    exit();
}

/**
 * Respuesta de los botones del carrito del paso de pago. Con ajax=1 (los manda js sin recargar la pagina, para que no
 * parpadee) se responde JSON con el estado del carrito; sin JavaScript se vuelve a la pagina como siempre.
 */
function responder_carrito(bool $ok, ?string $mensaje, ?int $idx = null, ?int $disponibles = null): void {
    if (!empty($_POST['ajax'])) {
        $unidades = 0; $total = 0;
        foreach ($_SESSION['carrito_pedido'] as $it) { $unidades += (int)$it['cantidad']; $total += $it['precio'] * $it['cantidad']; }
        $item = $idx !== null ? ($_SESSION['carrito_pedido'][$idx] ?? null) : null;
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'mensaje' => $mensaje, 'unidades' => $unidades, 'total' => $total, 'lineas' => count($_SESSION['carrito_pedido']),
                          'cantidad' => $item ? (int)$item['cantidad'] : null, 'precio' => $item ? (float)$item['precio'] : null, 'disponibles' => $disponibles]);
        exit();
    }
    if (!$ok && $mensaje) flash_validacion($mensaje);
    $_SESSION['mostrar_pago'] = 'carrito';
    header("Location: " . destino_tras_carrito());
    exit();
}

// quitar un item del carrito (solo sesion, no toca la BD)
if (isset($_POST["quitar_item"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $idx = (int)$_POST["quitar_item"];
    if (isset($_SESSION['carrito_pedido'][$idx])) {
        // Se recuerda el producto que se quito para que Personalizacion y Pedidos
        // abra mostrandolo a el (igual que al agregar) y no siempre el primero.
        $_SESSION['ultimo_producto_seleccionado'] = $_SESSION['carrito_pedido'][$idx]['nombre'];
        array_splice($_SESSION['carrito_pedido'], $idx, 1);
    }
    if (!empty($_POST['desde_pago'])) { responder_carrito(true, null); } // quitado desde el carrito del paso de pago: seguir ahi
    header("Location: " . destino_tras_carrito());
    exit();
}

// cambiar la cantidad de un articulo del carrito con los botones - y + del paso de pago (solo sesion; el stock se revisa
// contra la BD sumando las demas lineas del mismo producto, igual que al agregar)
if (isset($_POST["cambiar_cantidad"])) {
    validar_csrf();
    $idx = (int)$_POST["cambiar_cantidad"];
    $delta = (int)($_POST["delta"] ?? 0) >= 0 ? 1 : -1;
    if (!isset($_SESSION['carrito_pedido'][$idx])) {
        responder_carrito(false, 'Ese producto ya no está en tu carrito. Recarga la página.');
    }
    $item = $_SESSION['carrito_pedido'][$idx];
    $nueva = (int)$item['cantidad'] + $delta;
    $otras = 0;
    foreach ($_SESSION['carrito_pedido'] as $j => $it) {
        if ($j !== $idx && (int)$it['id_producto'] === (int)$item['id_producto']) $otras += (int)$it['cantidad'];
    }
    $s = $conexion->prepare("SELECT STOCK_ACTUAL FROM productos WHERE ID = ? AND PRODUCTO_ACTIVO = 1");
    $s->bind_param("i", $item['id_producto']);
    $s->execute();
    $disponibles = max(0, (int)($s->get_result()->fetch_row()[0] ?? 0) - $otras);
    if ($nueva < 1) {
        responder_carrito(false, 'La cantidad mínima es 1. Para sacarlo del pedido usa el botón de eliminar.', $idx, $disponibles);
    }
    if ($nueva > 999 || $nueva > $disponibles) {
        responder_carrito(false, 'No hay más unidades disponibles de ' . $item['nombre'] . ' en esa talla y color (disponibles: ' . $disponibles . ').', $idx, $disponibles);
    }
    $_SESSION['carrito_pedido'][$idx]['cantidad'] = $nueva;
    responder_carrito(true, null, $idx, $disponibles);
}

// confirmar pedido: crea el pedido + detalle_pedido, descuenta stock (RF1),
// procesa el pago y emite el comprobante (RF5), y genera el envio con su
// numero de guia para que ya se pueda rastrear de inmediato (RF2).
if (!empty($_POST["btnconfirmar_pedido"])) {
    // Lo que se escribio y marco en "Finaliza tu compra" se guarda por si algo falla y hay que volver a mostrarlo.
    $_SESSION['form_pago'] = [
        'items' => isset($_POST['seleccion_carrito']) ? array_map('intval', (array)($_POST['items'] ?? [])) : null,
        'direccion_destino' => (string)($_POST['direccion_destino'] ?? ''), 'ciudad_destino' => (string)($_POST['ciudad_destino'] ?? ''),
        'transportista' => (string)($_POST['transportista'] ?? ''), 'notas' => (string)($_POST['notas'] ?? ''),
        'id_metodo_pago' => (int)($_POST['id_metodo_pago'] ?? 0), 'referencia_pago' => (string)($_POST['referencia_pago'] ?? ''),
    ];
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    // Se llego aqui desde el paso de pago (aunque falle la validacion), asi
    // que al volver a pedidos.php esa seccion debe seguir mostrandose sola,
    // en vez de volver a esconderse y perder de vista el mensaje de error.
    $_SESSION['mostrar_pago'] = true;
    // Comprar SI exige sesion (a diferencia de navegar y agregar al carrito,
    // que ahora son publicos) -- esto es el respaldo del lado del servidor;
    // en circunstancias normales el boton de "Confirmar pedido" ni siquiera
    // se envia para un invitado, porque pedidos_vista.php lo intercepta con
    // JavaScript y muestra el aviso de header.php en su lugar (ver abajo).
    if (!isset($_SESSION['usuario_id'])) {
        $_SESSION['mostrar_aviso_login'] = true;
    } elseif (count($_SESSION['carrito_pedido']) === 0) {
        $_SESSION['flash'] = ['clase' => 'bg-secondary-container text-on-secondary-container', 'texto' => 'El pedido está vacío.'];
    } elseif (isset($_POST['seleccion_carrito']) && count(array_intersect_key($_SESSION['carrito_pedido'], array_flip(array_map('intval', (array)($_POST['items'] ?? []))))) === 0) {
        // El carrito del cliente deja marcar que articulos se pagan ahora (los demas se quedan en el carrito).
        flash_validacion('Marca al menos un producto del carrito para pagar.');
    } elseif (es_cliente() && empty($_POST['acepto_terminos'])) {
        // El cliente compra aceptando los Terminos (retracto, garantias, envios). El personal que arma
        // pedidos desde el panel no pasa por esta casilla.
        flash_validacion('Para confirmar el pedido debes aceptar los Términos y Condiciones.');
    } elseif (($error_pedido = (function () use ($conexion) {
            // Validacion de los datos de pago y envio (modelo/validaciones.php).
            $id_mp = val_id($_POST["id_metodo_pago"] ?? '');
            return primer_error(
                $id_mp > 0 ? null : 'Selecciona un método de pago.',
                validar_referencia_pago(val_limpiar($_POST["referencia_pago"] ?? '')),
                validar_direccion(val_limpiar($_POST["direccion_destino"] ?? '')),
                validar_ciudad(val_limpiar($_POST["ciudad_destino"] ?? ''), true, 'La ciudad de destino'),
                validar_transportista(val_limpiar($_POST["transportista"] ?? '')),
                validar_texto_libre(val_limpiar_multilinea($_POST["notas"] ?? ''), 'Las notas', 500, 0, false, 2)
            );
        })()) !== null) {
        flash_validacion($error_pedido);
    } else {
        $id_metodo_pago = val_id($_POST["id_metodo_pago"]);
        $notas = val_limpiar_multilinea($_POST["notas"] ?? '');
        $direccion_destino = val_limpiar($_POST["direccion_destino"]);
        $ciudad_destino = val_limpiar($_POST["ciudad_destino"]);
        $transportista = val_limpiar($_POST["transportista"]);
        $referencia_pago = val_limpiar($_POST["referencia_pago"] ?? '');
        // El cliente compra para si mismo; el personal arma el pedido A NOMBRE del cliente que elige (antes quedaba
        // a nombre del empleado: el cliente no lo veia en Mis compras y el correo y la factura le llegaban al empleado).
        $id_usuario = (int)$_SESSION['usuario_id'];
        $correo_aviso = (string)$_SESSION['correo'];
        $nombre_aviso = (string)$_SESSION['nombre'];
        if (!es_cliente()) {
            $id_usuario = val_id($_POST['id_cliente'] ?? '');
            $q = $conexion->prepare("SELECT NOMBRE, CORREO FROM usuarios WHERE ID = ? AND ID_ROL = ? AND ACTIVO = 1");
            $rol_cliente = ID_ROL_CLIENTE;
            $q->bind_param("ii", $id_usuario, $rol_cliente);
            $q->execute();
            $cliente_pedido = $q->get_result()->fetch_assoc();
            $q->close();
            if (!$cliente_pedido) {
                flash_validacion('Elige el cliente a nombre de quien va el pedido.');
                header("Location: pedidos.php");
                exit();
            }
            $correo_aviso = (string)$cliente_pedido['CORREO'];
            $nombre_aviso = (string)$cliente_pedido['NOMBRE'];
        }

        // Articulos que se pagan ahora: los marcados en el carrito (el panel del personal no manda seleccion: van todos).
        $items_pagar = isset($_POST['seleccion_carrito'])
            ? array_intersect_key($_SESSION['carrito_pedido'], array_flip(array_map('intval', (array)($_POST['items'] ?? []))))
            : $_SESSION['carrito_pedido'];

        // Total y envio se calculan ANTES de abrir la transaccion (aqui no debe correr nada que la cierre).
        $total = 0;
        foreach ($items_pagar as $item) {
            $total += $item['precio'] * $item['cantidad'];
        }
        // Envio: gratis si los productos llegan al minimo del panel; si no, se suma su costo al total.
        $costo_envio = envio_costo_para($conexion, $total);
        $total += $costo_envio;

        $conexion->begin_transaction();
        try {

            // Pedido en estado "Preparacion" con su costo de envio (procedimiento almacenado).
            $id_pedido = db_llamar_id($conexion, 'sp_pedido_insertar',
                [(int)$id_usuario, (int)$id_metodo_pago, (float)$total, $notas, (float)$costo_envio]);

            foreach ($items_pagar as $i => $item) {
                // Precio con la oferta vigente en este momento (si la oferta empezo o termino despues de agregar al carrito, cambia).
                $sqlStock = $conexion->prepare("SELECT p.STOCK_ACTUAL, " . oferta_sql_precio() . " AS PRECIO, p.PRODUCTO_ACTIVO
                                                FROM productos p " . oferta_sql_join() . " WHERE p.ID = ? FOR UPDATE");
                $sqlStock->bind_param("i", $item['id_producto']);
                $sqlStock->execute();
                $prod = $sqlStock->get_result()->fetch_assoc();
                if (!$prod || (int)$prod['PRODUCTO_ACTIVO'] !== 1) {
                    throw new Exception("\"{$item['nombre']}\" ya no está disponible. Quítalo del carrito para continuar.");
                }
                // El precio del carrito se guardo al agregar el producto; si la tienda lo cambio despues,
                // se actualiza el carrito y se pide confirmar de nuevo con el total correcto.
                if (round((float)$prod['PRECIO'], 2) !== round((float)$item['precio'], 2)) {
                    $_SESSION['carrito_pedido'][$i]['precio'] = (float)$prod['PRECIO'];
                    throw new Exception("El precio de \"{$item['nombre']}\" cambió a $" . number_format((float)$prod['PRECIO'], 0, ',', '.')
                        . ". Revisa el nuevo total y confirma otra vez.");
                }
                $stockActual = (int)$prod['STOCK_ACTUAL'];

                if ($stockActual < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para \"{$item['nombre']}\" (disponible: $stockActual).");
                }

                // Descuenta el stock y guarda el detalle (el subtotal lo calcula el procedimiento).
                db_llamar($conexion, 'sp_pedido_agregar_item', [(int)$id_pedido, (int)$item['id_producto'],
                    $item['id_estampado'] !== null ? (int)$item['id_estampado'] : null, (int)$item['cantidad'], (float)$item['precio']]);
            }

            $sqlMetodo = $conexion->prepare("SELECT NOMBRE FROM metodo_pagos WHERE ID = ? AND ACTIVO = 1");
            $sqlMetodo->bind_param("i", $id_metodo_pago);
            $sqlMetodo->execute();
            $metodo = $sqlMetodo->get_result()->fetch_assoc();
            if (!$metodo || !FabricaPasarelas::metodosOfrecidos([$metodo])) {
                // Tambien en el servidor: sin pasarela lista no se aceptan pagos digitales (solo Efectivo).
                throw new Exception("El método de pago seleccionado no está disponible.");
            }
            if ($total <= 0) {
                throw new Exception("El monto del pedido no es válido para procesar el pago.");
            }

            // Si el metodo se cobra por pasarela, la referencia SIEMPRE la genera el
            // servidor (es la llave que comparten la tienda y la pasarela: no puede
            // escribirla el cliente). En los demas metodos el cliente puede indicar
            // la suya (ej. el numero de una transferencia); si ya existe, se le agrega
            // un sufijo para que la referencia siga siendo UNICA (indice unico en pagos).
            $usa_pasarela = FabricaPasarelas::metodoUsaPasarela($metodo['NOMBRE']);
            if ($usa_pasarela) {
                $referencia_pago = '';
            }
            if ($referencia_pago === '') {
                $prefijo = $usa_pasarela ? 'MIC' : strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $metodo['NOMBRE']) ?: 'PAG', 0, 3));
                $referencia_pago = $prefijo . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            } else {
                $existe = $conexion->prepare("SELECT 1 FROM pagos WHERE REFERENCIA_EXTERNA = ?");
                $existe->bind_param("s", $referencia_pago);
                $existe->execute();
                if ($existe->get_result()->num_rows > 0) {
                    $referencia_pago .= '-' . strtoupper(bin2hex(random_bytes(2)));
                }
            }
            $estado_pago = 'PENDIENTE';

            $id_pago = db_llamar_id($conexion, 'sp_pago_insertar', [(int)$id_pedido, (int)$id_metodo_pago, (float)$total, $referencia_pago]);
            // El comprobante (factura) y el movimiento contable YA NO se crean
            // aqui: el pago queda PENDIENTE hasta que el administrador lo
            // apruebe desde el panel (controlador/actualizar_pago.php), que es
            // donde se genera la factura y se manda por correo -- igual que
            // ya pasa con un pago registrado manualmente como pendiente.

            do {
                $numero_guia = 'GU-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
                $sqlChk = $conexion->prepare("SELECT ID FROM envios WHERE NUMERO_GUIA = ?");
                $sqlChk->bind_param("s", $numero_guia);
                $sqlChk->execute();
                $existe = $sqlChk->get_result()->num_rows > 0;
            } while ($existe);

            // Envio en "Preparacion" con su primer registro de seguimiento.
            $id_envio = db_llamar_id($conexion, 'sp_envio_insertar', [(int)$id_pedido, $numero_guia, $transportista,
                $direccion_destino, $ciudad_destino, null, 'Pedido registrado, esperando confirmación de pago']);

            $conexion->commit();
            // Salen del carrito solo los articulos pagados; los que no se marcaron se quedan para despues.
            $_SESSION['carrito_pedido'] = array_values(array_diff_key($_SESSION['carrito_pedido'], $items_pagar));
            unset($_SESSION['form_pago']);
            unset($_SESSION['mostrar_pago']); // si no, quedaba guardada y abria el paso de pago solo en la proxima visita
            $_SESSION['flash'] = [
                'clase' => 'bg-secondary-container text-on-secondary-container',
                'texto' => "¡Pedido #$id_pedido creado! Tu pago quedó pendiente de confirmación. Número de guía: $numero_guia. Ya puedes consultarlo en Rastreo de Pedido.",
            ];
            // RNF: para que pedidos.php muestre una pantalla de "pedido creado,
            // pago pendiente" en vez de volver a abrir el paso de pago (que ya
            // quedaria vacio).
            $_SESSION['pedido_recien_confirmado'] = [
                'id' => $id_pedido,
                'numero_guia' => $numero_guia,
                'total' => $total,
            ];

            // Aviso por correo de que el pago quedo pendiente (RNF 28: va
            // despues del commit y en su propio try/catch -- si el correo
            // falla, el pedido igual queda creado con exito). La factura se
            // envia despues, cuando el administrador aprueba el pago desde
            // el panel (controlador/actualizar_pago.php).
            try {
                require_once __DIR__ . '/../config/correo.php';

                $cuerpo = correo_plantilla(
                    "Tu pago está pendiente",
                    '<p>Hola ' . htmlspecialchars($nombre_aviso) . ',</p>'
                    . '<p>Registramos tu pedido <b>#' . $id_pedido . '</b> por un total de <b>$' . number_format($total, 0, ',', '.') . '</b>. '
                    . (FabricaPasarelas::esContraEntrega((string)($metodo['NOMBRE'] ?? ''))
                        ? 'Elegiste pagar <b>en efectivo cuando lo recibas</b>.</p><p>Te avisaremos cuando salga hacia tu dirección.</p>'
                        : 'Tu pago quedó <b>pendiente de confirmación</b>.</p>'
                          . '<p>Normalmente esto tarda menos de 15 minutos. Si ves que se demora más, seguramente '
                          . 'sea por falta de pago — en ese caso, el pedido se cancelará automáticamente en 5 días '
                          . 'y los productos volverán a estar disponibles en la tienda.</p>')
                    . '<p>Apenas se confirme el pago, te enviaremos la factura a este mismo correo.</p>'
                    . '<p>Número de guía para hacer seguimiento al envío: <b>' . htmlspecialchars($numero_guia) . '</b></p>'
                );
                enviar_correo(
                    $correo_aviso, $nombre_aviso,
                    'Pago pendiente · Pedido #' . $id_pedido . ' · Deportivos MICEL',
                    $cuerpo
                );
            } catch (Exception $e) {
                error_log('No se pudo notificar por correo el pedido pendiente ' . $id_pedido . ': ' . $e->getMessage());
            }

        } catch (Exception $e) {
            $conexion->rollback();
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'No se pudo confirmar el pedido: ' . $e->getMessage()];
        }
    }

    // El cliente va a una pagina exclusiva de "pago exitoso" (separada de
    // Personalizacion y Pedidos); el staff, y cualquier caso de error, vuelve
    // a pedidos.php como siempre. (No se usa $es_cliente aqui porque este
    // archivo se incluye ANTES de que pedidos.php la calcule; se usa la
    // funcion es_cliente() directamente, que ya esta disponible.)
    //
    // Si el metodo elegido es Nequi (pago por QR), en vez de ir directo a
    // "pedido creado" se pasa primero por la pantalla de escanear el codigo
    // -- ahi es donde de verdad se confirma el pago (ver cliente/pago_qr.php
    // y webhooks/wompi.php).
    if (es_cliente() && !empty($_SESSION['pedido_recien_confirmado'])) {
        if (isset($metodo) && FabricaPasarelas::metodoUsaPasarela($metodo['NOMBRE'])) {
            header("Location: " . (defined('MICEL_ENVUELTO') ? '' : 'cliente/') . "pago_qr.php?pedido=" . $_SESSION['pedido_recien_confirmado']['id']);
        } else {
            header("Location: " . (defined('MICEL_ENVUELTO') ? '' : 'cliente/') . "pedido-exitoso.php");
        }
    } else {
        header("Location: pedidos.php");
    }
    exit();
}
