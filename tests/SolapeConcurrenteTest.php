<?php

/**
 * Una reserva confirmada mientras se espera el bloqueo de la habitación debe verse al
 * revisar el solape, tanto al editar fechas como al cambiar de habitación.
 */

require __DIR__ . '/bootstrap.php';

$modelo = new Recepcion();
$fecha = fn(string $cuando) => date('Y-m-d H:i:s', strtotime($cuando));

/** Otro proceso bloquea la habitación, reserva en ella y confirma tras una pausa. */
function reservaRival(array $e, int $hab, string $entrada, string $salida): array
{
    $fila = [
        'idcliente' => $e['idcliente'], 'idhabitacion' => $hab, 'idtarifa' => $e['idtarifa'],
        'idusuario' => $e['idusuario'], 'estado' => 'reservado', 'montototal' => '0.00',
        'fechaentrada' => $entrada, 'fechasalida_prevista' => $salida,
    ];
    $script = sprintf(
        <<<'PHP'
        require %s;
        $pdo = Conexion::getInstance()->getConnection();
        $pdo->beginTransaction();
        $pdo->query('SELECT id_habitacion FROM habitaciones WHERE id_habitacion = %d FOR UPDATE')->fetchAll();
        echo "bloqueado\n";
        usleep(1500000);
        insertar('recepcion', %s);
        $pdo->commit();
        PHP,
        var_export(__DIR__ . '/bootstrap.php', true),
        $hab,
        var_export($fila, true)
    );
    $proc = proc_open([PHP_BINARY, '-r', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    verificar('el proceso rival tomó el bloqueo', 'bloqueado', trim((string) fgets($pipes[1])));
    return [$proc, $pipes];
}

// Editar fechas
$e = escenario();
$id = checkIn($e);
[$proc] = reservaRival($e, $e['hab1'], $fecha('+3 day'), $fecha('+5 day'));
$ok = $modelo->actualizar($id, ['fechasalida_prevista' => $fecha('+4 day')]);
proc_close($proc);
verificar('alargar sobre una reserva recién confirmada se rechaza', false, $ok);

// Cambiar de habitación
$e = escenario();
$id = checkIn($e);
[$proc] = reservaRival($e, $e['hab2'], $fecha('+2 hour'), $fecha('+2 day'));
$ok = $modelo->cambiarHabitacion($id, $e['hab2'], $e['idusuario']);
proc_close($proc);
verificar('mover a una habitación recién reservada se rechaza', false, $ok);
verificar('la estancia sigue en su habitación', $e['hab1'], (int) valor('SELECT idhabitacion FROM recepcion WHERE idrecepcion = ?', [$id]));

terminar();
