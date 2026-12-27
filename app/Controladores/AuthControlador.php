<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Servicios\AuthServicio;
use PDO;

final class AuthControlador
{
    public function mostrarLogin(array $config, PDO $pdo, string $adminPath): void
    {
        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);
        if (is_array($usuario)) {
            $this->redirigir($adminPath . '/inicio');
        }

        $this->renderLogin($pdo, $adminPath, [
            'email' => (string) flash_leer('login_email', ''),
            'recordar' => (bool) flash_leer('login_recordar', false),
            'error' => (string) flash_leer('login_error', ''),
        ]);
    }

    public function procesarLogin(array $config, PDO $pdo, string $adminPath): void
    {
        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);
        if (is_array($usuario)) {
            $this->redirigir($adminPath . '/inicio');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $recordar = isset($_POST['recordar']) && (string) $_POST['recordar'] === '1';
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $ip = $this->ipCliente();

        if (!csrf_valido($csrf)) {
            $this->flashLogin('El formulario ha caducado. Vuelve a intentarlo.', $email, false);
            $this->redirigir($adminPath);
        }

        if ($email === '' || $password === '') {
            $this->flashLogin('Email o contraseña incorrectos.', $email, $recordar);
            $this->redirigir($adminPath);
        }

        $resultado = $auth->intentarLogin($pdo, $email, $password, $recordar, $ip);
        if (!($resultado['ok'] ?? false)) {
            $this->flashLogin((string) ($resultado['error'] ?? 'Email o contraseña incorrectos.'), $email, $recordar);
            $this->redirigir($adminPath);
        }

        $this->redirigir($adminPath . '/inicio');
    }

    public function cerrarSesion(array $config, PDO $pdo, string $adminPath): void
    {
        $csrf = (string) ($_POST['_csrf'] ?? '');
        iniciar_sesion_segura();

        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);

        if (!is_array($usuario) || !csrf_valido($csrf)) {
            $this->redirigir($adminPath);
        }

        $auth->cerrarSesion($pdo);
        $this->redirigir($adminPath);
    }

    private function flashLogin(string $error, string $email, bool $recordar): void
    {
        flash_guardar('login_error', $error);
        flash_guardar('login_email', $email);
        flash_guardar('login_recordar', $recordar);
    }

    private function renderLogin(PDO $pdo, string $adminPath, array $datos, int $status = 200): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $email = (string) ($datos['email'] ?? '');
        $recordar = (bool) ($datos['recordar'] ?? false);
        $error = (string) ($datos['error'] ?? '');
        $action = $adminPath;

        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/panel/login.php';
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        try {
            $modelo = new EmpresaModelo();
            return $modelo->obtener($pdo);
        } catch (\Throwable $e) {
            return [
                'nombre' => 'MDR Nails',
                'nif' => '',
                'email' => '',
                'telefono' => '',
                'whatsapp' => '',
                'direccion' => '',
                'logo' => 'logo.png',
            ];
        }
    }

    private function ipCliente(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return mb_substr($ip, 0, 45);
    }

    private function redirigir(string $destino): void
    {
        header('Location: ' . $destino);
        exit;
    }
}
