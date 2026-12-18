<?php
require_once __DIR__ . '/../../controllers/usuarios/PerfilController.php';
require_once __DIR__ . '/../../services/AuthorizationService.php';
require_once __DIR__ . '/../layouts/session.php';

requireLogin();

$idusuario_session = $_SESSION['usuario_id'];
$authService = new AuthorizationService();

// Verificar si el usuario tiene acceso al módulo
if (!($authService->puedeAccederModulo($idusuario_session, 'perfil'))) {
    $_SESSION['mensaje'] = 'No tiene permisos para acceder a esta sección.';
    $_SESSION['icono'] = 'error';
    header('Location: ' . $URL . 'index.php');
    exit;
}

// Verificar si el usuario está logueado
if (!isset($idusuario_session)) {
    // Redirigir al login si no está autenticado
    $_SESSION['mensaje'] = 'Debe iniciar sesión para acceder a su perfil.';
    $_SESSION['icono'] = 'warning';
    header('Location: ' . $URL . 'views/login/login.php');
    exit;
}

// Instanciar el controlador y obtener los datos del usuario
$perfil_controller = new PerfilController();
$usuario = $perfil_controller->obtenerPerfil();

// Verificar si el usuario existe
if (!$usuario) {
    $_SESSION['mensaje'] = 'Usuario no encontrado.';
    $_SESSION['icono'] = 'error';
    // Podrías redirigir a una página de error o al dashboard
    header('Location: ' . $URL . 'index.php');
    exit;
}

// Incluir el encabezado
$module_styles = ['usuarios/usuarios'];
$module_scripts = ['usuarios/perfil-usuario'];
$skip_datatables = true; // Esta vista no usa tabla; evita cargar DataTables/pdfmake/vfs_fonts (~2.8MB)
$skip_select2 = true;
$skip_chartjs = true;
$page_title = 'Mi perfil';
include_once '../layouts/header.php';
?>

<!-- Content Header (Page header) -->
<section class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1>Perfil de Usuario</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="<?= $URL; ?>"><i class="fas fa-home" aria-hidden="true"></i> Inicio</a></li>
                    <li class="breadcrumb-item active">Perfil de Usuario</li>
                </ol>
            </div>
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <!-- Columna para la imagen y datos básicos -->
            <div class="col-md-4">
                <!-- Profile Image -->
                <div class="card card-primary card-outline">
                    <div class="card-body box-profile">
                        <div class="text-center">
                            <img class="profile-user-img img-fluid img-circle usuario-avatar-mini"
                                src="<?= $URL . 'public/uploads/usuarios/' . (!empty($usuario['imagen']) && file_exists(__DIR__ . '/../../public/uploads/usuarios/' . $usuario['imagen']) ? htmlspecialchars($usuario['imagen']) : 'user_default.jpg'); ?>"
                                alt="Foto de perfil">
                        </div>
                        <h3 class="profile-username text-center"><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellidop']); ?></h3>
                        <p class="text-muted text-center"><?= htmlspecialchars($usuario['cargo'] ?? 'N/A'); ?></p>

                        <ul class="list-group list-group-unbordered mb-3">
                            <li class="list-group-item">
                                <b>Correo</b> <span class="float-right"><?= htmlspecialchars($usuario['correo'] ?? 'N/A'); ?></span>
                            </li>
                            <li class="list-group-item">
                                <b>Teléfono</b> <span class="float-right"><?= htmlspecialchars($usuario['telefono'] ?? 'N/A'); ?></span>
                            </li>
                            <li class="list-group-item">
                                <b>Documento</b> <span class="float-right"><?= htmlspecialchars($usuario['tipodocumento'] . ': ' . $usuario['numdocumento']); ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Columna para los formularios de actualización -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header p-2">
                        <ul class="nav nav-pills" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link active" id="tab-actualizar-imagen" href="#actualizarImagen"
                                    data-toggle="tab" role="tab" aria-controls="actualizarImagen" aria-selected="true">
                                    Actualizar Imagen
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link" id="tab-cambiar-password" href="#cambiarPassword"
                                    data-toggle="tab" role="tab" aria-controls="cambiarPassword" aria-selected="false">
                                    Cambiar Contraseña
                                </a>
                            </li>
                        </ul>
                    </div><!-- /.card-header -->
                    <div class="card-body">
                        <div class="tab-content">
                            <!-- Tab Actualizar Imagen -->
                            <div class="active tab-pane" id="actualizarImagen" role="tabpanel" aria-labelledby="tab-actualizar-imagen">
                                <form action="<?= $URL; ?>controllers/usuarios/procesar_actualizar_imagen.php" method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken()); ?>">
                                    <div class="row">
                                        <!-- Imagen -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="imagen">Nueva Imagen de Perfil <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <div class="custom-file">
                                                        <input type="file" class="custom-file-input" id="imagen" name="imagen" accept="image/*" required>
                                                        <label class="custom-file-label" for="imagen">Seleccionar archivo</label>
                                                    </div>
                                                </div>
                                                <small class="form-text text-muted">Formatos permitidos: JPG, PNG, GIF, WEBP. Máximo 2MB</small>
                                            </div>
                                        </div>

                                        <!-- Imagen actual -->
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Imagen Actual</label><br>
                                                <?php if (isset($usuario['imagen']) && !empty($usuario['imagen'])): ?>
                                                    <img src="<?= $URL; ?>public/uploads/usuarios/<?= htmlspecialchars($usuario['imagen']); ?>"
                                                        alt="Imagen de perfil" class="img-thumbnail usuario-avatar-preview">
                                                <?php else: ?>
                                                    <img src="<?= $URL; ?>public/uploads/usuarios/user_default.jpg"
                                                        alt="Imagen por defecto" class="img-thumbnail usuario-avatar-preview">
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Vista previa de imagen nueva -->
                                    <div class="row" id="preview-container" style="display: none;">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label>Vista Previa Nueva Imagen:</label><br>
                                                <img id="preview-image" src="" alt="Vista previa de imagen" class="img-thumbnail usuario-avatar-preview">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-sm-12">
                                            <button type="submit" class="btn btn-success">Actualizar Imagen</button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Tab Cambiar Contraseña -->
                            <div class="tab-pane" id="cambiarPassword" role="tabpanel" aria-labelledby="tab-cambiar-password">
                                <form id="formCambiarPassword" action="javascript:void(0)">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCSRFToken()); ?>">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle" aria-hidden="true"></i> Al cambiar su contraseña, se cerrará su sesión y deberá iniciar sesión nuevamente.
                                    </div>

                                    <div class="form-group row">
                                        <label for="clave_actual" class="col-sm-4 col-form-label">Contraseña Actual <span class="text-danger">*</span></label>
                                        <div class="col-sm-8">
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="clave_actual" name="clave_actual" placeholder="Contraseña Actual" required>
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-secondary password-toggle" data-target="#clave_actual" aria-label="Mostrar contraseña" aria-pressed="false">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="nueva_clave" class="col-sm-4 col-form-label">Nueva Contraseña <span class="text-danger">*</span></label>
                                        <div class="col-sm-8">
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="nueva_clave" name="nueva_clave" placeholder="Nueva Contraseña" required minlength="6">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-secondary password-toggle" data-target="#nueva_clave" aria-label="Mostrar contraseña" aria-pressed="false">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="confirmar_nueva_clave" class="col-sm-4 col-form-label">Confirmar Nueva Contraseña <span class="text-danger">*</span></label>
                                        <div class="col-sm-8">
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="confirmar_nueva_clave" name="confirmar_nueva_clave" placeholder="Confirmar Nueva Contraseña" required minlength="6">
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-secondary password-toggle" data-target="#confirmar_nueva_clave" aria-label="Mostrar contraseña" aria-pressed="false">
                                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <div class="col-sm-12">
                                            <button type="submit" class="btn btn-danger" id="btnCambiarPassword">Cambiar Contraseña</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div><!-- /.card-body -->
                </div>
            </div>
        </div>
    </div>
</section>

<?php
include_once '../layouts/mensajes.php';
include_once '../layouts/footer.php';
?>

