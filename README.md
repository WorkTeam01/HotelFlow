<div align="center">

<img src="public/img/brand/logo-readme.svg" alt="HotelFlow" width="360">

# HotelFlow

**Sistema integral para la administración de establecimientos hoteleros**

[![Versión](https://img.shields.io/badge/Versión-1.11.1-blue?style=flat-square)](CHANGELOG.md)
[![CI](https://github.com/WorkTeam01/HotelFlow/actions/workflows/ci.yml/badge.svg)](https://github.com/WorkTeam01/HotelFlow/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.4+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![MariaDB](https://img.shields.io/badge/MariaDB-10.4+-003545?style=flat-square&logo=mariadb&logoColor=white)](https://mariadb.org)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-4-7952B3?style=flat-square&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![License](https://img.shields.io/badge/Licencia-MIT-green?style=flat-square)](LICENSE)

[Capturas](#capturas-de-pantalla) •
[Características](#características) •
[Instalación](#instalación) •
[Arquitectura](#arquitectura) •
[Módulos](#módulos) •
[Contribución](#contribución) •
[Changelog](CHANGELOG.md)

</div>

---

## Descripción

Aplicación web diseñada para la gestión completa de hoteles y establecimientos de alojamiento. Permite administrar habitaciones, huéspedes, servicios, inventario y transacciones comerciales mediante una interfaz moderna basada en AdminLTE.

## Capturas de pantalla

Todas las capturas usan los datos de demostración incluidos (`database/seed.sql`).

### Login

Acceso al sistema con autenticación de usuario y control de roles, con la identidad visual de HotelFlow.

![Login](public/img/screenshots/login.png)

---

### Dashboard

Panel por rol: indicadores del día, actividad de los últimos 7 días, estado de los baños, productos con stock bajo, mapa de habitaciones por piso y accesos rápidos.

![Dashboard](public/img/screenshots/dashboard.png)

---

### Habitaciones

Gestión de habitaciones por tipo, piso y estado de ocupación.

![Habitaciones](public/img/screenshots/habitaciones.png)

---

### Recepción

Panel único con tabs Hoy / Mapa de habitaciones / Historial y KPIs del día.

![Recepción](public/img/screenshots/recepcion.png)

---

### Ventas / Punto de venta

Registro de ventas en dos columnas con catálogo por modales, pago único o mixto (la tarjeta de pago pasa a verde o rojo según el cobro esté completo), control de stock y recibo térmico PDF.

![Ventas](public/img/screenshots/ventas.png)

---

### Compras

Historial con indicadores (pendientes por recibir, invertido y compras del mes, producto más repuesto), cambio de estado desde el listado y el detalle, y nueva compra con selector de productos por nombre o código.

![Compras](public/img/screenshots/compras.png)

## Características

| Módulo           | Funcionalidades                                                                                                                                                                                                                                          |
| ---------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Habitaciones** | Gestión por tipo, piso y estado. Sistema de tarifas y galería de imágenes                                                                                                                                                                                |
| **Recepción**    | Panel único con tabs Hoy / Mapa de habitaciones / Historial, KPIs del día, folio de huésped con cargos/pagos múltiples, check-in/out, cambio de habitación auditable, validación de solape, recibos y tarjeta de registro                                |
| **Servicios**    | Baños con cobro en pagos o cargo al folio del huésped, control de ocupación y duración, limpieza y almacenamiento de equipaje con folio de pagos, alerta de permanencia y recibos PDF                                                                    |
| **Comercial**    | Punto de venta con pago único/mixto y recibo térmico, control de inventario y compras; los listados se exportan a PDF, Excel, CSV o impresión                                                                                                            |
| **Dashboard**    | Indicadores en tiempo real, gráfico de actividad, mapa de habitaciones y accesos rápidos, con una vista distinta para Administrador, Recepcionista y Limpieza                                                                                            |
| **Usuarios**     | Sistema de roles (Admin, Recepcionista, Limpieza) con permisos granulares                                                                                                                                                                                |
| **Seguridad**    | Token CSRF en toda escritura, permisos por cargo verificados en cada endpoint, bloqueo de intentos fallidos de login por correo e IP, sesiones que se cierran al desactivar al usuario, validación de imágenes por su contenido y cabeceras HTTP seguras |

## Requisitos

| Componente   | Versión                                    |
| ------------ | ------------------------------------------ |
| PHP          | 8.4+ con pdo_mysql, gd, mbstring, fileinfo |
| MariaDB      | 10.4.28+                                   |
| Servidor Web | Apache o Nginx                             |

Para desarrollar (opcional): Composer, para PHPStan, y el cliente `mysql`, para recrear la BD de los tests. La aplicación no necesita Composer en producción.

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/WorkTeam01/HotelFlow.git
cd HotelFlow
```

### 2. Importar la base de datos

```bash
mysql -u root -p < database/db_hotel_flow.sql
```

Opcionalmente, carga los datos de demostración (solo sobre una base recién importada):

```bash
mysql -u root -p db_hotel_flow < database/seed.sql
```

El seeder simula ~30 días de un hotel de 12 habitaciones: estancias con su folio (finalizadas, en casa, con saldo, con salida vencida, reservas y cancelaciones), ventas con pago único, mixto y anuladas, compras en los tres estados, servicios de baño, equipaje (incluidos vencidos) y limpieza del día. Las fechas son relativas al día en que se carga, así que el dashboard siempre muestra actividad reciente.

### 3. Configurar variables de entorno

Copiar el archivo de ejemplo y configurar las credenciales:

```bash
cp .env.example .env
```

Edita el archivo `.env` recién creado con tu configuración de base de datos y la URL de la aplicación.

El teléfono que imprimen los recibos se define en `EMPRESA_TELEFONO`.

### 4. Establecer permisos

```bash
# Unix/Linux/Mac
chmod -R 755 public/uploads/
chmod -R 755 libs/TCPDF-main/

# Windows (como administrador)
icacls "public\uploads" /grant Everyone:F /T
```

### 5. Acceder al sistema

```
http://localhost/HotelFlow/
```

**Credenciales por defecto:** `admin@hotelflow.local` / `admin123` (el campo de login pide correo o número de documento, no un nombre de usuario)

Con los datos de demostración también hay usuarios de los otros roles: `recepcion@hotelflow.local` y `carlos.mendoza@hotelflow.local` (clave `recepcion123`), `limpieza@hotelflow.local` y `rosa.choque@hotelflow.local` (clave `limpieza123`).

> **Importante:** Cambiar las credenciales inmediatamente después del primer acceso.
>
> **Servidor:** el `.htaccess` de la raíz protege `config/`, `models/`, `services/`, `database/` y archivos sensibles; Apache necesita `AllowOverride All`. Al actualizar desde una versión anterior, revisa los pasos de migración en el [CHANGELOG](CHANGELOG.md).

## Arquitectura

El sistema implementa el patrón **MVC (Modelo-Vista-Controlador)**:

```
HotelFlow/
├── config/              # Configuración y conexión BD (Singleton)
├── controllers/         # Lógica de control por módulo
├── models/              # Capa de acceso a datos (PDO)
├── views/               # Templates PHP y layouts
├── services/            # Servicios (Auth, Imágenes, Utilidades)
├── public/              # Assets (CSS, JS, uploads)
├── libs/                # Librerías (TCPDF)
├── tests/               # Tests de caracterización (PHP sin dependencias)
├── .github/             # CI (PHPStan + tests) y Dependabot
└── index.php            # Punto de entrada
```

### Stack Tecnológico

**Backend**

- PHP 8.4+ con arquitectura MVC
- PDO para acceso a datos
- TCPDF 6.10.1 para generación de PDF
- Sistema de sesiones con RBAC

**Frontend**

- Bootstrap 4 + AdminLTE 3 (tema claro único, sin dark mode)
- jQuery 3 + DataTables
- SweetAlert2 + Select2
- Font Awesome 6
- CSS/JS por módulo vía `$module_styles` / `$module_scripts` (sin assets inline)

## Módulos

### Gestión de Habitaciones

- Tipos: Simple, doble, matrimonial, suite
- Estados: Disponible, ocupada, por limpiar, mantenimiento (cambio de estado desde un dropdown de acciones en el listado y en el detalle, con confirmación y auditado)
- Organización jerárquica por pisos
- Sistema de tarifas configurable

### Recepción

- Panel único con tabs: **Hoy** (llegadas, salidas previstas y huéspedes en casa con acción inline), **Mapa** (room rack denso con doble dimensión ocupación + housekeeping) e **Historial**
- Barra de KPIs del día: ocupación %, ADR, ingresos, pendientes y habitaciones sucias
- Nueva reserva en página única con resumen en vivo; check-in/check-out con cobro de saldo por el folio
- Folio de huésped con múltiples cargos y pagos (libro mayor auditable)
- Cambio de habitación con historial y cargo automático de diferencia de tarifa
- Validación de solape de fechas por habitación (anti-overbooking) en UI y servidor
- Liberación automática de reservas no confirmadas (no-show)
- Buscador global de reserva/huésped, recibos PDF y tarjeta de registro imprimible

### Servicios

- **Baño y Limpieza:** Cobro del baño en el libro de pagos o cargo al folio del huésped, ocupación y duración por baño, asignación de tareas con matriz de estados por cargo (la habitación se libera al completar y la recepcionista verifica), precios dinámicos
- **Equipaje:** Control de entrada/salida con folio de pagos (cargo + pago al registrar), estados (almacenado, vencido, retirado, perdido, dañado), alerta de permanencia configurable (`EQUIPAJE_DIAS_ALERTA`), historial por ticket, cambios de estado con confirmación (un retirado es final) y recibos PDF

### Productos

- Catálogo con código, categoría, precios de compra/venta, stock y rangos de inventario (mínimo/máximo)
- Estados **Activo / Inactivo** con activación o desactivación desde el listado, el detalle o las acciones rápidas del formulario
- Detalle en tres tabs: información general, inventario (stock, alertas y movimientos) y precios (rentabilidad frente a umbrales configurables `PRODUCTOS_MARGEN_*`)
- Movimientos de stock trazados (ventas, compras, servicios) con etiqueta e icono por tipo
- Reportes exportables desde el listado (PDF, Excel, CSV, imprimir)

### Sistema Comercial

- Punto de venta en dos columnas (carrito + sidebar de cliente/totales/acciones) con catálogo de productos y clientes por modales
- Pago único o mixto (Efectivo / QR / Otros) con folio de cobro auditable y recibo térmico PDF
- Control de stock automático (se revierte al anular)
- Gestión de compras con indicadores en el listado, selector de productos por nombre o código (o lector de código de barras) y cambio de estado desde el listado y el detalle: el stock entra al inventario al completarlas y solo el Administrador completa o cancela (una compra pendiente no lo modifica)
- Reportes exportables desde el listado (PDF, Excel, CSV, imprimir)

### Dashboard

- Tres vistas según el rol: Administrador (ocupación, ingresos, actividad de 7 días, stock bajo, baños y equipo), Recepcionista (habitaciones, baños y limpieza del día) y Limpieza (sus asignaciones con acciones de estado)
- Mapa de habitaciones por piso con filtros por estado y vocabulario de color único: verde disponible, amarillo ocupada, gris por limpiar, rojo mantenimiento

### Roles y Permisos

| Rol               | Acceso                                                                                               |
| ----------------- | ---------------------------------------------------------------------------------------------------- |
| **Administrador** | Acceso completo; único rol con gestión de usuarios                                                   |
| **Recepcionista** | Habitaciones, huéspedes, check-in/out, ventas, crear y verificar asignaciones de limpieza            |
| **Limpieza**      | Dashboard especializado; avanza solo sus propias asignaciones (pendiente → en progreso → completada) |

## Base de Datos

24 tablas con motor InnoDB y codificación UTF-8 (utf8mb4).

**Tablas principales:** `usuarios`, `habitaciones`, `tipo_habitacion`, `pisos`, `persona`, `recepcion`, `recepcion_movimientos`, `pagos`, `productos`, `categoria`, `venta`, `pagoventa`, `detalleventa`, `compra`, `detallecompra`, `servicio_bano`, `almacenamiento_equipaje`, `asignaciones_limpieza`, `tarifas`, `precio_equipaje`, `bano`, `permiso`, `permiso_usuario`, `intentos_login`

## Contribución

Las contribuciones son bienvenidas. Para colaborar:

1. Haz un fork del repositorio
2. Crea una rama descriptiva: `git checkout -b feature/nueva-funcionalidad`
3. Realiza tus cambios siguiendo las convenciones del proyecto (ver [CLAUDE.md](CLAUDE.md))
4. Comprueba que pasan el análisis estático y los tests (ver abajo)
5. Commit: `git commit -m 'Añadir nueva funcionalidad'`
6. Push: `git push origin feature/nueva-funcionalidad`
7. Abre un Pull Request describiendo el cambio y su motivación

### Análisis estático y tests

```bash
composer install                                 # solo PHPStan
vendor/bin/phpstan analyse --memory-limit=1G     # nivel 1; el baseline congela los errores existentes
php tests/preparar-bd.php                        # recrea db_hotel_flow_test desde database/db_hotel_flow.sql
php tests/run.php                                # tests de caracterización y reglas de dominio (recepción, folio, compras, baño, ventas, equipaje, limpieza, rate-limit del login, hash de contraseñas, CHECKs del esquema, guardas de módulo, consistencia)
php tests/preparar-bd.php --seed                 # lo mismo, cargando además los datos de demostración
php tests/verificar-consistencia.php             # exige que el seed cuadre con los libros mayores
```

Los tests usan las credenciales de `.env` (o `TEST_DB_HOST`, `TEST_DB_USER` y `TEST_DB_PASS`) y solo tocan `db_hotel_flow_test`, nunca la base de datos real. El CI ejecuta la suite y la verificación del seed en cada push y pull request.

Antes de reportar un bug o proponer una funcionalidad, revisa los [issues](https://github.com/WorkTeam01/HotelFlow/issues) existentes.

## Licencia

Este proyecto está distribuido bajo la licencia [MIT](LICENSE). Puedes usarlo, modificarlo y distribuirlo libremente, incluso con fines comerciales, siempre que mantengas el aviso de copyright.

## Historial de cambios

Consulta [CHANGELOG.md](CHANGELOG.md) para el registro detallado de versiones.

---

<div align="center">

**Proyecto Open Source** · Publicado en 2026

Si este proyecto te resulta útil, considera darle una ⭐ en GitHub.

</div>
