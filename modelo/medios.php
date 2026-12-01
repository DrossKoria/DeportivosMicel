<?php
// modelo/medios.php
// Galeria de cada producto: fotos y videos extra que la tienda muestra debajo de la foto principal.
// Se guardan en la tabla producto_medios, que se crea sola la primera vez que se sube algo (no hace falta
// importar SQL). Un producto con varias tallas/colores (varias filas de "productos" con el mismo nombre y marca)
// comparte una sola galeria.
require_once __DIR__ . '/imagenes.php';

const MEDIOS_MAXIMO = 8; // fotos + videos extra por producto

function medios_crear_tabla(mysqli $conexion): void {
    $conexion->query(
        "CREATE TABLE IF NOT EXISTS `producto_medios` (
            `ID` int(11) NOT NULL AUTO_INCREMENT,
            `ID_PRODUCTO` int(11) NOT NULL,
            `TIPO` varchar(10) NOT NULL,
            `URL` varchar(255) NOT NULL,
            `ORDEN` int(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (`ID`),
            KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
            CONSTRAINT `producto_medios_ibfk_producto` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

/**
 * Fotos y videos de la galeria. Sin $nombre trae los de todos los productos; con $nombre (y $id_marca) solo los de
 * ese producto. Cada fila: ID, TIPO ('imagen'|'video'), URL (lista para mostrar: las fotos en su version .webp),
 * NOMBRE, ID_MARCA. Si la tabla aun no existe devuelve [] (todavia nadie ha subido nada).
 */
function medios_producto(mysqli $conexion, ?string $nombre = null, int $id_marca = 0): array {
    $sql = "SELECT m.ID, m.TIPO, m.URL, p.NOMBRE, p.ID_MARCA
            FROM producto_medios m JOIN productos p ON p.ID = m.ID_PRODUCTO"
         . ($nombre !== null ? " WHERE p.NOMBRE = ? AND p.ID_MARCA = ?" : "")
         . " ORDER BY m.ORDEN, m.ID";
    try {
        $st = $conexion->prepare($sql);
        if ($nombre !== null) { $st->bind_param('si', $nombre, $id_marca); }
        $st->execute();
        $filas = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1146) { return []; } // tabla aun no creada
        throw $e;
    }
    foreach ($filas as &$f) {
        if ($f['TIPO'] === 'imagen') { $f['URL'] = imagen_version_web($f['URL']); }
    }
    return $filas;
}

/**
 * Revisa los archivos del input multiple $_FILES[$campo] SIN guardarlos (asi un archivo malo no deja el producto a
 * medias). $ya_hay = cuantos tiene ya la galeria. Devuelve la lista para medios_guardar(); lanza Exception.
 */
function medios_validar_subidos(string $campo, int $ya_hay = 0): array {
    $f = $_FILES[$campo] ?? null;
    if (!$f || !is_array($f['name'])) {
        return [];
    }
    $lista = [];
    foreach ($f['name'] as $i => $nombre) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
        $lista[] = validar_archivo_producto(
            ['name' => $nombre, 'error' => $f['error'][$i], 'size' => $f['size'][$i], 'tmp_name' => $f['tmp_name'][$i]], true);
    }
    if ($ya_hay + count($lista) > MEDIOS_MAXIMO) {
        throw new Exception('La galería admite máximo ' . MEDIOS_MAXIMO . ' fotos y videos por producto'
            . ($ya_hay ? ' (ya tiene ' . $ya_hay . ').' : '.'));
    }
    return $lista;
}

/** Guarda en disco y en la tabla los archivos ya validados, colgados de la variante $id_producto. */
function medios_guardar(mysqli $conexion, int $id_producto, array $validados): void {
    if (!$validados) {
        return;
    }
    medios_crear_tabla($conexion);
    $orden = (int)$conexion->query("SELECT COALESCE(MAX(ORDEN), 0) AS N FROM producto_medios")->fetch_assoc()['N'];
    $sql = $conexion->prepare("INSERT INTO producto_medios (ID_PRODUCTO, TIPO, URL, ORDEN) VALUES (?, ?, ?, ?)");
    foreach ($validados as $a) {
        [$tipo, $ruta] = guardar_archivo_producto($a);
        $orden++;
        $sql->bind_param('issi', $id_producto, $tipo, $ruta, $orden);
        $sql->execute();
    }
}

/** Quita de la galeria del producto (nombre + marca) los medios con esos ID, borrando tambien los archivos. */
function medios_quitar(mysqli $conexion, string $nombre, int $id_marca, array $ids): int {
    $ids = array_values(array_filter(array_map('intval', $ids), fn($v) => $v > 0));
    $quitados = 0;
    foreach ($ids as $id) {
        $sql = $conexion->prepare(
            "SELECT m.URL FROM producto_medios m JOIN productos p ON p.ID = m.ID_PRODUCTO
             WHERE m.ID = ? AND p.NOMBRE = ? AND p.ID_MARCA = ?"); // solo de este producto, aunque manipulen el formulario
        $sql->bind_param('isi', $id, $nombre, $id_marca);
        $sql->execute();
        $fila = $sql->get_result()->fetch_assoc();
        if (!$fila) { continue; }
        $del = $conexion->prepare("DELETE FROM producto_medios WHERE ID = ?");
        $del->bind_param('i', $id);
        $del->execute();
        borrar_archivo_producto($fila['URL']);
        $quitados++;
    }
    return $quitados;
}

/**
 * Si el formulario pesa mas que post_max_size, PHP descarta TODO el POST (llega vacio) y el panel no diria nada.
 * Devuelve el aviso para mostrar en ese caso, o null.
 */
function medios_aviso_post_excedido(): ?string {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        return 'Los archivos que elegiste pesan demasiado en total (el servidor acepta hasta ' . ini_get('post_max_size')
            . ' por envío). Sube menos videos a la vez o súbelos más livianos.';
    }
    return null;
}
