<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Modelos\TokenUsuarioModelo;
use App\Modelos\UsuarioModelo;
use App\Servicios\AuthServicio;
use PDO;

final class InvitacionControlador
{
    public function mostrar(array $config, PDO $pdo): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $auth = new AuthServicio();
        $sesionPanelActiva = is_array($auth->usuarioActual($pdo));
        $registro = $this->obtenerTokenValido($pdo, $token);
        $this->render($pdo, [
            'token' => $token,
            'token_valido' => is_array($registro),
            'email' => is_array($registro) ? (string) $registro['email'] : '',
            'nombre' => '',
            'error' => '',
            'exito' => false,
            'sesion_panel_activa' => $sesionPanelActiva,
        ], is_array($registro) || $sesionPanelActiva ? 200 : 400);
    }

    public function procesar(array $config, PDO $pdo): void
    {
        $token = (string) ($_POST['token'] ?? '');
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password_confirmacion'] ?? '');
        $csrf = (string) ($_POST['_csrf'] ?? '');

        $auth = new AuthServicio();
        if (is_array($auth->usuarioActual($pdo))) {
            $this->render($pdo, [
                'token' => $token,
                'token_valido' => false,
                'email' => '',
                'nombre' => $nombre,
                'error' => '',
                'exito' => false,
                'sesion_panel_activa' => true,
            ], 403);
            return;
        }

        if (!csrf_valido($csrf)) {
            $registro = $this->obtenerTokenValido($pdo, $token);
            $this->render($pdo, [
                'token' => $token,
                'token_valido' => is_array($registro),
                'email' => is_array($registro) ? (string) $registro['email'] : '',
                'nombre' => $nombre,
                'error' => 'El formulario ha caducado. Vuelve a intentarlo.',
                'exito' => false,
            ], 400);
            return;
        }

        $registro = $this->obtenerTokenValido($pdo, $token);
        if (!is_array($registro)) {
            $this->render($pdo, [
                'token' => '',
                'token_valido' => false,
                'email' => '',
                'nombre' => '',
                'error' => 'El enlace no es válido o ha caducado.',
                'exito' => false,
            ], 400);
            return;
        }

        if ($nombre === '' || mb_strlen($nombre) > 100) {
            $this->render($pdo, [
                'token' => $token,
                'token_valido' => true,
                'email' => (string) $registro['email'],
                'nombre' => $nombre,
                'error' => 'El nombre es obligatorio.',
                'exito' => false,
            ]);
            return;
        }

        if ($password === '' || $password2 === '' || $password !== $password2) {
            $this->render($pdo, [
                'token' => $token,
                'token_valido' => true,
                'email' => (string) $registro['email'],
                'nombre' => $nombre,
                'error' => 'Las contraseñas no coinciden.',
                'exito' => false,
            ]);
            return;
        }

        if (!password_valida($password)) {
            $this->render($pdo, [
                'token' => $token,
                'token_valido' => true,
                'email' => (string) $registro['email'],
                'nombre' => $nombre,
                'error' => 'La contraseña debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).',
                'exito' => false,
            ]);
            return;
        }

        $usuarios = new UsuarioModelo();
        $tokens = new TokenUsuarioModelo();
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $usuarios->actualizarNombre($pdo, (int) $registro['id_usuario'], $nombre);
        $usuarios->actualizarPassword($pdo, (int) $registro['id_usuario'], $hash);
        $usuarios->activar($pdo, (int) $registro['id_usuario']);
        $tokens->marcarUsado($pdo, (int) $registro['id_token']);

        $this->render($pdo, [
            'token' => '',
            'token_valido' => false,
            'email' => '',
            'nombre' => '',
            'error' => '',
            'exito' => true,
        ]);
    }

    private function obtenerTokenValido(PDO $pdo, string $token): ?array
    {
        if ($token === '' || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }
        $tokens = new TokenUsuarioModelo();
        return $tokens->buscarPorHashValido($pdo, hash_token($token), 'invitacion');
    }

    private function render(PDO $pdo, array $datos, int $status = 200): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $token = (string) ($datos['token'] ?? '');
        $tokenValido = (bool) ($datos['token_valido'] ?? false);
        $email = (string) ($datos['email'] ?? '');
        $nombre = (string) ($datos['nombre'] ?? '');
        $error = (string) ($datos['error'] ?? '');
        $exito = (bool) ($datos['exito'] ?? false);
        $sesionPanelActiva = (bool) ($datos['sesion_panel_activa'] ?? false);
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/publico/invitacion.php';
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        try {
            $modelo = new EmpresaModelo();
            return $modelo->obtener($pdo);
        } catch (\Throwable $e) {
            return ['nombre' => 'MDR Nails', 'logo' => 'logo.png'];
        }
    }
}

