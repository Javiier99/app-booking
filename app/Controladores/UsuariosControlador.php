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

        $enviado = $this->enviarInvitacion($config, $pdo, $idUsuario, $nombre, $email);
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

    public function reenviarInvitacion(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $idObjetivo = (int) ($_POST['id_usuario'] ?? 0);
        $modelo = new UsuarioModelo();
        $correo = new CorreoServicio();
        $correoConfigurado = $correo->configurado($config);

        if (!csrf_valido($csrf)) {
            $this->render($pdo, $adminPath, $usuario, $modelo->listar($pdo), [
                'error' => 'La sesión ha caducado. Vuelve a intentarlo.',
                'mensaje' => '', 'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
            ], 400);
            return;
        }

        $objetivo = $modelo->buscarPorId($pdo, $idObjetivo);
        if (!is_array($objetivo) || (int) ($objetivo['activo'] ?? 0) === 1) {
            $this->render($pdo, $adminPath, $usuario, $modelo->listar($pdo), [
                'error' => 'No se puede reenviar la invitación.',
                'mensaje' => '', 'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        if (!$correoConfigurado) {
            $this->render($pdo, $adminPath, $usuario, $modelo->listar($pdo), [
                'error' => 'No se puede reenviar la invitación porque el correo no está configurado.',
                'mensaje' => '', 'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        $enviado = $this->enviarInvitacion($config, $pdo, $idObjetivo, (string) $objetivo['nombre'], (string) $objetivo['email']);
        $usuarios = $modelo->listar($pdo);
        $this->render($pdo, $adminPath, $usuario, $usuarios, [
            'error' => $enviado ? '' : 'No se ha podido reenviar la invitación. Revisa la configuración.',
            'mensaje' => $enviado ? 'Invitación reenviada correctamente. El enlace anterior ya no es válido.' : '',
            'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
        ]);
    }

    public function anularInvitacion(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $idObjetivo = (int) ($_POST['id_usuario'] ?? 0);
        $modelo = new UsuarioModelo();
        $correoConfigurado = (new CorreoServicio())->configurado($config);

        if (!csrf_valido($csrf)) {
            $this->render($pdo, $adminPath, $usuario, $modelo->listar($pdo), [
                'error' => 'La sesión ha caducado. Vuelve a intentarlo.',
                'mensaje' => '', 'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
            ], 400);
            return;
        }

        $objetivo = $modelo->buscarPorId($pdo, $idObjetivo);
        if (!is_array($objetivo) || (int) ($objetivo['activo'] ?? 0) === 1 || (int) $objetivo['id_usuario'] === (int) $usuario['id_usuario']) {
            $this->render($pdo, $adminPath, $usuario, $modelo->listar($pdo), [
                'error' => 'No se puede anular la invitación.',
                'mensaje' => '', 'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
            ]);
            return;
        }

        $tokens = new TokenUsuarioModelo();
        $tokens->eliminarPorUsuario($pdo, $idObjetivo);
        $modelo->eliminar($pdo, $idObjetivo);

        $this->render($pdo, $adminPath, $usuario, $modelo->listar($pdo), [
            'error' => '',
            'mensaje' => 'Invitación anulada correctamente.',
            'nombre' => '', 'email' => '', 'correo_configurado' => $correoConfigurado,
        ]);
    }

    private function enviarInvitacion(array $config, PDO $pdo, int $idUsuario, string $nombre, string $email): bool
    {
        $tokenPlano = bin2hex(random_bytes(32));
        $tokenHash = hash_token($tokenPlano);
        $tokens = new TokenUsuarioModelo();

        $baseUrl = rtrim((string) ($config['url'] ?? ''), '/');
        $enlace = $baseUrl . '/invitacion?token=' . urlencode($tokenPlano);
        $empresa = $this->cargarEmpresa($pdo);
        $nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
        $logoPath = dirname(__DIR__, 2) . '/public/img/logo-correo.png';
        $logoExiste = is_file($logoPath);

        $asunto = 'Invitación al panel - ' . $nombreEmpresa;
        $html = $this->plantillaInvitacion($nombreEmpresa, $nombre, $enlace, $logoExiste);
        $texto = "Te han invitado al panel de " . $nombreEmpresa . ".\n\nAbre este enlace para activar tu cuenta y crear tu contraseña (caduca en 24 horas y solo funciona una vez):\n" . $enlace;

        $configEnvio = $config;
        $configEnvio['mail_from_name'] = $nombreEmpresa;
        $correo = new CorreoServicio();
        $embebidos = $logoExiste ? [['path' => $logoPath, 'cid' => 'logo_empresa', 'name' => 'logo-correo.png']] : [];
        $enviado = $correo->enviar($configEnvio, $email, $asunto, $html, $texto, $embebidos);

        if ($enviado) {
            $tokens->anularPorUsuarioYTipo($pdo, $idUsuario, 'invitacion');
            $tokens->crear($pdo, $idUsuario, 'invitacion', $tokenHash, $tokens->caducidadMinutos(24 * 60));
        }

        return $enviado;
    }

    private function plantillaInvitacion(string $nombreEmpresa, string $nombreInvitado, string $enlace, bool $conLogo = false): string
    {
        $nombre = e($nombreEmpresa);
        $invitado = e($nombreInvitado);
        $url = e($enlace);
        $logoHtml = $conLogo
            ? '<p style="margin:0 0 20px;"><img src="cid:logo_empresa" alt="' . $nombre . '" width="140" style="display:block;max-width:140px;height:auto;border:0;"></p>'
            : '';
        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>' .
            '<body style="margin:0;padding:0;background:#0F0E0C;color:#F2EDE4;font-family:Arial,sans-serif;">' .
            '<div style="max-width:600px;margin:0 auto;padding:24px;background:#0F0E0C;color:#F2EDE4;">' .
            $logoHtml .
            '<h1 style="margin:0 0 16px;font-size:24px;color:#C3A573;font-family:Arial,sans-serif;">' . $nombre . '</h1>' .
            '<p style="line-height:1.6;color:#F2EDE4;margin:0 0 12px;">Hola ' . $invitado . ',</p>' .
            '<p style="line-height:1.6;color:#F2EDE4;margin:0 0 12px;">Te han invitado a acceder al panel de ' . $nombre . '.</p>' .
            '<p style="line-height:1.6;color:#F2EDE4;margin:0 0 20px;">Pulsa el botón para activar tu cuenta y crear tu contraseña. Este enlace caduca en 24 horas y solo funciona una vez.</p>' .
            '<p style="margin:24px 0;"><a href="' . $url . '" style="display:inline-block;background:#C3A573;color:#0F0E0C;text-decoration:none;padding:12px 20px;border-radius:4px;font-weight:bold;">Activar cuenta</a></p>' .
            '<p style="line-height:1.6;font-size:12px;color:#F2EDE4;word-break:break-word;margin:0;">Si el botón no funciona, copia este enlace en tu navegador:<br><span style="color:#D3B380;">' . $url . '</span></p>' .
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
