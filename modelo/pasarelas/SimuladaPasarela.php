<?php
// modelo/pasarelas/SimuladaPasarela.php
// Pasarela de DEMOSTRACION: sirve para mostrar el flujo completo (QR, espera,
// confirmacion, factura, cancelacion) sin cuenta real en ninguna pasarela.
//
// Se comporta como una pasarela de verdad: sus avisos llevan una firma HMAC-SHA256
// y el webhook la verifica con hash_equals(). Y esta BLOQUEADA fuera del entorno
// local: con APP_ENV=production no se puede crear ni sus avisos se aceptan.
require_once __DIR__ . '/../../config/entorno.php';
require_once __DIR__ . '/Pasarela.php';

final class SimuladaPasarela implements Pasarela
{
    public static function disponible(): bool
    {
        return env('APP_ENV', 'production') === 'local' && (string)env('SIMULADA_SECRET', '') !== '';
    }

    public function nombre(): string
    {
        return 'simulada';
    }

    /** Firma un cuerpo con el secreto de la simulada (la usa cliente/pago_simulado.php). */
    public static function firmar(string $cuerpo): string
    {
        return hash_hmac('sha256', $cuerpo, (string)env('SIMULADA_SECRET', ''));
    }

    public function iniciarPago(array $orden): array
    {
        if (!self::disponible()) {
            throw new RuntimeException('La pasarela simulada solo esta disponible con APP_ENV=local.');
        }
        $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $pedido = (int)$orden['id_pedido'];

        $metodo = (string)($orden['metodo'] ?? 'Nequi');
        $textos = [
            'Nequi'     => ['Escanea para pagar con Nequi',     'Abre tu app Nequi, toca "Escanear" y apunta la cámara a este código.', true],
            'Daviplata' => ['Escanea para pagar con Daviplata', 'Abre tu app Daviplata, elige "Pagar con QR" y apunta la cámara a este código.', true],
            'Bre-B'     => ['Escanea para pagar con Bre-B',     'Abre la app de tu banco, elige pagar con Bre-B / QR y apunta la cámara a este código.', true],
            'PSE'       => ['Paga con PSE',                     'Elegirías tu banco y serías redirigido a su sitio seguro. En esta demostración el banco se simula con los botones de abajo.', false],
        ];
        [$titulo, $instruccion, $con_qr] = $textos[$metodo] ?? $textos['Nequi'];
        $bloque_qr = $con_qr
            ? '<div id="qrCanvasWrap" class="bg-white p-3 rounded-lg shadow-sm"></div>'
            : '<div class="bg-white px-6 py-5 rounded-lg shadow-sm text-sm font-bold text-on-surface">🏦 Banco simulado (PSE)</div><div id="qrCanvasWrap"></div>';

        // Logo del metodo (img/marcas/, ver modelo/logos.php); esta pagina vive en cliente/, por eso "../".
        $logo = function_exists('logo_marca_ruta') ? logo_marca_ruta($metodo) : null;
        $html = ($logo ? '<img src="../' . $e($logo) . '" alt="' . $e($metodo) . '" class="h-10 w-auto mx-auto mb-3 object-contain">' : '')
            . '<h1 class="text-2xl font-bold text-on-surface mb-1">' . $e($titulo) . '</h1>'
            . '<p class="text-on-surface-variant text-sm mb-6">' . $e($instruccion) . '</p>'
            . '<div class="bg-surface-container-low rounded-xl p-5 mb-4 flex flex-col items-center">'
            . $bloque_qr
            . '<p class="text-2xl font-extrabold text-on-surface mt-4">$' . number_format((float)$orden['total'], 0, ',', '.') . '</p>'
            . '<p class="text-xs text-on-surface-variant mt-1">Referencia: ' . $e($orden['referencia']) . '</p></div>'
            . '<div class="mt-2 pt-5 border-t border-dashed border-outline-variant text-left">'
            . '<p class="text-xs font-bold text-secondary uppercase tracking-wide mb-2">⚠ Pasarela SIMULADA (solo entorno local)</p>'
            . '<div class="flex gap-2">'
            . '<button type="button" data-sim="1" onclick="simularPago(\'APROBADA\')" class="flex-1 bg-tertiary-container text-on-tertiary-container text-xs font-bold py-2 rounded-lg hover:opacity-80">Simular pago exitoso</button>'
            . '<button type="button" data-sim="1" onclick="simularPago(\'RECHAZADA\')" class="flex-1 bg-error-container text-on-error-container text-xs font-bold py-2 rounded-lg hover:opacity-80">Simular pago fallido</button>'
            . '</div><p id="simMsg" class="text-xs text-on-surface-variant mt-2 min-h-[1rem]"></p></div>'
            . '<script src="../js/qrcode.min.js"></script>'
            . '<script>'
            . 'new QRCode(document.getElementById("qrCanvasWrap"), {text: "MICEL-PAGO-' . $pedido . '-' . $e($orden['referencia']) . '", width: 200, height: 200});'
            . 'function simularPago(resultado) {'
            . '  var bs = document.querySelectorAll("[data-sim]"); bs.forEach(function (b) { b.disabled = true; });'
            . '  var msg = document.getElementById("simMsg"); msg.textContent = "Enviando...";'
            . '  fetch("pago_simulado.php", {method: "POST", credentials: "same-origin", headers: {"Content-Type": "application/x-www-form-urlencoded"},'
            . '    body: "csrf_token=" + encodeURIComponent(' . json_encode(csrf_token()) . ') + "&id_pedido=' . $pedido . '&resultado=" + resultado'
            . '  }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return {http: r.status, d: d}; }); })'
            . '  .then(function (x) {'
            . '    if (x.http === 200 && x.d.ok) { msg.textContent = "Listo, redirigiendo..."; window.location.href = micelUrl("pedido-exitoso.php?pedido=' . $pedido . '"); return; }'
            . '    var causa = {sesion_invalida: "Tu sesion expiro: inicia sesion de nuevo.", pedido_no_encontrado: "Este pago ya no esta pendiente.", pasarela_simulada_bloqueada: "La pasarela simulada esta bloqueada (revisa APP_ENV y SIMULADA_SECRET en .env)."}[x.d.error];'
            . '    msg.textContent = causa || ("El servidor respondio " + x.http + ". Revisa php_error_log (webhook simulada).");'
            . '    bs.forEach(function (b) { b.disabled = false; });'
            . '  }).catch(function () { msg.textContent = "No se pudo contactar el servidor."; bs.forEach(function (b) { b.disabled = false; }); });'
            . '}'
            . '</script>';

        return ['html' => $html];
    }

    public function procesarWebhook(string $cuerpo, array $encabezados, array $query): ?array
    {
        if (!self::disponible()) {
            return null; // en produccion, cualquier aviso "simulado" se rechaza
        }
        $recibida = (string)($encabezados['x-firma'] ?? '');
        if ($recibida === '' || !hash_equals(self::firmar($cuerpo), $recibida)) {
            return null;
        }
        $ev = json_decode($cuerpo, true);
        if (!is_array($ev) || !isset($ev['evento_id'], $ev['referencia'], $ev['estado'], $ev['monto_centavos'])) {
            return null;
        }
        return [
            'evento_id'      => (string)$ev['evento_id'],
            'referencia'     => (string)$ev['referencia'],
            'estado'         => (string)$ev['estado'],
            'transaccion_id' => (string)($ev['transaccion_id'] ?? ''),
            'monto_centavos' => (int)$ev['monto_centavos'],
            'payload'        => $cuerpo,
        ];
    }
}
