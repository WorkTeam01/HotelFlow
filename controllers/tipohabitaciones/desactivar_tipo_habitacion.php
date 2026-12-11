<?php
require_once __DIR__ . '/../../views/layouts/session.php';
require_once __DIR__ . '/TipoHabitacionController.php';
require_once __DIR__ . '/../../services/AuthorizationService.php';

requireLogin();

// Contrato dual: JSON si la petición llega por AJAX, redirect con mensaje en sesión si no.
$esAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$destino = $URL . 'views/tipohabitacion/index.php';

$responder = function (bool $exito, string $mensaje) use ($esAjax, $destino): void {
    if ($esAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => $exito, 'message' => $mensaje]);
        exit;
    }

    $_SESSION['mensaje'] = $mensaje;
    $_SESSION['icono'] = $exito ? 'success' : 'error';
    header('Location: ' . $destino);
    exit;
};

$idusuario = $_SESSION['usuario_id'];
$auth = new AuthorizationService();

if (!$auth->esAdministrador($idusuario) && !$auth->puedeAccederModulo($idusuario, 'tipohabitaciones')) {
    $responder(false, 'No tiene permisos para realizar esta acción.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $responder(false, 'Método no permitido.');
}

if (!isset($_POST['csrf_token']) || !verifyCSRFToken($_POST['csrf_token'])) {
    $responder(false, 'Token de seguridad inválido. Recargue la página e intente nuevamente.');
}

// El nuevo estado se recalcula en el controlador desde la BD: nunca se acepta del cliente.
$id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : false;
if ($id === false || $id <= 0) {
    $responder(false, 'ID de tipo de habitación inválido.');
}

$resultado = (new TipoHabitacionController())->cambiarEstado($id);
$responder((bool) $resultado['success'], $resultado['message']);
