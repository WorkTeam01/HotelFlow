<?php
require_once __DIR__ . '/../../controllers/tipohabitaciones/TipoHabitacionController.php';
require_once __DIR__ . '/../../services/AuthorizationService.php';
require_once __DIR__ . '/../layouts/session.php';
require_once __DIR__ . '/../../services/EstadoActivo.php';

requireLogin();

$idusuario = $_SESSION['usuario_id'] ?? '';

$authService = new AuthorizationService();

// Verificar permisos para el módulo de tipos de habitación
requireModuloVista('tipohabitaciones', '', 'No tiene permisos de administrador.');

$skip_select2 = true;
$skip_chartjs = true;
$module_scripts = ['tipohabitacion/index_tipohabitaciones'];
$page_title = 'Tipos de habitación';
include_once '../layouts/header.php';

$controller = new TipoHabitacionController();
$tiposHabitacion = $controller->index();
?>

<!-- Content Header (Page header) -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Gestión de Tipos de Habitación</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= $URL; ?>"><i class="fas fa-home"></i> Inicio</a></li>
                    <li class="breadcrumb-item active">Tipos de Habitación</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header card-outline card-primary">
                        <h3 class="card-title">Listado de Tipos de Habitación</h3>
                        <div class="card-tools">
                            <a href="create.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Nuevo Tipo
                            </a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="tablaTiposHabitacion" class="table table-sm table-bordered table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th>Nro</th>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th>Capacidad Máxima</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 1;
                                    foreach ($tiposHabitacion as $tipo) :
                                        $estado_actual = $tipo['estado'];
                                        $clase_boton_estado = $estado_actual == 1 ? 'btn-danger' : 'btn-success';
                                        $icono_boton_estado = $estado_actual == 1 ? 'fa-toggle-off' : 'fa-toggle-on';
                                        $titulo_alerta = $estado_actual == 1 ? '¿Desactivar Tipo?' : '¿Activar Tipo?';
                                        $texto_alerta = $estado_actual == 1 ? 'Este tipo de habitación no estará disponible para asignación.' : 'El tipo de habitación estará disponible nuevamente.';
                                        $confirm_button_text = $estado_actual == 1 ? 'Sí, desactivar' : 'Sí, activar';
                                    ?>
                                        <tr>
                                            <td class="text-center"><?= $contador++; ?></td>
                                            <td><?= htmlspecialchars($tipo['nombre']); ?></td>
                                            <td><?= !empty($tipo['descripcion']) ? htmlspecialchars($tipo['descripcion']) : 'N/A'; ?></td>
                                            <td class="text-center"><?= $tipo['capacidad_maxima']; ?></td>
                                            <td class="text-center">
                                                <?php $ui_estado = EstadoActivo::ui($estado_actual); ?>
                                                <span class="badge <?= $ui_estado['badge'] ?>"><?= $ui_estado['label'] ?></span>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group">
                                                    <a href="<?= $URL; ?>views/tipohabitacion/show.php?id=<?= $tipo['id_tipo']; ?>" class="btn btn-touch btn-info btn-sm">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="<?= $URL; ?>views/tipohabitacion/update.php?id=<?= $tipo['id_tipo']; ?>" class="btn btn-touch btn-warning btn-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-touch <?= $clase_boton_estado; ?> btn-sm cambiar-estado-activo"
                                                        data-id="<?= $tipo['id_tipo']; ?>"
                                                        data-estado="<?= $estado_actual; ?>"
                                                        data-nombre="<?= htmlspecialchars($tipo['nombre']); ?>"
                                                        data-endpoint="controllers/tipohabitaciones/desactivar_tipo_habitacion.php"
                                                        data-entidad="Tipo de habitación"
                                                        data-aviso-desactivar="Este tipo de habitación no estará disponible para asignación."
                                                        data-aviso-activar="El tipo de habitación estará disponible nuevamente.">
                                                        <i class="fas <?= $icono_boton_estado; ?>"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- /.card-body -->
                </div>
                <!-- /.card -->
            </div>
            <!-- /.col -->
        </div>
        <!-- /.row -->
    </div>
    <!-- /.container-fluid -->
</section>
<!-- /.content -->

<?php
include_once '../layouts/mensajes.php';
include_once '../layouts/footer.php';
?>
