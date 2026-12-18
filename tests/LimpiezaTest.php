<?php

/** Transiciones de limpieza por rol, liberación de la habitación al completar y unicidad de la estancia en curso. */

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/AsignacionLimpieza.php';
require_once __DIR__ . '/../controllers/limpieza/AsignacionLimpiezaController.php';

$limpieza = new AsignacionLimpieza();
$estadoHab = fn($id) => valor('SELECT estado FROM habitaciones WHERE id_habitacion = ?', [$id]);
$fijarHab = fn($id, $estado) => $pdo->prepare('UPDATE habitaciones SET estado = ? WHERE id_habitacion = ?')->execute([$estado, $id]);
$asignar = fn(array $e, int $hab, string $estado = 'pendiente') => insertar('asignaciones_limpieza', [
    'idusuario' => $e['idusuario'],
    'idhabitacion' => $hab,
    'fecha' => date('Y-m-d'),
    'hora' => date('H:i:s'),
    'estado' => $estado,
]);

$estadoAsig = fn($id) => valor('SELECT estado FROM asignaciones_limpieza WHERE idasignacion = ?', [$id]);
$ADM = 'Administrador';
$REC = 'Recepcionista';
$LIM = 'Limpieza';

// --- Completar libera una habitación por limpiar ---
$e = escenario();
$uid = $e['idusuario'];
$fijarHab($e['hab1'], 'limpieza');
$a = $asignar($e, $e['hab1']);
verificar('iniciar una limpieza se acepta', true, $limpieza->actualizarEstado($a, 'enprogreso', $uid, $LIM));
verificar('iniciar no libera la habitación', 'limpieza', $estadoHab($e['hab1']));
verificar('completar una limpieza se acepta', true, $limpieza->actualizarEstado($a, 'completada', $uid, $LIM));
verificar('completar libera la habitación por limpiar', 'disponible', $estadoHab($e['hab1']));

// --- Verificar no libera una habitación que volvió a "por limpiar" por otra estancia ---
$fijarHab($e['hab1'], 'limpieza');
verificar('Recepcionista verifica una completada', true, $limpieza->actualizarEstado($a, 'verificada', $uid, $REC));
verificar('verificar no libera la habitación', 'limpieza', $estadoHab($e['hab1']));

// --- Completar no libera con huésped dentro ni en mantenimiento ---
$e2 = escenario();
$id2 = checkIn($e2);
$a2 = $asignar($e2, $e2['hab1'], 'enprogreso');
verificar('completar con huésped dentro se acepta', true, $limpieza->actualizarEstado($a2, 'completada', $e2['idusuario'], $LIM));
verificar('completar con huésped dentro deja la habitación ocupada', 'ocupada', $estadoHab($e2['hab1']));
verificar('la estancia sigue en curso', 'en_curso', valor('SELECT estado FROM recepcion WHERE idrecepcion = ?', [$id2]));

$fijarHab($e2['hab2'], 'mantenimiento');
$a3 = $asignar($e2, $e2['hab2'], 'enprogreso');
$limpieza->actualizarEstado($a3, 'completada', $e2['idusuario'], $LIM);
verificar('completar no saca una habitación de mantenimiento', 'mantenimiento', $estadoHab($e2['hab2']));

// --- Matriz: cada rechazo devuelve false sin tocar asignación ni habitación ---
$rechazos = [
    'completada→pendiente' => ['completada', 'pendiente'],
    'pendiente→completada' => ['pendiente', 'completada'],
    'pendiente→verificada' => ['pendiente', 'verificada'],
    'enprogreso→pendiente' => ['enprogreso', 'pendiente'],
    'enprogreso→verificada' => ['enprogreso', 'verificada'],
    'verificada→pendiente' => ['verificada', 'pendiente'],
    'verificada→enprogreso' => ['verificada', 'enprogreso'],
    'verificada→completada' => ['verificada', 'completada'],
    'mismo estado (pendiente)' => ['pendiente', 'pendiente'],
    'mismo estado (verificada)' => ['verificada', 'verificada'],
    'estado desconocido' => ['pendiente', 'inexistente'],
];
foreach ($rechazos as $nombre => [$origen, $destino]) {
    $er = escenario();
    $fijarHab($er['hab1'], 'limpieza');
    $ar = $asignar($er, $er['hab1'], $origen);
    verificar("rechaza $nombre", false, $limpieza->actualizarEstado($ar, $destino, $er['idusuario'], $ADM));
    verificar("rechazo $nombre: mensaje", 'Transición de estado no permitida.', $limpieza->getLastError());
    verificar("rechazo $nombre: la asignación no cambia", $origen, $estadoAsig($ar));
    verificar("rechazo $nombre: la habitación no cambia", 'limpieza', $estadoHab($er['hab1']));
}

// --- Matriz: el Administrador acepta cada transición ---
foreach ([['pendiente', 'enprogreso'], ['enprogreso', 'completada'], ['completada', 'verificada']] as [$origen, $destino]) {
    $er = escenario();
    $ar = $asignar($er, $er['hab1'], $origen);
    verificar("Administrador acepta {$origen}→{$destino}", true, $limpieza->actualizarEstado($ar, $destino, $er['idusuario'], $ADM));
    verificar("Administrador {$origen}→{$destino}: queda $destino", $destino, $estadoAsig($ar));
}

// --- Roles ---
$er = escenario();
$otro = escenario();
$fijarHab($er['hab1'], 'limpieza');
$ar = $asignar($er, $er['hab1'], 'completada');
verificar('Limpieza no verifica ni su propia limpieza', false, $limpieza->actualizarEstado($ar, 'verificada', $er['idusuario'], $LIM));
verificar('Limpieza no verifica: mensaje', 'No tiene permiso para esta transición.', $limpieza->getLastError());
verificar('Limpieza no verifica: la asignación no cambia', 'completada', $estadoAsig($ar));

$ap = $asignar($er, $er['hab2'], 'pendiente');
verificar('Recepcionista no avanza pendiente→enprogreso', false, $limpieza->actualizarEstado($ap, 'enprogreso', $otro['idusuario'], $REC));
verificar('Recepcionista no avanza: mensaje', 'No tiene permiso para esta transición.', $limpieza->getLastError());
verificar('Recepcionista no avanza: la asignación no cambia', 'pendiente', $estadoAsig($ap));

verificar('Limpieza no opera una asignación ajena', false, $limpieza->actualizarEstado($ap, 'enprogreso', $otro['idusuario'], $LIM));
verificar('ajena: mensaje', 'Solo puede modificar sus propias asignaciones', $limpieza->getLastError());
verificar('ajena: la asignación no cambia', 'pendiente', $estadoAsig($ap));
verificar('un cargo desconocido no puede nada', false, $limpieza->actualizarEstado($ap, 'enprogreso', $er['idusuario'], 'Otro'));
verificar('asignación inexistente se rechaza', false, $limpieza->actualizarEstado(0, 'enprogreso', $er['idusuario'], $ADM));

// --- Doble envío del estado ya aplicado ---
$ed = escenario();
$ad = $asignar($ed, $ed['hab1'], 'enprogreso');
$limpieza->actualizarEstado($ad, 'completada', $ed['idusuario'], $LIM);
verificar('el doble envío de completar se rechaza', false, $limpieza->actualizarEstado($ad, 'completada', $ed['idusuario'], $LIM));

// --- Atomicidad: si la liberación falla, el cambio de estado se deshace ---
$ea = escenario();
$fijarHab($ea['hab1'], 'limpieza');
$aa = $asignar($ea, $ea['hab1'], 'enprogreso');
$otraConexion = new PDO(
    'mysql:host=' . env('DB_HOST') . ';dbname=' . BD_TEST . ';charset=utf8mb4',
    env('DB_USER'),
    env('DB_PASS'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
try {
    $otraConexion->beginTransaction();
    $otraConexion->prepare('SELECT estado FROM habitaciones WHERE id_habitacion = ? FOR UPDATE')->execute([$ea['hab1']]);
    $pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
    $log = ini_set('error_log', '/dev/null');
    $resultado = $limpieza->actualizarEstado($aa, 'completada', $ea['idusuario'], $LIM);
    ini_set('error_log', $log === false ? '' : $log);
    verificar('completar con la habitación bloqueada falla', false, $resultado);
    verificar('fallo de liberación: mensaje genérico', 'Ocurrió un error inesperado. Intente nuevamente.', $limpieza->getLastError());
    verificar('fallo de liberación: la asignación sigue en progreso', 'enprogreso', $estadoAsig($aa));
    verificar('fallo de liberación: no queda transacción abierta', false, $pdo->inTransaction());
} finally {
    if ($otraConexion->inTransaction()) {
        $otraConexion->rollBack();
    }
    $pdo->exec('SET SESSION innodb_lock_wait_timeout = 50');
}
verificar('fallo de liberación: la habitación sigue por limpiar', 'limpieza', $estadoHab($ea['hab1']));

// --- Dentro de una transacción externa no hace commit ---
$ex = escenario();
$fijarHab($ex['hab1'], 'limpieza');
$ax = $asignar($ex, $ex['hab1'], 'enprogreso');
$pdo->beginTransaction();
$ok = $limpieza->actualizarEstado($ax, 'completada', $ex['idusuario'], $LIM);
verificar('en transacción externa se acepta', true, $ok);
verificar('en transacción externa no cierra la transacción', true, $pdo->inTransaction());
$pdo->rollBack();
verificar('el rollback externo deshace el cambio de estado', 'enprogreso', $estadoAsig($ax));
verificar('el rollback externo deshace la liberación', 'limpieza', $estadoHab($ex['hab1']));

// --- Editar y crear: datos de la asignación, nunca el estado ---
require_once __DIR__ . '/../controllers/limpieza/AsignacionLimpiezaController.php';
$usuarioCargo = function (string $cargo, int $activo = 1): int {
    $u = bin2hex(random_bytes(4));
    return insertar('usuarios', [
        'nombre' => "L$u", 'apellidop' => 'Test', 'tipodocumento' => 'CI', 'numdocumento' => "L$u",
        'correo' => "l$u@test.local", 'cargo' => $cargo, 'clave' => 'x', 'estado' => $activo,
    ]);
};
$datosEdicion = fn(array $a, array $extra = []) => $extra + [
    'idusuario' => $a['idusuario'], 'idhabitacion' => $a['idhabitacion'],
    'fecha' => $a['fecha'], 'hora' => $a['hora'], 'observaciones' => $a['observaciones'],
];
$obs = fn($id) => valor('SELECT observaciones FROM asignaciones_limpieza WHERE idasignacion = ?', [$id]);

$ee = escenario();
$limp = $usuarioCargo('Limpieza');
$fijarHab($ee['hab1'], 'limpieza');
$ae = insertar('asignaciones_limpieza', ['idusuario' => $limp, 'idhabitacion' => $ee['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '08:00:00', 'estado' => 'pendiente']);
$fila = fn($id) => $limpieza->getById($id, false);

verificar('editar observaciones de una pendiente se acepta', true, $limpieza->actualizar($ae, $datosEdicion($fila($ae), ['observaciones' => 'nota 1'])));
verificar('editar pendiente: observaciones guardadas', 'nota 1', $obs($ae));

$limpieza->actualizarEstado($ae, 'enprogreso', $limp, $LIM);
verificar('editar observaciones de una en progreso se acepta', true, $limpieza->actualizar($ae, $datosEdicion($fila($ae), ['observaciones' => 'nota 2'])));

$limpieza->actualizarEstado($ae, 'completada', $limp, $LIM);
verificar('la habitación se liberó al completar', 'disponible', $estadoHab($ee['hab1']));
verificar('editar observaciones de una completada con la habitación ya liberada se acepta', true, $limpieza->actualizar($ae, $datosEdicion($fila($ae), ['observaciones' => 'nota 3'])));
verificar('editar completada: observaciones guardadas', 'nota 3', $obs($ae));
verificar('editar no libera ni toca la habitación', 'disponible', $estadoHab($ee['hab1']));

// El estado no se edita aunque el arreglo lo traiga; actualizar() tampoco libera habitaciones
$ef = escenario();
$fijarHab($ef['hab1'], 'limpieza');
$af = insertar('asignaciones_limpieza', ['idusuario' => $limp, 'idhabitacion' => $ef['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '08:00:00', 'estado' => 'pendiente']);
verificar('editar con un estado en el arreglo se acepta', true, $limpieza->actualizar($af, $datosEdicion($fila($af), ['estado' => 'completada', 'observaciones' => 'x'])));
verificar('editar no cambia el estado', 'pendiente', $estadoAsig($af));
verificar('editar con estado completada no libera la habitación', 'limpieza', $estadoHab($ef['hab1']));

$limpieza->actualizarEstado($af, 'enprogreso', $limp, $LIM);
$limpieza->actualizarEstado($af, 'completada', $limp, $LIM);
$limpieza->actualizarEstado($af, 'verificada', $limp, $ADM);
verificar('una verificada no se edita', false, $limpieza->actualizar($af, $datosEdicion($fila($af), ['observaciones' => 'y'])));
verificar('verificada: mensaje', 'No se puede modificar una asignación que ya ha sido verificada', $limpieza->getLastError());
verificar('verificada: no queda transacción abierta', false, $pdo->inTransaction());
verificar('editar una inexistente se rechaza', false, $limpieza->actualizar(0, $datosEdicion($fila($af))));

// Reasignar responsable: debe ser un usuario de Limpieza activo
$eg = escenario();
$fijarHab($eg['hab1'], 'limpieza');
$ag = insertar('asignaciones_limpieza', ['idusuario' => $limp, 'idhabitacion' => $eg['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '08:00:00', 'estado' => 'pendiente']);
$limp2 = $usuarioCargo('Limpieza');
verificar('reasignar a otro usuario de Limpieza se acepta', true, $limpieza->actualizar($ag, $datosEdicion($fila($ag), ['idusuario' => $limp2])));
verificar('reasignar: responsable guardado', (string)$limp2, (string)valor('SELECT idusuario FROM asignaciones_limpieza WHERE idasignacion = ?', [$ag]));
verificar('reasignar a un Recepcionista se rechaza', false, $limpieza->actualizar($ag, $datosEdicion($fila($ag), ['idusuario' => $usuarioCargo('Recepcionista')])));
verificar('reasignar a un Limpieza inactivo se rechaza', false, $limpieza->actualizar($ag, $datosEdicion($fila($ag), ['idusuario' => $usuarioCargo('Limpieza', 0)])));
verificar('reasignar rechazado: mensaje de negocio', 'El responsable debe ser un usuario de limpieza activo', $limpieza->getLastError());
verificar('reasignar rechazado: no cambia el responsable', (string)$limp2, (string)valor('SELECT idusuario FROM asignaciones_limpieza WHERE idasignacion = ?', [$ag]));

// Cambiar de habitación excluye la asignación propia pero respeta las ajenas
$fijarHab($eg['hab2'], 'limpieza');
$otraAsig = insertar('asignaciones_limpieza', ['idusuario' => $limp, 'idhabitacion' => $eg['hab2'], 'fecha' => date('Y-m-d'), 'hora' => '09:00:00', 'estado' => 'pendiente']);
verificar('cambiar a una habitación con otra asignación activa se rechaza', false, $limpieza->actualizar($ag, $datosEdicion($fila($ag), ['idhabitacion' => $eg['hab2']])));

// Crear siempre pendiente y con responsable válido
foreach (['verificada', 'completada'] as $estadoPost) {
    $ec = escenario();
    $fijarHab($ec['hab1'], 'limpieza');
    $ok = $limpieza->crear(['idusuario' => $limp, 'idhabitacion' => $ec['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '10:00', 'estado' => $estadoPost, 'observaciones' => null]);
    verificar("crear con estado $estadoPost se acepta", true, $ok);
    $idc = (int)$limpieza->getLastInsertId();
    verificar("crear con estado $estadoPost queda pendiente", 'pendiente', $estadoAsig($idc));
    verificar("crear con estado $estadoPost no libera la habitación", 'limpieza', $estadoHab($ec['hab1']));
}
$ec = escenario();
$fijarHab($ec['hab1'], 'limpieza');
$base = ['idhabitacion' => $ec['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '10:00', 'observaciones' => null];
verificar('crear con un responsable que no es de Limpieza se rechaza', false, $limpieza->crear($base + ['idusuario' => $ec['idusuario']]));
verificar('crear con un responsable inactivo se rechaza', false, $limpieza->crear($base + ['idusuario' => $usuarioCargo('Limpieza', 0)]));
verificar('crear rechazado: no inserta', '0', (string)valor('SELECT COUNT(*) FROM asignaciones_limpieza WHERE idhabitacion = ?', [$ec['hab1']]));

// Controlador: solo Administrador y Recepcionista crean y editan
foreach ([$ADM => true, $REC => true, $LIM => false, 'Otro' => false, '' => false] as $cargo => $puede) {
    verificar("puedeGestionar($cargo)", $puede, AsignacionLimpiezaController::puedeGestionar($cargo));
}
$_SERVER['REQUEST_METHOD'] = 'POST';
$ctrl = new AsignacionLimpiezaController();
$eh = escenario();
$fijarHab($eh['hab1'], 'limpieza');
$ah = insertar('asignaciones_limpieza', ['idusuario' => $limp, 'idhabitacion' => $eh['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '08:00:00', 'estado' => 'pendiente']);
$_SESSION['usuario_cargo'] = $LIM;
$_POST = ['idusuario' => $limp, 'idhabitacion' => $eh['hab1'], 'fecha' => date('Y-m-d'), 'hora' => '11:00'];
$r = $ctrl->crearAjax();
verificar('Limpieza no crea asignaciones (controlador)', false, $r['success']);
verificar('Limpieza no crea: mensaje de negocio', 'No tiene permisos para gestionar asignaciones de limpieza', $r['message']);
$_POST = ['idasignacion' => $ah, 'observaciones' => 'ajena'];
$r = $ctrl->actualizarAjax();
verificar('Limpieza no edita asignaciones (controlador)', false, $r['success']);
verificar('Limpieza no edita: la asignación no cambia', null, $obs($ah));
$_SESSION['usuario_cargo'] = $REC;
$_POST = ['idasignacion' => $ah, 'observaciones' => 'desde recepción', 'estado' => 'verificada'];
$r = $ctrl->actualizarAjax();
verificar('Recepcionista edita observaciones (controlador)', true, $r['success']);
verificar('Recepcionista edita: observaciones guardadas', 'desde recepción', $obs($ah));
verificar('Recepcionista edita: el estado del POST se ignora', 'pendiente', $estadoAsig($ah));
$_SESSION['usuario_cargo'] = $ADM;
$_POST = ['idasignacion' => $ah, 'observaciones' => 'otra'];
verificar('editar una pendiente por el controlador no se cuenta a sí misma', true, $ctrl->actualizarAjax()['success']);
$_POST = [];
unset($_SESSION['usuario_cargo']);

// --- Botones de estado: solo lo que el servidor aceptaría para el cargo ---
$destinos = fn(string $estado, string $cargo, bool $dueno) => array_column(AsignacionLimpiezaController::accionesEstado($estado, $cargo, $dueno), 'estado');
$esperado = [
    $ADM => ['pendiente' => ['enprogreso'], 'enprogreso' => ['completada'], 'completada' => ['verificada'], 'verificada' => []],
    $REC => ['pendiente' => [], 'enprogreso' => [], 'completada' => ['verificada'], 'verificada' => []],
    $LIM => ['pendiente' => ['enprogreso'], 'enprogreso' => ['completada'], 'completada' => [], 'verificada' => []],
];
foreach ($esperado as $cargo => $porEstado) {
    foreach ($porEstado as $estadoBoton => $destinosEsperados) {
        verificar("acciones $cargo en $estadoBoton (dueño)", $destinosEsperados, $destinos($estadoBoton, $cargo, true));
        if ($cargo === $LIM) {
            verificar("acciones $cargo en $estadoBoton (ajena)", [], $destinos($estadoBoton, $cargo, false));
        }
    }
}
foreach ([$ADM, $REC, $LIM, 'Otro'] as $cargo) {
    foreach (array_keys(AsignacionLimpieza::TRANSICIONES) as $estadoBoton) {
        foreach ($destinos($estadoBoton, $cargo, true) as $destino) {
            verificar("toda acción ofrecida a $cargo ({$estadoBoton}→{$destino}) la acepta el servidor", true, AsignacionLimpieza::transicionPermitida($estadoBoton, $destino, $cargo));
        }
    }
}
verificar('un cargo desconocido no recibe acciones', [], $destinos('completada', 'Otro', true));

// --- La BD rechaza dos estancias en curso en la misma habitación ---
$e3 = escenario();
checkIn($e3);
$duplicada = false;
try {
    insertar('recepcion', [
        'idcliente' => $e3['idcliente'],
        'idhabitacion' => $e3['hab1'],
        'idtarifa' => $e3['idtarifa'],
        'idusuario' => $e3['idusuario'],
        'metodopago' => 'Efectivo',
        'fechaentrada' => date('Y-m-d H:i:s'),
        'montototal' => '0.00',
        'estado' => 'en_curso',
    ]);
} catch (PDOException $ex) {
    $duplicada = ($ex->errorInfo[1] ?? 0) === 1062;
}
verificar('la BD rechaza una segunda estancia en curso en la habitación', true, $duplicada);

$reserva = insertar('recepcion', [
    'idcliente' => $e3['idcliente'],
    'idhabitacion' => $e3['hab1'],
    'idtarifa' => $e3['idtarifa'],
    'idusuario' => $e3['idusuario'],
    'metodopago' => 'Efectivo',
    'fechaentrada' => date('Y-m-d H:i:s', strtotime('+5 day')),
    'montototal' => '0.00',
    'estado' => 'reservado',
]);
verificar('una reserva futura sí convive con la estancia en curso', true, $reserva > 0);

// Los dashboards llaman a accionesEstado() sin instanciar el controlador: en un proceso limpio
// el modelo debe cargarse junto con el archivo (antes era un "Class not found" en el dashboard).
$script = 'require ' . var_export(__DIR__ . '/../controllers/limpieza/AsignacionLimpiezaController.php', true)
    . '; echo count(AsignacionLimpiezaController::accionesEstado("pendiente", "Limpieza", true));';
$salida = trim((string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1'));
verificar('accionesEstado() funciona sin instanciar el controlador (proceso limpio)', '1', $salida);

terminar();
