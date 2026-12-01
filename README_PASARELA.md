# Pasarela de pagos · Deportivos MICEL

Flujo de pago con pasarela intercambiable, webhooks firmados e idempotentes.
Basado en el OVA *Pasarelas de pago con PHP* (SENA).

## 1. Cómo funciona

```
Cliente ── confirma pedido ──▶ crear_pedido.php
                                  │  • total leído de la BD (nunca del navegador)
                                  │  • pedido + pago PENDIENTE + referencia MIC-… (la genera el servidor)
                                  ▼
                           cliente/pago_qr.php ──▶ FabricaPasarelas::activa()->iniciarPago()
                                  │                    ├─ WompiPasarela    (widget + firma de integridad)
                                  │                    └─ SimuladaPasarela (solo APP_ENV=local)
                                  │
   el navegador SOLO consulta ──▶ ajax_estado_pago.php   (solo lectura, cada 3 s)

Pasarela ── webhook firmado ──▶ webhooks/wompi.php ──▶ webhooks/procesar.php
                                   1. validar firma (hash_equals)      → si falla: 401, no se toca la BD
                                   2. registrar evento (índice único)   → repetido: 200, no se procesa
                                   3. validar monto + estado PENDIENTE  → aplicar en UNA transacción
                                   4. responder 200
                                                 │
                                                 ▼
                             modelo/pagos_resultado.php  (único lugar donde un pago cambia de estado)
                               APROBADO  → factura + ingreso contable + correo con PDF
                               RECHAZADO → stock devuelto + pedido Cancelado + correo
```

**Regla de oro:** la página que ve el cliente nunca cambia el estado de un pago. Solo lo cambia
el webhook firmado de la pasarela (o el personal desde el panel).

### Estados
`PENDIENTE → APROBADO` o `PENDIENTE → RECHAZADO`. Son **estados finales**: un pago aprobado o
rechazado no vuelve a pendiente ni cambia de nuevo (el `UPDATE` lleva `WHERE ESTADO_PAGO='PENDIENTE'`).
Si en 5 días sigue pendiente, `cron/cancelar_pagos_vencidos.php` lo cancela y devuelve el stock.

| Wompi | Estado en la BD |
|---|---|
| `APPROVED` | APROBADO |
| `DECLINED`, `VOIDED`, `ERROR` | RECHAZADO |
| `PENDING` | sigue PENDIENTE |

## 2. Instalación

1. Copia `.env.example` como **`.env`** (mismo nivel que `index.php`) y completa los valores.
2. En phpMyAdmin → base `deportivos_micel` → *Importar* → `sql/deportivos_micel.sql` (una sola vez).
   Ya incluye la tabla `pagos_eventos` y los índices únicos de referencia y de comprobante.
3. Apache (XAMPP) debe tener `AllowOverride All` para que `.htaccess` bloquee `.env` y `sql/`.
   Verifica abriendo `http://localhost/DeportivosMicel/.env` → debe dar **403**.

> `.env` no se sube a Git (está en `.gitignore`). Ahí van la clave del correo, las llaves de la
> pasarela y las credenciales de la base de datos. **Regenera la contraseña de aplicación de Gmail**
> si estuvo escrita alguna vez en el código.

## 3. Modo demostración (sin llaves)

Con `APP_ENV=local` y `PASARELA_ACTIVA=simulada` se usa la pasarela simulada: muestra un QR de
demostración y botones "Simular pago exitoso / fallido". Sus avisos llevan **firma HMAC** y pasan por el
mismo manejador que Wompi (firma, idempotencia, monto, estados finales).
Con `APP_ENV=production` la simulada queda **bloqueada**: la fábrica se niega a crearla y su webhook responde 404.

## 4. Wompi en modo pruebas (sandbox)

No necesitas cuenta bancaria ni documentos: eso solo se pide para **producción**.

1. Crea la cuenta en <https://comercios.wompi.co> y confirma el correo.
2. Activa el modo **Pruebas** en el panel.
3. En *Desarrolladores* copia al `.env`:
   `WOMPI_PUBLIC_KEY` (`pub_test_…`), `WOMPI_INTEGRITY_SECRET` (`test_integrity_…`),
   `WOMPI_EVENTS_SECRET` (`test_events_…`). Deja `WOMPI_API=https://sandbox.wompi.co/v1`.
4. Pon `PASARELA_ACTIVA=wompi`.
5. Registra la **URL de eventos** en el mismo panel (ver sección 5): `…/DeportivosMicel/webhooks/wompi.php`.

Datos de prueba de Wompi (sandbox):

| Medio | Dato | Resultado |
|---|---|---|
| Tarjeta | `4242 4242 4242 4242`, CVC `123`, fecha futura | APPROVED |
| Tarjeta | `4111 1111 1111 1111` | DECLINED |
| Nequi | `3991111111` | APPROVED |
| Nequi | `3992222222` | DECLINED |

## 5. ngrok (para que Wompi alcance tu webhook)

Wompi es un servidor en internet: no puede llamar a `localhost`. ngrok abre un túnel HTTPS público
hacia tu XAMPP.

1. Cuenta gratis en <https://ngrok.com>, descarga ngrok para Windows y ejecuta una vez
   `ngrok config add-authtoken TU_TOKEN`.
2. Con XAMPP y Apache encendidos: `ngrok http 80`
   Te muestra una URL como `https://abcd-1234.ngrok-free.app`.
3. Tu sitio queda en `https://abcd-1234.ngrok-free.app/DeportivosMicel`
   (usa la carpeta **sin espacios** en el nombre; `DeportivosMicel - copia` genera URLs con `%20`).
4. En `.env`: `APP_URL=https://abcd-1234.ngrok-free.app/DeportivosMicel`
5. En el panel de Wompi, URL de eventos:
   `https://abcd-1234.ngrok-free.app/DeportivosMicel/webhooks/wompi.php`
6. **Entra a la tienda por la URL de ngrok** durante toda la compra (inicia sesión ahí). Las cookies son por
   dominio: si empiezas en `localhost` y Wompi te devuelve a `ngrok-free.app`, la sesión no existe en ese
   dominio y te pedirá login.
7. Comprueba el túnel (debe responder **401**, prueba de que llega y de que rechaza lo falso):
   ```
   curl -i -X POST https://abcd-1234.ngrok-free.app/DeportivosMicel/webhooks/wompi.php ^
     -H "Content-Type: application/json" ^
     -d "{\"event\":\"transaction.updated\",\"data\":{\"transaction\":{\"status\":\"APPROVED\"}},\"signature\":{\"properties\":[],\"checksum\":\"falso\"},\"timestamp\":1}"
   ```
8. En <http://127.0.0.1:4040> ngrok muestra cada petición que llega (útil para depurar y para el video).

Con la cuenta gratis la URL cambia cada vez que reinicias ngrok: actualiza `APP_URL` y la URL de
eventos en Wompi. Si al abrir la URL en el navegador aparece una pantalla de ngrok con "Visit Site",
es normal y no afecta a los webhooks.

## 6. Pruebas de seguridad (guion del video: aprobada, rechazada y webhook falso)

1. **Compra aprobada:** paga con Nequi `3991111111` → pantalla "Pago exitoso", llega la factura por correo.
2. **Compra rechazada:** paga con Nequi `3992222222` → "Pago no exitoso", el stock vuelve.
3. **Webhook falso → 401:** el `curl` de la sección 5, paso 7. En la tabla `pagos_eventos` no aparece nada
   y el pago sigue pendiente.

Extra para mostrar: enviar dos veces el mismo evento (200 las dos, una sola factura) y consultar
`SELECT * FROM pagos_eventos;` para ver la bitácora y el índice único.

## 7. Cambiar de pasarela

Escribir una clase que implemente `Pasarela` (`nombre`, `iniciarPago`, `procesarWebhook`) en
`modelo/pasarelas/`, sumarla al `switch` de `FabricaPasarelas::crear()`, crear su
`webhooks/<nombre>.php` (3 líneas, copiar `wompi.php`) y poner `PASARELA_ACTIVA=<nombre>`.
Carrito, pedidos, panel y estados no se tocan.

## 8. Antes de producción

- [ ] Cuenta del comercio aprobada en Wompi y cuenta bancaria validada (la del cliente).
- [ ] `.env` del servidor con llaves de producción (`pub_prod_…`, `WOMPI_API=https://production.wompi.co/v1`) y `APP_ENV=production`.
- [ ] Sitio y webhook con **HTTPS y certificado válido**.
- [ ] Prueba real de bajo valor aprobada y reembolsada.
- [ ] Revisar el log de PHP: cada firma inválida queda registrada como `[webhook …] firma invalida`.
- [ ] Publicar política de privacidad, términos y política de devoluciones (Ley 1581 de 2012).
- [ ] Definir la facturación electrónica con el contador (DIAN): el PDF actual no es factura electrónica.
- [ ] MySQL con usuario propio y contraseña (no `root` sin clave): `DB_USER` / `DB_PASS` en `.env`.

## 9. Archivos

| Archivo | Para qué |
|---|---|
| `config/entorno.php` | Lee `.env` → `env('CLAVE', 'defecto')` |
| `modelo/pasarelas/Pasarela.php` | Interfaz que cumple toda pasarela |
| `modelo/pasarelas/FabricaPasarelas.php` | Elige la pasarela (`PASARELA_ACTIVA`) |
| `modelo/pasarelas/WompiPasarela.php` | Widget, firma de integridad, verificación de eventos |
| `modelo/pasarelas/SimuladaPasarela.php` | Demostración, bloqueada fuera de `APP_ENV=local` |
| `modelo/pagos_resultado.php` | Único lugar donde un pago cambia de estado |
| `webhooks/procesar.php` · `wompi.php` · `simulada.php` | Recepción de avisos |
| `cliente/pago_qr.php` | Pantalla de pago (solo lee el estado) |
| `cliente/pago_simulado.php` | "Servidor" de la pasarela simulada (solo local) |
| `controlador/actualizar_pago.php` | Aprobar/cancelar a mano desde el panel (solo personal) |
| `sql/deportivos_micel.sql` | Base completa (incluye `pagos_eventos` e índices únicos) |
| `tests/pagos_test.php` | Prueba de aprobar/rechazar/avisos repetidos contra una BD de prueba |
