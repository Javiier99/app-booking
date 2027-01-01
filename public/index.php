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

function renderizar_error_bd(string $raiz): void
{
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
}

try {
    $pdo = require $raiz . '/config/database.php';
} catch (Throwable $e) {
    renderizar_error_bd($raiz);
    exit;
}

try {
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $ruta = parse_url($uri, PHP_URL_PATH) ?: '/';
    $ruta = rtrim($ruta, '/') ?: '/';

    $adminPath = rtrim((string) ($config['admin_path'] ?? '/panel-ejemplo-cambiar'), '/') ?: '/panel-ejemplo-cambiar';

    if ($ruta === $adminPath || str_starts_with($ruta, $adminPath . '/')) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
        header('X-Robots-Tag: noindex, nofollow, noarchive');

        $subruta = substr($ruta, strlen($adminPath));
        $subruta = $subruta === '' ? '/' : $subruta;

        $rutasPanel = [
            'GET' => [
                '/' => [App\Controladores\AuthControlador::class, 'mostrarLogin'],
                '/inicio' => [App\Controladores\PanelControlador::class, 'inicio'],
                '/mi-cuenta' => [App\Controladores\MiCuentaControlador::class, 'mostrar'],
                '/mi-cuenta/frase' => [App\Controladores\MiCuentaControlador::class, 'mostrarFrase'],
                '/usuarios' => [App\Controladores\UsuariosControlador::class, 'mostrar'],
                '/empresa' => [App\Controladores\EmpresaControlador::class, 'mostrar'],
                '/servicios' => [App\Controladores\ServiciosControlador::class, 'mostrar'],
                '/horario' => [App\Controladores\HorarioControlador::class, 'mostrar'],
                '/dias-no-disponibles' => [App\Controladores\BloqueosControlador::class, 'mostrar'],
            ],
            'POST' => [
                '/' => [App\Controladores\AuthControlador::class, 'procesarLogin'],
                '/entrar' => [App\Controladores\AuthControlador::class, 'procesarLogin'],
                '/salir' => [App\Controladores\AuthControlador::class, 'cerrarSesion'],
                '/mi-cuenta/frase/iniciar' => [App\Controladores\MiCuentaControlador::class, 'iniciarFrase'],
                '/mi-cuenta/frase/confirmar' => [App\Controladores\MiCuentaControlador::class, 'confirmarFrase'],
                '/mi-cuenta/password' => [App\Controladores\MiCuentaControlador::class, 'cambiarPassword'],
                '/usuarios/invitar' => [App\Controladores\UsuariosControlador::class, 'invitar'],
                '/usuarios/reenviar-invitacion' => [App\Controladores\UsuariosControlador::class, 'reenviarInvitacion'],
                '/usuarios/anular-invitacion' => [App\Controladores\UsuariosControlador::class, 'anularInvitacion'],
                '/empresa/guardar' => [App\Controladores\EmpresaControlador::class, 'guardar'],
                '/servicios/guardar' => [App\Controladores\ServiciosControlador::class, 'crear'],
                '/servicios/actualizar' => [App\Controladores\ServiciosControlador::class, 'actualizar'],
                '/servicios/mover' => [App\Controladores\ServiciosControlador::class, 'mover'],
                '/horario/intervalo' => [App\Controladores\HorarioControlador::class, 'guardarIntervalo'],
                '/horario/dias' => [App\Controladores\HorarioControlador::class, 'guardarDias'],
                '/horario/franjas/guardar' => [App\Controladores\HorarioControlador::class, 'crearFranja'],
                '/horario/franjas/actualizar' => [App\Controladores\HorarioControlador::class, 'actualizarFranja'],
                '/horario/franjas/eliminar' => [App\Controladores\HorarioControlador::class, 'eliminarFranja'],
                '/dias-no-disponibles/guardar' => [App\Controladores\BloqueosControlador::class, 'crear'],
                '/dias-no-disponibles/eliminar' => [App\Controladores\BloqueosControlador::class, 'eliminar'],
            ],
        ];

        $accion = $rutasPanel[$metodo][$subruta] ?? null;
        if ($accion === null) {
            $controlador = new App\Controladores\PaginasControlador();
            $controlador->noEncontrada($config, $pdo);
            exit;
        }

        [$claseControlador, $metodoControlador] = $accion;
        $controlador = new $claseControlador();
        $controlador->$metodoControlador($config, $pdo, $adminPath);
        exit;
    }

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
