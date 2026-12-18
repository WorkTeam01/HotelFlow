<?php

/** Recepcion::actualizar() revalida el estado tras bloquear la fila, sin depender del controlador. */

require __DIR__ . '/bootstrap.php';

$modelo = new Recepcion();
$e = escenario();
$u = $e['idusuario'];
$obs = fn(int $r) => valor('SELECT observaciones FROM recepcion WHERE idrecepcion = ?', [$r]);

$abierta = checkIn($e);
verificar('en_curso se edita', true, $modelo->actualizar($abierta, ['observaciones' => 'editada']));
verificar('en_curso guardó el cambio', 'editada', $obs($abierta));

$reservada = checkIn($e, $e['hab2'], [
    'estado' => 'reservado',
    'fechaentrada' => date('Y-m-d H:i:s', strtotime('+3 day')),
    'fechasalida_prevista' => date('Y-m-d H:i:s', strtotime('+4 day')),
]);
verificar('reservado se edita', true, $modelo->actualizar($reservada, ['observaciones' => 'reserva']));
verificar('reservado guardó el cambio', 'reserva', $obs($reservada));

verificar('inexistente se rechaza', false, $modelo->actualizar(999999, ['observaciones' => 'x']));

foreach (['finalizado', 'cancelado'] as $estado) {
    $id = insertar('recepcion', [
        'idcliente' => $e['idcliente'], 'idhabitacion' => $e['hab2'], 'idtarifa' => $e['idtarifa'],
        'idusuario' => $u, 'estado' => $estado, 'montototal' => '0.00', 'observaciones' => 'original',
        'fechaentrada' => date('Y-m-d H:i:s', strtotime('-10 day')),
        'fechasalida_prevista' => date('Y-m-d H:i:s', strtotime('-9 day')),
    ]);
    verificar("$estado se rechaza", false, $modelo->actualizar($id, ['observaciones' => 'tarde']));
    verificar("$estado mensaje", 'La estancia está cerrada y no puede editarse.', $modelo->getLastError());
    verificar("$estado no cambia la fila", 'original', $obs($id));
    verificar("$estado no deja transacción abierta", false, Conexion::getInstance()->getConnection()->inTransaction());
}

// Carrera: otro proceso cierra la estancia mientras esta edición espera el bloqueo
$carrera = checkIn($e, $e['hab2']);
$hijo = <<<'PHP'
require %s;
$pdo = Conexion::getInstance()->getConnection();
$pdo->beginTransaction();
$pdo->query('SELECT idrecepcion FROM recepcion WHERE idrecepcion = %d FOR UPDATE')->fetchAll();
echo "bloqueado\n";
usleep(1500000);
$pdo->exec("UPDATE recepcion SET estado = 'finalizado' WHERE idrecepcion = %d");
$pdo->commit();
PHP;
$script = sprintf($hijo, var_export(__DIR__ . '/bootstrap.php', true), $carrera, $carrera);
$proc = proc_open([PHP_BINARY, '-r', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
$linea = trim((string) fgets($pipes[1]));
verificar('el proceso rival tomó el bloqueo', 'bloqueado', $linea);
if ($linea === 'bloqueado') {
    $t = microtime(true);
    $ok = $modelo->actualizar($carrera, ['observaciones' => 'colada']);
    verificar('la edición esperó al cierre', true, microtime(true) - $t > 0.5);
    verificar('edición concurrente rechazada', false, $ok);
    verificar('la estancia cerrada no se editó', null, $obs($carrera));
}
proc_close($proc);

terminar();
