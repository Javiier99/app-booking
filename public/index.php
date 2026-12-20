<?php

declare(strict_types=1);

$raiz = dirname(__DIR__);

require $raiz . '/vendor/autoload.php';
require $raiz . '/config/env.php';

$config = require $raiz . '/config/app.php';

if ($config['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

require $raiz . '/app/Utilidades/ayudas.php';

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
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');

    $empresa = [
        'nombre' => 'MDR Nails',
        'nif' => '',
        'email' => '',
        'telefono' => '',
        'whatsapp' => '',
        'direccion' => '',
        'logo' => 'logo.png',
    ];
    $tituloPagina = 'Error | MDR Nails';
    $tituloError = 'Ha ocurrido un error';
    $mensajeError = 'No hemos podido cargar la página en este momento. Inténtalo de nuevo más tarde.';
    $textoBoton = 'Volver a la reserva';
    $enlaceBoton = '/';

    require $raiz . '/app/Vistas/publico/error.php';
    exit;
}

try {
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $ruta = parse_url($uri, PHP_URL_PATH) ?: '/';

    $rutas = require $raiz . '/app/rutas.php';
    $accion = $rutas[$metodo][$ruta] ?? null;

    if ($accion === null) {
        $controlador = new App\Controladores\PaginasControlador();
        $controlador->noEncontrada($config, $pdo);
        exit;
    }

    [$claseControlador, $metodoControlador] = $accion;
    $controlador = new $claseControlador();
    $controlador->$metodoControlador($config, $pdo);
} catch (Throwable $e) {
    $controlador = new App\Controladores\PaginasControlador();
    $controlador->errorGenerico($config, isset($pdo) && $pdo instanceof PDO ? $pdo : null);
    exit;
}
