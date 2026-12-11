<?php

/**
 * Página standalone de error (404). Apache la sirve por reescritura para cualquier ruta que no
 * exista (ver .htaccess); es pública a propósito: no revela nada y funciona también sin sesión.
 */
require_once __DIR__ . '/../../views/layouts/session.php';
require_once __DIR__ . '/../../config/config.php';

http_response_code(404);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($APP_NAME ?? ''); ?> | Página no encontrada</title>
    <link rel="stylesheet" href="<?= $URL; ?>public/css/lib/adminlte/adminlte.min.css">
    <link rel="stylesheet" href="<?= $URL; ?>public/css/core/tokens.css">
    <link rel="stylesheet" href="<?= $URL; ?>public/css/modules/errors/error.css">
    <?php require __DIR__ . '/../layouts/favicons.php'; ?>
</head>

<body class="hold-transition error-page-body">
    <main class="error-box">
        <img src="<?= $URL; ?>public/img/brand/simbolo.svg" alt="" width="96" height="96">
        <p class="error-code">404</p>
        <h1 class="h4">Esta página no existe</h1>
        <p class="text-muted">La dirección no es válida o el contenido fue movido.</p>
        <a href="<?= $URL; ?>" class="btn btn-primary">Volver al inicio</a>
    </main>
</body>

</html>
