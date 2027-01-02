# Changelog

Todos los cambios notables de este proyecto se documentan en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/),
y este proyecto usa [Versionado Semántico](https://semver.org/lang/es/) (sin prefijo `v`, ej. `1.0.0`).

## [Unreleased]

## [1.12.0] - 2027-01-02

### Cambiado

- El panel de Recepción cuenta como salidas pendientes también las atrasadas.
- Los ingresos de recepción del dashboard son lo cobrado cada día, no lo cargado a las estancias creadas ese día.
- TCPDF 6.10.1. El teléfono de los recibos se configura con `EMPRESA_TELEFONO`.

### Corregido

- Editar fechas o cambiar de habitación podía pisar una reserva confirmada en ese mismo momento.
- Desde las 20:00, limpieza proponía la fecha del día siguiente.
- Un cambio de cargo no regía hasta volver a iniciar sesión.
- Dos cambios simultáneos podían sacar del estado «retirado» a un equipaje.
- El recibo de equipaje imprimía un teléfono ficticio.

### Eliminado

- `Usuario::login()`, sin llamadores.

## [1.11.1] - 2026-12-27

### Security

- El login rehashea la contraseña solo si el hash guardado sigue siendo el que se verificó: un cambio de contraseña simultáneo ya no puede revertirse.
- Rechazar el acceso a una cuenta con un hash antiguo tarda lo mismo que rechazar un usuario inexistente; los datos de demostración usan coste 12.

## [1.11.0] - 2026-12-27

### Changed

- **Requiere PHP 8.4 o superior** (antes 8.2), con las extensiones `pdo_mysql`, `gd`, `mbstring` y `fileinfo`. CI corre en 8.4 y falla ante deprecaciones o warnings de PHP.

### Security

- Las contraseñas usan bcrypt con coste 12 y los hashes anteriores se actualizan al iniciar sesión; el hash de relleno para usuarios inexistentes tiene el mismo coste, para que el tiempo de respuesta no delate qué cuentas existen.

### Fixed

- Un fallo de conexión o de lectura de `.env` sale con código de error, así que los tests ya no lo dan por bueno.
- El detalle de una venta anulada sin fecha de actualización ya no muestra «31/12/1969».

## [1.10.0] - 2026-12-17

### Added

- La pestaña del navegador muestra el título de cada vista («Usuarios | HotelFlow»); cada vista declara `$page_title` antes de incluir `layouts/header.php`.
- Matriz lineal de estados de limpieza (`pendiente→enprogreso→completada→verificada`): el Administrador hace los tres pasos, la Recepcionista verifica y Limpieza avanza solo sus asignaciones; los botones de la lista y de los dashboards ofrecen solo lo que el cargo puede hacer.
- El botón «Iniciar Sesión» pasa a estado de carga al enviar (deshabilitado, con spinner) y se restaura al volver con «Atrás».

### Changed

- Cambiar el estado de una limpieza y liberar la habitación ocurre en una sola transacción, y la habitación se libera solo al pasar a `completada` (verificar ya no la libera).
- Crear y editar asignaciones de limpieza es de Administrador y Recepcionista: el alta nace `pendiente`, el responsable debe ser un usuario de Limpieza activo y una asignación verificada ya no se edita.
- Los `.info-box` llevan el color solo en el icono (azul `#0056b3`, contraste 4,5:1) y la caja es blanca; el dashboard de administración muestra la ocupación solo como texto, sin barra.
- Los KPI (`.info-box`) miden 96 px en todos los listados y dashboards: antes variaban entre 80, 92 y 106 px según el módulo y las líneas de texto.
- Login rediseñado: fondo blanco, tarjeta con logo, campos de 46 px con foco y error visibles, botón principal con contraste suficiente y animaciones reducidas con `prefers-reduced-motion`.
- Un login exitoso reinicia el conteo de fallos del identificador (el conteo por IP no se reinicia).
- Una sola comprobación de propiedad de registros de ventas y compras (`AuthorizationService::puedeVerRegistroPropio()`); `tests/GuardasModuloTest.php` revisa también las vistas.
- Restricciones `CHECK` de red de seguridad en el esquema. En bases ya desplegadas, cada `SELECT` debe devolver 0 antes de ejecutar los `ALTER`:

```sql
SELECT COUNT(*) FROM productos WHERE stock < 0;
SELECT COUNT(*) FROM pagos WHERE montototal <= 0;
SELECT COUNT(*) FROM detalleventa WHERE cantidad <= 0;
SELECT COUNT(*) FROM detallecompra WHERE cantidad <= 0;
SELECT COUNT(*) FROM recepcion WHERE fechasalida_prevista IS NOT NULL AND fechasalida_prevista <= fechaentrada;
ALTER TABLE `productos` ADD CONSTRAINT `chk_productos_stock` CHECK (`stock` >= 0);
ALTER TABLE `pagos` ADD CONSTRAINT `chk_pagos_monto` CHECK (`montototal` > 0);
ALTER TABLE `detalleventa` ADD CONSTRAINT `chk_detalleventa_cantidad` CHECK (`cantidad` > 0);
ALTER TABLE `detallecompra` ADD CONSTRAINT `chk_detallecompra_cantidad` CHECK (`cantidad` > 0);
ALTER TABLE `recepcion` ADD CONSTRAINT `chk_recepcion_salida` CHECK (`fechasalida_prevista` IS NULL OR `fechasalida_prevista` > `fechaentrada`);
```

### Removed

- Código sin uso de limpieza (`eliminarAjax()`, `AsignacionLimpieza::eliminar()` y filtros sin botones) y `Producto::actualizarStock()`/`verificarStock()`.

### Fixed

- Editar una estancia ya no se cuela si un check-out o una cancelación la cerró un instante antes.
- Un reverso del folio exige una línea original de la misma estancia, sin reversar y por su monto íntegro.
- Cambiar el estado de un baño, un piso, un precio de equipaje o una limpieza funciona también desde la página 2 de la tabla.
- Precios de equipaje y baños del dashboard de recepción muestran importes en bolivianos («Bs. 15.00»), no «$» ni «Estándar».
- «Por limpiar» se pinta gris y «ocupada» amarillo en el mapa y los filtros de los dashboards, igual que en Habitaciones.
- Editar una asignación de limpieza se rechazaba siempre, y un usuario de Limpieza podía verificar o reasignar asignaciones ajenas; el formulario enviaba la petición con campos faltantes.
- Login: el anillo de foco quedaba cortado por el icono y un doble clic podía enviar el formulario dos veces.

## [1.9.3] - 2026-12-10

### Added

- La base rechaza una segunda estancia `en_curso` en la misma habitación (`recepcion.habitacion_en_curso` con `UNIQUE`; nunca va en un `INSERT`/`UPDATE`).
- Verificación de consistencia de equipaje, baño y ventas (`Pago::verificarConsistenciaEquipaje()`, `verificarConsistenciaBano()`, `Venta::verificarConsistencia()`); el CI carga `seed.sql` y exige cero divergencias en los cuatro libros mayores.
- Tests de limpieza y de consistencia; `php tests/preparar-bd.php --seed`.
- Flujo único de activar/desactivar clientes, tarifas y tipos de habitación (`public/js/core/estado-activo.js`).
- Página 404 con la marca, con código HTTP 404 real.
- Identidad visual nueva «H en ola» (`public/img/brand/`): login, barra lateral, pie, recibos PDF, favicon, íconos de app y `site.webmanifest`.
- Cabeceras `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` y `Referrer-Policy: same-origin`.

### Changed

- Login rediseñado con el logo apilado; la barra lateral y los recibos PDF usan la marca nueva; capturas del README regeneradas.
- Activar o desactivar clientes, tarifas y tipos de habitación va por `POST` con `csrf_token` y rechaza `GET`; el nuevo estado se recalcula desde la BD.
- Las funciones `verificarConsistencia*()` devuelven `null` ante un error de consulta (antes `[]`, que se leía como «0 divergencias»).
- El selector de estado del modal de categorías usa Select2.
- En bases ya desplegadas, ejecutar en este orden (el primer `SELECT` debe devolver 0 filas; el segundo y el tercero listan habitaciones ocupadas marcadas `disponible` y equipajes sin folio, que conviene corregir a mano):

```sql
DROP TRIGGER IF EXISTS `tr_verificar_limpieza_completada`;
SELECT idhabitacion, COUNT(*) FROM recepcion WHERE estado = 'en_curso' GROUP BY idhabitacion HAVING COUNT(*) > 1;
ALTER TABLE `recepcion` ADD COLUMN `habitacion_en_curso` int(11) AS (if(`estado` = 'en_curso',`idhabitacion`,NULL)) PERSISTENT AFTER `observaciones`, ADD UNIQUE KEY `uq_recepcion_habitacion_en_curso` (`habitacion_en_curso`);
SELECT r.idrecepcion, r.idhabitacion, h.estado FROM recepcion r JOIN habitaciones h ON h.id_habitacion = r.idhabitacion WHERE r.estado = 'en_curso' AND h.estado <> 'ocupada';
SELECT a.idalmacen, a.monto, a.estado FROM almacenamiento_equipaje a LEFT JOIN pagos p ON p.idequipaje = a.idalmacen WHERE p.id_pago IS NULL;
```

### Removed

- Trigger `tr_verificar_limpieza_completada`, el logo y la imagen antiguos y los `show-*.js` cuyo único contenido era el cambio de estado por `GET`.

### Fixed

- Verificar una limpieza ya no libera una habitación ocupada o en mantenimiento (podía venderse dos veces); la liberación queda solo en `AsignacionLimpieza::liberarHabitacionSiLimpia()`.
- XSS almacenado en los dashboards: el nombre del tipo de habitación y del baño se imprimía sin escapar.
- El mapa de habitaciones del administrador construía el identificador de su modal con un atributo inexistente.
- En tarifas y tipos de habitación el botón de estado solo respondía en la primera página del listado.

### Security

- `libs/` deja de servirse por HTTP (los ejemplos de TCPDF eran públicos).
- Desaparece el último cambio de estado por `GET` con `csrf_token` en la URL.

## [1.9.2] - 2026-12-05

### Added

- Test estático `GuardasModuloTest.php`: cada endpoint debe tener autenticación y guarda de módulo, salvo excepciones explícitas.

### Changed

- Las vistas de usuarios usan `EstadoActivo::ui()` y el estado inactivo se muestra en gris; la descripción de cada cargo sale de `UsuarioController::descripcionCargo()`.

### Fixed

- `Venta::crear()` y `Venta::anular()` bloquean los productos por `idproducto` ascendente, evitando deadlocks con ventas y compras concurrentes; pruebas de ventas ampliadas.

## [1.9.1] - 2026-12-03

### Added

- Tests de caracterización de servicio de baño, ventas y folio de equipaje.
- Helpers de estado `AsignacionLimpiezaController::estadoAsignacion()`, `BanoController::estadoBano()` y `EstadoActivo::ui()`.

### Changed

- Dashboards, limpieza, baños y catálogos usan esos helpers: una habitación ocupada se pinta amarilla en el dashboard del recepcionista, «en progreso» es azul y un registro inactivo es gris.
- `phpstan.neon` escanea TCPDF y el baseline baja de 182 a 173 entradas.

### Removed

- `HabitacionController::badgeEstadoLimpieza()`.

### Fixed

- `VentaController::obtenerIconoMetodoPago()` ya no aplica `?? ''` a un parámetro nunca nulo.

## [1.9.0] - 2026-11-15

### Added

- Análisis estático con PHPStan nivel 1 y baseline, y CI de GitHub Actions (PHPStan y tests contra MariaDB 10.11) con Dependabot semanal.
- Tests de caracterización (folio, check-out, transiciones, cambio de habitación, compras) contra la BD real `db_hotel_flow_test`.
- Enum `EstadoRecepcion`: única fuente de las transiciones de una recepción.
- Guardas `requireModuloAjax()` y `requireModuloVista()` en `session.php`.
- Seeder ampliado a ~30 días de operación de un hotel de 12 habitaciones, con folios coherentes con el cache de `recepcion`.

### Changed

- 85 guardas de permisos repetidas pasan a los helpers; los endpoints JSON envían siempre `Content-Type: application/json`.
- Las consultas por día comparan la columna contra un rango en vez de `DATE()`, y usan sus índices (con 100.000 estancias, ~143 filas revisadas en vez de ~50.000).
- Las estadísticas de limpieza y baño pasan de 6 y 5 consultas a 1 y 2.
- `.htaccess` bloquea además `tests/`, `vendor/`, `.github/` y `*.neon`.
- Las bases ya desplegadas no se actualizan con el dump; aplicar a mano:

```sql
ALTER TABLE asignaciones_limpieza ADD KEY idx_asignaciones_fecha_estado (fecha, estado);
ALTER TABLE venta ADD KEY idx_venta_fecha_estado (fechaventa, estado);
ALTER TABLE almacenamiento_equipaje ADD KEY idx_equipaje_fechaentrada (fechaentrada);
ALTER TABLE pagos ADD KEY idx_pagos_fecha (fechacreacion);
```

### Removed

- `Dashboard::getDatosGraficosIngresos()`, `requireRole()` y `controllers/recepcion/cambiar_estado.php`.

### Fixed

- El check-in y la cancelación desde el detalle de una recepción viajaban por GET con el `csrf_token` en la URL; ahora son POST con confirmación.
- El enlace «Dashboard» de las migas de pan de recepción daba 404.
- `.gitignore` ignoraba `vendror/` (typo) en lugar de `vendor/`, y `verificar()` de los tests tipaba `?float` y rompía las comparaciones de cadenas.

## [1.8.3] - 2026-11-11

### Added

- Compras: indicadores en el listado (pendientes por recibir, invertido y compras del mes, producto más repuesto), selector de productos en modal con búsqueda y aviso de «Bajo mínimo», y precarga de producto desde el dashboard (`?producto=ID`).
- Un administrador puede cancelar una compra ya completada (el stock se resta si alcanza).
- Helper único de estado de compra (`CompraController::estadoCompra()`) y matriz `Compra::TRANSICIONES`.

### Changed

- Formulario de nueva compra y detalle divididos en partials y módulos JS, con importes en centavos y líneas apiladas en móvil.
- El servidor calcula el total desde las líneas y el catálogo del formulario ya no expone precio de venta.
- `completar()` y `cancelar()` bloquean la compra y luego los productos en orden ascendente.
- Los controles de DataTables vuelven a la altura estándar y los enlaces de migas de pan tienen área táctil de 44 px en todos los módulos.

### Removed

- `show-compras.js`, `create-compras.css` y métodos de filtro sin uso.

### Fixed

- El cambio de estado de una compra viajaba por GET con `csrf_token` en la URL; ahora es POST.
- Cancelar una compra pendiente decía que se revertía stock que nunca se había sumado.
- Los botones de completar y cancelar quedaban ocultos tras el `+` del DataTable a 390 px.
- Una compra se rechazaba con el total del cliente vacío; un producto inactivo, inexistente o repetido ya no se acepta y un doble envío ya no la registra dos veces.
- Botones de solo icono sin nombre accesible, badges bajo 4.5:1 y estilos que redefinían `.is-invalid` de Bootstrap.

## [1.8.2] - 2026-11-02

### Changed

- Productos: contraste AA con tokens, áreas táctiles de 44 px, imágenes con `decoding="async"` y `alt` descriptivo, y previsualización con `URL.createObjectURL`.
- Restaurar la pestaña activa del detalle valida su id contra las pestañas reales.

### Fixed

- Contraste insuficiente en badges, botones, alerts, `info-box` y barras de progreso, y botones de solo icono sin nombre accesible.
- «Stock bajo» era solo un icono con `title`, y los mensajes de validación de precio y stock no se anunciaban a lectores de pantalla.
- Los errores de validación mostraban el botón de confirmación en azul en lugar de rojo, y `aria-valuenow` podía salir del rango 0–100.

## [1.8.1] - 2026-10-26

### Added

- La tarjeta «Forma de Pago» cambia de color según el cobro: verde si está completo, rojo si falta algo y azul sin total.
- `VentaController::estadoVenta()` y `datosParaCrear()`.

### Changed

- Nueva venta y detalle de venta divididos en partials; `create-venta.js` pasa de 870 a 83 líneas sobre cuatro módulos, con importes en centavos, eventos delegados y bloqueo del doble envío.
- Contraste, áreas táctiles de 44 px y colores por tokens en el módulo; breadcrumb, controles de DataTables y `.btn-primary` cumplen AA en todo el sistema.

### Fixed

- Con QR u Otros como método único, «Pago recibido» seguía visible (Select2 dispara `change` por jQuery).
- El HTML de nueva venta exponía precios de compra y datos de contacto de clientes.

## [1.8.0] - 2026-10-20

### Added

- Servicio de baño cobrado en el libro `pagos` (`pagos.idservicio_bano`), con cargo opcional al folio de una estancia `en_curso`; el Dashboard cuenta solo el baño al contado para no duplicar lo de Recepción.
- Cancelación con reverso y motivo obligatorio (cancelar uno finalizado es solo del Administrador).
- Ocupación del baño (`bano_en_uso` con `UNIQUE`): acción Finalizar, rack de baños y estado derivado `excedido`.
- Variables `BANO_PRODUCTO_CONSUMIBLE` y `BANO_MINUTOS_ALERTA` (`0` desactiva la alerta).

### Changed

- El servicio se registra en una transacción con bloqueos, el cambio de estado pasa de GET a POST con CSRF y `update.php` solo edita `observaciones`.
- Estado por helper único, partials y KPI en `info-box`, con mejoras de contraste, áreas táctiles y foco.
- Migración en bases ya desplegadas, en orden. Antes, las tres comprobaciones deben dar 0 filas; debe existir un producto con el nombre de `BANO_PRODUCTO_CONSUMIBLE` (por defecto `Rollo de papel`) y los servicios existentes quedan como `contado`:

```sql
SELECT COUNT(*) FROM pagos WHERE idequipaje IS NOT NULL AND idrecepcion IS NOT NULL;
SELECT COUNT(*) FROM servicio_bano WHERE pagorecibido < total OR total < 0;
SELECT id_pago_reversado FROM pagos WHERE id_pago_reversado IS NOT NULL GROUP BY id_pago_reversado HAVING COUNT(*) > 1;
ALTER TABLE servicio_bano ADD COLUMN idrecepcion int(11) DEFAULT NULL AFTER idcliente, ADD COLUMN modalidad_cobro enum('contado','folio') NOT NULL DEFAULT 'contado' AFTER tipo_cliente, ADD COLUMN fecha_fin datetime DEFAULT NULL AFTER fecha, ADD COLUMN observaciones varchar(255) DEFAULT NULL AFTER estado, ADD COLUMN motivo_cancelacion varchar(255) DEFAULT NULL AFTER observaciones, ADD COLUMN idusuario_cancelacion int(11) DEFAULT NULL AFTER motivo_cancelacion, ADD COLUMN fecha_cancelacion datetime DEFAULT NULL AFTER idusuario_cancelacion, ADD COLUMN stock_repuesto tinyint(1) NOT NULL DEFAULT 0 AFTER fecha_cancelacion, MODIFY metodopago enum('Efectivo','QR','OTROS') DEFAULT NULL;
ALTER TABLE pagos ADD COLUMN idservicio_bano int(11) DEFAULT NULL AFTER idequipaje;
UPDATE servicio_bano SET estado = 'finalizado', fecha_fin = fecha WHERE estado = 'iniciado';
UPDATE servicio_bano SET fecha_fin = fecha WHERE estado = 'finalizado' AND fecha_fin IS NULL;
UPDATE servicio_bano SET fecha_cancelacion = COALESCE(fechaactualizacion, fecha), motivo_cancelacion = 'Cancelado antes de 1.8.0' WHERE estado = 'cancelado' AND fecha_cancelacion IS NULL;
INSERT INTO pagos (idservicio_bano, tipo, concepto, montototal, metodopago, idusuario, fechacreacion) SELECT idservicio, 'cargo', CONCAT('Servicio de baño #', idservicio, ' (migración)'), total, 'OTROS', idusuario, fecha FROM servicio_bano WHERE estado <> 'cancelado' AND total > 0;
INSERT INTO pagos (idservicio_bano, tipo, concepto, montototal, metodopago, idusuario, fechacreacion) SELECT idservicio, 'pago', CONCAT('Pago servicio de baño #', idservicio, ' (migración)'), total, metodopago, idusuario, fecha FROM servicio_bano WHERE estado <> 'cancelado' AND total > 0;
ALTER TABLE servicio_bano ADD COLUMN bano_en_uso int(11) AS (IF(estado = 'iniciado', idbano, NULL)) PERSISTENT, ADD KEY idrecepcion (idrecepcion), ADD KEY idusuario_cancelacion (idusuario_cancelacion), ADD KEY idx_sb_fecha_estado (fecha, estado), ADD UNIQUE KEY uq_sb_bano_en_uso (bano_en_uso), ADD CONSTRAINT servicio_bano_ibfk_4 FOREIGN KEY (idusuario_cancelacion) REFERENCES usuarios (idusuario), ADD CONSTRAINT servicio_bano_ibfk_5 FOREIGN KEY (idrecepcion) REFERENCES recepcion (idrecepcion), ADD CONSTRAINT chk_sb_montos CHECK (total >= 0 AND pagorecibido >= 0 AND cambio >= 0), ADD CONSTRAINT chk_sb_contado CHECK (modalidad_cobro <> 'contado' OR (metodopago IS NOT NULL AND pagorecibido >= total)), ADD CONSTRAINT chk_sb_folio CHECK (modalidad_cobro <> 'folio' OR (idrecepcion IS NOT NULL AND metodopago IS NULL AND pagorecibido = 0 AND cambio = 0)), ADD CONSTRAINT chk_sb_fin CHECK (estado <> 'finalizado' OR fecha_fin IS NOT NULL), ADD CONSTRAINT chk_sb_cancel CHECK (estado <> 'cancelado' OR fecha_cancelacion IS NOT NULL);
ALTER TABLE pagos ADD KEY idservicio_bano (idservicio_bano), ADD CONSTRAINT pagos_ibfk_5 FOREIGN KEY (idservicio_bano) REFERENCES servicio_bano (idservicio), ADD CONSTRAINT chk_pagos_origen CHECK (idequipaje IS NULL OR (idrecepcion IS NULL AND idservicio_bano IS NULL)), DROP KEY id_pago_reversado, ADD UNIQUE KEY uq_pagos_reversado (id_pago_reversado);
```

### Fixed

- Los ingresos del baño salían en 0 en el Dashboard y el kardex (solo contaban `finalizado`).
- La fecha y el total del cobro los definía el cliente.
- Dos servicios simultáneos sobre el mismo baño eran posibles y cancelar no revertía el cobro.
- Un usuario sin permiso sobre el módulo (Limpieza) entraba en un bucle de redirecciones.

## [1.7.2] - 2026-10-12

### Changed

- Equipaje: el cambio de estado va por POST con CSRF en un solo flujo de JS, y el listado muestra «Ver» y un dropdown con Editar, Imprimir recibo y los cambios de estado.
- Habitaciones: los cambios de estado pasan a un dropdown.
- El historial del detalle de equipaje se arma en el controlador (`armarTimeline()`) y los avisos de estado final salen de `estadoEquipaje()['alerta']`.
- CSS de equipaje depurado y accesibilidad del módulo (nombres accesibles, iconos decorativos ocultos a lectores de pantalla).

### Fixed

- La persistencia de pestaña del detalle de equipaje no funcionaba (Bootstrap 4 dispara el evento por jQuery).
- Un listener global de `.btn-secondary` borraba las fechas del filtro al pulsar cualquier botón secundario.
- Las acciones de equipaje quedaban ocultas en móvil por la tabla responsive.
- La timeline omitía el cambio de estado de un equipaje perdido o dañado y duplicaba los cambios a estado final; sus etiquetas tenían contraste insuficiente.

## [1.7.1] - 2026-10-10

### Changed

- El stock de una compra entra al completarla, no al crearla: una compra `pendiente` ya no suma stock y `cancelar()` solo lo revierte si estaba `completada`. Si hay compras `pendiente` anteriores a este cambio, su stock ya se sumó: restar esas cantidades a `productos.stock` para no duplicarlo al completarlas.
- La gestión de usuarios queda solo para el Administrador; el permiso `usuarios` ya no basta, porque permitía cambiar claves y permisos de otros.
- El historial de recepciones gana el menú Reportes, y los reportes de DataTables de 15 módulos pasan a un helper común (`public/js/core/datatable-utils.js`).
- `Recepcion::actualizar()` solo acepta cliente, tarifa, fechas y observaciones; el dinero y el estado van por el folio, `cambiarEstado()`, `checkout()` y `cambiarHabitacion()`.

### Removed

- `RecepcionController::actualizar()` e `ImagenService::redimensionarImagen()`, sin uso.

### Fixed

- Crear y editar productos fallaba siempre (`SQLSTATE[HY093]`).
- El dashboard de administrador mostraba series de ejemplo en vez de ceros, y sus gráficos usaban opciones de Chart.js 3 sobre Chart.js 2 (eje en negativo, leyenda duplicada, tooltips y dona sin configurar).
- Las exportaciones de productos incluían Imagen y omitían Estado, y los PDF salían siempre en vertical.
- Las acciones de productos quedaban ocultas en móvil por la tabla responsive.
- Un método de pago inválido en baño y equipaje se convertía en silencio a Efectivo, y el servicio de baño normal aceptaba baños en mantenimiento.
- Anular una venta o cancelar una compra por segunda vez mostraba «error inesperado».

## [1.7.0] - 2026-10-07

### Changed

- Los datos de texto se guardan crudos y se escapan al mostrarlos: los `sanitizarDatos()` solo hacen `trim()` (antes el escape se acumulaba en cada edición y rompía contraseñas con caracteres especiales); `escapeHtml()` en diálogos y `.html()`, y escape en navbar y PDF.
- Selector de cliente de ventas solo lista clientes activos y el precio unitario es de solo lectura.
- En bases ya desplegadas: añadir la restricción única de permisos (comprobar antes que no haya duplicados), des-escapar **una sola vez** con `html_entity_decode(valor, ENT_QUOTES)` el texto guardado con el esquema anterior (`&amp;`, `&#039;`, `&quot;`, `&lt;`, `&gt;`) en nombres, descripciones y observaciones, y configurar Apache con `AllowOverride All` para el nuevo `.htaccess`:

```sql
ALTER TABLE `permiso_usuario` ADD UNIQUE KEY `uq_permiso_usuario` (`idusuario`,`idpermiso`);
```

### Fixed

- `Recepcion::existeSolape()` fallaba en silencio (`HY093`) y el overbooking no se rechazaba.
- Recepción: tabla de transiciones de estado, check-in con habitación bloqueada y `disponible`, `checkout()` atómico, tarifa del tipo de la habitación y no editable, y solape comprobado en el cambio de habitación.
- Folio: `Pago::registrarLinea()` participa de una transacción abierta, las recepciones cerradas aceptan solo reversos y los KPI no cuentan pagos de equipaje.
- Una habitación con estancia `en_curso` solo puede estar `ocupada`; completar o verificar una limpieza la libera; una asignación verificada no se reabre y un no administrador no verifica.
- El ticket de equipaje se protege con `GET_LOCK`, el descuento de stock del baño y el alta del servicio van en una transacción y el stock de productos solo cambia por movimientos.
- Los botones de clientes, compras y categorías funcionan en las páginas siguientes del DataTable.

### Security

- `.htaccess` nuevo: `Options -Indexes`, 404 para `.git`/`.env`/`.claude` y bloqueo de archivos sensibles y de `config/`, `models/`, `services/`, `database/`.
- Sesión endurecida (`use_strict_mode`, cookie `HttpOnly` + `SameSite=Lax`, usuario desactivado pierde la sesión, permisos exigen usuario activo), logout con CSRF y errores de login sin `HTTP_REFERER`.
- Usuarios: solo un Administrador asigna ese cargo o modifica administradores y nadie cambia su propio cargo, estado ni permisos; la clave ya no se sanitiza.
- Compras: `idusuario` desde la sesión, solo un administrador crea `completada` y completar/cancelar bloquean filas y validan estado y stock.
- Ventas, baño y equipaje: totales desde el precio real en BD, método de pago en lista blanca, estado inicial de equipaje siempre `almacenado` y estadísticas de ventas filtradas por usuario.
- `requireLogin()` en 16 vistas y en los recibos de recepción y equipaje, permiso correcto en tipos de habitación y `cambiar_estado.php` valida el referer.

## [1.6.1] - 2026-09-29

### Added

- Productos: helpers únicos de estado, partials, flujo único de cambio de estado y de formulario (`producto-form.js`), CSS propio y umbrales de margen configurables (`PRODUCTOS_MARGEN_ALERTA`, `PRODUCTOS_MARGEN_BUENO`; defaults 10 y 20).
- Clase global `.btn-touch` (área táctil ≥44 px) aplicada a 14 listados, y helper `mostrarCarga()` con modal de loading en guardados, cambios de estado y modales AJAX.

### Changed

- `desactivar_producto.php` pasa de GET a POST con CSRF y contrato dual; el estado inactivo de un producto pasa de rojo a gris.
- Las copias por módulo de la clase táctil se unifican en `.btn-touch`, y los loaders manuales pasan a `mostrarCarga()`.

### Removed

- `views/productos/buscar_codigo.php` y su JS, sin referencias.

### Fixed

- `clientes/update-persona.js` llamaba a `mostrarCargando()`, inexistente: cada submit válido lanzaba `ReferenceError`.
- Los botones de habitaciones y productos quedaban sin área táctil de 44 px por clases nunca definidas.

## [1.6.0] - 2026-09-27

### Added

- Paleta de la app como variables CSS (`public/css/core/tokens.css`) y helpers `themeColor()`/`themeColorEstado()` como única fuente de colores para JS.

### Changed

- 155 colores hexadecimales pasan a `var(--color-*)` sin cambio visual, y 144 diálogos SweetAlert llevan color explícito (antes heredaban un morado por defecto), con tonos oscuros donde el contraste lo exige.
- Capturas y secciones del README sincronizadas con la UI actual (se elimina la sección de Reportes).

### Fixed

- `common-utils.js` se servía sin `?v=filemtime` y los módulos fallaban con `themeColor is not defined` por una copia cacheada.

## [1.5.0] - 2026-09-21

### Added

- Estado derivado «vencido» en equipaje (más de `EQUIPAJE_DIAS_ALERTA` días, default 7), con filtro, KPI y badge rojo, sin mutar la BD.
- Folio de pagos del equipaje (cargo y pago al crear sobre `pagos.idequipaje`), con pestaña de solo lectura y método de pago en el recibo.
- Helpers únicos de estado de equipaje, partials de sus vistas y KPI «En almacén» y «Vencidos».
- Pestañas inactivas con contraste AA por clase de card, como regla global.

### Changed

- Las vistas de equipaje se reescriben sobre partials y el listado usa el estado del helper.
- `perfil-usuario.js` reestructurado, con validación de contraseña anunciada a lectores de pantalla.

### Removed

- Overrides de pestañas por módulo (`show-habitaciones.css`, `show-producto.css` y reglas de `usuarios.css`).

### Fixed

- El recibo de equipaje usa autorización explícita y ya no filtra detalles de excepción.
- El monto del equipaje se calcula en el servidor desde el precio real y no es editable tras el cobro; un equipaje retirado ya no ofrece acciones.
- `htmlspecialchars(null)` en las vistas de equipaje (select de clientes con teléfono NULL).
- Columnas desalineadas en las exportaciones de equipaje y usuarios.
- Accesibilidad de usuarios: iconos decorativos, roles de pestañas, `aria-live` en la contraseña, enlaces sin `href` y enlace de WhatsApp que normaliza el número.

## [1.4.1] - 2026-09-19

### Added

- Ventas al estándar POS: cobro en la tabla `pagoventa` (append-only) con pago único o mixto, creación en dos columnas con modales de producto y cliente, y detalle en dos columnas con desglose de pagos.
- Recibo térmico PDF de 80 mm (`views/ventas/recibo.php`) con detalle, pago desglosado, estado y propiedad verificada.
- Cliente opcional en ventas («Consumidor Final») y helpers únicos de totales y método de pago en `VentaController`.
- Anulación unificada en `anular-venta.js`, compartida con el listado.

### Changed

- `venta.metodopago` pasa a `varchar(20)` y se añade `venta.observacion`; `metodopago`/`pagorecibido`/`cambio` son cache recalculado en la misma transacción. En bases ya desplegadas, aplicar el DDL de creación de `pagoventa`, el `ALTER` de `venta` y el backfill idempotente (en el commit `6a3186d`).
- `idusuario` sale de la sesión y el listado pierde la columna «Nro» y muestra el pago mixto.

### Removed

- El reporte de ventas (vista, controlador y enlace del sidebar; lo cubren las exportaciones del listado) y métodos de filtro sin uso.

### Fixed

- Exportaciones de ventas con columnas corridas tras quitar «Nro», IDs duplicados al clonar filas y tooltips muertos al paginar.
- El pago mixto no creaba el primer método, y «Cliente Top» fallaba con ventas sin cliente.
- Accesibilidad del módulo: etiquetas en campos de pago, `aria-label` en filas clonadas y `role="status"` en badges.

## [1.3.2] - 2026-09-09

### Added

- Helper único de estado de habitación (`HabitacionController::estadoHabitacion()`) y helpers del historial.
- Flujo único de cambio de estado de habitaciones (`cambiar-estado-habitaciones.js`), compartido por listado y detalle.
- `sidebarEnSeccion()`: el grupo del sidebar se resalta y expande también en las subpáginas.
- Cache-busting de assets de módulo con `?v=<filemtime>`.

### Changed

- Listado de habitaciones reescrito: las tarjetas de resumen son el filtro de estado, «Por limpiar» pasa a gris y se elimina la columna «Nro»; cards en `card-outline`, moneda `Bs` y `aria-label` en botones de icono.

### Removed

- `show-habitaciones.js` y el modal de cambio de estado.

### Fixed

- `show.php` enlazaba a `edit.php`, inexistente, y `update.php` fallaba ante un estado inesperado.
- El sidebar no se resaltaba al entrar directo a `create`/`update`/`show`.
- El navegador servía JS y CSS viejos de módulo tras cada edición.
- Botones de icono bajo 44 px y tarjetas-filtro que no se activaban con la tecla Espacio.

## [1.3.1] - 2026-08-30

### Added

- `RecepcionController::etiquetaTarifa()`: etiqueta única de tarifa («1 día(s) · Bs 150.00»).
- Panel sticky de acciones en `update.php` y tokens de color del módulo en `recepcion.css`.

### Changed

- `update.php` simplificada (−187 líneas, sin bloques repetidos) y `folio.php` responsive.
- Pestaña activa de recepción con acento de color; títulos a formato oración.

### Fixed

- El tipo de habitación salía siempre «Estándar» y la tarifa mostraba «dias» crudo.
- El campo de habitación de `update.php` mostraba `201 - dias`; ahora `201 — Suite`.
- Contraste de filas zebra del historial, botones de acción bajo 44 px y `confirm()` nativo en Check-in/Cancelar (ahora SweetAlert).

## [1.3.0] - 2026-08-27

### Added

- Recepción como una sola vista con pestañas Hoy, Mapa e Historial: llegadas, salidas previstas y en casa con acción inline, 6 KPI del día y buscador global de huésped o reserva.
- Room rack denso (un tile por habitación con ocupación y housekeeping; 36 habitaciones caben en 1366×768).
- Helper único de estado de recepción (`estadoRecepcion()`, `estadoDerivado()` con `no_show` y `salida_vencida`).
- `create.php` en una página con resumen sticky en vivo, cabecera compacta en `show.php` y tarjeta de registro imprimible.
- Endpoints `checkout_ajax.php`, `buscar_ajax.php` y `disponibilidad_ajax.php`, e índices `idx_recepcion_estado_entrada` e `idx_recepcion_estado_salida`.

### Changed

- `show.php` pasa de 563 a ~230 líneas, con el saldo solo en la cabecera y el detalle en el folio; `update.php` queda sin ningún campo de dinero.
- Check-out unificado en un solo flujo POST (antes enlaces GET sin comprobar saldo); `metodopago` usa el valor real `OTROS`.
- Endpoints endurecidos: redirección validada, CSRF incondicional en el check-in e `idrecepcion` casteado.
- En bases ya desplegadas, eliminar el trigger `tr_exact_time_check` (forzaba check-outs fantasma saltándose el folio) y añadir los índices:

```sql
DROP TRIGGER IF EXISTS `tr_exact_time_check`;
ALTER TABLE `recepcion` ADD KEY `idx_recepcion_estado_entrada` (`estado`,`fechaentrada`), ADD KEY `idx_recepcion_estado_salida` (`estado`,`fechasalida_prevista`);
```

### Removed

- `lista-recepciones.php`, los pasos del wizard, `card-habitacion.php` y sus assets; el trigger `tr_exact_time_check`.

### Fixed

- Check-out roto: `show.php` enlazaba a `checkout.php`, inexistente, siempre que había saldo; ahora cobra el saldo en la misma transacción.
- `update.php` escribía `montototal`/`montopagado`/`cambio` directo en `recepcion` y desincronizaba el cache del folio.
- Overbooking: `crear()` y `actualizar()` rechazan estancias cuyo rango se solapa con otra de la misma habitación.
- Una habitación «por limpiar» ya se distingue de una en mantenimiento.

## [1.2.0] - 2026-08-19

### Added

- Folio de huésped: la tabla `pagos` pasa a libro mayor append-only (`cargo|pago|reverso`) y `recepcion.montototal`/`montopagado` a cache recalculado en la misma transacción, con backfill idempotente y partial de folio.
- Wizard de check-in de 2 pasos y partial reutilizable de tarjeta de habitación.
- Cambio de habitación auditable (`Recepcion::cambiarHabitacion()`): libera la anterior, registra el movimiento en `recepcion_movimientos` y carga la diferencia de tarifa al folio.
- Llegadas de hoy y reservas próximas, y liberación automática de no-show (`RECEPCION_NOSHOW_HORAS`, default 6).

### Fixed

- Condición de carrera en `cambiarEstado()`/`actualizar()`: ambos bloquean primero `recepcion` y luego `habitaciones`.
- El modal de confirmación de `create.php` mostraba `$` en vez de «Bs».
- Un `?idhabitacion=` inexistente u ocupado en `create.php` causaba warnings en vez de redirigir.

## [1.1.4] - 2026-08-12

### Changed

- Sidebar en su propio archivo, con resaltado automático del enlace activo y auto-expansión del grupo; Limpieza pasa a primer nivel y Productos y Compras se fusionan en «Inventario y Compras».
- Moneda `Bs` en recepción, estilos dedicados para lista y detalle de recepciones y `aria-label` en botones de icono.

### Security

- Autorización explícita (`esAdministrador() || puedeAccederModulo()`) extendida a las vistas restantes, y `requireLogin()` sustituye al `session_start()` manual.
- El recibo de recepción escapa los valores dinámicos y sus errores de PDF ya no filtran detalles de excepción.

## [1.1.3] - 2026-08-10

### Changed

- Eliminada `ajustarVistaResponsiva()` de `dashboard-admin.js` (competía con los media queries), el último `<script>` inline del proyecto y 3 barras de progreso decorativas.

### Fixed

- Los gráficos del dashboard de administrador sustituían datos reales vacíos por datos inventados; ahora muestran ceros y un mensaje explícito.
- Cuatro `switch` de dashboards sin `default`.
- Buscadores sin etiqueta y grupos de botones de filtro sin `aria-pressed` en los dashboards.

## [1.1.2] - 2026-07-27

### Added

- Mapa de habitaciones por piso en el dashboard de administrador.

### Changed

- Eliminados los últimos 5 `<script>` inline de una constante: el dato viaja en `data-*` y el JS lo lee con `dataset`.
- Login rediseñado con logo SVG, fondo claro, validación con `aria-invalid`/`aria-describedby` y sin longitud mínima de contraseña en el cliente.
- `data-card-widget="collapse"` con `aria-label` en los dashboards.

### Fixed

- El toast de `mensajes.php` rompía el `<script>` si el mensaje llevaba comillas; ahora usa `json_encode()`.
- `create-servicios-bano.js` fallaba con `TypeError` cuando el servicio no estaba disponible (sin formulario).

## [1.1.1] - 2026-07-27

### Changed

- El JS inline de 25+ vistas pasa a módulos en `public/js/modules/[modulo]/`, con los datos expuestos por `data-*`.
- `index.php` declara `$skip_datatables`.

### Fixed

- `views/recepcion/create.php` definía una función y consultaba habitaciones en la vista; la lógica pasa a `RecepcionController::crear()`.

## [1.1.0] - 2026-07-25

### Changed

- Sidebar reorganizado: el grupo «Inventario y Ventas» (8 enlaces) se divide en Productos, Ventas y Compras.

### Removed

- Los flujos duplicados `ventas/nueva.php` e `ingresar_compra`/`compras/ingresar.php`, y los archivos de desarrollo `prueba_lector.php` y `prueba_producto_db.php` (sin autenticación y con fuga de `getMessage()`).

### Fixed

- `views/compras/show.php` incluía `header.php` antes de validar la propiedad del registro («headers already sent»).
- Una regla `.d-none` local en `compras/create.php` ocultaba el texto del navbar.
- `switch` sin `default` en el listado de ventas.

### Security

- Autorización explícita (`esAdministrador() || puedeAccederModulo()`) en las vistas de tarifas, tipos de habitación, ventas y compras y en un endpoint de limpieza.
- Un no administrador solo ve sus propias ventas y compras, y el detalle de registros ajenos se rechaza (IDOR).
- Condiciones de carrera cerradas en `Producto::reducirStock()` y `Compra::cancelar()`.
- Recepción, ventas y compras recalculan total, cambio y estado inicial desde la BD y rechazan `preciocompra` negativo.
- Ya no se filtra `PDOException::getMessage()` al cliente.
- `Usuario::getAll()`/`getById()` ya no exponen el hash de contraseña.
- Login con `password_verify()` contra un hash dummy para evitar enumeración por tiempo de respuesta.
- Cookies de sesión `HttpOnly`, `SameSite=Lax` y `Secure` con HTTPS.
- CSRF rechaza token inválido o ausente en `desactivar_tarifa.php`, `desactivar_tipo_habitacion.php` y `cambiar_estado_servicio.php`.
- `DEBUG` de `.env` controla `display_errors`/`error_reporting`.

## [1.0.4] - 2026-07-21

### Added

- Módulo de usuarios: activar/desactivar por AJAX con CSRF y permisos, y mostrar/ocultar contraseña centralizado.
- Opt-out de librerías por vista (`$skip_datatables`/`$skip_select2`/`$skip_chartjs`) en todo el sistema y globals `BASE_URL`/`CSRF_TOKEN` para el JS de módulo.

### Fixed

- `switch` sin `default` en `RecepcionController::cambiarEstado()` y enlaces rotos del menú del README.

### Security

- Autorización explícita en los endpoints de asignaciones de limpieza y creación rápida de servicios de baño.
- Mensaje único «Credenciales incorrectas» en el login para evitar la enumeración de cuentas.
- El recibo de equipaje ya no filtra `PDOException::getMessage()`.

## [1.0.3] - 2026-07-20

### Security

- Rate-limiting de login por identificador e IP (tabla `intentos_login`, fail-open), con umbrales configurables en `.env` (`LOGIN_RATE_LIMIT_*`; defaults 15 min, 5 fallos, 20 por IP, purga 24 h).
- Verificación CSRF del login unificada con `hash_equals()` y `DEBUG` en `false` por defecto en `.env.example`.

## [1.0.2] - 2026-07-11

### Fixed

- Faltaba la columna `precio` en la tabla de baños.
- El registro de equipaje se bloqueaba por una descripción que no debía ser obligatoria.

### Security

- Permisos por módulo y CSRF obligatorio extendidos a todos los módulos.
- Los estados de servicio de baño pasan de un booleano a un enum validado, recalculado desde la BD.

## [1.0.1] - 2026-07-06

### Added

- Número de versión de la aplicación configurable por variable de entorno.

### Changed

- Zona horaria centralizada, logs de depuración eliminados y validación de fechas en recepción.

### Security

- Permisos por módulo y CSRF obligatorio en los endpoints principales, con permisos por rol centralizados y alineados con los cargos reales de la BD.
- Totales de venta y compra recalculados en el servidor, con validaciones de stock y anulación reforzadas contra condiciones de carrera.
- Archivos subidos validados por contenido real y mensajes de excepción ya no expuestos al usuario.

## [1.0.0] - 2026-07-03

### Added

- Primera versión pública de HotelFlow: esquema en `database/db_hotel_flow.sql`, seeder `database/seed.sql` (usuario `admin`/`admin123` y datos de ejemplo), licencia MIT y `PROMPTS.md`.

### Changed

- El proyecto pasa a llamarse **HotelFlow** (antes `SistemaGestionAlojamiento`), con nombre y URLs parametrizados por `APP_NAME` y `APP_URL`; documentación actualizada.

### Removed

- Referencias al negocio original en vistas, JS, CSS y recibos, y el dump con datos reales.

### Security

- Sin credenciales, datos personales ni información de negocio real en el código versionado; `.env` fuera del control de versiones.

[Unreleased]: https://github.com/WorkTeam01/HotelFlow/compare/1.12.0...HEAD
[1.12.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.11.1...1.12.0
[1.11.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.11.0...1.11.1
[1.11.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.10.0...1.11.0
[1.10.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.9.3...1.10.0
[1.9.3]: https://github.com/WorkTeam01/HotelFlow/compare/1.9.2...1.9.3
[1.9.2]: https://github.com/WorkTeam01/HotelFlow/compare/1.9.1...1.9.2
[1.9.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.9.0...1.9.1
[1.9.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.8.3...1.9.0
[1.8.3]: https://github.com/WorkTeam01/HotelFlow/compare/1.8.2...1.8.3
[1.8.2]: https://github.com/WorkTeam01/HotelFlow/compare/1.8.1...1.8.2
[1.8.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.8.0...1.8.1
[1.8.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.7.2...1.8.0
[1.7.2]: https://github.com/WorkTeam01/HotelFlow/compare/1.7.1...1.7.2
[1.7.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.7.0...1.7.1
[1.7.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.6.1...1.7.0
[1.6.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.6.0...1.6.1
[1.6.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.5.0...1.6.0
[1.5.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.4.1...1.5.0
[1.4.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.4.0...1.4.1
[1.3.2]: https://github.com/WorkTeam01/HotelFlow/compare/1.3.1...1.3.2
[1.3.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.3.0...1.3.1
[1.3.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.2.0...1.3.0
[1.2.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.1.4...1.2.0
[1.1.4]: https://github.com/WorkTeam01/HotelFlow/compare/1.1.3...1.1.4
[1.1.3]: https://github.com/WorkTeam01/HotelFlow/compare/1.1.2...1.1.3
[1.1.2]: https://github.com/WorkTeam01/HotelFlow/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/WorkTeam01/HotelFlow/compare/1.0.4...1.1.0
[1.0.4]: https://github.com/WorkTeam01/HotelFlow/compare/1.0.3...1.0.4
[1.0.3]: https://github.com/WorkTeam01/HotelFlow/compare/1.0.2...1.0.3
[1.0.2]: https://github.com/WorkTeam01/HotelFlow/compare/1.0.1...1.0.2
[1.0.1]: https://github.com/WorkTeam01/HotelFlow/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/WorkTeam01/HotelFlow/releases/tag/1.0.0
