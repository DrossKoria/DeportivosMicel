<?php
// modelo/pasarelas/Pasarela.php
// Contrato que cumple TODA pasarela de pago. La tienda solo conoce esta
// interfaz: para cambiar de Wompi a ePayco o Mercado Pago se escribe una clase
// nueva que la implemente y se registra en FabricaPasarelas -- el resto de la
// tienda (carrito, pedidos, webhooks, panel) no se toca.
interface Pasarela
{
    /** Nombre corto, en minusculas, ej. "wompi". Es el que se guarda en pagos_eventos. */
    public function nombre(): string;

    /**
     * Inicia el cobro de una orden ya creada (PENDIENTE). Recibe:
     *   id_pedido, referencia (unica, generada por el servidor), total (pesos COP),
     *   cliente_nombre, cliente_email.
     * Devuelve ['html' => '...'] (formulario/widget que se muestra) o
     * ['redirect' => 'https://...'] (URL a la que enviar al cliente).
     */
    public function iniciarPago(array $orden): array;

    /**
     * Valida y traduce un aviso (webhook) de la pasarela. Devuelve null si la
     * firma NO es valida (el webhook responde 401), ['ignorar' => true] si es
     * un evento que no interesa, o el evento normalizado:
     *   evento_id, referencia, estado (APROBADA|RECHAZADA|ERROR|PENDIENTE),
     *   transaccion_id, monto_centavos, payload.
     */
    public function procesarWebhook(string $cuerpo, array $encabezados, array $query): ?array;
}
