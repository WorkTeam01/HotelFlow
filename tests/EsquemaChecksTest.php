<?php

/**
 * Restricciones CHECK de red de seguridad del esquema: la BD rechaza stock negativo,
 * montos de folio no positivos, cantidades de detalle no positivas y salidas previstas
 * que no son posteriores a la entrada, aunque el código ya lo valide.
 */

require_once __DIR__ . '/bootstrap.php';

/** Ejecuta el SQL dentro de una transacción que siempre se revierte; true si la BD lo rechazó por CHECK. */
function rechazado(callable $accion): bool
{
    global $pdo;
    $pdo->beginTransaction();
    try {
        $accion();
        return false;
    } catch (PDOException $e) {
        return $e->getCode() === '23000' && str_contains($e->getMessage(), 'CONSTRAINT `chk_');
    } finally {
        $pdo->rollBack();
    }
}

/** Ejecuta el SQL dentro de una transacción revertida; true si la BD lo aceptó. */
function aceptado(callable $accion): bool
{
    global $pdo;
    $pdo->beginTransaction();
    try {
        $accion();
        return true;
    } catch (PDOException $e) {
        return false;
    } finally {
        $pdo->rollBack();
    }
}

/**
 * Cada caso corre en su propia transacción (revertida): crea su escenario con sufijo único,
 * así que no depende del seed ni deja filas.
 */
function caso(callable $f): callable
{
    return function () use ($f) {
        $e = escenario();
        $f($e);
    };
}

$stock = fn(int $inicial, int $resta = 0) => caso(function ($e) use ($inicial, $resta) {
    global $pdo;
    $id = insertar('productos', [
        'idcategoria' => valor('SELECT idcategoria FROM productos WHERE idproducto = ?', [$e['idproducto']]),
        'nombre' => 'prod-' . bin2hex(random_bytes(4)), 'stock' => $inicial, 'precioventa' => 10, 'preciocompra' => 5,
    ]);
    if ($resta) {
        $pdo->exec("UPDATE productos SET stock = stock - $resta WHERE idproducto = $id");
    }
});
verificar('stock negativo en INSERT rechazado', true, rechazado($stock(-1)));
verificar('stock cero aceptado', true, aceptado($stock(0)));
verificar('stock negativo en UPDATE rechazado', true, rechazado($stock(1, 2)));

// pagos.montototal: el reverso copia el monto positivo de la línea que anula
$pago = fn(float $monto, string $tipo = 'pago') => caso(function ($e) use ($monto, $tipo) {
    $r = insertar('recepcion', [
        'idcliente' => $e['idcliente'], 'idhabitacion' => $e['hab1'], 'idusuario' => $e['idusuario'],
        'idtarifa' => $e['idtarifa'], 'metodopago' => 'Efectivo', 'fechaentrada' => '2031-01-10 12:00:00',
        'montototal' => 10, 'estado' => 'cancelado',
    ]);
    insertar('pagos', [
        'idrecepcion' => $r, 'tipo' => $tipo, 'concepto' => 'chk', 'idusuario' => $e['idusuario'],
        'montototal' => $monto, 'metodopago' => 'Efectivo',
    ]);
});
verificar('pago de monto 0 rechazado', true, rechazado($pago(0)));
verificar('pago de monto negativo rechazado', true, rechazado($pago(-5)));
verificar('reverso de monto negativo rechazado', true, rechazado($pago(-5, 'reverso')));
verificar('pago de monto positivo aceptado', true, aceptado($pago(5)));

// detalleventa.cantidad y detallecompra.cantidad
$detVenta = fn(int $cant) => caso(function ($e) use ($cant) {
    $v = insertar('venta', [
        'idusuario' => $e['idusuario'], 'totalventa' => 5, 'fechaventa' => date('Y-m-d'),
        'metodopago' => 'Efectivo', 'pagorecibido' => 5, 'cambio' => 0,
    ]);
    insertar('detalleventa', ['idventa' => $v, 'idproducto' => $e['idproducto'], 'cantidad' => $cant, 'precioventa' => 5]);
});
$detCompra = fn(int $cant) => caso(function ($e) use ($cant) {
    $c = insertar('compra', ['idusuario' => $e['idusuario'], 'totalcompra' => 3, 'fechacompra' => date('Y-m-d')]);
    insertar('detallecompra', ['idcompra' => $c, 'idproducto' => $e['idproducto'], 'cantidad' => $cant, 'preciocompra' => 3]);
});
verificar('detalleventa cantidad 0 rechazada', true, rechazado($detVenta(0)));
verificar('detalleventa cantidad negativa rechazada', true, rechazado($detVenta(-1)));
verificar('detalleventa cantidad 1 aceptada', true, aceptado($detVenta(1)));
verificar('detallecompra cantidad 0 rechazada', true, rechazado($detCompra(0)));
verificar('detallecompra cantidad negativa rechazada', true, rechazado($detCompra(-1)));
verificar('detallecompra cantidad 1 aceptada', true, aceptado($detCompra(1)));

// recepcion.fechasalida_prevista
$estancia = fn(?string $salida) => caso(function ($e) use ($salida) {
    insertar('recepcion', [
        'idcliente' => $e['idcliente'], 'idhabitacion' => $e['hab1'], 'idusuario' => $e['idusuario'],
        'idtarifa' => $e['idtarifa'], 'metodopago' => 'Efectivo', 'fechaentrada' => '2031-01-10 12:00:00',
        'fechasalida_prevista' => $salida, 'montototal' => 10, 'estado' => 'cancelado',
    ]);
});
verificar('salida igual a la entrada rechazada', true, rechazado($estancia('2031-01-10 12:00:00')));
verificar('salida anterior a la entrada rechazada', true, rechazado($estancia('2031-01-09 12:00:00')));
verificar('salida posterior aceptada', true, aceptado($estancia('2031-01-11 12:00:00')));
verificar('salida NULL aceptada', true, aceptado($estancia(null)));

verificar('las transacciones no dejan filas', 0, (int) valor("SELECT COUNT(*) FROM pagos WHERE concepto = 'chk'"));

terminar();
