<?php
// modelo/pasarelas/FabricaPasarelas.php
// Unico lugar que sabe QUE clases de pasarela existen. Para agregar ePayco o
// Mercado Pago: escribir su clase (implements Pasarela) y sumar una linea aqui.
require_once __DIR__ . '/../../config/entorno.php';
require_once __DIR__ . '/Pasarela.php';
require_once __DIR__ . '/WompiPasarela.php';
require_once __DIR__ . '/SimuladaPasarela.php';

final class FabricaPasarelas
{
    /** Metodos de pago (tabla metodo_pagos) que se cobran a traves de la pasarela. */
    // Efectivo NO esta aqui: se cobra contra entrega y el admin lo aprueba a mano.
    private const METODOS_CON_PASARELA = ['Nequi', 'Daviplata', 'PSE', 'Bre-B'];

    /** Efectivo = contra entrega: el cliente paga cuando recibe el pedido (el personal aprueba el pago a mano). */
    public static function esContraEntrega(string $nombre_metodo): bool
    {
        $n = mb_strtolower($nombre_metodo);
        return str_contains($n, 'efectivo') || str_contains($n, 'contraentrega') || str_contains($n, 'contra entrega');
    }

    public static function metodoUsaPasarela(string $nombre_metodo): bool
    {
        return in_array($nombre_metodo, self::METODOS_CON_PASARELA, true);
    }

    public static function crear(string $nombre): Pasarela
    {
        switch (strtolower($nombre)) {
            case 'wompi':
                return new WompiPasarela();
            case 'simulada':
                if (!SimuladaPasarela::disponible()) {
                    throw new RuntimeException('La pasarela simulada solo esta disponible con APP_ENV=local.');
                }
                return new SimuladaPasarela();
            default:
                throw new InvalidArgumentException('Pasarela desconocida: ' . $nombre);
        }
    }

    /**
     * Por que no se puede cobrar por pasarela (para avisarle al administrador en el Panel Principal), o null si esta
     * lista. Sin esto, el unico sintoma era el "Pago no disponible" que ve el cliente al pagar con Nequi, Daviplata,
     * PSE o Bre-B.
     */
    public static function problemaDeConfiguracion(): ?string
    {
        // Sin archivo .env vale si el servidor da las variables de entorno (Render, Docker).
        if (!is_file(__DIR__ . '/../../.env') && env('APP_ENV') === null && env('PASARELA_ACTIVA') === null) {
            return 'No existe el archivo .env en la carpeta del proyecto (ni variables de entorno en el servidor). Cópialo de tu instalación anterior '
                 . '(o crea uno a partir de .env.example): sin él no hay pasarela de pago ni correo.';
        }
        $nombre = strtolower((string)env('PASARELA_ACTIVA', env('APP_ENV', 'production') === 'local' ? 'simulada' : 'wompi'));
        if ($nombre === 'simulada' && !SimuladaPasarela::disponible()) {
            return 'La pasarela de prueba (PASARELA_ACTIVA=simulada) necesita APP_ENV=local y una clave en SIMULADA_SECRET dentro de .env.';
        }
        if ($nombre === 'wompi' && !self::llavesWompiListas()) {
            return 'PASARELA_ACTIVA=wompi, pero faltan las llaves reales de Wompi en .env (WOMPI_PUBLIC_KEY, WOMPI_INTEGRITY_SECRET '
                 . 'y WOMPI_EVENTS_SECRET; las de .env.example con "xxxx" son solo de ejemplo).';
        }
        if (!in_array($nombre, ['simulada', 'wompi'], true)) {
            return 'PASARELA_ACTIVA en .env tiene un valor desconocido ("' . $nombre . '"): usa simulada o wompi.';
        }
        return null;
    }

    /** Las tres llaves de Wompi existen y no son las de ejemplo de .env.example ("pub_test_xxxx..."). */
    public static function llavesWompiListas(): bool
    {
        foreach (['WOMPI_PUBLIC_KEY', 'WOMPI_INTEGRITY_SECRET', 'WOMPI_EVENTS_SECRET'] as $k) {
            $v = (string)env($k, '');
            if ($v === '' || stripos($v, 'xxxx') !== false) {
                return false;
            }
        }
        return true;
    }

    /**
     * Metodos de pago que se le ofrecen al cliente: si la pasarela no esta lista (sin llaves de Wompi, sin .env...),
     * se quitan los que se cobran por pasarela y queda solo Efectivo. Asi la tienda puede abrir sin Wompi y nadie
     * llega al aviso "Pago no disponible" despues de crear el pedido.
     * @param array $metodos filas con la columna NOMBRE
     */
    public static function metodosOfrecidos(array $metodos): array
    {
        if (self::problemaDeConfiguracion() === null) {
            return $metodos;
        }
        return array_values(array_filter($metodos, fn($m) => !self::metodoUsaPasarela((string)$m['NOMBRE'])));
    }

    /** La pasarela que la tienda usa hoy, segun PASARELA_ACTIVA del .env. */
    public static function activa(): Pasarela
    {
        return self::crear((string)env('PASARELA_ACTIVA', env('APP_ENV', 'production') === 'local' ? 'simulada' : 'wompi'));
    }
}
