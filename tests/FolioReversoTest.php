<?php

/** Reversos del folio de recepción: la línea original se valida y el monto es el íntegro. */

require __DIR__ . '/bootstrap.php';

$pago = new Pago();
$e = escenario();
$id = checkIn($e);
$otra = checkIn($e, $e['hab2']);

$cargo = $pago->registrarCargo($id, 20, 'Minibar', $e['idusuario']);
$abono = $pago->registrarPago($id, 100, 'Efectivo', $e['idusuario']);
$ajeno = $pago->registrarPago($otra, 30, 'QR', $e['idusuario']);
$u = $e['idusuario'];

$cache = fn(int $r) => [
    (float) valor('SELECT montototal FROM recepcion WHERE idrecepcion = ?', [$r]),
    (float) valor('SELECT montopagado FROM recepcion WHERE idrecepcion = ?', [$r]),
];
$antes = $cache($id);
$lineas = (int) valor('SELECT COUNT(*) FROM pagos WHERE idrecepcion = ?', [$id]);

verificar('reverso parcial se rechaza', false, $pago->registrarLinea($id, 'reverso', 'x', 40, 'Efectivo', $u, $abono));
verificar('mensaje del reverso parcial', 'El reverso debe ser por el monto íntegro de la línea original.', $pago->getLastError());
verificar('reverso mayor se rechaza', false, $pago->registrarLinea($id, 'reverso', 'x', 100.01, 'Efectivo', $u, $abono));
verificar('reverso de línea ajena se rechaza', false, $pago->registrarLinea($id, 'reverso', 'x', 30, 'QR', $u, $ajeno));
verificar('mensaje de línea ajena', 'La línea a reversar no pertenece a esta recepción.', $pago->getLastError());
verificar('reverso de línea inexistente se rechaza', false, $pago->registrarLinea($id, 'reverso', 'x', 10, 'Efectivo', $u, 999999));
verificar('mensaje de línea inexistente', 'La línea a reversar no pertenece a esta recepción.', $pago->getLastError());
verificar('no se escribió ninguna línea', $lineas, (int) valor('SELECT COUNT(*) FROM pagos WHERE idrecepcion = ?', [$id]));
verificar('cache intacto tras los rechazos', $antes, $cache($id));

$rev = $pago->registrarLinea($id, 'reverso', 'Anula abono', 100, 'Efectivo', $u, $abono);
verificar('reverso exacto pasa', true, (bool) $rev);
verificar('cache montopagado tras el reverso', 0.0, $cache($id)[1]);

verificar('doble reverso se rechaza', false, $pago->registrarLinea($id, 'reverso', 'otra vez', 100, 'Efectivo', $u, $abono));
verificar('mensaje de doble reverso', 'La línea ya fue reversada.', $pago->getLastError());
verificar('reverso de un reverso se rechaza', false, $pago->registrarLinea($id, 'reverso', 'x', 100, 'Efectivo', $u, $rev));
verificar('mensaje de reverso de reverso', 'Un reverso no puede reversarse.', $pago->getLastError());

verificar('reverso exacto de cargo pasa', true, (bool) $pago->registrarLinea($id, 'reverso', 'Anula minibar', 20, 'OTROS', $u, $cargo));
verificar('cache montototal tras reversar el cargo', 150.0, $cache($id)[0]);
verificar('verificarConsistencia sin divergencias', [], $pago->verificarConsistencia());

terminar();
