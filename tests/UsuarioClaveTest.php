<?php

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../models/Usuario.php';

$modelo = new Usuario();
$coste = fn(string $hash) => password_get_info($hash)['options']['cost'] ?? null;
$hashDe = fn(int $id) => (string) valor('SELECT clave FROM usuarios WHERE idusuario = ?', [$id]);
$antiguo = password_hash('secreto123', PASSWORD_BCRYPT, ['cost' => 10]);
$fecha = '2020-01-01 00:00:00';

foreach (['correo' => 'loginPorCorreo', 'numdocumento' => 'loginPorNumDocumento'] as $campo => $metodo) {
    $u = bin2hex(random_bytes(4));
    $datos = ['correo' => "h$u@test.local", 'numdocumento' => "H$u"];
    $id = insertar('usuarios', $datos + [
        'nombre' => "H$u",
        'apellidop' => 'Test',
        'tipodocumento' => 'CI',
        'cargo' => 'Recepcionista',
        'clave' => $antiguo,
        'fechaactualizacion' => $fecha,
    ]);

    verificar("$metodo: la clave incorrecta se rechaza", false, $modelo->$metodo($datos[$campo], 'otraclave'));
    verificar("$metodo: la clave incorrecta no modifica el hash", $antiguo, $hashDe($id));

    verificar("$metodo: un hash de coste 10 entra", true, is_array($modelo->$metodo($datos[$campo], 'secreto123')));
    $nuevo = $hashDe($id);
    verificar("$metodo: el hash queda en coste 12", '$2y$12$', substr($nuevo, 0, 7));
    verificar("$metodo: el rehash no marca fechaactualizacion", $fecha, valor('SELECT fechaactualizacion FROM usuarios WHERE idusuario = ?', [$id]));

    verificar("$metodo: el hash migrado sigue entrando", true, is_array($modelo->$metodo($datos[$campo], 'secreto123')));
    verificar("$metodo: un hash vigente no se reescribe", $nuevo, $hashDe($id));
}

$dummy = (new ReflectionClassConstant(Usuario::class, 'HASH_DUMMY'))->getValue();
verificar('el hash dummy es un bcrypt válido', 60, strlen($dummy));
verificar('el hash dummy tiene coste 12', 12, $coste($dummy));

$u = bin2hex(random_bytes(4));
$modelo->crear([
    'nombre' => "N$u", 'apellidop' => 'Test', 'apellidom' => null, 'tipodocumento' => 'CI',
    'numdocumento' => "N$u", 'direccion' => null, 'telefono' => null, 'correo' => "n$u@test.local",
    'cargo' => 'Recepcionista', 'clave' => 'secreto123', 'imagen' => null, 'estado' => 1,
]);
$id = (int) $modelo->getLastInsertId();
verificar('un usuario nuevo tiene el coste del dummy', $coste($dummy), $coste($hashDe($id)));
$modelo->actualizarClave($id, 'otraclave123');
verificar('una clave cambiada tiene el coste del dummy', $coste($dummy), $coste($hashDe($id)));

// Cambio de contraseña mientras otro login rehashea: el hash verificado ya no es el guardado
$rehash = new ReflectionMethod(Usuario::class, 'actualizarHashSiHaceFalta');
$vigente = $hashDe($id);
$rehash->invoke($modelo, ['idusuario' => $id, 'clave' => $antiguo], 'secreto123');
verificar('el rehash no pisa una contraseña cambiada entretanto', $vigente, $hashDe($id));

$relleno = new ReflectionMethod(Usuario::class, 'costesDeRelleno');
$trabajo = fn(string $hash) => (2 ** $coste($hash))
    + array_sum(array_map(fn($c) => 2 ** $c, $relleno->invoke(null, $hash)));
verificar('rechazar un hash antiguo cuesta lo mismo que rechazar el dummy', $trabajo($dummy), $trabajo($antiguo));
foreach ((new ReflectionClassConstant(Usuario::class, 'HASH_RELLENO'))->getValue() as $c => $hash) {
    verificar("el hash de relleno $c es un bcrypt de ese coste", [60, $c], [strlen($hash), $coste($hash)]);
}

terminar();
