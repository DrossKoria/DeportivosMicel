<?php
// modelo/pasarelas/WompiPasarela.php
// Wompi (Bancolombia): widget de pago + eventos firmados. Sigue el modulo 05 del
// OVA. Las llaves salen del .env (sandbox: pub_test_ / test_integrity_ / test_events_).
require_once __DIR__ . '/../../config/entorno.php';
require_once __DIR__ . '/Pasarela.php';

final class WompiPasarela implements Pasarela
{
    private const ESTADOS = [
        'APPROVED' => 'APROBADA',
        'DECLINED' => 'RECHAZADA',
        'VOIDED'   => 'RECHAZADA',
        'ERROR'    => 'ERROR',
        'PENDING'  => 'PENDIENTE',
    ];

    public function nombre(): string
    {
        return 'wompi';
    }

    /**
     * Firma de integridad: SHA-256 de referencia + monto en centavos + moneda +
     * secreto de integridad (sin separadores). Si alguien cambia el monto en el
     * navegador, la firma deja de coincidir y Wompi rechaza la transaccion.
     */
    public function firmaIntegridad(string $referencia, int $centavos, string $moneda = 'COP'): string
    {
        return hash('sha256', $referencia . $centavos . $moneda . (string)env('WOMPI_INTEGRITY_SECRET', ''));
    }

    public function iniciarPago(array $orden): array
    {
        if (!FabricaPasarelas::llavesWompiListas()) {
            throw new RuntimeException('Faltan las llaves de Wompi en el archivo .env (ver .env.example).');
        }

        $centavos = (int)round((float)$orden['total'] * 100); // Wompi trabaja en centavos
        $firma = $this->firmaIntegridad($orden['referencia'], $centavos);
        // s=<slot>: al volver desde el sitio de Wompi no hay otra forma de saber de que cuenta es la
        // pestaña (ver config/cuentas.php); sin el, el cliente terminaba en el login.
        $retorno = rtrim((string)env('APP_URL', ''), '/') . '/cliente/pago_qr.php?pedido=' . (int)$orden['id_pedido']
            . (micel_slot() !== '' ? '&s=' . micel_slot() : '');

        $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

        $html = '<h1 class="text-2xl font-bold text-on-surface mb-1">Completa tu pago</h1>'
            . '<p class="text-on-surface-variant text-sm mb-6">Pagarás en el checkout seguro de Wompi con Nequi, Daviplata, PSE o Bre-B. '
            . 'Nosotros nunca vemos tus datos de pago.</p>'
            . '<p class="text-2xl font-extrabold text-on-surface mb-1">$' . number_format((float)$orden['total'], 0, ',', '.') . '</p>'
            . '<p class="text-xs text-on-surface-variant mb-5">Referencia: ' . $e($orden['referencia']) . '</p>'
            . '<form>'
            . '<script src="https://checkout.wompi.co/widget.js"'
            . ' data-render="button"'
            . ' data-public-key="' . $e(env('WOMPI_PUBLIC_KEY')) . '"'
            . ' data-currency="COP"'
            . ' data-amount-in-cents="' . $centavos . '"'
            . ' data-reference="' . $e($orden['referencia']) . '"'
            . ' data-signature:integrity="' . $e($firma) . '"'
            . ' data-redirect-url="' . $e($retorno) . '"'
            . ' data-customer-data:email="' . $e($orden['cliente_email']) . '"'
            . ' data-customer-data:full-name="' . $e($orden['cliente_nombre']) . '">'
            . '</script></form>';

        return ['html' => $html];
    }

    public function procesarWebhook(string $cuerpo, array $encabezados, array $query): ?array
    {
        $secreto = (string)env('WOMPI_EVENTS_SECRET', '');
        if ($secreto === '') {
            return null; // sin secreto configurado NUNCA se acepta ningun evento
        }

        $evento = json_decode($cuerpo, true);
        if (!is_array($evento) || !isset($evento['signature']['properties'], $evento['data'], $evento['timestamp'])
            || !is_array($evento['signature']['properties'])) {
            return null;
        }
        if (($evento['event'] ?? '') !== 'transaction.updated') {
            return ['ignorar' => true]; // otros tipos de evento no cambian pagos
        }

        // 1. Concatenar los valores de signature.properties, en el orden recibido
        $cadena = '';
        foreach ($evento['signature']['properties'] as $ruta) {
            $valor = $evento['data'];
            foreach (explode('.', (string)$ruta) as $clave) {
                $valor = is_array($valor) ? ($valor[$clave] ?? '') : '';
            }
            $cadena .= is_scalar($valor) ? (string)$valor : '';
        }
        // 2. + timestamp + secreto de eventos, y SHA-256
        $cadena .= $evento['timestamp'] . $secreto;
        $esperada = hash('sha256', $cadena);
        $recibida = (string)($encabezados['x-event-checksum'] ?? $evento['signature']['checksum'] ?? '');

        // 3. Comparacion en tiempo constante
        if (!hash_equals(strtolower($esperada), strtolower($recibida))) {
            return null;
        }

        $tx = $evento['data']['transaction'] ?? null;
        if (!is_array($tx) || !isset($tx['id'], $tx['status'], $tx['reference'], $tx['amount_in_cents'])) {
            return null;
        }

        return [
            'evento_id'      => $tx['id'] . ':' . $tx['status'],
            'referencia'     => (string)$tx['reference'],
            'estado'         => self::ESTADOS[$tx['status']] ?? 'ERROR',
            'transaccion_id' => (string)$tx['id'],
            'monto_centavos' => (int)$tx['amount_in_cents'],
            'payload'        => $cuerpo,
        ];
    }
}
