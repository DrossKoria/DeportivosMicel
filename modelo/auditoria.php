<?php
// modelo/auditoria.php
// ISO/IEC 25010, seguridad > responsabilidad: deja constancia de QUIEN cambio QUE en el panel
// (productos, usuarios, pagos, catalogo, envios, resenas, contabilidad). Lo lee la pagina auditoria.php.
// La tabla se crea sola la primera vez (no hace falta importar SQL en una instalacion existente).

function auditoria_crear_tabla(mysqli $c): void {
    static $lista = false;
    if ($lista) return;
    $c->query("CREATE TABLE IF NOT EXISTS auditoria (
        ID INT AUTO_INCREMENT PRIMARY KEY,
        ID_USUARIO INT NULL,
        ACCION VARCHAR(20) NOT NULL,
        TABLA VARCHAR(40) NOT NULL,
        ID_REGISTRO INT NULL,
        DETALLE VARCHAR(255) NOT NULL DEFAULT '',
        IP VARCHAR(45) NULL,
        FECHA DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_auditoria_fecha (FECHA),
        KEY idx_auditoria_tabla (TABLA, ID_REGISTRO)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $lista = true;
}

// $accion: CREAR | EDITAR | ELIMINAR | APROBAR | RECHAZAR | ... ; $tabla: la tabla afectada.
// Nunca rompe la accion principal: si el registro falla, solo queda en el log de PHP.
function auditar(mysqli $c, string $accion, string $tabla, ?int $id_registro, string $detalle = ''): void {
    try {
        auditoria_crear_tabla($c);
        $usuario = isset($_SESSION['usuario_id']) ? (int)$_SESSION['usuario_id'] : null;
        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null;
        $detalle = mb_substr($detalle, 0, 255);
        $s = $c->prepare("INSERT INTO auditoria (ID_USUARIO, ACCION, TABLA, ID_REGISTRO, DETALLE, IP) VALUES (?, ?, ?, ?, ?, ?)");
        $s->bind_param("ississ", $usuario, $accion, $tabla, $id_registro, $detalle, $ip);
        $s->execute();
    } catch (Throwable $e) {
        error_log('[auditoria] ' . $e->getMessage());
    }
}
