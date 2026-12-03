<?php

/** Servicio de baño: cobro desde el precio real, contado o folio, insumo, cancelación con reversos y ocupación. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/ServicioBano.php';

$config = require __DIR__ . '/../config/config.php';
$nombreInsumo = $config['servicios_bano']['producto_consumible'];

$e = escenario();
$sb = new ServicioBano();
$u = bin2hex(random_bytes(3));

// El insumo se busca por nombre (UNIQUE): se reutiliza si ya existe y se fija su stock
$idInsumo = valor('SELECT idproducto FROM productos WHERE nombre = ?', [$nombreInsumo]);
if ($idInsumo === false) {
    $idInsumo = insertar('productos', [
        'idcategoria' => valor('SELECT idcategoria FROM categoria LIMIT 1'),
        'codigo' => "I$u",
        'nombre' => $nombreInsumo,
        'stock' => 10,
        'precioventa' => '1.00',
        'preciocompra' => '1.00',
    ]);
}
$idInsumo = (int) $idInsumo;
$pdo->prepare('UPDATE productos SET stock = 10, estado = 1 WHERE idproducto = ?')->execute([$idInsumo]);

$stock = fn() => (int) valor('SELECT stock FROM productos WHERE idproducto = ?', [$idInsumo]);
$nuevoBano = fn(string $precio) => insertar('bano', ['nombre' => "B$u" . bin2hex(random_bytes(2)), 'ubicacion' => 'Test', 'precio' => $precio]);
$servicio = fn($id, $campo) => valor("SELECT $campo FROM servicio_bano WHERE idservicio = ?", [$id]);
$lineas = fn($id, $tipo) => (int) valor('SELECT COUNT(*) FROM pagos WHERE idservicio_bano = ? AND tipo = ?', [$id, $tipo]);
$datos = fn(int $idbano, array $extra = []) => $extra + [
    'idbano' => $idbano,
    'idcliente' => $e['idcliente'],
    'tipo_cliente' => 'Publico',
    'metodopago' => 'Efectivo',
    'pagorecibido' => '10',
    'observaciones' => '',
];

// Contado: el total sale de bano.precio, el cambio del pago recibido
$b1 = $nuevoBano('5.00');
$r = $sb->registrar($datos($b1, ['pagorecibido' => '20']), $e['idusuario']);
verificar('alta al contado', true, (bool) $r);
$id1 = (int) $r['idservicio'];
verificar('total desde bano.precio', 5.0, (float) $servicio($id1, 'total'));
verificar('cambio = recibido - total', 15.0, (float) $servicio($id1, 'cambio'));
verificar('nace iniciado', 'iniciado', $servicio($id1, 'estado'));
verificar('descuenta el insumo', 9, $stock());
verificar('cargo en el ledger', 1, $lineas($id1, 'cargo'));
verificar('pago en el ledger', 1, $lineas($id1, 'pago'));

// Baño ocupado
verificar('baño en uso se rechaza', false, $sb->registrar($datos($b1), $e['idusuario']));
verificar('mensaje del baño en uso', 'El baño está en uso.', $sb->getLastError());
verificar('el rechazo no descuenta insumo', 9, $stock());
verificar('el rechazo no deja transacción abierta', false, $pdo->inTransaction());

// El UNIQUE de bano_en_uso corta aunque se salte el lock aplicativo
try {
    $pdo->prepare("INSERT INTO servicio_bano (idbano, idusuario, total, metodopago, pagorecibido, cambio, estado) VALUES (?, ?, 0, 'Efectivo', 0, 0, 'iniciado')")
        ->execute([$b1, $e['idusuario']]);
    $duplicado = false;
} catch (PDOException $ex) {
    $duplicado = ($ex->errorInfo[1] ?? 0) === 1062;
}
verificar('UNIQUE impide dos servicios iniciados en el mismo baño', true, $duplicado);

// Pago insuficiente
$b2 = $nuevoBano('8.00');
verificar('pago que no cubre el total se rechaza', false, $sb->registrar($datos($b2, ['pagorecibido' => '3']), $e['idusuario']));
verificar('rechazo por pago no descuenta insumo', 9, $stock());
verificar('no queda servicio huérfano', 0, (int) valor('SELECT COUNT(*) FROM servicio_bano WHERE idbano = ?', [$b2]));

// Solo en efectivo el recibido puede exceder el total: con QR se cobra el total exacto
$r = $sb->registrar($datos($b2, ['metodopago' => 'QR', 'pagorecibido' => '50']), $e['idusuario']);
$idQr = (int) $r['idservicio'];
verificar('QR cobra el total exacto', 8.0, (float) $servicio($idQr, 'pagorecibido'));
verificar('QR sin cambio', 0.0, (float) $servicio($idQr, 'cambio'));

// Baño en mantenimiento
$b3 = $nuevoBano('5.00');
$pdo->prepare("UPDATE bano SET estado = 'mantenimiento' WHERE idbano = ?")->execute([$b3]);
verificar('baño en mantenimiento se rechaza', false, $sb->registrar($datos($b3), $e['idusuario']));

// Precio cero: sin movimientos de dinero, pero sí consume insumo
$b0 = $nuevoBano('0.00');
$antes = $stock();
$r = $sb->registrar($datos($b0, ['pagorecibido' => '0']), $e['idusuario']);
$idCero = (int) $r['idservicio'];
verificar('baño gratis se registra', true, (bool) $r);
verificar('baño gratis no genera líneas', 0, (int) valor('SELECT COUNT(*) FROM pagos WHERE idservicio_bano = ?', [$idCero]));
verificar('baño gratis consume insumo', $antes - 1, $stock());

// Sin insumo no se vende el servicio
$pdo->prepare('UPDATE productos SET stock = 0 WHERE idproducto = ?')->execute([$idInsumo]);
$b4 = $nuevoBano('5.00');
verificar('sin insumo se rechaza', false, $sb->registrar($datos($b4), $e['idusuario']));
verificar('sin insumo no queda servicio', 0, (int) valor('SELECT COUNT(*) FROM servicio_bano WHERE idbano = ?', [$b4]));
$pdo->prepare('UPDATE productos SET stock = 10 WHERE idproducto = ?')->execute([$idInsumo]);

// Cancelar desde iniciado: reversos (pago y cargo) y reposición del insumo
$antes = $stock();
verificar('cancelar exige motivo', false, $sb->cancelar($id1, $e['idusuario'], false, '  '));
verificar('cancelar iniciado', true, $sb->cancelar($id1, $e['idusuario'], false, 'Error de registro'));
verificar('estado cancelado', 'cancelado', $servicio($id1, 'estado'));
verificar('reversos: uno por línea viva', 2, $lineas($id1, 'reverso'));
verificar('cancelar desde iniciado repone el insumo', $antes + 1, $stock());
verificar('stock_repuesto marcado', 1, (int) $servicio($id1, 'stock_repuesto'));
verificar('no se cancela dos veces', false, $sb->cancelar($id1, $e['idusuario'], true, 'otra vez'));
verificar('la doble cancelación no duplica reversos', 2, $lineas($id1, 'reverso'));
verificar('cancelar libera el baño', 0, (int) valor("SELECT COUNT(*) FROM servicio_bano WHERE idbano = ? AND estado = 'iniciado'", [$b1]));

// Finalizar y cancelar un finalizado: solo Administrador y sin reponer insumo
$r = $sb->registrar($datos($b1), $e['idusuario']);
$id2 = (int) $r['idservicio'];
verificar('finalizar', true, $sb->finalizar($id2, $e['idusuario'], false));
verificar('estado finalizado', 'finalizado', $servicio($id2, 'estado'));
verificar('no se finaliza dos veces', false, $sb->finalizar($id2, $e['idusuario'], false));
$antes = $stock();
verificar('recepcionista no cancela un finalizado', false, $sb->cancelar($id2, $e['idusuario'], false, 'No debería'));
verificar('el rechazo deja el estado', 'finalizado', $servicio($id2, 'estado'));
verificar('administrador cancela un finalizado', true, $sb->cancelar($id2, $e['idusuario'], true, 'Corrección'));
verificar('cancelar desde finalizado no repone el insumo', $antes, $stock());
verificar('stock_repuesto en 0', 0, (int) $servicio($id2, 'stock_repuesto'));
verificar('un cancelado no se finaliza', false, $sb->finalizar($id2, $e['idusuario'], true));

// Folio: el cargo suma al cache de la estancia, el huésped sale de la estancia y no hay pago
$idrec = checkIn($e);
$montoAntes = (float) valor('SELECT montototal FROM recepcion WHERE idrecepcion = ?', [$idrec]);
$pagadoAntes = (float) valor('SELECT montopagado FROM recepcion WHERE idrecepcion = ?', [$idrec]);
$b5 = $nuevoBano('7.00');
$r = $sb->registrar($datos($b5, ['modalidad_cobro' => 'folio', 'idrecepcion' => $idrec, 'idcliente' => 999999]), $e['idusuario']);
verificar('alta a folio', true, (bool) $r);
$idFolio = (int) $r['idservicio'];
verificar('folio: huésped tomado de la estancia', (int) $e['idcliente'], (int) $servicio($idFolio, 'idcliente'));
verificar('folio: tipo Huesped', 'Huesped', $servicio($idFolio, 'tipo_cliente'));
verificar('folio: sin método de pago', null, $servicio($idFolio, 'metodopago'));
verificar('folio: una línea de cargo', 1, $lineas($idFolio, 'cargo'));
verificar('folio: ninguna línea de pago', 0, $lineas($idFolio, 'pago'));
verificar('folio suma al total de la estancia', $montoAntes + 7.0, (float) valor('SELECT montototal FROM recepcion WHERE idrecepcion = ?', [$idrec]));
verificar('folio no toca lo pagado', $pagadoAntes, (float) valor('SELECT montopagado FROM recepcion WHERE idrecepcion = ?', [$idrec]));

verificar('folio exige estancia', false, $sb->registrar($datos($nuevoBano('7.00'), ['modalidad_cobro' => 'folio']), $e['idusuario']));
$e2 = escenario();
$idRecAjena = checkIn($e2);
$pdo->prepare("UPDATE recepcion SET estado = 'cancelado' WHERE idrecepcion = ?")->execute([$idRecAjena]);
verificar('folio sobre estancia no en curso se rechaza', false, $sb->registrar($datos($nuevoBano('7.00'), ['modalidad_cobro' => 'folio', 'idrecepcion' => $idRecAjena]), $e['idusuario']));

// Cancelar un cargo a folio revierte el cache de la estancia
verificar('cancelar servicio a folio', true, $sb->cancelar($idFolio, $e['idusuario'], false, 'Cargo duplicado'));
verificar('folio: reverso del cargo', 1, $lineas($idFolio, 'reverso'));
verificar('folio vuelve al total anterior', $montoAntes, (float) valor('SELECT montototal FROM recepcion WHERE idrecepcion = ?', [$idrec]));

// Los campos de dinero no se editan: actualizar solo toca observaciones
$r = $sb->registrar($datos($nuevoBano('5.00')), $e['idusuario']);
$idEd = (int) $r['idservicio'];
verificar('actualizar observaciones', true, $sb->actualizar($idEd, ['observaciones' => 'nota', 'total' => 999, 'estado' => 'finalizado']));
verificar('actualizar no cambia el total', 5.0, (float) $servicio($idEd, 'total'));
verificar('actualizar no cambia el estado', 'iniciado', $servicio($idEd, 'estado'));
verificar('actualizar guarda la nota', 'nota', $servicio($idEd, 'observaciones'));
verificar('un cancelado no se edita', false, $sb->actualizar($id1, ['observaciones' => 'x']));

terminar();
