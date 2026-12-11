<?php

/** Detección de divergencias entre los libros mayores y sus caches (folio, equipaje, baño, ventas). */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Venta.php';

$pago = new Pago();
$venta = new Venta();
$e = escenario();
$ids = fn($filas, $col) => array_map('intval', array_column($filas ?? [], $col));
$en = fn($filas, $col, $id) => in_array($id, $ids($filas, $col), true);

// --- Recepción ---
$rec = checkIn($e);
$pago->registrarPago($rec, 50, 'Efectivo', $e['idusuario']);
verificar('recepción coherente no se reporta', false, $en($pago->verificarConsistencia(), 'idrecepcion', $rec));
$pdo->prepare('UPDATE recepcion SET montopagado = 999 WHERE idrecepcion = ?')->execute([$rec]);
verificar('recepción con cache alterado se reporta', true, $en($pago->verificarConsistencia(), 'idrecepcion', $rec));
$pdo->prepare('UPDATE recepcion SET montopagado = 50 WHERE idrecepcion = ?')->execute([$rec]); // la BD de pruebas se comparte: no se deja nada roto

// --- Equipaje ---
$precioE = insertar('precio_equipaje', ['tamano' => 'Pequeño', 'precio' => '12.00']);
$equipaje = insertar('almacenamiento_equipaje', [
    'idcliente' => $e['idcliente'], 'idusuario' => $e['idusuario'], 'idpequipaje' => $precioE, 'monto' => '12.00',
]);
$linea = fn(array $f) => insertar('pagos', $f + ['concepto' => 'x', 'idusuario' => $e['idusuario'], 'metodopago' => 'OTROS']);
$linea(['idequipaje' => $equipaje, 'tipo' => 'cargo', 'montototal' => '12.00']);
verificar('equipaje coherente no se reporta', false, $en($pago->verificarConsistenciaEquipaje(), 'idalmacen', $equipaje));
$pdo->prepare('UPDATE almacenamiento_equipaje SET monto = 5 WHERE idalmacen = ?')->execute([$equipaje]);
verificar('equipaje con monto alterado se reporta', true, $en($pago->verificarConsistenciaEquipaje(), 'idalmacen', $equipaje));
$pdo->prepare('UPDATE almacenamiento_equipaje SET monto = 12 WHERE idalmacen = ?')->execute([$equipaje]);

// --- Baño ---
$bano = insertar('bano', ['nombre' => 'zzc' . bin2hex(random_bytes(3)), 'ubicacion' => 'test', 'precio' => '10.00']);
$servicio = insertar('servicio_bano', [
    'idbano' => $bano, 'idusuario' => $e['idusuario'], 'modalidad_cobro' => 'contado', 'total' => '10.00',
    'metodopago' => 'Efectivo', 'pagorecibido' => '10.00', 'cambio' => '0.00', 'estado' => 'finalizado',
    'fecha_fin' => date('Y-m-d H:i:s'),
]);
$linea(['idservicio_bano' => $servicio, 'tipo' => 'cargo', 'montototal' => '10.00']);
$linea(['idservicio_bano' => $servicio, 'tipo' => 'pago', 'montototal' => '10.00', 'metodopago' => 'Efectivo']);
verificar('baño coherente no se reporta', false, $en($pago->verificarConsistenciaBano(), 'idservicio', $servicio));
$pdo->prepare("UPDATE servicio_bano SET estado = 'cancelado', fecha_cancelacion = NOW() WHERE idservicio = ?")->execute([$servicio]);
verificar('baño cancelado sin reversos se reporta', true, $en($pago->verificarConsistenciaBano(), 'idservicio', $servicio));
$pdo->prepare("UPDATE servicio_bano SET estado = 'finalizado', total = 99, pagorecibido = 99 WHERE idservicio = ?")->execute([$servicio]);
verificar('baño con total alterado se reporta', true, $en($pago->verificarConsistenciaBano(), 'idservicio', $servicio));
$pdo->prepare("UPDATE servicio_bano SET total = 10, pagorecibido = 10 WHERE idservicio = ?")->execute([$servicio]);

// --- Ventas ---
$idv = insertar('venta', [
    'idusuario' => $e['idusuario'], 'totalventa' => '20.00', 'fechaventa' => date('Y-m-d'),
    'metodopago' => 'Efectivo', 'pagorecibido' => '20.00', 'cambio' => '0.00', 'estado' => 1,
]);
insertar('detalleventa', ['idventa' => $idv, 'idproducto' => $e['idproducto'], 'cantidad' => 2, 'precioventa' => '10.00', 'descuento' => '0.00']);
$idpv = insertar('pagoventa', ['idventa' => $idv, 'metodopago' => 'Efectivo', 'monto' => '20.00', 'pagorecibido' => '20.00', 'cambio' => '0.00']);
verificar('venta coherente no se reporta', false, $en($venta->verificarConsistencia(), 'idventa', $idv));
$pdo->prepare('UPDATE pagoventa SET monto = 5 WHERE idpagoventa = ?')->execute([$idpv]);
verificar('venta con cobro distinto al total se reporta', true, $en($venta->verificarConsistencia(), 'idventa', $idv));
$pdo->prepare('UPDATE pagoventa SET monto = 20 WHERE idpagoventa = ?')->execute([$idpv]);
$pdo->prepare('UPDATE venta SET estado = 0 WHERE idventa = ?')->execute([$idv]);
verificar('venta anulada con pago vivo se reporta', true, $en($venta->verificarConsistencia(), 'idventa', $idv));
$pdo->prepare('UPDATE pagoventa SET estado = 0 WHERE idpagoventa = ?')->execute([$idpv]);
verificar('venta anulada con pagos anulados no se reporta', false, $en($venta->verificarConsistencia(), 'idventa', $idv));

// --- Un fallo de la consulta no se confunde con "sin divergencias" ---
$romper = function (object $obj, string $prop): void {
    $r = new ReflectionProperty($obj, $prop);
    $r->setValue($obj, 'tabla_inexistente');
};
$romper($pago, 'tabla');
$romper($venta, 'tablaPago');
verificar('consulta fallida de folio devuelve null', null, $pago->verificarConsistencia());
verificar('consulta fallida de equipaje devuelve null', null, $pago->verificarConsistenciaEquipaje());
verificar('consulta fallida de baño devuelve null', null, $pago->verificarConsistenciaBano());
verificar('consulta fallida de ventas devuelve null', null, $venta->verificarConsistencia());

terminar();
