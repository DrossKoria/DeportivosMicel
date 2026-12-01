<?php
// tests/_sql.php - Ejecuta un archivo .sql completo, incluidos los bloques con DELIMITER (procedimientos
// almacenados), igual que phpMyAdmin o la consola de mysql. Solo lo usan las pruebas.
function sql_ejecutar_archivo(mysqli $c, string $ruta): void {
    $delim = ';';
    $buf = '';
    foreach (preg_split('/\R/', (string)file_get_contents($ruta)) as $linea) {
        if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $linea, $m)) {
            $delim = $m[1];
            continue;
        }
        if ($buf === '' && preg_match('/^\s*(--|#|$)/', $linea)) {
            continue; // comentarios y lineas vacias entre sentencias
        }
        $buf .= $linea . "\n";
        $fin = rtrim($buf);
        if (substr($fin, -strlen($delim)) === $delim) {
            $sentencia = trim(substr($fin, 0, -strlen($delim)));
            if ($sentencia !== '') {
                $c->query($sentencia);
            }
            $buf = '';
        }
    }
}
