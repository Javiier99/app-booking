<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Este script solo se puede ejecutar desde la linea de comandos.\n";
    exit(1);
}

$raiz = dirname(__DIR__);

require $raiz . '/vendor/autoload.php';
require $raiz . '/config/env.php';
$config = require $raiz . '/config/app.php';

require $raiz . '/app/Utilidades/ayudas.php';
require $raiz . '/app/Utilidades/seguridad.php';

spl_autoload_register(static function (string $clase) use ($raiz): void {
    $prefijo = 'App\\';
    $base = $raiz . '/app/';

    if (strncmp($prefijo, $clase, strlen($prefijo)) !== 0) {
        return;
    }

    $relativa = str_replace('\\', '/', substr($clase, strlen($prefijo)));
    $archivo = $base . $relativa . '.php';

    if (is_file($archivo)) {
        require $archivo;
    }
});

try {
    $pdo = require $raiz . '/config/database.php';
} catch (Throwable $e) {
    fwrite(STDERR, "Error: no se ha podido conectar con la base de datos.\n");
    exit(1);
}

$usuarios = new App\Modelos\UsuarioModelo();
if ($usuarios->contarTodos($pdo) > 0) {
    fwrite(STDOUT, "Ya existe al menos un usuario. No se ha creado ninguna cuenta.\n");
    exit(0);
}

function leer_linea(string $mensaje): string
{
    fwrite(STDOUT, $mensaje);
    $linea = fgets(STDIN);
    if ($linea === false) {
        return '';
    }
    return trim($linea);
}

$nombre = leer_linea('Nombre: ');
$email = mb_strtolower(trim(leer_linea('Email: ')));
$password = leer_linea('Contraseña (minimo 25 caracteres y al menos 1 caracter especial): ');
$passwordConfirmacion = leer_linea('Repite la contraseña: ');

if ($nombre === '' || $email === '') {
    fwrite(STDERR, "Error: el nombre y el email son obligatorios.\n");
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: el email no es valido.\n");
    exit(1);
}

if ($password !== $passwordConfirmacion) {
    fwrite(STDERR, "Error: las contraseñas no coinciden.\n");
    exit(1);
}

if (!password_valida($password)) {
    fwrite(STDERR, "Error: la contraseña debe tener 25 caracteres o mas y al menos un caracter especial (no letra ni numero; el espacio no cuenta).\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
$usuarios->crear($pdo, $nombre, $email, $hash);

fwrite(STDOUT, "Usuario creado correctamente.\n");
