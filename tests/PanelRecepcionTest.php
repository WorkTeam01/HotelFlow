<?php

/** Salidas atrasadas en el panel e ingresos del día según lo cobrado, no lo cargado. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Dashboard.php';

$modelo = new Recepcion();
$ingresos = fn() => (float) (new Dashboard())->getIngresosTotalesHoy()['desglose']['recepcion'];
$e = escenario();

$antes = $modelo->getKpisDia()['salidas_pendientes'];
$cobradoAntes = $ingresos();

// Estancia de ayer con salida vencida ayer
$id = checkIn($e, null, [
    'fechaentrada' => date('Y-m-d H:i:s', strtotime('-2 day')),
    'fechasalida_prevista' => date('Y-m-d H:i:s', strtotime('-1 day')),
]);
verificar('la salida atrasada figura pendiente', true, in_array($id, array_column($modelo->getSalidasHoy(), 'idrecepcion'), false));
verificar('y cuenta en el KPI', $antes + 1, $modelo->getKpisDia()['salidas_pendientes']);

$pago = new Pago();
$pago->registrarCargo($id, 150, 'HOSPEDAJE', $e['idusuario']);
verificar('un cargo sin cobrar no es ingreso', $cobradoAntes, $ingresos());
$pago->registrarPago($id, 60, 'Efectivo', $e['idusuario']);
verificar('lo cobrado hoy es ingreso aunque la estancia sea anterior', $cobradoAntes + 60, $ingresos());

terminar();
