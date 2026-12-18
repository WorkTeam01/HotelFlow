# PROMPTS.md — HotelFlow

> Plantillas de prompts para trabajar este repositorio con IA.
> Adapta los bloques `[Contexto]` y `[Tarea]` en cada sesion.
> `CLAUDE.md` debe estar cargado como contexto base.

---

## Como usar este archivo

Cada plantilla usa 5 ejes:

| Eje                   | Pregunta                | Objetivo                                 |
| --------------------- | ----------------------- | ---------------------------------------- |
| **Rol**               | Quien eres?             | Define especialidad y nivel tecnico      |
| **Contexto**          | Donde estamos?          | Aterriza stack, modulo y archivos reales |
| **Tarea exacta**      | Que hay que hacer?      | Evita respuestas genericas               |
| **Restricciones**     | Que no se puede romper? | Protege convenciones del proyecto        |
| **Formato de salida** | Como lo quiero?         | Estandariza entregables                  |

**Reglas de uso del equipo**

- Cargar `CLAUDE.md` al inicio si la herramienta no lo hace sola.
- Un prompt por subtarea (feature, bug, review, etc.).
- Si el resultado falla, ajustar restricciones y volver a ejecutar.
- Definir criterios de aceptacion antes de pedir implementacion.
- Guardar aqui los prompts que mejor funcionen.

---

## Plantilla base (copiar y completar)

```txt
[Rol]
Actua como desarrollador PHP Senior especializado en MVC sin framework.

[Contexto]
Proyecto: HotelFlow (PHP 8.2+, MariaDB 10.4+).
Arquitectura: MVC custom con require/include, sin framework (Composer solo para PHPStan en desarrollo).
Stack frontend: AdminLTE 3, Bootstrap 4, jQuery 3, DataTables, SweetAlert2, Select2.
Modulo activo: _______________

[Tarea]
_______________

[Restricciones]
- Respetar estructura existente: controllers/, models/, views/, public/js/modules/, public/css/modules/
- Modelos con PDO + prepared statements y Conexion::getInstance()->getConnection()
- Sesiones y auth segun views/layouts/session.php (requireLogin, CSRF helpers)
- CSRF obligatorio (no opcional) en formularios y endpoints POST/acciones GET destructivas: generateCSRFToken(), verifyCSRFToken(), regenerateCSRFToken()
- Verificacion de permisos por modulo en cada endpoint con requireModuloAjax() (JSON) o requireModuloVista() (redirect) de views/layouts/session.php, despues de requireLogin()
- Nunca confiar en valores del cliente para estado o dinero: recalcular estado/totales desde la BD antes de persistir
- Sanitizar y validar entradas siguiendo el patron del modulo de referencia
- Uploads con ImagenService (services/ImagenService.php), validando el tipo real del archivo (contenido), no el MIME/nombre enviado por el cliente
- Mantener mensajes de feedback via $_SESSION['mensaje'] y $_SESSION['icono']
- No exponer mensajes de excepcion crudos al usuario; loguear y devolver mensaje generico
- No agregar nuevas librerias ni cambiar arquitectura base sin justificacion explicita
- Datos complejos de PHP a JS via atributos data-* (nunca <script> inline con variables); CSS/JS de vista via $module_styles/$module_scripts (nunca <link>/<script>/<style> embebido)
- Proyecto single-theme (sin dark-mode): un fix de contraste lleva un solo valor validado >=4.5:1 sobre el fondo claro de AdminLTE, sin bloques prefers-color-scheme
- Estado y etiqueta de tarifa de recepcion salen de helpers unicos de RecepcionController (estadoRecepcion, estadoDerivado, etiquetaTarifa); ninguna vista repite un switch de estado
- Igual en habitaciones: HabitacionController::estadoHabitacion / estadosHabitacion / badgeEstadoOcupacion; el cambio de estado es un flujo unico (cambiar-estado-habitaciones.js, enlace delegado a .cambiar-estado)
- Estado de limpieza, baño y catalogos activo/inactivo: AsignacionLimpiezaController::estadoAsignacion, BanoController::estadoBano y EstadoActivo::ui (services/EstadoActivo.php, incluidos usuarios); ninguna vista (listados, dashboards, show) escribe un switch ni un ternario de estado ni hardcodea badge-*; inactivo es gris, no rojo
- Almacenamiento de equipaje: el estado (incl. el derivado `vencido` con `EQUIPAJE_DIAS_ALERTA`) sale de AlmacenamientoEquipajeController::estadoEquipaje / estadoDerivado / decorarEstados — ninguna vista escribe un switch de estado; el folio usa Pago::registrarLineaEquipaje / getByEquipaje (UI de solo lectura) y el monto siempre se recalcula en el servidor desde el precio real en BD
- Equipaje (cont.): filtros, acciones de estado y editabilidad salen de AlmacenamientoEquipajeController::estadosFiltro / accionesEstado / esEditable, y el historial de armarTimeline() (la vista solo pinta); el cambio de estado es POST con csrf_token en el body (cambiar-estado-equipajes.js, contrato dual), nunca GET con token en la URL; eventos de Bootstrap 4 con jQuery, no addEventListener; las columnas Acciones de DataTables llevan responsivePriority; al sobrescribir componentes de AdminLTE verificar el color computado en navegador
- Ventas = ledger `pagoventa` (append-only) como fuente de verdad del cobro con `venta.metodopago/pagorecibido/cambio` como cache derivado recalculado en la misma transaccion; vocabulario de metodos = Efectivo / QR / Otros (mas 'Mixto'); idusuario siempre de $_SESSION['usuario_id'], nunca del cliente; `venta.idcliente` es nullable — ventas sin cliente se muestran como "Consumidor Final"
- Helpers unicos de ventas: VentaController::estadoVenta / calcularTotales / calcularInfoMetodoPago / obtenerIconoMetodoPago / esPagoMixto / calcularDesgloseDetalles / calcularResumenPagos; el listado adjunta info_metodo_pago en batch (Venta::getMetodosPagoPorVentas), sin N+1
- Recibo de venta: views/ventas/recibo.php (standalone imprimible TCPDF 80mm, excepcion de <style> embebido aceptada) muestra estado de la venta y exige permiso `ventas` + propiedad (admin OR dueño) ademas de requireLogin()
- Assets de modulo con cache-busting automatico (?v=filemtime en header.php/footer.php para $module_styles/$module_scripts y para todos los assets de primer party del layout: styles.css, tokens.css y common-utils.js); no versionar a mano ni poner ?v= en la vista
- Colores de UI desde una sola fuente: public/css/core/tokens.css (var(--color-*)) en CSS propio — sin hex en modulos — y themeColor()/themeColorEstado() de common-utils.js en JS (Swal.fire, charts, estados); ver reglas de tono y contraste en CLAUDE.md
- Tabs inactivos coloreados por reglas globales de public/css/core/styles.css (.card-{color} .nav-tabs .nav-link:not(.active)); no recrear overrides por modulo ni por ID
- Productos: el estado sale de ProductoController::estadoProducto / estadosProducto (y estadoMovimiento / decorarMovimientos, calcularInventario, calcularRentabilidad, umbralesMargen); activar/desactivar es un flujo unico (cambiar-estado-productos.js, .cambiar-estado-producto) por POST + CSRF a desactivar_producto.php, con el estado recalculado desde la BD; la logica de formulario vive en producto-form.js y los umbrales de margen llegan por data-margen-* (PRODUCTOS_MARGEN_*), nunca hardcodeados
- Areas tactiles >=44px en botones de accion: clase global .btn-touch de public/css/core/styles.css; no crear copias por modulo (.rec-touch/.hab-touch/.prod-touch ya no existen)
- Loading de acciones CRUD: mostrarCarga(titulo, texto) de common-utils.js antes de disparar la peticion (todo camino de respuesta termina en Swal/showToast); no escribir Swal.showLoading() a mano ni inventar helpers locales
- Liberar una habitacion al limpiarla solo lo hace AsignacionLimpieza::liberarHabitacionSiLimpia() (bloquea recepcion y luego habitaciones; no toca una ocupada ni una en mantenimiento); no hay trigger sobre asignaciones_limpieza ni logica de negocio en triggers
- Limpieza: matriz AsignacionLimpieza::TRANSICIONES (lineal) + TRANSICIONES_POR_CARGO (Administrador todo, Recepcionista solo completada>verificada, Limpieza solo sus asignaciones y los dos primeros pasos); actualizarEstado() es una transaccion (asignacion > recepcion > habitaciones) y los botones salen de AsignacionLimpiezaController::accionesEstado(); el modelo se carga con el archivo del controlador porque los dashboards llaman al metodo estatico sin instanciar
- .info-box: la caja es blanca y solo el icono lleva color (regla global en styles.css con --ib-tono); no repetir overrides por modulo ni poner barras de progreso en KPI
- Login: fondo blanco, resultado del intento como toast (no leer $_SESSION['mensaje'] en login.php), foco con :focus-within en el .input-group, boton con estado de carga; un login exitoso reinicia el conteo de fallos del identificador (no el de la IP)
- Titulo de la pestana: cada vista de modulo declara $page_title antes de incluir layouts/header.php (TitulosVistaTest lo exige); sin el, el titulo es solo el nombre de la app
- Propiedad de registros (ventas, compras): un solo chequeo, AuthorizationService::puedeVerRegistroPropio(); GuardasModuloTest revisa tambien views/<modulo>/ (requireLogin + guarda de modulo, antes del header)
- Folio: un reverso en Pago::registrarLinea() exige la linea original de la misma recepcion, sin reversar y por su monto integro; Recepcion::actualizar() revalida con la fila bloqueada que la estancia siga abierta
- Esquema: CHECK de red de seguridad (stock>=0, pagos.montototal>0, cantidad>0 en detalles, fechasalida_prevista>fechaentrada); el ALTER para bases desplegadas va en el CHANGELOG
- Una habitacion tiene a lo sumo una estancia en curso: lo garantiza recepcion.habitacion_en_curso (columna generada con UNIQUE), nunca incluirla en INSERT/UPDATE; el ALTER para bases desplegadas va en el CHANGELOG
- Marca: assets en public/img/brand/ (logo-apilado en login, app-icon en sidebar, simbolo en pie y navbar movil, logo-readme en README (fondo blanco propio: legible en temas oscuros) y logo-horizontal en tarjeta de registro, logo-recibo.png monocromo en los 3 recibos TCPDF, favicons via views/layouts/favicons.php, nunca <link rel=icon> suelto); color navy solo por --color-brand-navy; solo se versionan los assets que se usan. Rutas inexistentes: views/errors/error.php por reescritura en .htaccess (404 real, sin guarda de sesion, sin datos)
- Activar/desactivar clientes, tarifas y tipos de habitacion: flujo unico public/js/core/estado-activo.js (.cambiar-estado-activo con data-id/estado/nombre/endpoint/entidad/aviso-*) por POST + CSRF a desactivar_*.php, con el estado recalculado desde la BD; nada de GET con csrf en la URL ni onclick
- Consistencia: Pago::verificarConsistencia / verificarConsistenciaEquipaje / verificarConsistenciaBano y Venta::verificarConsistencia devuelven [] si cuadra y null si la consulta fallo (no es "sin divergencias"); tests/verificar-consistencia.php las exige en 0 sobre el seed (php tests/preparar-bd.php --seed) y el CI lo ejecuta
- Cabeceras de seguridad en .htaccess (X-Frame-Options DENY, nosniff, Referrer-Policy) y libs/ no se sirve por HTTP; en JS todo ${...} que entra con .html()/.append() pasa por escapeHtml()
- Texto de usuario se guarda crudo (sanitizarDatos solo hace trim) y se escapa al mostrar: htmlspecialchars($v ?? '') en PHP/PDF y escapeHtml() de common-utils.js en JS (title/html de Swal, .html()); toasts con titleText
- Sesion: solo session.php inicia sesiones; requireLogin() verifica usuario activo; logout y acciones por GET llevan csrf_token. Usuarios: gestion de usuarios solo para el Administrador (vistas y endpoints exigen esAdministrador(), el permiso 'usuarios' no basta); UsuarioController::validarPrivilegios() sigue como defensa (nadie cambia su propio cargo/estado/permisos)
- Recepcion: transiciones de estado solo via Recepcion::cambiarEstado() y checkout() atomico; existeSolape() en alta y cambio de habitacion; PDO sin emulacion: nunca repetir un parametro nombrado en la misma consulta (HY093)
- Servicio de baño = ledger `pagos.idservicio_bano` (cache inmutable en `servicio_bano`, solo `observaciones` editable); alta/cancelacion/finalizacion solo por ServicioBano::registrar/cancelar/finalizar con orden de lock recepcion → bano → servicio_bano → productos; contado o folio (el Dashboard cuenta solo contado); estado de ServicioBanoController::estadoServicio / estadoDerivado (`excedido` derivado, BANO_MINUTOS_ALERTA; 0 = sin alerta); ocupacion por `bano_en_uso` + UNIQUE; cambio de estado por POST dual con cambiar-estado-servicios-bano.js; nunca incluir `bano_en_uso` en INSERT/UPDATE
- Compras/baño/equipaje: idusuario de la sesion, montos desde precios reales en BD, estados validados contra el valor actual (Compra::completar/cancelar con FOR UPDATE); stock de producto solo por movimientos; el stock de una compra entra en completar(), no en crear() (cancelar solo revierte una completada)
- Compras: el estado sale de CompraController::estadoCompra / estadosCompra / decorarEstados / accionesEstado y Compra::TRANSICIONES (ninguna vista escribe un switch ni un badge de estado); completar/cancelar es un flujo unico (cambiar-estado-compras.js, .cambiar-estado-compra) por POST + CSRF en el body, solo Administrador, a cambiar_estado_compra.php; orden de bloqueo compra → productos por idproducto ascendente; el total de una compra lo calcula Compra::crear() en centavos desde las lineas (el POST no manda totalcompra) y el catalogo de create sale de CompraController::datosParaCrear() (sin precio de venta, sin filtrar por stock); create usa partials compra-* y los modulos compra-selector/compra-detalle/create-compras sobre ventas/venta-util, con el estado inicial en un select2
- Ventas/compras que bloquean varios productos: adquirir los locks de `productos` por `idproducto` ascendente; `Venta::crear()` prebloquea IDs únicos pero procesa las líneas en el orden original del carrito.
- Reportes de DataTables: helper initDataTable() de public/js/core/datatable-utils.js (orientacion del PDF en el boton pdf, no en la collection); no copiar el bloque de botones/idioma en un modulo nuevo
- Resaltado de sidebar en subpaginas de una seccion: sidebarEnSeccion() (match por prefijo), no sidebarEsActivo() (match exacto)

[Formato de salida]
_______________
```

---

## Plantilla 1 — Implementar feature

```txt
[Rol]
Actua como desarrollador PHP Senior enfocado en PHP MVC, SQL y seguridad web.

[Contexto]
Proyecto: HotelFlow.
Modulo activo: [ejemplo: habitaciones, recepcion, ventas, usuarios].

Archivos habituales del modulo:
- controllers/[modulo]/[Modulo]Controller.php
- controllers/[modulo]/[acciones_ajax_o_post].php
- models/[Entidad].php
- views/[modulo]/index.php, create.php, update.php, show.php
- public/js/modules/[modulo]/*.js

[Tarea]
Implementar: [nombre exacto del requerimiento]

Criterios de aceptacion:
[lista concreta]

[Restricciones]
- Seguir convenciones del modulo existente (nombres, flujo y estructura de archivos)
- No mover logica de negocio fuera del patron actual del proyecto
- Todo acceso a BD con prepared statements
- Aplicar CSRF en POST y validacion de sesion donde corresponda
- Mantener compatibilidad con roles: Administrador, Recepcionista, Limpieza
- Si hay SQL nuevo, que sea compatible con database/db_hotel_flow.sql
- Mantener mensajes y respuestas consistentes con el modulo (session flash o JSON)

[Formato de salida]
1. Archivos a crear/modificar
2. Codigo final por archivo
3. SQL (si aplica)
4. Checklist de pruebas manuales (happy path + edge cases)
```

---

## Plantilla 2 — Debug de error

```txt
[Rol]
Actua como ingeniero Senior de debugging para PHP MVC + MariaDB.

[Contexto]
Proyecto: HotelFlow.
Archivo afectado: [ruta]
Metodo/flujo afectado: [nombre]

[Tarea]
Error observado:
[mensaje exacto o comportamiento]

Codigo relevante:
[bloque minimo necesario]

Comportamiento esperado:
[resultado esperado]

[Restricciones]
- Corregir causa raiz, no solo el sintoma
- Cambios minimos y seguros, sin refactor masivo
- Mantener compatibilidad con flujo de sesion, permisos y CSRF del proyecto
- Si se toca SQL, respetar tablas y nombres reales del esquema

[Formato de salida]
1. Diagnostico (causa raiz)
2. Fix propuesto (codigo)
3. Riesgos/impacto del cambio
```

---

## Plantilla 3 — Code review antes de merge

```txt
[Rol]
Actua como Tech Lead PHP especializado en revision de codigo productivo.

[Contexto]
Proyecto: HotelFlow.
Rama: [feature/...]
Cambio: [descripcion breve]

[Tarea]
Revisar este diff/codigo:
[pegar diff o archivos]

[Restricciones]
Enfocar revision en:
- Seguridad: SQL injection, XSS, CSRF, validacion de sesion y permisos
- Coherencia MVC: controllers/models/views segun estructura real
- Calidad de datos: validaciones, tipos y manejo de errores
- Integridad funcional: no romper flujos existentes (ventas, recepcion, habitaciones, usuarios)
- Frontend: compatibilidad con DataTables, Select2 y flujo de alertas existente

[Formato de salida]
OK  - Hallazgos correctos y fuertes
OBS - Mejoras recomendadas (no bloqueantes)
FIX - Errores bloqueantes a corregir antes de merge
```

---

## Plantilla 4 — Decision de arquitectura

```txt
[Rol]
Actua como arquitecto de software PHP para sistemas MVC legacy-friendly.

[Contexto]
Proyecto: HotelFlow.
Punto de entrada: index.php (front controller).
Servicios actuales: AuthorizationService, ImagenService, literal.php.
Persistencia: PDO singleton via config/conexion.php.

[Tarea]
Necesito decidir:
[decision tecnica]

Opciones:
- Opcion A: [descripcion]
- Opcion B: [descripcion]

[Restricciones]
- No introducir framework (Laravel, Symfony, etc.)
- No introducir herramientas de build ni frameworks de testing nuevos (los tests son scripts PHP en tests/ y el analisis estatico es PHPStan); salvo justificacion fuerte
- Mantener flujo actual con require/include y estructura de carpetas existente
- Solucion mantenible por equipo junior/intermedio

[Formato de salida]
1. Recomendacion directa
2. Trade-offs de A vs B
3. Impacto tecnico (archivos y modulos afectados)
4. Plan corto de implementacion por fases
```

---

## Plantilla 5 — Nuevo modulo completo (spec-first)

```txt
[Rol]
Actua como desarrollador PHP Senior especializado en diseno de modulos MVC.

[Contexto]
Proyecto: HotelFlow.
Modulo nuevo: [nombre]
Referencia de patron: controllers/[modulo_existente], models/[Entidad], views/[modulo], public/js/modules/[modulo]

[Tarea]
Disenar e implementar modulo [nombre] con:
[CRUD, reportes, AJAX, permisos, etc.]

Criterios de aceptacion:
[lista]

[Restricciones]
- Seguir estructura del proyecto sin introducir capas nuevas
- Definir controlador, modelo, vistas y JS del modulo
- Aplicar validaciones, CSRF y permisos por rol/modulo
- Reutilizar componentes existentes (layouts, utilidades JS, estilos)
- Si se altera BD, editar directo database/db_hotel_flow.sql (y seed.sql); no hay carpeta de migraciones, y el ALTER para bases ya desplegadas va en el CHANGELOG

[Formato de salida]
1. Especificacion funcional corta
2. Estructura de archivos
3. SQL requerido
4. Codigo por archivo
5. Plan de pruebas manuales
```

---

## Plantilla 6 — Preparar cambios para release open source

```txt
[Rol]
Actua como maintainer open source y desarrollador PHP Senior.

[Contexto]
Proyecto: HotelFlow.
Objetivo: publicar version abierta y util como portafolio tecnico.

[Tarea]
Preparar el proyecto para publicacion open source:
[describe alcance exacto]

[Restricciones]
- No exponer secretos, datos reales ni credenciales
- Mantener .env fuera de control de versiones y documentar .env.example
- Documentar instalacion local, requisitos y flujo de uso minimo
- Priorizar claridad del README, licencia y guia de contribucion
- No eliminar funcionalidad core existente sin aprobacion

[Formato de salida]
1. Lista priorizada de cambios (seguridad, docs, estructura)
2. Archivos a editar
3. Parches de contenido propuestos
4. Checklist final antes de hacer publico el repositorio
```

---

_Ultima actualizacion: 2026-12-10_
_Mantener sincronizado con CLAUDE.md cuando cambie arquitectura o flujo._
