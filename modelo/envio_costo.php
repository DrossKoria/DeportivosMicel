<?php
// modelo/envio_costo.php
// Costo del envio: gratis cuando los productos del pedido suman al menos "envio_gratis_desde"; si no, se cobra
// "envio_costo". Los dos valores los cambia el administrador en el panel (ofertas.php, tarjeta "Envío") y se
// guardan en ajustes_tienda. Lo que se cobro en cada pedido queda en pedidos_envio (los pedidos viejos no tienen
// fila: su envio fue gratis), asi un cambio de reglas no altera facturas ya hechas.

const ENVIO_GRATIS_DESDE_DEFECTO = 100000;
const ENVIO_COSTO_DEFECTO = 12000;
const ENVIO_VALOR_MAX = 10000000; // tope de lo que se puede escribir en el panel

function envio_crear_tabla(mysqli $c): void {
    static $lista = false;
    if ($lista) return;
    $c->query("CREATE TABLE IF NOT EXISTS pedidos_envio (
        ID_PEDIDO INT PRIMARY KEY,
        COSTO_ENVIO DECIMAL(12,2) NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    $lista = true;
}

/** ['gratis_desde' => pesos, 'costo' => pesos]. gratis_desde = 0 significa envio gratis siempre. */
function envio_reglas(mysqli $c): array {
    return [
        'gratis_desde' => (int)ajuste($c, 'envio_gratis_desde', (string)ENVIO_GRATIS_DESDE_DEFECTO),
        'costo' => (int)ajuste($c, 'envio_costo', (string)ENVIO_COSTO_DEFECTO),
    ];
}

/** Lo que cuesta el envio para un pedido cuyos productos suman $subtotal. */
function envio_costo_para(mysqli $c, float $subtotal): float {
    $r = envio_reglas($c);
    return ($r['gratis_desde'] <= 0 || $subtotal >= $r['gratis_desde']) ? 0.0 : (float)$r['costo'];
}

/** Lo que se cobro de envio en un pedido ya hecho (0 si fue gratis o es anterior a esta regla). */
function envio_costo_pedido(mysqli $c, int $id_pedido): float {
    // Sin CREATE TABLE aqui: la factura se puede generar dentro de una transaccion (ver la nota de ajuste()).
    try {
        $s = $c->prepare("SELECT COSTO_ENVIO FROM pedidos_envio WHERE ID_PEDIDO = ?");
        $s->bind_param('i', $id_pedido);
        $s->execute();
        return (float)($s->get_result()->fetch_row()[0] ?? 0);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1146) return 0.0; // tabla aun no creada: ningun pedido cobro envio
        throw $e;
    }
}

/** Revisa un valor en pesos escrito en el panel. Devuelve el numero o el mensaje de error. */
function envio_validar_pesos(string $valor, string $etiqueta): int|string {
    $limpio = str_replace(['.', ',', '$', ' '], '', trim($valor));
    if ($limpio === '' || !ctype_digit($limpio)) return "$etiqueta debe ser un valor en pesos, sin decimales (por ejemplo 100000).";
    if ((int)$limpio > ENVIO_VALOR_MAX) return "$etiqueta no puede pasar de $" . number_format(ENVIO_VALOR_MAX, 0, ',', '.') . '.';
    return (int)$limpio;
}
