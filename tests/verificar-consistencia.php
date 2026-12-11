<?php

/**
 * Comprueba que los datos cargados (p. ej. database/seed.sql sobre la BD de pruebas) sean
 * coherentes con los libros mayores: folio de recepción, equipaje, baño y ventas.
 * Uso: php tests/preparar-bd.php --seed && php tests/verificar-consistencia.php
 */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Venta.php';

$pago = new Pago();
verificar('folio de recepción coherente con recepcion.montototal/montopagado', [], $pago->verificarConsistencia());
verificar('folio de equipaje coherente con almacenamiento_equipaje.monto', [], $pago->verificarConsistenciaEquipaje());
verificar('folio de baño coherente con servicio_bano.total', [], $pago->verificarConsistenciaBano());
verificar('ventas coherentes con detalleventa y pagoventa', [], (new Venta())->verificarConsistencia());

terminar();
