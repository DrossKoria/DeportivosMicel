<?php
// modelo/ofertas.php
// Ofertas: un descuento en porcentaje sobre un producto que ya existe, entre una fecha de inicio y una de fin.
// Un "producto" es el grupo de variantes con el mismo NOMBRE e ID_MARCA (igual que en el catalogo), asi que la
// oferta cubre todas sus tallas y colores.
//
// El precio con descuento se calcula SIEMPRE en la consulta SQL (oferta_sql_precio), con el reloj de la base de
// datos (NOW()). Asi la tienda, el carrito y la confirmacion del pedido usan exactamente el mismo numero, y la
// oferta empieza y termina sola sin tareas programadas.
//
// shortcut: un producto tiene como maximo UNA oferta guardada (indice unico). Programar otra reemplaza la anterior.
// Si algun dia hacen falta varias ofertas en fila para el mismo producto, quitar el indice y elegir la vigente
// con la de mayor porcentaje.

const OFERTA_PORCENTAJE_MIN = 5;
const OFERTA_PORCENTAJE_MAX = 90;
const OFERTA_DIAS_MAX = 120; // una "oferta" mas larga es un cambio de precio: se hace editando el producto

function ofertas_crear_tabla(mysqli $c): void {
    static $lista = false;
    if ($lista) return;
    $c->query("CREATE TABLE IF NOT EXISTS ofertas (
        ID INT AUTO_INCREMENT PRIMARY KEY,
        NOMBRE VARCHAR(150) NOT NULL,
        ID_MARCA INT NOT NULL,
        PORCENTAJE TINYINT UNSIGNED NOT NULL,
        INICIO DATETIME NOT NULL,
        FIN DATETIME NOT NULL,
        CREADO_POR INT NULL,
        CREADO_EN DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_oferta_producto (NOMBRE, ID_MARCA),
        KEY idx_oferta_fin (FIN)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $lista = true;
}

/** LEFT JOIN de la oferta VIGENTE (ahora mismo) del producto $p. Sin oferta, las columnas de $o quedan en NULL. */
function oferta_sql_join(string $p = 'p', string $o = 'o'): string {
    return " LEFT JOIN ofertas $o ON $o.NOMBRE = $p.NOMBRE AND $o.ID_MARCA = $p.ID_MARCA
             AND $o.INICIO <= NOW() AND $o.FIN > NOW() ";
}

/** Precio que se cobra hoy: con oferta, el precio normal menos el porcentaje, redondeado hacia abajo a centenas. */
function oferta_sql_precio(string $p = 'p', string $o = 'o'): string {
    // Redondeo hacia abajo a centenas, pero nunca por debajo de $100 (ni por encima del precio normal):
    // antes un producto de $99 con 5 % quedaba en $0 y se podia comprar pagando solo el envio.
    return "IF($o.ID IS NULL, $p.PRECIO, LEAST($p.PRECIO, GREATEST(100, FLOOR($p.PRECIO * (100 - $o.PORCENTAJE) / 10000) * 100)))";
}

/** Columnas listas para un SELECT: PRECIO (el que se cobra), PRECIO_NORMAL, OFERTA_PCT, OFERTA_FIN y OFERTA_SEG
 *  (segundos que le quedan, para la cuenta regresiva; se calcula con el reloj de la BD para no depender de zonas horarias). */
function oferta_sql_columnas(string $p = 'p', string $o = 'o'): string {
    return oferta_sql_precio($p, $o) . " AS PRECIO, $p.PRECIO AS PRECIO_NORMAL, $o.PORCENTAJE AS OFERTA_PCT, $o.FIN AS OFERTA_FIN,
            TIMESTAMPDIFF(SECOND, NOW(), $o.FIN) AS OFERTA_SEG";
}

/** La misma cuenta en PHP, solo para mostrar el ejemplo en el formulario del panel. */
function oferta_precio(float $precio, int $porcentaje): float {
    return min($precio, max(100, floor($precio * (100 - $porcentaje) / 10000) * 100)); // misma regla que oferta_sql_precio()
}

/** Hora actual segun la base de datos (la misma que decide si una oferta esta vigente). */
function ofertas_ahora(mysqli $c): string {
    return (string)$c->query("SELECT DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:%s')")->fetch_row()[0];
}

/** Todas las ofertas guardadas, con su estado (VIGENTE, PROGRAMADA o TERMINADA) y los precios del producto.
 *  El GROUP BY nombra todas las columnas de o: MySQL 8 y TiDB traen ONLY_FULL_GROUP_BY activado. */
function ofertas_listar(mysqli $c): array {
    return $c->query(
        "SELECT o.ID, o.NOMBRE, o.ID_MARCA, o.PORCENTAJE, o.INICIO, o.FIN, MAX(m.NOMBRE) AS MARCA,
                MIN(p.PRECIO) AS PRECIO_MIN, MAX(p.PRECIO) AS PRECIO_MAX, MIN(p.ID) AS ID_PRODUCTO,
                SUM(p.PRODUCTO_ACTIVO) AS VARIANTES_ACTIVAS,
                CASE WHEN o.FIN <= NOW() THEN 'TERMINADA' WHEN o.INICIO > NOW() THEN 'PROGRAMADA' ELSE 'VIGENTE' END AS ESTADO
         FROM ofertas o
         JOIN marcas m ON m.ID = o.ID_MARCA
         LEFT JOIN productos p ON p.NOMBRE = o.NOMBRE AND p.ID_MARCA = o.ID_MARCA
         GROUP BY o.ID, o.NOMBRE, o.ID_MARCA, o.PORCENTAJE, o.INICIO, o.FIN
         ORDER BY FIELD(ESTADO, 'VIGENTE', 'PROGRAMADA', 'TERMINADA'), o.FIN"
    )->fetch_all(MYSQLI_ASSOC);
}

/** Productos activos (uno por grupo) para elegir en el formulario, con su oferta guardada si tienen. */
function ofertas_productos_elegibles(mysqli $c): array {
    return $c->query(
        "SELECT MIN(p.ID) AS ID, p.NOMBRE, p.ID_MARCA, MAX(m.NOMBRE) AS MARCA, MIN(c.NOMBRE) AS CATEGORIA,
                MIN(p.ID_CATEGORIA) AS ID_CATEGORIA, MIN(p.PRECIO) AS PRECIO_MIN, MAX(p.PRECIO) AS PRECIO_MAX,
                MAX(o.PORCENTAJE) AS PORCENTAJE, MAX(o.INICIO) AS INICIO, MAX(o.FIN) AS FIN
         FROM productos p
         JOIN marcas m ON m.ID = p.ID_MARCA
         JOIN categoria c ON c.ID = p.ID_CATEGORIA
         LEFT JOIN ofertas o ON o.NOMBRE = p.NOMBRE AND o.ID_MARCA = p.ID_MARCA AND o.FIN > NOW()
         WHERE p.PRODUCTO_ACTIVO = 1
         GROUP BY p.NOMBRE, p.ID_MARCA
         ORDER BY CATEGORIA, p.NOMBRE"
    )->fetch_all(MYSQLI_ASSOC);
}

/**
 * Revisa los datos del formulario. Devuelve el primer error o null. $inicio y $fin llegan como "AAAA-MM-DDTHH:MM"
 * (campo datetime-local) y salen como "AAAA-MM-DD HH:MM:00".
 */
function oferta_validar(string $porcentaje, string &$inicio, string &$fin, string $ahora): ?string {
    if (!preg_match('/^\d{1,2}$/', $porcentaje) || (int)$porcentaje < OFERTA_PORCENTAJE_MIN || (int)$porcentaje > OFERTA_PORCENTAJE_MAX) {
        return 'El descuento debe ser un número entero entre ' . OFERTA_PORCENTAJE_MIN . ' y ' . OFERTA_PORCENTAJE_MAX . ' %.';
    }
    foreach (['inicio' => &$inicio, 'fin' => &$fin] as $campo => &$valor) {
        $d = DateTime::createFromFormat('!Y-m-d\TH:i', $valor) ?: DateTime::createFromFormat('!Y-m-d H:i:s', $valor);
        if (!$d) {
            return $campo === 'inicio' ? 'Escribe una fecha y hora de inicio válidas.' : 'Escribe una fecha y hora de fin válidas.';
        }
        $valor = $d->format('Y-m-d H:i:00');
    }
    unset($valor);
    if ($fin <= $inicio) {
        return 'La oferta debe terminar después de empezar.';
    }
    if ($fin <= $ahora) {
        return 'La fecha de fin ya pasó: elige una fecha futura.';
    }
    if ($inicio < date('Y-m-d H:i:s', strtotime($ahora) - 86400)) {
        return 'La fecha de inicio no puede ser de días anteriores.';
    }
    if ((strtotime($fin) - strtotime($inicio)) > OFERTA_DIAS_MAX * 86400) {
        return 'Una oferta puede durar como máximo ' . OFERTA_DIAS_MAX . ' días. Para un precio permanente, edita el producto.';
    }
    return null;
}

/** Crea o reemplaza la oferta de un producto. */
function oferta_guardar(mysqli $c, string $nombre, int $id_marca, int $porcentaje, string $inicio, string $fin, ?int $usuario): int {
    $s = $c->prepare(
        "INSERT INTO ofertas (NOMBRE, ID_MARCA, PORCENTAJE, INICIO, FIN, CREADO_POR) VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE PORCENTAJE = VALUES(PORCENTAJE), INICIO = VALUES(INICIO), FIN = VALUES(FIN),
                                 CREADO_POR = VALUES(CREADO_POR), CREADO_EN = NOW(), ID = LAST_INSERT_ID(ID)"
    );
    $s->bind_param("siissi", $nombre, $id_marca, $porcentaje, $inicio, $fin, $usuario);
    $s->execute();
    return (int)$c->insert_id;
}
