<?php
require_once __DIR__ . '/../../controllers/usuarios/UsuarioController.php';
require_once __DIR__ . '/../../services/AuthorizationService.php';
require_once __DIR__ . '/../layouts/session.php';
require_once __DIR__ . '/../../services/EstadoActivo.php';

requireLogin();

$idusuario = $_SESSION['usuario_id'] ?? '';

$authService = new AuthorizationService();

// Verificar si el usuario tiene acceso al módulo
if (!$authService->esAdministrador($idusuario)) {
    $_SESSION['mensaje'] = 'No tiene permisos para acceder a esta sección.';
    $_SESSION['icono'] = 'error';
    header('Location: ' . $URL);
    exit;
}

// Incluir el encabezado DESPUÉS de verificar permisos
$skip_select2 = true;
$skip_chartjs = true;
$module_scripts = ['usuarios/index-usuarios'];
$page_title = 'Usuarios';
include_once '../layouts/header.php';

$controller = new UsuarioController();
$usuarios = $controller->index();
?>

<!-- Content Header (Page header) -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Gestión de Usuarios</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= $URL; ?>"><i class="fas fa-home" aria-hidden="true"></i> Inicio</a></li>
                    <li class="breadcrumb-item active">Usuarios</li>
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
                        <h3 class="card-title">Listado de Usuarios</h3>
                        <div class="card-tools">
                            <a href="<?= $URL; ?>views/usuarios/create.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus" aria-hidden="true"></i> Nuevo Usuario
                            </a>
                            <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="Contraer o expandir esta sección">
                                <i class="fas fa-minus" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <!-- /.card-header -->
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="tablaUsuarios" class="table table-sm table-bordered table-hover table-striped">
                                <thead>
                                    <tr>
                                        <th>Nro</th>
                                        <th>Nombre</th>
                                        <th>Tipo Documento</th>
                                        <th>Número Documento</th>
                                        <th>Correo</th>
                                        <th>Imágen</th>
                                        <th>Cargo</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 1;
                                    foreach ($usuarios as $usuario) :
                                        $estado_actual = $usuario['estado'];
                                        $ui_estado = EstadoActivo::ui($estado_actual);
                                        $clase_boton_estado = $ui_estado['activo'] ? 'btn-danger' : 'btn-success';
                                        $icono_boton_estado = $ui_estado['activo'] ? 'fa-user-slash' : 'fa-user-check';
                                    ?>
                                        <tr>
                                            <td class="text-center"><?= $contador++; ?></td>
                                            <td><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellidop']); ?></td>
                                            <td><?= htmlspecialchars($usuario['tipodocumento']); ?></td>
                                            <td><?= htmlspecialchars($usuario['numdocumento']); ?></td>
                                            <td><?= htmlspecialchars($usuario['correo']); ?></td>
                                            <td class="text-center">
                                                <?php if (isset($usuario['imagen'])): ?>
                                                    <img src="<?= $URL; ?>public/uploads/usuarios/<?= htmlspecialchars($usuario['imagen']); ?>" loading="lazy" alt="Foto de <?= htmlspecialchars($usuario['nombre']); ?>" class="img-thumbnail" width="40">
                                                <?php else : ?>
                                                    <img src="<?= $URL; ?>public/uploads/usuarios/user_default.jpg" loading="lazy" alt="Foto de perfil por defecto" class="img-thumbnail" width="40">
                                                <?php endif; ?>
                                            </td>
                                            <td><?= (!empty($usuario['cargo'])) ? htmlspecialchars($usuario['cargo']) : 'N/A'; ?></td>
                                            <td class="text-center">
                                                <span class="badge <?= $ui_estado['badge']; ?>"><?= $ui_estado['label']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <div class="btn-group">
                                                    <a href="<?= $URL; ?>views/usuarios/show.php?id=<?= $usuario['idusuario']; ?>" class="btn btn-touch btn-info btn-sm" aria-label="Ver usuario">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                    </a>
                                                    <a href="<?= $URL; ?>views/usuarios/update.php?id=<?= $usuario['idusuario']; ?>" class="btn btn-touch btn-warning btn-sm" aria-label="Editar usuario">
                                                        <i class="fas fa-edit" aria-hidden="true"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-touch <?= $clase_boton_estado; ?> btn-sm btn-cambiar-estado"
                                                        data-id="<?= $usuario['idusuario']; ?>"
                                                        data-estado="<?= $estado_actual; ?>"
                                                        data-nombre="<?= htmlspecialchars($usuario['nombre']); ?>"
                                                        aria-label="<?= $ui_estado['activo'] ? 'Desactivar usuario' : 'Activar usuario'; ?>">
                                                        <i class="fas <?= $icono_boton_estado; ?>" aria-hidden="true"></i>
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
