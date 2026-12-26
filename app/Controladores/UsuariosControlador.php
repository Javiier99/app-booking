<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Modelos\TokenUsuarioModelo;
use App\Modelos\UsuarioModelo;
use App\Servicios\AuthServicio;
use App\Servicios\CorreoServicio;
use PDO;

final class UsuariosControlador
{
    public function mostrar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $modelo = new UsuarioModelo();
        $usuarios = $modelo->listar($pdo);
        $this->render($pdo, $adminPath, $usuario, $usuarios, [
            'error' => '',
            'mensaje' => '',
            'nombre' => '',
            'email' => '',
            'correo_configurado' => (new CorreoServicio())->configurado($config),
        ]);
    }

    public function invitar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

        $modelo = new UsuarioModelo();
        $usuarios = $modelo->listar($pdo);
        $correo = new CorreoServicio();
        $correoConfigurado = $correo->configurado($config);

        if (!csrf_valido($csrf)) {
            $this->render($pdo, $adminPath, $usuario, $usuarios, [
                'error' => 'La sesión ha caducado. Vuelve a intentarlo.',
                'mensaje' => '',
                'nombre' => $nombre,
                'email' => $email,
                'correo_configurado' => $correoConfigurado,
            ], 400);
            return;
        }

        if (count($usuarios) >= 2) {
            $this->render($pdo, $adminPath, $usuario, $usuarios, [
                'error' => 'Ya existen 2 usuarios. No se pueden añadir más.',
                'mensaje' => '',
                'nombre' => $nombre,
                'email' => $email,
                'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        if ($nombre === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->render($pdo, $adminPath, $usuario, $usuarios, [
                'error' => 'Revisa el nombre y el email.',
                'mensaje' => '',
                'nombre' => $nombre,
                'email' => $email,
                'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        if ($modelo->buscarPorEmail($pdo, $email) !== null) {
            $this->render($pdo, $adminPath, $usuario, $usuarios, [
                'error' => 'No se ha podido crear la invitación. Revisa los datos.',
                'mensaje' => '',
                'nombre' => $nombre,
                'email' => $email,
                'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        if (!$correoConfigurado) {
            $this->render($pdo, $adminPath, $usuario, $usuarios, [
                'error' => 'No se puede enviar la invitación porque el correo no está configurado.',
                'mensaje' => '',
                'nombre' => $nombre,
                'email' => $email,
                'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        $passwordTemporal = bin2hex(random_bytes(32));
        $hashTemporal = password_hash($passwordTemporal, PASSWORD_BCRYPT, ['cost' => 12]);
        $idUsuario = $modelo->crearInvitado($pdo, $nombre, $email, $hashTemporal);

        $tokenPlano = bin2hex(random_bytes(32));
        $tokenHash = hash_token($tokenPlano);
        $tokens = new TokenUsuarioModelo();
        $tokens->anularPorUsuarioYTipo($pdo, $idUsuario, 'invitacion');
        $tokens->crear($pdo, $idUsuario, 'invitacion', $tokenHash, $tokens->caducidadMinutos(24 * 60));

        $baseUrl = rtrim((string) ($config['url'] ?? ''), '/');
        $enlace = $baseUrl . '/invitacion?token=' . urlencode($tokenPlano);
        $empresa = $this->cargarEmpresa($pdo);
        $nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');

        $asunto = 'Invitación al panel - ' . $nombreEmpresa;
        $html = $this->plantillaInvitacion($nombreEmpresa, $nombre, $enlace);
        $texto = "Te han invitado al panel de " . $nombreEmpresa . ".\n\nAbre este enlace para activar tu cuenta y crear tu contraseña (caduca en 24 horas y solo funciona una vez):\n" . $enlace;

        $enviado = $correo->enviar($config, $email, $asunto, $html, $texto);
        $usuarios = $modelo->listar($pdo);

        if (!$enviado) {
            $this->render($pdo, $adminPath, $usuario, $usuarios, [
                'error' => 'La invitación se ha creado, pero no se ha podido enviar el correo. Revisa la configuración.',
                'mensaje' => '',
                'nombre' => '',
                'email' => '',
                'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        $this->render($pdo, $adminPath, $usuario, $usuarios, [
            'error' => '',
            'mensaje' => 'Invitación enviada correctamente.',
            'nombre' => '',
            'email' => '',
            'correo_configurado' => $correoConfigurado,
        ]);
    }

    private function plantillaInvitacion(string $nombreEmpresa, string $nombreInvitado, string $enlace): string
    {
        $nombre = e($nombreEmpresa);
        $invitado = e($nombreInvitado);
        $url = e($enlace);
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>' .
            '<body style="margin:0;padding:0;background:#111;color:#f2ede4;font-family:Arial,sans-serif;">' .
            '<div style="max-width:600px;margin:0 auto;padding:24px;">' .
            '<h1 style="margin:0 0 16px;font-size:24px;color:#d4af6a;">' . $nombre . '</h1>' .
            '<p style="line-height:1.6;">Hola ' . $invitado . ',</p>' .
            '<p style="line-height:1.6;">Te han invitado a acceder al panel de ' . $nombre . '.</p>' .
            '<p style="line-height:1.6;">Pulsa el botón para activar tu cuenta y crear tu contraseña. Este enlace caduca en 24 horas y solo funciona una vez.</p>' .
            '<p style="margin:24px 0;"><a href="' . $url . '" style="display:inline-block;background:#d4af6a;color:#111;text-decoration:none;padding:12px 20px;border-radius:4px;font-weight:bold;">Activar cuenta</a></p>' .
            '<p style="line-height:1.6;font-size:12px;color:#b8ae9a;word-break:break-word;">Si el botón no funciona, copia este enlace en tu navegador:<br>' . $url . '</p>' .
            '</div></body></html>';
    }

    private function render(PDO $pdo, string $adminPath, array $usuario, array $usuarios, array $datos, int $status = 200): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $tituloPagina = 'Usuarios | Panel MDR Nails';
        $seccionActiva = 'usuarios';
        $rutaAdmin = $adminPath;
        $error = (string) ($datos['error'] ?? '');
        $mensaje = (string) ($datos['mensaje'] ?? '');
        $nombre = (string) ($datos['nombre'] ?? '');
        $email = (string) ($datos['email'] ?? '');
        $correoConfigurado = (bool) ($datos['correo_configurado'] ?? false);
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/panel/usuarios.php';
    }

    private function exigirSesion(PDO $pdo, string $adminPath): array
    {
        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);
        if (!is_array($usuario)) {
            header('Location: ' . $adminPath);
            exit;
        }
        return $usuario;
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
