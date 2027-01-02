<?php

/** Un equipaje retirado no cambia de estado, aunque la petición ya haya pasado la comprobación previa. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/AlmacenamientoEquipaje.php';

$modelo = new AlmacenamientoEquipaje();
$e = escenario();
$precio = insertar('precio_equipaje', ['tamano' => 'Mediano', 'precio' => '5.00']);
$id = insertar('almacenamiento_equipaje', [
    'idcliente' => $e['idcliente'], 'idusuario' => $e['idusuario'], 'idpequipaje' => $precio, 'monto' => '0.00',
]);
$estado = fn() => valor('SELECT estado FROM almacenamiento_equipaje WHERE idalmacen = ?', [$id]);

verificar('almacenado pasa a retirado', true, $modelo->cambiarEstado($id, 'retirado'));
verificar('retirado no pasa a perdido', false, $modelo->cambiarEstado($id, 'perdido'));
verificar('sigue retirado', 'retirado', $estado());

// La tabla de pruebas se comparte: sin líneas de folio esta fila descuadraría la consistencia
$pdo->prepare('DELETE FROM almacenamiento_equipaje WHERE idalmacen = ?')->execute([$id]);

terminar();
