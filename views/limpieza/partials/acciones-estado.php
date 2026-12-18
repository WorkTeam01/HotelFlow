<?php
/**
 * Partial: botones de cambio de estado de una asignación de limpieza.
 *
 * Dependencias que debe definir el include-r ANTES del include:
 * - $asignacion  array con 'idasignacion'
 * - $acciones    acciones permitidas (AsignacionLimpiezaController::accionesEstado())
 * - $variante    'fila' (solo icono, dentro de un btn-group) o 'tarjeta' (con texto, pie de tarjeta)
 * - $claseJs     clase que engancha el JS del módulo ('cambiar-estado' por defecto)
 *
 * Si no hay acciones no pinta nada. El flujo de confirmación vive en el JS de cada vista.
 */
$claseJs = $claseJs ?? 'cambiar-estado';
$esTarjeta = $variante === 'tarjeta';

foreach ($acciones as $accion) :
?>
    <button type="button"
        class="btn btn-<?= $accion['clase']; ?> btn-sm <?= $esTarjeta ? 'btn-block rounded-0' : 'btn-touch'; ?> <?= $claseJs; ?>"
        data-id="<?= (int) $asignacion['idasignacion']; ?>"
        data-estado="<?= htmlspecialchars($accion['estado']); ?>"
        <?php if (!$esTarjeta) : ?>data-toggle="tooltip" title="<?= htmlspecialchars($accion['titulo']); ?>" aria-label="<?= htmlspecialchars($accion['titulo']); ?>"<?php endif; ?>>
        <i class="fas <?= $accion['icono']; ?><?= $esTarjeta ? ' mr-1' : ''; ?>" aria-hidden="true"></i>
        <?php if ($esTarjeta) : ?><?= htmlspecialchars($accion['label']); ?><?php endif; ?>
    </button>
<?php endforeach; ?>
