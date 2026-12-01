<?php
// webhooks/procesar.php
// Logica comun de TODOS los webhooks de pasarela. Orden obligatorio (OVA):
//   validar firma -> registrar evento (idempotencia) -> aplicar resultado -> responder 200.
// Este archivo solo DEFINE la funcion; cada webhooks/<pasarela>.php la llama.
// Nunca inicia sesion: quien llama es el servidor de la pasarela, no un navegador.

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../modelo/pagos_resultado.php';
require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php';

/**
 * @return array [codigo HTTP, texto de la respuesta]
 */
function manejar_webhook(string $nombre_pasarela, string $cuerpo, array $encabezados, array $query): array {
    global $conn;

    try {
        $pasarela = FabricaPasarelas::crear($nombre_pasarela);
    } catch (Throwable $e) {
        return [404, 'No encontrado']; // pasarela desconocida o bloqueada (simulada en produccion)
    }

    try {
        $evento = $pasarela->procesarWebhook($cuerpo, $encabezados, $query);

        // 1. Firma invalida: se registra y se responde 401. NO se toca la base de datos.
        if ($evento === null) {
            error_log('[webhook ' . $nombre_pasarela . '] firma invalida desde ' . ($_SERVER['REMOTE_ADDR'] ?? '?'));
            return [401, 'Firma invalida'];
        }
        if (!empty($evento['ignorar'])) {
            return [200, 'OK'];
        }

        // 2 y 3. Registrar el evento (idempotencia) y aplicar el resultado, en una transaccion.
        $evento['pasarela'] = $pasarela->nombre();
        procesar_resultado_pasarela($conn, $evento);

        // 4. Responder rapido: la pasarela solo necesita un 200 (tambien cuando el evento
        //    era repetido o el pago ya estaba en un estado final).
        return [200, 'OK'];
    } catch (Throwable $e) {
        // Error nuestro: 500 para que la pasarela REINTENTE (el evento no quedo registrado).
        error_log('[webhook ' . $nombre_pasarela . '] error procesando: ' . $e->getMessage());
        return [500, 'Error'];
    }
}
