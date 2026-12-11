<?php

/** Liberación de la habitación al completar o verificar una limpieza, y unicidad de la estancia en curso. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/AsignacionLimpieza.php';

$limpieza = new AsignacionLimpieza();
$estadoHab = fn($id) => valor('SELECT estado FROM habitaciones WHERE id_habitacion = ?', [$id]);
$fijarHab = fn($id, $estado) => $pdo->prepare('UPDATE habitaciones SET estado = ? WHERE id_habitacion = ?')->execute([$estado, $id]);
$asignar = fn(array $e, int $hab, string $estado = 'pendiente') => insertar('asignaciones_limpieza', [
    'idusuario' => $e['idusuario'],
    'idhabitacion' => $hab,
    'fecha' => date('Y-m-d'),
    'hora' => date('H:i:s'),
    'estado' => $estado,
]);

// --- Completar libera una habitación por limpiar ---
$e = escenario();
$fijarHab($e['hab1'], 'limpieza');
$a = $asignar($e, $e['hab1']);
verificar('completar una limpieza se acepta', true, $limpieza->actualizarEstado($a, 'completada'));
verificar('completar libera la habitación por limpiar', 'disponible', $estadoHab($e['hab1']));

// --- Verificar tras completar no altera una habitación que ya se volvió a ocupar ---
$id = checkIn($e);
verificar('la habitación liberada admite una nueva estancia', 'ocupada', $estadoHab($e['hab1']));
verificar('verificar una limpieza ya completada se acepta', true, $limpieza->actualizarEstado($a, 'verificada'));
verificar('verificar no libera una habitación ocupada', 'ocupada', $estadoHab($e['hab1']));
verificar('la estancia sigue en curso', 'en_curso', valor('SELECT estado FROM recepcion WHERE idrecepcion = ?', [$id]));

// --- Verificar directo sobre una habitación ocupada o en mantenimiento ---
$e2 = escenario();
$id2 = checkIn($e2);
$a2 = $asignar($e2, $e2['hab1']);
$limpieza->actualizarEstado($a2, 'verificada');
verificar('verificar con huésped dentro deja la habitación ocupada', 'ocupada', $estadoHab($e2['hab1']));

$fijarHab($e2['hab2'], 'mantenimiento');
$a3 = $asignar($e2, $e2['hab2']);
$limpieza->actualizarEstado($a3, 'verificada');
verificar('verificar no saca una habitación de mantenimiento', 'mantenimiento', $estadoHab($e2['hab2']));

// --- Una asignación verificada es definitiva ---
verificar('una verificada no se reabre', false, $limpieza->actualizarEstado($a3, 'pendiente'));

// --- La BD rechaza dos estancias en curso en la misma habitación ---
$e3 = escenario();
checkIn($e3);
$duplicada = false;
try {
    insertar('recepcion', [
        'idcliente' => $e3['idcliente'],
        'idhabitacion' => $e3['hab1'],
        'idtarifa' => $e3['idtarifa'],
        'idusuario' => $e3['idusuario'],
        'metodopago' => 'Efectivo',
        'fechaentrada' => date('Y-m-d H:i:s'),
        'montototal' => '0.00',
        'estado' => 'en_curso',
    ]);
} catch (PDOException $ex) {
    $duplicada = ($ex->errorInfo[1] ?? 0) === 1062;
}
verificar('la BD rechaza una segunda estancia en curso en la habitación', true, $duplicada);

$reserva = insertar('recepcion', [
    'idcliente' => $e3['idcliente'],
    'idhabitacion' => $e3['hab1'],
    'idtarifa' => $e3['idtarifa'],
    'idusuario' => $e3['idusuario'],
    'metodopago' => 'Efectivo',
    'fechaentrada' => date('Y-m-d H:i:s', strtotime('+5 day')),
    'montototal' => '0.00',
    'estado' => 'reservado',
]);
verificar('una reserva futura sí convive con la estancia en curso', true, $reserva > 0);

terminar();
