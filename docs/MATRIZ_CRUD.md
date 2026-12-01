# Matriz CRUD – Deportivos MICEL

Los seis módulos principales hacen su CRUD con **30 procedimientos almacenados** (`sql/2026-12-procedimientos.sql`).
PHP los llama con `CALL` mediante una consulta preparada, usando `db_llamar()`, `db_llamar_id()` y
`db_llamar_afectadas()` (`modelo/procedimientos.php`). Los de crear devuelven el `ID` nuevo; los de actualizar o
eliminar devuelven `AFECTADAS`.

| Módulo | Crear (C) | Leer (R) | Actualizar (U) | Eliminar (D) |
| --- | --- | --- | --- | --- |
| Usuarios | `sp_usuario_insertar` | `sp_usuarios_contar`, `sp_usuarios_listar` | `sp_usuario_actualizar` | `sp_usuario_cambiar_estado` (baja lógica) |
| Productos | `sp_producto_insertar` | `sp_productos_contar`, `sp_productos_listar` | `sp_producto_actualizar`, `sp_producto_cambiar_foto`, `sp_producto_variante_actualizar` | `sp_producto_dar_baja`, `sp_producto_variante_desactivar` (baja lógica) |
| Categorías | `sp_categoria_insertar` | `sp_categorias_listar` | `sp_categoria_actualizar` | `sp_categoria_cambiar_estado` (baja lógica) |
| Marcas | `sp_marca_insertar` | `sp_marcas_listar` | `sp_marca_actualizar` | `sp_marca_eliminar` (borrado físico; la llave foránea lo impide si hay productos) |
| Pedidos y envíos | `sp_pedido_insertar`, `sp_pedido_agregar_item`, `sp_pago_insertar`, `sp_envio_insertar` | `sp_pedidos_listar` | `sp_envio_avanzar` | No se borran: se cancelan con la etapa "Cancelado" |
| PQRS | `sp_pqrs_insertar` | `sp_pqrs_listar` | `sp_pqrs_responder` | No se borran (Ley 1480 de 2011) |

## Quién llama a cada procedimiento

| Procedimiento | Archivo PHP |
| --- | --- |
| `sp_usuario_insertar` | `register.php`, `controlador/registrar_usuario.php` |
| `sp_usuarios_contar`, `sp_usuarios_listar` | `usuarios.php` |
| `sp_usuario_actualizar` | `controlador/actualizar_usuario.php` |
| `sp_usuario_cambiar_estado` | `controlador/eliminar_usuario.php` |
| `sp_producto_insertar` | `controlador/registrar_producto.php`, `controlador/actualizar_producto.php` |
| `sp_productos_contar`, `sp_productos_listar` | `productos.php` |
| `sp_producto_actualizar`, `sp_producto_cambiar_foto`, `sp_producto_variante_actualizar`, `sp_producto_variante_desactivar` | `controlador/actualizar_producto.php` |
| `sp_producto_dar_baja` | `controlador/eliminar_producto.php` |
| `sp_categoria_insertar` / `_actualizar` / `_cambiar_estado` | `controlador/registrar_categoria.php` / `actualizar_categoria.php` / `eliminar_categoria.php` |
| `sp_categorias_listar`, `sp_marcas_listar` | `categorias_marcas.php` |
| `sp_marca_insertar` / `_actualizar` / `_eliminar` | `controlador/registrar_marca.php` / `actualizar_marca.php` / `eliminar_marca.php` |
| `sp_pedido_insertar`, `sp_pedido_agregar_item`, `sp_pago_insertar`, `sp_envio_insertar` | `controlador/crear_pedido.php` (y `registrar_envio.php` para `sp_envio_insertar`) |
| `sp_pedidos_listar` | `pedidos.php` |
| `sp_envio_avanzar` | `controlador/avanzar_envio.php` |
| `sp_pqrs_insertar`, `sp_pqrs_responder` | `modelo/pqrs.php` |
| `sp_pqrs_listar` | `pqrs.php` |

## Instalar y probar

- Base existente: phpMyAdmin → `deportivos_micel` → *Importar* → `sql/2026-12-procedimientos.sql`. Se puede reimportar.
- `sql/deportivos_micel.sql` y `sql/produccion_limpia.sql` ya los traen al final.
- Si faltan, el panel del administrador avisa cuántos hay de 30.
- **Modo compatibilidad:** si la base no tiene los procedimientos (TiDB Cloud no los admite), `db_llamar()` lo detecta y ejecuta el mismo SQL desde PHP (`modelo/procedimientos_php.php`). `DB_PROCEDIMIENTOS=si|no` en `.env` fuerza un modo; vacío = automático.
- La prueba corre los dos modos: `php tests/procedimientos_test.php` (41 pruebas en cada uno).
