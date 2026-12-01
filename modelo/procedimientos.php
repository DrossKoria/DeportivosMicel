<?php
// modelo/procedimientos.php
// Llama a los procedimientos almacenados del CRUD (sql/2026-12-procedimientos.sql; matriz en docs/MATRIZ_CRUD.md).
//
//   $filas = db_llamar($conexion, 'sp_categorias_listar');
//   $id    = db_llamar_id($conexion, 'sp_marca_insertar', [$nombre, $pais]);
//   $n     = db_llamar_afectadas($conexion, 'sp_usuario_cambiar_estado', [$id, 0]);
//
// Los parametros viajan con una consulta preparada (CALL sp(?, ?, ...)): nunca se pegan al SQL.

/** Ejecuta CALL $procedimiento(...) y devuelve las filas del primer resultado (o [] si no devuelve filas). */
function db_llamar(mysqli $c, string $procedimiento, array $params = []): array {
    if (!preg_match('/^sp_[a-z_]+$/', $procedimiento)) {
        throw new InvalidArgumentException('Nombre de procedimiento no valido: ' . $procedimiento);
    }
    $marcas = implode(', ', array_fill(0, count($params), '?'));
    try {
        $stmt = $c->prepare("CALL $procedimiento($marcas)");
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1305) { // el procedimiento no existe: falta importar el archivo de procedimientos
            error_log("[procedimientos] Falta $procedimiento: importa sql/2026-12-procedimientos.sql en la base de datos.");
        }
        throw $e;
    }
    if ($params) {
        $tipos = '';
        foreach ($params as $i => $p) {
            if (is_bool($p)) { $params[$i] = (int)$p; $tipos .= 'i'; }
            elseif (is_int($p)) { $tipos .= 'i'; }
            elseif (is_float($p)) { $tipos .= 'd'; }
            else { $tipos .= 's'; } // texto y NULL
        }
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $filas = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    // Un CALL siempre deja resultados extra (el estado final): hay que leerlos todos antes de la siguiente consulta.
    while ($stmt->more_results() && $stmt->next_result()) {
        if ($r = $stmt->get_result()) { $r->free(); }
    }
    $stmt->close();
    return $filas;
}

/** Para los procedimientos que crean un registro: devuelve el ID nuevo. */
function db_llamar_id(mysqli $c, string $procedimiento, array $params = []): int {
    return (int)(db_llamar($c, $procedimiento, $params)[0]['ID'] ?? 0);
}

/** Para los que actualizan o borran: devuelve cuantas filas cambiaron. */
function db_llamar_afectadas(mysqli $c, string $procedimiento, array $params = []): int {
    return (int)(db_llamar($c, $procedimiento, $params)[0]['AFECTADAS'] ?? 0);
}

/** Cuantos procedimientos sp_ hay en la base (el panel avisa si faltan). */
function db_procedimientos_instalados(mysqli $c): int {
    try {
        return (int)$c->query("SELECT COUNT(*) FROM information_schema.ROUTINES
                               WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE' AND ROUTINE_NAME LIKE 'sp\\_%'")->fetch_row()[0];
    } catch (Throwable $e) {
        return 0;
    }
}

const DB_PROCEDIMIENTOS_ESPERADOS = 30;
