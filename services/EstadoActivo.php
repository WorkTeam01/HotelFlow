<?php

/**
 * Presentación única del estado activo/inactivo de los catálogos (clientes, tarifas, tipos de
 * habitación, categorías, pisos, precios de equipaje). Mismo patrón que `estadoProducto()`:
 * ninguna vista vuelve a escribir un ternario ni un `badge-*` para este estado.
 */
class EstadoActivo
{
    /**
     * @param mixed $estado Valor de la columna `estado` (1/0, '1'/'0', true/false)
     * @return array{label:string,clase:string,badge:string,activo:bool}
     */
    public static function ui($estado): array
    {
        $activo = (int) $estado === 1;
        $clase = $activo ? 'success' : 'secondary';

        return [
            'label' => $activo ? 'Activo' : 'Inactivo',
            'clase' => $clase,
            'badge' => 'badge-' . $clase,
            'activo' => $activo,
        ];
    }
}
