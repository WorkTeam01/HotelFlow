<?php

/** Rate-limit de login: umbrales por identificador e IP, normalización, ventana, reinicio por éxito, purga y fail-open. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/IntentoLogin.php';

$config = (require __DIR__ . '/../config/config.php')['login_rate_limit'];
$ventana = (int) $config['ventana_minutos'];
$maxId = (int) $config['max_fallos_identificador'];
$maxIp = (int) $config['max_fallos_ip'];
$purga = (int) $config['purga_horas'];

$marca = bin2hex(random_bytes(4));
$ids = [];
$ips = [];
$nuevoId = function (string $tipo) use ($marca, &$ids) {
    $id = "zzrl-$tipo-$marca@hotelflow.local";
    $ids[] = $id;
    return $id;
};
$poolIps = range(1, 254);
shuffle($poolIps); // sin repetidos: un choque falsearía los conteos por IP
$nuevaIp = function () use (&$ips, &$poolIps) {
    $ip = '203.0.113.' . array_pop($poolIps);
    $ips[] = $ip;
    return $ip;
};
/** Inserta una fila con el intento retrocedido N minutos (SQL directo, sin esperar). */
$filaAntigua = function (string $id, string $ip, int $exitoso, int $minutos) use ($pdo) {
    $pdo->prepare('INSERT INTO intentos_login (identificador, ip, exitoso, intento_en) VALUES (?, ?, ?, NOW() - INTERVAL ? MINUTE)')
        ->execute([$id, $ip, $exitoso, $minutos]);
};
$fallos = function (IntentoLogin $m, string $id, string $ip, int $n) {
    for ($i = 0; $i < $n; $i++) {
        $m->registrar($id, $ip, false);
    }
};

$m = new IntentoLogin();

// --- Umbral por identificador (IP distinta en cada intento para aislar la regla) ---
$id = $nuevoId('umbral');
$fallos($m, $id, $nuevaIp(), $maxId - 1);
verificar('con max-1 fallos el identificador no se bloquea', false, $m->estaBloqueado($id, $nuevaIp()));
$m->registrar($id, $nuevaIp(), false);
verificar('al llegar al máximo de fallos el identificador se bloquea', true, $m->estaBloqueado($id, $nuevaIp()));
verificar('otro identificador no se ve afectado', false, $m->estaBloqueado($nuevoId('otro'), $nuevaIp()));

// --- Normalización ---
$id = $nuevoId('norm');
$fallos($m, '  ' . strtoupper($id) . ' ', $nuevaIp(), $maxId);
verificar('mayúsculas y espacios cuentan como el mismo identificador', true, $m->estaBloqueado($id, $nuevaIp()));
verificar('los fallos se guardan normalizados', $maxId, (int) valor('SELECT COUNT(*) FROM intentos_login WHERE identificador = ?', [$id]));

// --- Bloqueo por IP, independiente del identificador ---
$ip = $nuevaIp();
for ($i = 0; $i < $maxIp - 1; $i++) {
    $m->registrar($nuevoId("ip$i"), $ip, false);
}
$libre = $nuevoId('ip-libre');
verificar('con max-1 fallos la IP no se bloquea', false, $m->estaBloqueado($libre, $ip));
$m->registrar($nuevoId('ip-ultimo'), $ip, false);
verificar('al llegar al máximo la IP se bloquea aunque el identificador esté limpio', true, $m->estaBloqueado($libre, $ip));
verificar('el identificador limpio no se bloquea desde otra IP', false, $m->estaBloqueado($libre, $nuevaIp()));

// --- Un éxito reinicia el conteo del identificador ---
$id = $nuevoId('reinicio');
$ipR = $nuevaIp();
$fallos($m, $id, $ipR, $maxId - 1);
$m->registrar($id, $ipR, true);
verificar('tras un éxito el conteo del identificador vuelve a 0', 0, $m->contarFallosPorIdentificador($id));
$fallos($m, $id, $ipR, $maxId - 1);
verificar('tras el éxito, max-1 fallos nuevos no bloquean', false, $m->estaBloqueado($id, $nuevaIp()));
$m->registrar($id, $ipR, false);
verificar('tras el éxito, N fallos nuevos sí bloquean', true, $m->estaBloqueado($id, $nuevaIp()));
verificar('el reinicio no borra filas', $maxId * 2 - 1 + 1, (int) valor('SELECT COUNT(*) FROM intentos_login WHERE identificador = ?', [$id]));

// --- Un éxito no reinicia el conteo por IP ---
$ipC = $nuevaIp();
for ($i = 0; $i < $maxIp - 1; $i++) {
    $m->registrar($nuevoId("c$i"), $ipC, false);
}
$m->registrar($nuevoId('c-exito'), $ipC, true);
verificar('un éxito no reinicia los fallos de la IP', $maxIp - 1, $m->contarFallosPorIp($ipC));
$m->registrar($nuevoId('c-ultimo'), $ipC, false);
verificar('la IP se bloquea pese al éxito intercalado', true, $m->estaBloqueado($libre, $ipC));

// --- Ventana: fallos fuera de ella no cuentan ---
$id = $nuevoId('ventana');
$ipV = $nuevaIp();
for ($i = 0; $i < $maxId; $i++) {
    $filaAntigua($id, $ipV, 0, $ventana + 5);
}
verificar('fallos anteriores a la ventana no cuentan', 0, $m->contarFallosPorIdentificador($id));
verificar('fallos de la IP anteriores a la ventana no cuentan', 0, $m->contarFallosPorIp($ipV));
verificar('fallos fuera de la ventana no bloquean', false, $m->estaBloqueado($id, $ipV));
$filaAntigua($id, $ipV, 0, max(1, $ventana - 5));
verificar('un fallo dentro de la ventana sí cuenta', 1, $m->contarFallosPorIdentificador($id));

// Un éxito fuera de la ventana no reinicia: los fallos recientes siguen contando.
$id = $nuevoId('exito-viejo');
$filaAntigua($id, $ipV, 1, $ventana + 5);
$fallos($m, $id, $nuevaIp(), 2);
verificar('un éxito fuera de la ventana no reinicia los fallos recientes', 2, $m->contarFallosPorIdentificador($id));

// --- Purga ---
$id = $nuevoId('purga');
$ipP = $nuevaIp();
$filaAntigua($id, $ipP, 0, $purga * 60 + 5);
$filaAntigua($id, $ipP, 0, max(1, $purga * 60 - 60));
$m->registrar($id, $ipP, false);
verificar('antes de purgar existen las 3 filas', 3, (int) valor('SELECT COUNT(*) FROM intentos_login WHERE identificador = ?', [$id]));
verificar('limpiarAntiguos() responde true', true, $m->limpiarAntiguos());
verificar('la purga elimina solo lo anterior a la purga configurada', 2, (int) valor('SELECT COUNT(*) FROM intentos_login WHERE identificador = ?', [$id]));

// --- Fail-open: una consulta que falla no bloquea el login ---
$roto = new IntentoLogin();
$tabla = new ReflectionProperty(IntentoLogin::class, 'tabla');
$tabla->setAccessible(true);
$tabla->setValue($roto, 'zzrl_tabla_inexistente');
$prev = ini_set('error_log', '/dev/null');
verificar('si ambas consultas fallan, no se bloquea', false, $roto->estaBloqueado($nuevoId('roto'), $nuevaIp()));
verificar('el conteo fallido devuelve -1', -1, $roto->contarFallosPorIdentificador($id));
verificar('el error expuesto es genérico', 'Ocurrió un error inesperado. Intente nuevamente.', $roto->getLastError());
ini_set('error_log', $prev === false ? '' : $prev);

// --- Limpieza: solo los identificadores e IPs de este test (SELECT antes del DELETE) ---
$phId = implode(',', array_fill(0, count($ids), '?'));
$phIp = implode(',', array_fill(0, count($ips), '?'));
$cuenta = (int) valor("SELECT COUNT(*) FROM intentos_login WHERE identificador IN ($phId) OR ip IN ($phIp)", array_merge($ids, $ips));
$pdo->prepare("DELETE FROM intentos_login WHERE identificador IN ($phId) OR ip IN ($phIp)")->execute(array_merge($ids, $ips));
echo "Limpieza: $cuenta fila(s) de prueba eliminadas\n";
verificar('no quedan filas de prueba', 0, (int) valor("SELECT COUNT(*) FROM intentos_login WHERE identificador IN ($phId) OR ip IN ($phIp)", array_merge($ids, $ips)));

terminar();
