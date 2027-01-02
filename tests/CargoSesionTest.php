<?php

/** El cargo de la sesión se actualiza desde la BD en cada petición autenticada. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../views/layouts/session.php';

$e = escenario();
$_SESSION['usuario_id'] = $e['idusuario'];
$_SESSION['usuario_cargo'] = 'Administrador';
$pdo->prepare("UPDATE usuarios SET cargo = 'Limpieza' WHERE idusuario = ?")->execute([$e['idusuario']]);

verificar('el usuario sigue activo', true, usuarioSigueActivo());
verificar('el cargo nuevo rige sin volver a entrar', 'Limpieza', $_SESSION['usuario_cargo']);

terminar();
