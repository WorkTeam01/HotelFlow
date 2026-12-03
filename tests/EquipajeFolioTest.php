<?php

/** Equipaje: el monto sale del precio real, el alta escribe cargo y pago en el folio, y el ticket es consecutivo. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/AlmacenamientoEquipaje.php';

$eq = new AlmacenamientoEquipaje();
$e = escenario();

$precio = insertar('precio_equipaje', ['tamano' => 'Mediano', 'descripcion' => 'Test', 'precio' => '12.50', 'estado' => 1]);
$precioInactivo = insertar('precio_equipaje', ['tamano' => 'Grande', 'descripcion' => 'Test inactivo', 'precio' => '30.00', 'estado' => 0]);

$campo = fn($id, $c) => valor("SELECT $c FROM almacenamiento_equipaje WHERE idalmacen = ?", [$id]);
$lineas = fn($id, $tipo) => (int) valor('SELECT COUNT(*) FROM pagos WHERE idequipaje = ? AND tipo = ?', [$id, $tipo]);
$total = fn() => (int) valor('SELECT COUNT(*) FROM almacenamiento_equipaje WHERE idusuario = ?', [$e['idusuario']]);
$datos = fn(array $extra = []) => $extra + [
    'idcliente' => $e['idcliente'],
    'idusuario' => $e['idusuario'],
    'idpequipaje' => $precio,
    'cantidad_piezas' => 2,
    'descripcion' => 'Dos maletas',
    'metodopago' => 'Efectivo',
    'monto' => 1, // el monto del cliente se ignora
];

// Alta: monto = precio real × piezas, y folio de dos líneas
$id = $eq->crear($datos());
verificar('equipaje creado', true, (bool) $id);
verificar('monto desde el precio real', 25.0, (float) $campo($id, 'monto'));
verificar('estado inicial almacenado', 'almacenado', $campo($id, 'estado'));
verificar('una línea de cargo', 1, $lineas($id, 'cargo'));
verificar('una línea de pago', 1, $lineas($id, 'pago'));
verificar('cargo por el monto calculado', 25.0, (float) valor("SELECT montototal FROM pagos WHERE idequipaje = ? AND tipo = 'cargo'", [$id]));
verificar('pago por el monto calculado', 25.0, (float) valor("SELECT montototal FROM pagos WHERE idequipaje = ? AND tipo = 'pago'", [$id]));
verificar('el cargo va como OTROS', 'OTROS', valor("SELECT metodopago FROM pagos WHERE idequipaje = ? AND tipo = 'cargo'", [$id]));
verificar('el pago lleva el método elegido', 'Efectivo', valor("SELECT metodopago FROM pagos WHERE idequipaje = ? AND tipo = 'pago'", [$id]));
verificar('el folio no se mezcla con recepción ni baño', 0, (int) valor('SELECT COUNT(*) FROM pagos WHERE idequipaje = ? AND (idrecepcion IS NOT NULL OR idservicio_bano IS NOT NULL)', [$id]));
verificar('getByEquipaje devuelve el folio', 2, count((new Pago())->getByEquipaje($id)));

// Piezas: mínimo 1 aunque llegue 0 o negativo
$id1 = $eq->crear($datos(['cantidad_piezas' => 0]));
verificar('piezas 0 se cobra como 1', 12.5, (float) $campo($id1, 'monto'));
verificar('piezas guardadas como 1', 1, (int) $campo($id1, 'cantidad_piezas'));

// Tickets consecutivos y únicos
$t1 = $campo($id, 'codigo_ticket');
$t2 = $campo($id1, 'codigo_ticket');
verificar('formato del ticket', 1, preg_match('/^EQ-\d{5}$/', $t1));
verificar('el ticket siguiente suma uno', (int) substr($t1, 3) + 1, (int) substr($t2, 3));
verificar('el lock del ticket se libera', 1, (int) valor("SELECT IS_FREE_LOCK('hotelflow_equipaje_ticket')"));

// Precio inválido o inactivo: rollback completo
$antes = $total();
$lineasAntes = (int) valor('SELECT COUNT(*) FROM pagos WHERE idequipaje IS NOT NULL');
verificar('precio inactivo se rechaza', false, $eq->crear($datos(['idpequipaje' => $precioInactivo])));
verificar('precio inexistente se rechaza', false, $eq->crear($datos(['idpequipaje' => 999999])));
verificar('mensaje del tipo inválido', 'El tipo de equipaje seleccionado no es válido.', $eq->getLastError());
verificar('el rechazo no crea equipaje', $antes, $total());
verificar('el rechazo no crea líneas de folio', $lineasAntes, (int) valor('SELECT COUNT(*) FROM pagos WHERE idequipaje IS NOT NULL'));
verificar('el rechazo no deja transacción abierta', false, $pdo->inTransaction());
verificar('el rechazo libera el lock', 1, (int) valor("SELECT IS_FREE_LOCK('hotelflow_equipaje_ticket')"));

// Si el folio falla, el equipaje no queda sin cobrar
$antes = $total();
verificar('método de pago inválido se rechaza', false, $eq->crear($datos(['metodopago' => 'Bitcoin'])));
verificar('sin cobro no queda equipaje', $antes, $total());
verificar('sin cobro no queda transacción abierta', false, $pdo->inTransaction());

// Editar: monto, piezas y ticket quedan fijos tras el cobro
$montoAntes = $campo($id, 'monto');
verificar('actualizar descriptivos', true, $eq->actualizar($id, ['descripcion' => 'Una maleta', 'monto' => 999, 'cantidad_piezas' => 9, 'codigo_ticket' => 'EQ-HACK', 'idpequipaje' => $precioInactivo]));
verificar('actualizar guarda la descripción', 'Una maleta', $campo($id, 'descripcion'));
verificar('actualizar no cambia el monto', $montoAntes, $campo($id, 'monto'));
verificar('actualizar no cambia las piezas', 2, (int) $campo($id, 'cantidad_piezas'));
verificar('actualizar no cambia el ticket', $t1, $campo($id, 'codigo_ticket'));
verificar('actualizar no cambia el tipo', $precio, (int) $campo($id, 'idpequipaje'));
verificar('actualizar no escribe en el folio', 2, (int) valor('SELECT COUNT(*) FROM pagos WHERE idequipaje = ?', [$id]));

// Retirar fija la fecha de salida
verificar('almacenado sin fecha de salida', null, $campo($id, 'fechasalida'));
verificar('cambiar a retirado', true, $eq->cambiarEstado($id, 'retirado'));
verificar('retirado fija fechasalida', true, $campo($id, 'fechasalida') !== null);
verificar('cambiar estado no toca el folio', 2, (int) valor('SELECT COUNT(*) FROM pagos WHERE idequipaje = ?', [$id]));
verificar('perdido no fija fechasalida', null, ($eq->cambiarEstado($id1, 'perdido') ? $campo($id1, 'fechasalida') : 'error'));

// validarDatos
verificar('validarDatos exige cliente', true, in_array('El cliente es obligatorio.', $eq->validarDatos(['idcliente' => '']), true));
verificar('validarDatos rechaza estado desconocido', true, count($eq->validarDatos(['idcliente' => 1, 'estado' => 'vencido'])) === 1);

terminar();
