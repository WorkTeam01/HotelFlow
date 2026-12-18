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
 *
 * Lo mismo vale para las vistas de `views/<modulo>/*.php`: cada una exige `requireLogin()`
 * y una guarda de módulo, y ambas tienen que ir antes de incluir `layouts/header.php`
 * (el header ya emite HTML y un `header('Location')` posterior falla). Los partials
 * (`views/<modulo>/partials/`) no se recorren: solo pintan lo que su vista ya protegió.
 * Se analiza el código sin comentarios, para que un docblock que nombre la guarda no la
 * dé por presente. Una guarda que depende de que cada vista nueva se acuerde de ella
 * es un bug latente; este recorrido es lo que lo hace fallar.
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

/**
 * Directorios de `views/` que no son vistas de módulo, con el motivo de la exención.
 */
const VISTAS_DIRS_EXENTOS = [
    'layouts' => 'plantillas (header, footer, sidebar, session) que incluyen las vistas ya protegidas; session.php define las guardas',
    'dashboard' => 'las incluye index.php, que llama a requireLogin() antes de elegir el dashboard por rol',
    'login' => 'es la pantalla de acceso: debe poder verse sin sesión',
];

/**
 * Vistas sueltas exentas de la guarda de módulo.
 */
const VISTAS_EXENTAS = [
    'views/errors/error.php' => 'página 404 pública a propósito: no muestra datos y debe servirse también sin sesión',
];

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

/** Código PHP sin comentarios: una mención en un docblock no cuenta como guarda. */
function codigoSinComentarios(string $codigo): string
{
    $salida = '';
    foreach (token_get_all($codigo) as $token) {
        if (is_array($token)) {
            if ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT) {
                continue;
            }
            $salida .= $token[1];
        } else {
            $salida .= $token;
        }
    }
    return $salida;
}

/** Posición del primer match de $patron en $codigo, o null si no aparece. */
function primeraPosicion(string $patron, string $codigo): ?int
{
    return preg_match($patron, $codigo, $m, PREG_OFFSET_CAPTURE) === 1 ? $m[0][1] : null;
}

$rutaViews = realpath(__DIR__ . '/../views');
$vistasRevisadas = 0;

foreach (glob($rutaViews . '/*/*.php') as $archivo) {
    $dir = basename(dirname($archivo));
    $ruta = 'views/' . $dir . '/' . basename($archivo);

    if (isset(VISTAS_DIRS_EXENTOS[$dir]) || isset(VISTAS_EXENTAS[$ruta])) {
        continue;
    }

    $vistasRevisadas++;
    $codigo = codigoSinComentarios(file_get_contents($archivo));

    $posLogin = primeraPosicion('/\brequireLogin\(/', $codigo);
    // Las guardas manuales son las negadas (`!$auth->esAdministrador(...)`) o `puedeAccederModulo(`:
    // un `esAdministrador()` suelto solo calcula un booleano y no protege nada.
    $posGuarda = primeraPosicion(
        '/\brequireModulo(?:Vista|Ajax)\(|!\s*\(?\s*\$\w+->(?:esAdministrador|puedeAccederModulo)\(|\$\w+->puedeAccederModulo\(/',
        $codigo
    );
    $posHeader = primeraPosicion('~(?:include|require)(?:_once)?\s*\(?\s*[^;]*layouts/header\.php~', $codigo);

    if ($posLogin === null) {
        $fallos[] = $ruta . ': sin requireLogin()';
    }
    if ($posGuarda === null) {
        $fallos[] = $ruta . ': sin guarda de módulo (requireModuloVista/Ajax ni guarda manual)';
    }
    if ($posHeader !== null) {
        if ($posLogin !== null && $posLogin > $posHeader) {
            $fallos[] = $ruta . ': requireLogin() va después de incluir layouts/header.php';
        }
        if ($posGuarda !== null && $posGuarda > $posHeader) {
            $fallos[] = $ruta . ': la guarda de módulo va después de incluir layouts/header.php';
        }
    }
}

if ($vistasRevisadas === 0) {
    echo "FALLA no se encontró ninguna vista en views/\n";
    exit(1);
}

echo "Guardas de módulo: $revisados endpoint(s) y $vistasRevisadas vista(s) revisado(s)\n";
foreach ($fallos as $fallo) {
    echo 'FALLA ' . $fallo . "\n";
}

if ($fallos !== []) {
    echo count($fallos) . " problema(s) de guarda\n";
    exit(1);
}

echo "Todo OK\n";
exit(0);
