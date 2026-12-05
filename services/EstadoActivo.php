<?php

/**
 * Presentación única del estado activo/inactivo de catálogos y usuarios. Mismo patrón que
 * `estadoProducto()`: ninguna vista vuelve a definir su etiqueta o badge.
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
