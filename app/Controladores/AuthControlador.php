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
            'email' => '',
            'recordar' => false,
            'error' => '',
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
            http_response_code(400);
            $this->renderLogin($pdo, $adminPath, [
                'email' => $email,
                'recordar' => false,
                'error' => 'La sesión ha caducado. Vuelve a intentarlo.',
            ]);
            return;
        }

        if ($email === '' || $password === '') {
            $this->renderLogin($pdo, $adminPath, [
                'email' => $email,
                'recordar' => $recordar,
                'error' => 'Email o contraseña incorrectos.',
            ]);
            return;
        }

        $resultado = $auth->intentarLogin($pdo, $email, $password, $recordar, $ip);
        if (!($resultado['ok'] ?? false)) {
            $this->renderLogin($pdo, $adminPath, [
                'email' => $email,
                'recordar' => $recordar,
                'error' => (string) ($resultado['error'] ?? 'Email o contraseña incorrectos.'),
            ]);
            return;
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
            http_response_code(400);
            $this->redirigir($adminPath);
        }

        $auth->cerrarSesion($pdo);
        $this->redirigir($adminPath);
    }

    private function renderLogin(PDO $pdo, string $adminPath, array $datos): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $email = (string) ($datos['email'] ?? '');
        $recordar = (bool) ($datos['recordar'] ?? false);
        $error = (string) ($datos['error'] ?? '');
        $action = $adminPath;

        http_response_code(200);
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
