# Informe de validación de formularios – Deportivos MICEL

Revisé todos los formularios del proyecto (panel de gestión, tienda del cliente y pantallas de acceso) y corregí
la validación de cada campo, tanto en el **servidor** (decide) como en el **navegador** (avisa mientras se escribe).

## 1. Qué encontré (antes)

| # | Problema | Dónde |
|---|----------|-------|
| 1 | Casi todo el servidor solo comprobaba "no vacío". Las reglas (`min`, `pattern`) estaban solo en el HTML y se saltan con cualquier petición manual. | Todos los controladores |
| 2 | **SKU sin ninguna validación**: aceptaba espacios, tildes, símbolos, minúsculas y cualquier largo. | Productos |
| 3 | **Nombre del producto** aceptaba `12345` o `@@@###`. | Productos |
| 4 | **Stock y precio con `(int)` / `(float)`**: `abc` se guardaba como 0, `12abc` como 12, `3.7` como 3, `-5` como -5, `1e3` como 1000. | Productos, inventario, contabilidad, pedido |
| 5 | **La BD no tiene UNIQUE** en SKU, nombre de categoría/marca ni número de guía. El error "ya existe" que programaron **nunca se disparaba**: se podían duplicar. Tampoco se impedía registrar 2 envíos al mismo pedido. | Productos, categorías, marcas, envíos |
| 6 | **Contraseña con 4 reglas distintas**: registro = ninguna (aceptaba 1 carácter), panel = 6, tienda = 8, restablecer = 8. Alta/edición de usuario en el panel solo validaba en el navegador. Además bcrypt ignora en silencio lo que pase de 72 caracteres. | Registro, usuarios, configuración |
| 7 | **Correo**: el registro solo lo validaba el navegador; login y recuperar contraseña no validaban formato. | Registro, login, recuperar |
| 8 | **Tipo de documento inconsistente**: el registro ofrece CC/CE/TI/**PPT**; el panel CC/TI/CE/**PA**. Un cliente con PPT, al ser editado por el admin, aparecía como "CC" y **se sobrescribía**. El pasaporte (alfanumérico) tampoco cabía en "solo números". | Usuarios |
| 9 | **Ciudad y teléfono** del cliente se guardaban sin validar (`cliente/configuracion.php`), y ese formulario **no tenía token CSRF**. | Cliente |
| 10 | **URLs de perfil** (`avatar_url`, `enlace_publico`) sin validar: se podía guardar `javascript:...`. | Perfil |
| 11 | **Tipo de movimiento contable**: cualquier valor distinto de "SALIDA" se guardaba como INGRESO. **Zona horaria** aceptaba texto libre. | Reportes, configuración |
| 12 | Textos sin límite frente a la BD (`descripcion` de categoría 255, `motivo` 150, `concepto` 150, `pais` 50): fallaban con un "Error al registrar" genérico. | Varios |
| 13 | **Avisos que no se veían**: la página de reseñas del cliente **nunca mostraba ningún mensaje** (ni error ni éxito); la ficha de producto y el catálogo tampoco mostraban "Stock insuficiente"; editar usuario imprimía el error *antes* del `<html>`. | Cliente, usuarios |
| 14 | Filtro de fechas de reportes: fecha imposible o "Desde" > "Hasta" se ignoraba en silencio. Cuadro de guía: formato inválido respondía "no se encontró". | Reportes, rastreo |

## 2. Reglas aplicadas por campo

| Campo | Regla (servidor + navegador) |
|-------|------------------------------|
| **Nombre de persona** | Sin números ni símbolos; letras, espacios, `-` y `'`; nombre y apellido; máx. 100. *El filtro de "nombre inventado" (test, asdf…) sigue solo en el registro público, como estaba diseñado.* |
| **Nombre de producto** | Letras, números y `. , - / ' & + ( ) # º`; mín. 3 letras; **no puede ser solo números/símbolos**; los números solo acompañan (`Balón Nº5` sí, `12345` no); máx. 150. |
| **SKU** (opcional) | `A-Z`, `0-9`, `-` y `_`; sin espacios/tildes/ñ; 3–50; se pasa a **MAYÚSCULAS**; **único** (sin distinguir mayúsculas). Ej.: `CONJ-VEST-XXL-AZUL`. |
| **Categoría** | Solo letras (sin números), espacios y `. , - / &`; única. Descripción máx. 255. |
| **Marca / País** | Marca: letras y números (`3M`) con al menos 1 letra; única. País: sin números (admite `EE.UU`), máx. 50. |
| **Precio / Monto** | Solo dígitos y hasta 2 decimales; > 0; máx. $99.999.999 (monto: $999.999.999). Rechaza `abc`, `$100`, negativos y **separadores de miles** (`150.000`, que antes se leía como 150). |
| **Stock / Cantidad / Calificación** | Enteros estrictos (sin letras, decimales, signos ni `1e3`). Stock 0–1.000.000; entrada 1–100.000; pedido 1–999; calificación 1–5. |
| **Documento** | CC/TI/CE/PPT: solo dígitos, 5–12, no todos iguales. **PA (pasaporte)**: letras y números, mayúsculas, al menos 1 número. |
| **Teléfono** (opcional) | Solo dígitos, 7–15, no todos iguales. |
| **Correo** | Formato válido (admite `ñ`), sin espacios, máx. 100. |
| **Contraseña** | **Misma política en todo el sitio**: 8–72 caracteres, al menos una letra y un número; en cambio de contraseña, distinta de la actual. |
| **Ciudad** | Sin números; letras, espacios y `. , - '`; 2–100. |
| **Dirección** | Letras, números y `. , # - / ° º : ( )`; debe llevar texto; 5–255. |
| **Transportista** | Letras/números; ≥2 letras (o formato `4-72`); máx. 100. |
| **N.º de guía** | `A-Z`, `0-9`, `-`; 4–50; MAYÚSCULAS; **único**; un pedido solo puede tener un envío. |
| **Referencia de pago** | Opcional; 4–50; letras, números, `. - _`, sin espacios. |
| **Textos libres** | Descripción (≤1000), motivo (≤150), concepto (3–150), notas (≤500), comentario de reseña (**obligatorio**, 5–1000): con texto real, no solo símbolos ni números. |
| **URL** (foto/enlace) | `http://` o `https://` con dominio válido (rechaza `javascript:`, `data:`, espacios). |
| **Fechas** | Fecha real (rechaza 30-feb, mes 13); "Desde" ≤ "Hasta"; fecha estimada de envío: hoy a +1 año. |
| **Tipo de movimiento / idioma / tema / zona horaria / IDs de listas** | Solo valores de la lista; los IDs deben existir. |

## 3. Cobertura por formulario

**Panel:** Alta y edición de producto · Entrada de inventario · Categorías (alta/edición) · Marcas (alta/edición) · Alta y edición de usuario · Perfil · Cambiar contraseña · Preferencias · Movimiento contable · Filtro y exportación de reportes (CSV/Excel/PDF) · Reseñas · Pedido (agregar y confirmar) · Registrar envío · Búsqueda por guía.
**Tienda (cliente):** Configuración (contacto y contraseña) · Agregar al pedido · Confirmar pedido · Reseña · Búsqueda por guía.
**Acceso:** Login · Registro · Recuperar contraseña · Restablecer contraseña.

Los mensajes son específicos ("El SKU solo puede tener letras…", "El stock debe ser un número entero…") y aparecen **bajo el campo** al escribir y como **aviso amarillo** tras enviar. En alta/edición los errores ya no pierden el contexto: se vuelve al mismo formulario.

## 4. Decisiones que puede cambiar

Todas están en un solo lugar (`modelo/validaciones.php`, constantes al inicio; y `js/validacion.js` para el aviso en vivo):

- Documento 5–12 dígitos; teléfono 7–15; contraseña 8–72 con letra+número.
- **Nombre de producto**: permití números como acompañante porque su catálogo tiene `Balón de Fútbol Nº5`. Si prefiere **cero números** en el nombre del producto, es un cambio de una línea.
- **Tipos de documento**: agregué PPT a la lista del panel (corrige el bug de sobrescritura). El registro público sigue sin ofrecer PA; si quiere que los extranjeros con pasaporte se registren solos, hay que agregarlo allí.
- Precios: mínimo $1, máximo $99.999.999.

## 5. Cómo se probó

- `php tests/validaciones_test.php` → **214** casos de reglas (incluye los nombres/datos reales de su BD).
- `node tests/validacion_js_test.js` → **116** casos; el JS decide igual que el PHP.
- Pruebas de extremo a extremo con una BD real importada de `sql/deportivos_micel.sql`: **198** comprobaciones con envíos reales de formularios (con sesión, token CSRF y verificación del efecto en la BD), más un barrido de **26 páginas** sin errores PHP.
- 45 pruebas del JS en un DOM real sobre las páginas generadas por el servidor.
- Los **365 valores ya existentes** en su BD pasan las reglas nuevas, salvo 1 documento de 16 dígitos (usuario #10, parece dato de prueba); ese usuario no podrá guardarse hasta corregirlo.

Limitaciones: no pude probar en un navegador real (Chrome/Safari) ni con el envío de correo real de "recuperar contraseña", ni subidas de imagen (esa validación ya era correcta y no la toqué).

## 6. Recomendación pendiente (no la apliqué: toca la BD)

Mientras no existan índices UNIQUE, la unicidad depende del código. Para blindarla, tras revisar que no haya duplicados:

```sql
ALTER TABLE productos ADD UNIQUE KEY uq_sku (SKU_CODIGO);
ALTER TABLE categoria ADD UNIQUE KEY uq_cat_nombre (NOMBRE);
ALTER TABLE marcas    ADD UNIQUE KEY uq_marca_nombre (NOMBRE);
ALTER TABLE envios    ADD UNIQUE KEY uq_guia (NUMERO_GUIA), ADD UNIQUE KEY uq_envio_pedido (ID_PEDIDO);
```

## 7. Archivos

**Nuevos:** `modelo/validaciones.php` (reglas del servidor) · `js/validacion.js` (aviso en vivo) · `tests/` (pruebas).
**Modificados (55):** 17 controladores, 17 vistas (13 del panel y 4 de acceso), 11 páginas de entrada en la raíz (incluye los 3 exportadores de reportes), 8 archivos de la tienda (`cliente/`), `modelo/validacion_nombre.php` (parámetro `$estricto`) y `css/auth-modern.css`.
Además, `cliente/configuracion.php` ahora exige token CSRF.

---

## 8. Segunda ronda (octubre 2026): bloqueo de caracteres, avisos y cantidad del pedido

### 8.1 Error "no se puede escoger mayor a 0" en Personalización y Pedidos (corregido)

**Causa:** el primer producto de la lista (Balón de Baloncesto Nº7) tiene stock 0. Al abrir la página, el campo
*Cantidad* quedaba con `max = 0` y la validación calculaba "La cantidad no puede ser mayor a 0". Al elegir otro
producto con stock, el máximo cambiaba pero **ese aviso viejo se quedaba pegado** y bloqueaba "Agregar al carrito".
Los botones − y + tampoco volvían a validar ni respetaban el stock.

**Arreglo:**
- La cantidad máxima es el stock de la talla/color elegida (menos lo que ya está en el carrito, tope 999); si está agotada, el botón se desactiva y el campo no queda en 0.
- Los botones − / + se quedan entre 1 y el máximo y avisan "Puedes agregar como máximo N…".
- Bajo la cantidad se muestra "Disponibles: N unidades" (o cuántas ya tienes en el carrito).
- La validación se recalcula siempre justo antes de enviar y cada vez que cambia el mínimo/máximo, así ningún aviso queda desactualizado (aplica a todos los formularios, p. ej. los modales de edición).
- Servidor (`controlador/crear_pedido.php`): el stock se compara contra lo que ya hay en el carrito + lo nuevo (antes se podía agregar 3 + 3 de un producto con 4 y fallaba al pagar).
- Panel (`vista/pedidos.php`): la cantidad también se limita al stock del producto elegido.

### 8.2 Caracteres bloqueados al escribir o pegar

Ya no solo se avisa: el campo **no deja escribir** lo que no corresponde, y muestra por qué durante 2,5 s.

| Campo | Lo que se bloquea |
|---|---|
| Nombre / apellido | Números y símbolos (solo letras, espacios, `-` y `'`) |
| Ciudad, país, categoría | Números y símbolos (permite `. , - '`; categoría además `/ &`) |
| Marca | Símbolos (permite números, `. , - & °`) |
| Nombre de producto | Símbolos fuera de `. , - / ' & + ( ) # º %` |
| Documento / teléfono | Todo lo que no sea número (pasaporte: letras y números) |
| SKU / N.º de guía | Espacios, tildes, ñ y símbolos (pasa a MAYÚSCULAS) |
| Correo | Espacios y `, ; : < > ( ) [ ] "` |
| Transportista / dirección | Símbolos fuera de los permitidos |
| Referencia de pago | Espacios y símbolos |
| Enlaces (URL) | Espacios |
| Textos libres (descripción, notas, comentario, motivo, concepto) | `<` y `>` (también lo rechaza el servidor) |
| Cantidad, stock, precio, monto | Letras, `e`, `+`, `-` (y decimales en cantidades/stock) |

### 8.3 Avisos emergentes

- Se eliminaron las burbujas nativas del navegador (salían en el idioma del navegador: "Completa este campo", "El valor debe ser inferior o igual a 0"). Ahora cada campo con error muestra **su mensaje en español debajo**, en rojo, y el cursor va al primer campo con error.
- Aplica también a listas desplegables y fechas: "Selecciona el método de pago.", "La fecha estimada de entrega no puede ser anterior al 22/10/2026.", etc.
- En las pantallas de acceso los avisos ya no se montan encima del campo siguiente (van debajo de la caja o de la fila).
- Se quitaron los `title` de documento/teléfono del registro (mostraban "Solo números…" incluso para pasaporte).

**Pruebas:** `node tests/validacion_js_test.js` → 138 casos · `php tests/validaciones_test.php` → 215 casos · 309 comprobaciones en Chromium sobre 19 páginas (bloqueo de caracteres en cada campo + envío vacío de cada formulario, sin burbujas nativas ni errores JS).
