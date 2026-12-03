<?php

/** Ventas: precio y total desde la BD, stock bloqueado, pagoventa como ledger y anulación única. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Venta.php';

$venta = new Venta();
$e = escenario();
$p = $e['idproducto']; // stock 10, precioventa 5.00

$stock = fn() => (int) valor('SELECT stock FROM productos WHERE idproducto = ?', [$p]);
$campo = fn($id, $c) => valor("SELECT $c FROM venta WHERE idventa = ?", [$id]);
$pagos = fn($id, $estado = 1) => (int) valor('SELECT COUNT(*) FROM pagoventa WHERE idventa = ? AND estado = ?', [$id, $estado]);
$ventas = fn() => (int) valor('SELECT COUNT(*) FROM venta WHERE idusuario = ?', [$e['idusuario']]);
$datos = fn(array $detalles, array $extra = []) => $extra + [
    'idcliente' => null,
    'idusuario' => $e['idusuario'],
    'totalventa' => 1, // el total del cliente se ignora
    'fechaventa' => date('Y-m-d'),
    'metodopago' => 'Efectivo',
    'pagorecibido' => 20,
    'cambio' => 99, // el cambio del cliente se ignora
    'estado' => 1,
    'detalles' => $detalles,
];

// Pago único en efectivo: precio y total salen de la BD, no del cliente
$id = $venta->crear($datos([['idproducto' => $p, 'cantidad' => 3, 'precioventa' => 1]]));
verificar('venta creada sin cliente', true, (bool) $id);
verificar('idcliente nulo (Consumidor Final)', null, $campo($id, 'idcliente'));
verificar('total desde el precio real', 15.0, (float) $campo($id, 'totalventa'));
verificar('el precio del detalle es el de la BD', 5.0, (float) valor('SELECT precioventa FROM detalleventa WHERE idventa = ?', [$id]));
verificar('el cambio se recalcula', 5.0, (float) $campo($id, 'cambio'));
verificar('descuenta el stock', 7, $stock());
verificar('una línea en pagoventa', 1, $pagos($id));
verificar('cache del método de pago', 'Efectivo', $campo($id, 'metodopago'));
verificar('cache de lo recibido', 20.0, (float) $campo($id, 'pagorecibido'));

// Stock insuficiente: rollback completo
$antes = $ventas();
verificar('stock insuficiente se rechaza', false, $venta->crear($datos([['idproducto' => $p, 'cantidad' => 8]], ['pagorecibido' => 100])));
verificar('mensaje de stock', true, str_starts_with($venta->getLastError(), 'Stock insuficiente'));
verificar('el rechazo no deja cabecera huérfana', $antes, $ventas());
verificar('el rechazo no toca el stock', 7, $stock());
verificar('el rechazo no deja transacción abierta', false, $pdo->inTransaction());
verificar('producto inexistente se rechaza', false, $venta->crear($datos([['idproducto' => 999999, 'cantidad' => 1]])));

// Descuento: dentro del subtotal de la línea
verificar('descuento mayor al subtotal se rechaza', false, $venta->crear($datos([['idproducto' => $p, 'cantidad' => 1, 'descuento' => 6]])));
verificar('descuento negativo se rechaza', false, $venta->crear($datos([['idproducto' => $p, 'cantidad' => 1, 'descuento' => -1]])));
verificar('los rechazos de descuento no tocan el stock', 7, $stock());
$idDesc = $venta->crear($datos([['idproducto' => $p, 'cantidad' => 2, 'descuento' => 2]]));
verificar('descuento válido baja el total', 8.0, (float) $campo($idDesc, 'totalventa'));
verificar('stock tras la venta con descuento', 5, $stock());

// Efectivo insuficiente
verificar('efectivo que no cubre el total se rechaza', false, $venta->crear($datos([['idproducto' => $p, 'cantidad' => 1]], ['pagorecibido' => 4])));
verificar('stock intacto tras el rechazo de pago', 5, $stock());

// Pago mixto: una línea por método y cache derivado
$pagosMixtos = [
    ['metodopago' => 'Efectivo', 'monto' => 4, 'pagorecibido' => 5],
    ['metodopago' => 'QR', 'monto' => 6, 'pagorecibido' => 6],
];
$idMixto = $venta->crear($datos([['idproducto' => $p, 'cantidad' => 2]], ['pagos' => $pagosMixtos]));
verificar('venta mixta creada', true, (bool) $idMixto);
verificar('mixto: cache Mixto', 'Mixto', $campo($idMixto, 'metodopago'));
verificar('mixto: dos líneas en pagoventa', 2, $pagos($idMixto));
verificar('mixto: recibido sumado', 11.0, (float) $campo($idMixto, 'pagorecibido'));
verificar('mixto: cambio solo del efectivo', 1.0, (float) $campo($idMixto, 'cambio'));
verificar('QR no genera cambio', 0.0, (float) valor("SELECT cambio FROM pagoventa WHERE idventa = ? AND metodopago = 'QR'", [$idMixto]));
verificar('stock tras la venta mixta', 3, $stock());

// Los pagos deben sumar exactamente el total real
$antes = $ventas();
$desajuste = [
    ['metodopago' => 'Efectivo', 'monto' => 4, 'pagorecibido' => 4],
    ['metodopago' => 'QR', 'monto' => 4, 'pagorecibido' => 4],
];
verificar('pagos que no suman el total se rechazan', false, $venta->crear($datos([['idproducto' => $p, 'cantidad' => 2]], ['pagos' => $desajuste])));
verificar('pago de monto cero se rechaza', false, $venta->crear($datos([['idproducto' => $p, 'cantidad' => 1]], ['pagos' => [['metodopago' => 'Efectivo', 'monto' => 0, 'pagorecibido' => 0]]])));
verificar('los rechazos de pago no dejan cabecera', $antes, $ventas());
verificar('los rechazos de pago no tocan el stock', 3, $stock());

// Batch de métodos de pago para el listado
$lote = $venta->getMetodosPagoPorVentas([$id, $idMixto]);
verificar('batch: una línea para el pago único', 1, count($lote[$id] ?? []));
verificar('batch: dos líneas para el mixto', 2, count($lote[$idMixto] ?? []));
verificar('batch vacío', [], $venta->getMetodosPagoPorVentas([]));

// Anular: repone el stock una sola vez y desactiva el ledger sin borrarlo
verificar('anular venta', true, $venta->anular($idMixto));
verificar('anular repone el stock', 5, $stock());
verificar('venta en estado 0', 0, (int) $campo($idMixto, 'estado'));
verificar('el ledger se desactiva, no se borra', 2, $pagos($idMixto, 0));
verificar('no queda ninguna línea activa', 0, $pagos($idMixto, 1));
verificar('no se anula dos veces', false, $venta->anular($idMixto));
verificar('la doble anulación no duplica el stock', 5, $stock());
verificar('anular una venta inexistente', false, $venta->anular(999999));
verificar('la anulación no deja transacción abierta', false, $pdo->inTransaction());

terminar();
