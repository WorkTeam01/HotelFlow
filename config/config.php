<?php

/**
 * Archivo de configuración principal
 * 
 * Contiene la configuración global de la aplicación, incluyendo
 * parámetros de conexión a la base de datos y configuración general.
 * 
 * @author Sistema de Alojamiento
 * @version 1.0
 */

require_once __DIR__ . '/env.php';

// Configurar zona horaria con valor predeterminado si no está definida
// Única fuente de verdad para la zona horaria de la app: config/conexion.php la reutiliza desde aquí.
$timezone = env('TIMEZONE', 'America/La_Paz');
date_default_timezone_set($timezone);

// Mostrar errores de PHP solo si DEBUG está activo (nunca en producción)
$debug = env('DEBUG', false);
ini_set('display_errors', $debug ? '1' : '0');
error_reporting($debug ? E_ALL : E_ALL & ~E_DEPRECATED & ~E_NOTICE);

return [
    'database' => [
        'host' => env('DB_HOST'),
        'name' => env('DB_NAME'),
        'user' => env('DB_USER'),
        'pass' => env('DB_PASS'),
        'charset' => env('DB_CHARSET')
    ],
    'app' => [
        'timezone' => $timezone,
        'name' => 'Sistema de Alojamiento',
        'url' => env('APP_URL'),
        'debug' => env('DEBUG')
    ],
    'login_rate_limit' => [
        'ventana_minutos' => (int) env('LOGIN_RATE_LIMIT_VENTANA_MINUTOS', 15),
        'max_fallos_identificador' => (int) env('LOGIN_RATE_LIMIT_MAX_FALLOS_IDENTIFICADOR', 5),
        'max_fallos_ip' => (int) env('LOGIN_RATE_LIMIT_MAX_FALLOS_IP', 20),
        'purga_horas' => (int) env('LOGIN_RATE_LIMIT_PURGA_HORAS', 24)
    ],
    'empresa' => [
        'telefono' => env('EMPRESA_TELEFONO', '+591 74691060')
    ],
    'recepcion' => [
        'noshow_horas' => (int) env('RECEPCION_NOSHOW_HORAS', 6)
    ],
    'equipaje' => [
        'dias_alerta' => (int) env('EQUIPAJE_DIAS_ALERTA', 7)
    ],
    'servicios_bano' => [
        'producto_consumible' => env('BANO_PRODUCTO_CONSUMIBLE', 'Rollo de papel'),
        'minutos_alerta' => (int) env('BANO_MINUTOS_ALERTA', 30)
    ],
    'productos' => [
        'margen_alerta' => (int) env('PRODUCTOS_MARGEN_ALERTA', 10),
        'margen_bueno' => (int) env('PRODUCTOS_MARGEN_BUENO', 20)
    ]
];
