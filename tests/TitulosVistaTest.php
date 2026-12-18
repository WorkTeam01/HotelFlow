<?php

/**
 * Título de la pestaña: toda vista que incluye `layouts/header.php` declara `$page_title`
 * antes del include, para que la pestaña del navegador no muestre solo el nombre de la app.
 *
 * Test estático y sin BD, como GuardasModuloTest: la regla está en el texto del código.
 * Se analiza el código sin comentarios para que una mención en un docblock no cuente.
 * Exentos: los partials (no se recorren), `layouts/` (es el propio header), `login/` y
 * `errors/` (tienen su propio `<title>`), `dashboard/` (los incluye `index.php`, que
 * declara el título una vez) y las páginas imprimibles que no usan el header.
 */

const DIRS_EXENTOS = ['layouts', 'login', 'errors', 'dashboard'];

function sinComentarios(string $codigo): string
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

function posicion(string $patron, string $codigo): ?int
{
    return preg_match($patron, $codigo, $m, PREG_OFFSET_CAPTURE) === 1 ? $m[0][1] : null;
}

$patronTitulo = '/\$page_title\s*=\s*\'[^\']+\'\s*;/';
$patronHeader = '~(?:include|require)(?:_once)?\s*\(?\s*[^;]*layouts/header\.php~';
$fallos = [];
$revisadas = 0;

foreach (glob(__DIR__ . '/../views/*/*.php') as $archivo) {
    $dir = basename(dirname($archivo));
    if (in_array($dir, DIRS_EXENTOS, true)) {
        continue;
    }
    $ruta = 'views/' . $dir . '/' . basename($archivo);
    $codigo = sinComentarios(file_get_contents($archivo));

    $posHeader = posicion($patronHeader, $codigo);
    if ($posHeader === null) {
        continue;
    }
    $revisadas++;
    $posTitulo = posicion($patronTitulo, $codigo);
    if ($posTitulo === null) {
        $fallos[] = $ruta . ': no declara $page_title';
    } elseif ($posTitulo > $posHeader) {
        $fallos[] = $ruta . ': $page_title va después de incluir layouts/header.php';
    }
}

if ($revisadas === 0) {
    echo "FALLA no se encontró ninguna vista con header en views/\n";
    exit(1);
}

$index = sinComentarios(file_get_contents(__DIR__ . '/../index.php'));
$posHeader = posicion($patronHeader, $index);
$posTitulo = posicion($patronTitulo, $index);
if ($posHeader === null || $posTitulo === null || $posTitulo > $posHeader) {
    $fallos[] = 'index.php: debe declarar $page_title antes de incluir el header del dashboard';
}

echo "Títulos de vista: $revisadas vista(s) con header revisada(s)\n";
foreach ($fallos as $fallo) {
    echo 'FALLA ' . $fallo . "\n";
}
if ($fallos !== []) {
    echo count($fallos) . " vista(s) sin título\n";
    exit(1);
}
echo "Todo OK\n";
exit(0);
