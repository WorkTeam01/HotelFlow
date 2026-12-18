<?php

/**
 * Propiedad de registros (IDOR): un no-administrador solo ve ventas y compras propias.
 *
 * Sin BD a propósito (no incluye `bootstrap.php`): el helper es puro y la segunda parte
 * es estática, como GuardasModuloTest. Lo que se protege es que las tres vistas sigan
 * delegando en el helper y no vuelva a aparecer una comparación inline que diverja.
 */

require_once __DIR__ . '/../services/AuthorizationService.php';

$fallos = 0;

function verificarPropiedad(string $nombre, $esperado, $real): void
{
    global $fallos;
    $ok = $esperado === $real;
    echo ($ok ? 'OK    ' : 'FALLA ') . $nombre . ($ok ? '' : ': esperado ' . var_export($esperado, true) . ', real ' . var_export($real, true)) . "\n";
    if (!$ok) {
        $fallos++;
    }
}

$puede = fn(array $r, $sesion, bool $admin) => AuthorizationService::puedeVerRegistroPropio($r, $sesion, $admin);

verificarPropiedad('admin ve un registro ajeno', true, $puede(['idusuario' => 7], 5, true));
verificarPropiedad('no-admin ve el propio', true, $puede(['idusuario' => 5], 5, false));
verificarPropiedad('no-admin no ve el ajeno', false, $puede(['idusuario' => 7], 5, false));
verificarPropiedad('string de BD contra int de sesión', true, $puede(['idusuario' => '5'], 5, false));
verificarPropiedad('int de BD contra string de sesión', true, $puede(['idusuario' => 5], '5', false));
verificarPropiedad('string distinto no coincide', false, $puede(['idusuario' => '50'], 5, false));
verificarPropiedad('registro sin idusuario: no-admin no lo ve', false, $puede([], 5, false));
verificarPropiedad('idusuario null: no-admin no lo ve', false, $puede(['idusuario' => null], 5, false));
verificarPropiedad('registro sin idusuario: admin lo ve', true, $puede([], 5, true));
verificarPropiedad('sesión 0 y registro sin dueño no coinciden', false, $puede([], 0, false));
verificarPropiedad('sesión 0 y dueño 0 no coinciden', false, $puede(['idusuario' => 0], 0, false));
verificarPropiedad('sesión vacía no coincide', false, $puede(['idusuario' => 5], '', false));

// Las tres vistas deben usar el helper y no comparar idusuario a mano.
$vistas = ['views/ventas/show.php', 'views/ventas/recibo.php', 'views/compras/show.php'];
foreach ($vistas as $vista) {
    $codigo = file_get_contents(__DIR__ . '/../' . $vista);
    verificarPropiedad("$vista llama al helper", 1, preg_match('/AuthorizationService::puedeVerRegistroPropio\s*\(/', $codigo));
    verificarPropiedad("$vista sin comparación inline de idusuario", 0, preg_match('/\[\'idusuario\'\]\s*(!==?|===?)/', $codigo));
}

echo $fallos === 0 ? "Todo OK\n" : "$fallos fallo(s)\n";
exit($fallos === 0 ? 0 : 1);
