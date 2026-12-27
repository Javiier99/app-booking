<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Modelos\TokenUsuarioModelo;
use App\Modelos\UsuarioModelo;
use App\Servicios\AuthServicio;
use App\Servicios\CorreoServicio;
use PDO;

final class RecuperacionControlador
{
    public function mostrarSolicitud(array $config, PDO $pdo): void
    {
        $this->renderSolicitud($pdo, ['email' => '', 'mensaje' => '', 'error' => '']);
    }

    public function procesarSolicitud(array $config, PDO $pdo): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $csrf = (string) ($_POST['_csrf'] ?? '');

        if (!csrf_valido($csrf)) {
            $this->renderSolicitud($pdo, [
                'email' => $email,
                'mensaje' => '',
                'error' => 'El formulario ha caducado. Vuelve a intentarlo.',
            ], 400);
            return;
        }

        // Mismo mensaje exista o no el email.
        $mensajeGenerico = 'Si el email existe, recibirás un enlace para crear una nueva contraseña. Revisa también la carpeta de spam.';

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $usuarios = new UsuarioModelo();
            $usuario = $usuarios->buscarPorEmail($pdo, mb_strtolower($email));
            if (is_array($usuario) && (int) ($usuario['activo'] ?? 0) === 1) {
                $this->enviarEnlaceRecuperacion($config, $pdo, $usuario);
            }
        }

        $this->renderSolicitud($pdo, [
            'email' => '',
            'mensaje' => $mensajeGenerico,
            'error' => '',
        ]);
    }

    public function mostrarRestablecer(array $config, PDO $pdo): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $valido = $this->tokenValido($pdo, $token);
        $this->renderRestablecer($pdo, [
            'token' => $token,
            'token_valido' => $valido,
            'error' => '',
            'exito' => false,
        ], $valido ? 200 : 400);
    }

    public function procesarRestablecer(array $config, PDO $pdo): void
    {
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password_confirmacion'] ?? '');
        $csrf = (string) ($_POST['_csrf'] ?? '');

        if (!csrf_valido($csrf)) {
            $this->renderRestablecer($pdo, [
                'token' => $token,
                'token_valido' => $this->tokenValido($pdo, $token),
                'error' => 'El formulario ha caducado. Vuelve a intentarlo.',
                'exito' => false,
            ], 400);
            return;
        }

        $registro = $this->obtenerTokenValido($pdo, $token);
        if (!is_array($registro)) {
            $this->renderRestablecer($pdo, [
                'token' => '',
                'token_valido' => false,
                'error' => 'El enlace no es válido o ha caducado. Solicita uno nuevo.',
                'exito' => false,
            ], 400);
            return;
        }

        if ($password === '' || $password2 === '' || $password !== $password2) {
            $this->renderRestablecer($pdo, [
                'token' => $token,
                'token_valido' => true,
                'error' => 'Las contraseñas no coinciden.',
                'exito' => false,
            ]);
            return;
        }

        if (!password_valida($password)) {
            $this->renderRestablecer($pdo, [
                'token' => $token,
                'token_valido' => true,
                'error' => 'La contraseña debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).',
                'exito' => false,
            ]);
            return;
        }

        $usuarios = new UsuarioModelo();
        $tokens = new TokenUsuarioModelo();
        $auth = new AuthServicio();

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $usuarios->actualizarPassword($pdo, (int) $registro['id_usuario'], $hash);
        $tokens->marcarUsado($pdo, (int) $registro['id_token']);
        $auth->invalidarSesionesRecordadas($pdo, (int) $registro['id_usuario']);

        $this->renderRestablecer($pdo, [
            'token' => '',
            'token_valido' => false,
            'error' => '',
            'exito' => true,
        ]);
    }

    private function enviarEnlaceRecuperacion(array $config, PDO $pdo, array $usuario): void
    {
        $correo = new CorreoServicio();
        if (!$correo->configurado($config)) {
            $correo->enviar($config, '', '', '');
            return;
        }

        $tokenPlano = bin2hex(random_bytes(32));
        $tokenHash = hash_token($tokenPlano);
        $tokens = new TokenUsuarioModelo();
        $tokens->anularPorUsuarioYTipo($pdo, (int) $usuario['id_usuario'], 'recuperacion');
        $tokens->crear($pdo, (int) $usuario['id_usuario'], 'recuperacion', $tokenHash, $tokens->caducidadMinutos(30));

        $baseUrl = rtrim((string) ($config['url'] ?? ''), '/');
        $enlace = $baseUrl . '/nueva-contrasena?token=' . urlencode($tokenPlano);

        $empresa = $this->cargarEmpresa($pdo);
        $nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
        $logoPath = dirname(__DIR__, 2) . '/public/img/logo-correo.png';
        $logoExiste = is_file($logoPath);
        $asunto = 'Recuperar contraseña - ' . $nombreEmpresa;
        $html = $this->plantillaRecuperacion($nombreEmpresa, $enlace, $logoExiste);
        $texto = "Has solicitado restablecer tu contraseña.\n\nAbre este enlace para crear una nueva contraseña (caduca en 30 minutos y solo funciona una vez):\n" . $enlace . "\n\nSi no has solicitado este cambio, puedes ignorar este correo.";

        $configEnvio = $config;
        $configEnvio['mail_from_name'] = $nombreEmpresa;
        $embebidos = $logoExiste ? [['path' => $logoPath, 'cid' => 'logo_empresa', 'name' => 'logo-correo.png']] : [];
        $correo->enviar($configEnvio, (string) $usuario['email'], $asunto, $html, $texto, $embebidos);
    }

    private function plantillaRecuperacion(string $nombreEmpresa, string $enlace, bool $conLogo = false): string
    {
        $nombre = e($nombreEmpresa);
        $url = e($enlace);
        $logoHtml = $conLogo
            ? '<p style="margin:0 0 20px;"><img src="cid:logo_empresa" alt="' . $nombre . '" width="140" style="display:block;max-width:140px;height:auto;border:0;"></p>'
            : '';
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>' .
            '<body style="margin:0;padding:0;background:#0F0E0C;color:#F2EDE4;font-family:Arial,sans-serif;">' .
            '<div style="max-width:600px;margin:0 auto;padding:24px;background:#0F0E0C;color:#F2EDE4;">' .
            $logoHtml .
            '<h1 style="margin:0 0 16px;font-size:24px;color:#C3A573;font-family:Arial,sans-serif;">' . $nombre . '</h1>' .
            '<p style="line-height:1.6;color:#F2EDE4;margin:0 0 12px;">Has solicitado restablecer tu contraseña.</p>' .
            '<p style="line-height:1.6;color:#F2EDE4;margin:0 0 20px;">Pulsa el botón para crear una nueva contraseña. Este enlace caduca en 30 minutos y solo funciona una vez.</p>' .
            '<p style="margin:24px 0;"><a href="' . $url . '" style="display:inline-block;background:#C3A573;color:#0F0E0C;text-decoration:none;padding:12px 20px;border-radius:4px;font-weight:bold;">Crear nueva contraseña</a></p>' .
            '<p style="line-height:1.6;font-size:14px;color:#F2EDE4;margin:0 0 12px;">Si no has solicitado este cambio, puedes ignorar este correo.</p>' .
            '<p style="line-height:1.6;font-size:12px;color:#F2EDE4;word-break:break-word;margin:0;">Si el botón no funciona, copia este enlace en tu navegador:<br><span style="color:#D3B380;">' . $url . '</span></p>' .
            '</div></body></html>';
    }

    private function tokenValido(PDO $pdo, string $token): bool
    {
        return $this->obtenerTokenValido($pdo, $token) !== null;
    }

    private function obtenerTokenValido(PDO $pdo, string $token): ?array
    {
        if ($token === '' || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }
        $tokens = new TokenUsuarioModelo();
        return $tokens->buscarPorHashValido($pdo, hash_token($token), 'recuperacion');
    }

    private function renderSolicitud(PDO $pdo, array $datos, int $status = 200): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $email = (string) ($datos['email'] ?? '');
        $mensaje = (string) ($datos['mensaje'] ?? '');
        $error = (string) ($datos['error'] ?? '');
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/publico/recuperar-contrasena.php';
    }

    private function renderRestablecer(PDO $pdo, array $datos, int $status = 200): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $token = (string) ($datos['token'] ?? '');
        $tokenValido = (bool) ($datos['token_valido'] ?? false);
        $error = (string) ($datos['error'] ?? '');
        $exito = (bool) ($datos['exito'] ?? false);
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/publico/nueva-contrasena.php';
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

