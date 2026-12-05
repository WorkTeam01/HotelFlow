<?php

/**
 * Guardas de módulo: todo endpoint de `controllers/` exige sesión y permiso de módulo.
 *
 * Es un test estático a propósito y por eso no incluye `bootstrap.php`: la regla que
 * protege está en el texto del código (que el endpoint llame a la guarda), no en su
 * comportamiento, así que se comprueba leyendo los archivos. Incluir el bootstrap
 * obligaría a una BD preparada para un test que nunca consulta datos, y lo haría fallar
 * por infraestructura en vez de por una guarda ausente.
 *
 * Formas aceptadas: `requireModuloAjax()`/`requireModuloVista()`, la guarda literal
 * `esAdministrador()` + `puedeAccederModulo()` de los endpoints de contrato dual, y
 * `esAdministrador()` solo en lo que es exclusivo del Administrador (gestión de usuarios,
 * anulación de venta). Cualquier otro endpoint tiene que estar en ENDPOINTS_EXENTOS con
 * su motivo, o el test falla: un endpoint nuevo sin guarda no puede colarse en verde.
 */

$rutaControllers = realpath(__DIR__ . '/../controllers');

/**
 * Exentos de la guarda de módulo. `auth/*` es la propia autenticación (no hay sesión que
 * validar todavía) y los dos de `usuarios` son self-service del usuario ya logueado, la
 * excepción documentada de gestión de usuarios.
 */
const ENDPOINTS_EXENTOS = [
    'controllers/auth/login.php' => 'es la propia autenticación: recibe las credenciales antes de que exista sesión',
    'controllers/auth/logout.php' => 'es la propia autenticación: cierra la sesión y debe funcionar aunque ya no haya una',
    'controllers/usuarios/ajax_cambiar_clave.php' => 'self-service: el usuario logueado cambia su propia clave',
    'controllers/usuarios/procesar_actualizar_imagen.php' => 'self-service: el usuario logueado cambia su propia foto',
];

/** La autenticación no puede exigir sesión a sí misma; el resto sí. */
const SIN_REQUIRE_LOGIN = ['controllers/auth/login.php', 'controllers/auth/logout.php'];

$fallos = [];
$revisados = 0;

foreach (glob($rutaControllers . '/*/*.php') as $archivo) {
    // Las clases *Controller.php no son endpoints: se incluyen desde otro archivo.
    if (str_ends_with($archivo, 'Controller.php')) {
        continue;
    }

    $ruta = 'controllers/' . basename(dirname($archivo)) . '/' . basename($archivo);
    $codigo = file_get_contents($archivo);

    if (!isset(ENDPOINTS_EXENTOS[$ruta])) {
        $revisados++;
        if (!in_array($ruta, SIN_REQUIRE_LOGIN, true) && !str_contains($codigo, 'requireLogin(')) {
            $fallos[] = $ruta . ': sin requireLogin()';
        }

        // `esAdministrador()` cubre las otras dos formas manuales: con `puedeAccederModulo()`
        // es el endpoint de contrato dual, y solo es el exclusivo del Administrador.
        $tieneGuarda = str_contains($codigo, 'requireModuloAjax(')
            || str_contains($codigo, 'requireModuloVista(')
            || str_contains($codigo, 'esAdministrador(');
        if (!$tieneGuarda) {
            $fallos[] = $ruta . ': sin guarda de módulo (requireModuloAjax/Vista ni guarda manual)';
        }
    }
}

// Sin endpoints el test pasaría siempre: casi seguro la ruta quedó mal.
if ($revisados === 0) {
    echo "FALLA no se encontró ningún endpoint en controllers/\n";
    exit(1);
}

echo "Guardas de módulo: $revisados endpoint(s) revisado(s)\n";
foreach ($fallos as $fallo) {
    echo 'FALLA ' . $fallo . "\n";
}

if ($fallos !== []) {
    echo count($fallos) . " problema(s) de guarda\n";
    exit(1);
}

echo "Todo OK\n";
exit(0);
