<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Modelos\IntentoLoginModelo;
use App\Modelos\TokenUsuarioModelo;
use App\Modelos\UsuarioModelo;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class AuthServicio
{
    private const COOKIE_RECORDAR = 'mdr_recordar';
    private const MAX_INTENTOS = 5;
    private const BLOQUEO_MINUTOS = 15;
    private const INACTIVIDAD_MINUTOS = 30;
    private const RECORDAR_DIAS = 14;

    public function __construct(
        private UsuarioModelo $usuarios = new UsuarioModelo(),
        private IntentoLoginModelo $intentos = new IntentoLoginModelo(),
        private TokenUsuarioModelo $tokens = new TokenUsuarioModelo(),
    ) {
    }

    public function intentarLogin(PDO $pdo, string $email, string $password, bool $recordar, string $ip): array
    {
        $emailNormalizado = mb_strtolower(trim($email));

        if ($this->intentos->contarFallosRecientes($pdo, $emailNormalizado, self::BLOQUEO_MINUTOS) >= self::MAX_INTENTOS) {
            $this->intentos->registrar($pdo, $emailNormalizado, $ip, false);
            return ['ok' => false, 'error' => 'Email o contraseña incorrectos.'];
        }

        $usuario = $this->usuarios->buscarPorEmail($pdo, $emailNormalizado);
        $hash = is_array($usuario) ? (string) $usuario['password_hash'] : '$2y$12$abcdefghijklmnopqrstuvwxYz1A2B3C4D5E6F7G8H9I0J1K2L3M4';

        $passwordCorrecta = password_verify($password, $hash);
        $usuarioActivo = is_array($usuario) && (int) ($usuario['activo'] ?? 0) === 1;

        if (!$usuarioActivo || !$passwordCorrecta) {
            // Mitigar enumeración y timing básico.
            $this->intentos->registrar($pdo, $emailNormalizado, $ip, false);
            return ['ok' => false, 'error' => 'Email o contraseña incorrectos.'];
        }

        $this->intentos->registrar($pdo, $emailNormalizado, $ip, true);
        $this->iniciarSesionUsuario((int) $usuario['id_usuario'], $recordar);

        if ($recordar) {
            $this->emitirTokenRecordar($pdo, (int) $usuario['id_usuario']);
        } else {
            $this->borrarCookieRecordar();
        }

        return ['ok' => true];
    }

    public function usuarioActual(PDO $pdo): ?array
    {
        iniciar_sesion_segura();

        $idUsuario = $_SESSION['panel_usuario_id'] ?? null;
        if (is_int($idUsuario) || (is_string($idUsuario) && ctype_digit($idUsuario))) {
            $idUsuario = (int) $idUsuario;
            $usuario = $this->usuarios->buscarPorId($pdo, $idUsuario);

            if (!is_array($usuario) || (int) ($usuario['activo'] ?? 0) !== 1) {
                $this->cerrarSesion($pdo);
                return null;
            }

            if ($this->sesionExpirada()) {
                // Si hay token recordar válido, se intenta recuperar más abajo.
                if (empty($_SESSION['recordada'])) {
                    $this->cerrarSesion($pdo);
                    return null;
                }
                // Sesión marcada como recordada pero inactiva: cerrar sesión PHP y restaurar por token.
                $this->limpiarSesionPhp();
            } else {
                $_SESSION['ultima_actividad'] = time();
                return $usuario;
            }
        }

        return $this->restaurarPorCookie($pdo);
    }

    public function cerrarSesion(PDO $pdo): void
    {
        iniciar_sesion_segura();

        $token = $_COOKIE[self::COOKIE_RECORDAR] ?? null;
        if (is_string($token) && $token !== '') {
            $hash = hash_token($token);
            $registro = $this->tokens->buscarRecordarValido($pdo, $hash);
            if (is_array($registro)) {
                $this->tokens->marcarUsado($pdo, (int) $registro['id_token']);
            }
        }

        $this->borrarCookieRecordar();
        $this->limpiarSesionPhp();
    }

    public function invalidarSesionesRecordadas(PDO $pdo, int $idUsuario): void
    {
        $this->tokens->anularRecordarPorUsuario($pdo, $idUsuario);
    }

    private function iniciarSesionUsuario(int $idUsuario, bool $recordar): void
    {
        iniciar_sesion_segura();
        session_regenerate_id(true);
        $_SESSION['panel_usuario_id'] = $idUsuario;
        $_SESSION['ultima_actividad'] = time();
        $_SESSION['recordada'] = $recordar;
    }

    private function sesionExpirada(): bool
    {
        $ultima = $_SESSION['ultima_actividad'] ?? null;
        if (!is_int($ultima)) {
            return true;
        }

        return (time() - $ultima) > (self::INACTIVIDAD_MINUTOS * 60);
    }

    private function restaurarPorCookie(PDO $pdo): ?array
    {
        $token = $_COOKIE[self::COOKIE_RECORDAR] ?? null;
        if (!is_string($token) || $token === '') {
            return null;
        }

        $hash = hash_token($token);
        $registro = $this->tokens->buscarRecordarValido($pdo, $hash);
        if (!is_array($registro)) {
            $this->borrarCookieRecordar();
            return null;
        }

        if ((int) ($registro['activo'] ?? 0) !== 1) {
            $this->tokens->marcarUsado($pdo, (int) $registro['id_token']);
            $this->borrarCookieRecordar();
            $this->limpiarSesionPhp();
            return null;
        }

        // Rotar token
        $this->tokens->marcarUsado($pdo, (int) $registro['id_token']);
        $this->emitirTokenRecordar($pdo, (int) $registro['id_usuario']);

        // Regenerar id de sesión igual que en un login normal.
        $this->iniciarSesionUsuario((int) $registro['id_usuario'], true);

        $usuario = $this->usuarios->buscarPorId($pdo, (int) $registro['id_usuario']);
        if (!is_array($usuario) || (int) ($usuario['activo'] ?? 0) !== 1) {
            $this->cerrarSesion($pdo);
            return null;
        }

        return $usuario;
    }

    private function emitirTokenRecordar(PDO $pdo, int $idUsuario): void
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash_token($token);
        $caducaEn = $this->tokens->caducidadDias(self::RECORDAR_DIAS);
        $this->tokens->crear($pdo, $idUsuario, 'recordar', $hash, $caducaEn);

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_ENV['APP_ENV'] ?? 'local') === 'production');

        setcookie(self::COOKIE_RECORDAR, $token, [
            'expires' => (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))
                ->modify('+' . self::RECORDAR_DIAS . ' days')->getTimestamp(),
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        $_COOKIE[self::COOKIE_RECORDAR] = $token;
    }

    private function borrarCookieRecordar(): void
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_ENV['APP_ENV'] ?? 'local') === 'production');

        setcookie(self::COOKIE_RECORDAR, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        unset($_COOKIE[self::COOKIE_RECORDAR]);
    }

    private function limpiarSesionPhp(): void
    {
        iniciar_sesion_segura();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'] ?? '/',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Strict',
            ]);
        }

        session_destroy();
    }
}
