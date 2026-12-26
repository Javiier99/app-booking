<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Modelos\UsuarioModelo;
use App\Servicios\AuthServicio;
use App\Servicios\FraseRecuperacionServicio;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class MiCuentaControlador
{
    public function mostrar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $this->render($pdo, $adminPath, $usuario, [
            'mensaje' => (string) ($_GET['ok'] ?? '') === '1' ? $this->mensajeOk((string) ($_GET['m'] ?? '')) : '',
            'error' => '',
            'error_password' => '',
        ]);
    }

    public function mostrarFrase(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        iniciar_sesion_segura();

        $pendiente = $_SESSION['frase_pendiente'] ?? null;
        if (!is_array($pendiente) || ($pendiente['id_usuario'] ?? 0) !== (int) $usuario['id_usuario']) {
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        $this->renderFrase($pdo, $adminPath, $usuario, $pendiente, '');
    }

    public function iniciarFrase(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $passwordActual = (string) ($_POST['password_actual'] ?? '');

        if (!csrf_valido($csrf)) {
            $this->render($pdo, $adminPath, $usuario, ['error' => 'La sesión ha caducado. Vuelve a intentarlo.', 'mensaje' => '', 'error_password' => ''], 400);
            return;
        }

        if ($passwordActual === '' || !password_verify($passwordActual, (string) $usuario['password_hash'])) {
            $this->render($pdo, $adminPath, $usuario, ['error' => 'La contraseña actual no es correcta.', 'mensaje' => '', 'error_password' => '']);
            return;
        }

        $servicio = new FraseRecuperacionServicio();
        $rutaLista = dirname(__DIR__) . '/Datos/palabras-frase.txt';
        $palabras = $servicio->generarFrase($rutaLista);
        $posiciones = $servicio->posicionesConfirmacion();

        iniciar_sesion_segura();
        $_SESSION['frase_pendiente'] = [
            'id_usuario' => (int) $usuario['id_usuario'],
            'palabras' => $palabras,
            'posiciones' => $posiciones,
            'creada_en' => (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))->format('Y-m-d H:i:s'),
        ];

        $this->redirigir($adminPath . '/mi-cuenta/frase');
    }

    public function confirmarFrase(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        iniciar_sesion_segura();
        $pendiente = $_SESSION['frase_pendiente'] ?? null;

        if (!csrf_valido($csrf) || !is_array($pendiente) || ($pendiente['id_usuario'] ?? 0) !== (int) $usuario['id_usuario']) {
            unset($_SESSION['frase_pendiente']);
            $this->render($pdo, $adminPath, $usuario, ['error' => 'La sesión ha caducado. Vuelve a empezar.', 'mensaje' => '', 'error_password' => ''], 400);
            return;
        }

        $palabras = is_array($pendiente['palabras'] ?? null) ? $pendiente['palabras'] : [];
        $posiciones = is_array($pendiente['posiciones'] ?? null) ? $pendiente['posiciones'] : [];
        $respuestas = [];
        foreach ($posiciones as $pos) {
            $respuestas[(string) $pos] = (string) ($_POST['palabra_' . $pos] ?? '');
        }

        $servicio = new FraseRecuperacionServicio();
        if (!$servicio->comprobarConfirmacion($palabras, $posiciones, $respuestas)) {
            $this->renderFrase($pdo, $adminPath, $usuario, $pendiente, 'Las palabras indicadas no coinciden. Revisa las posiciones y vuelve a intentarlo.');
            return;
        }

        $frase = implode(' ', $palabras);
        $hash = $servicio->hashFrase($frase);
        $modelo = new UsuarioModelo();
        $modelo->guardarFrase($pdo, (int) $usuario['id_usuario'], $hash, (string) $pendiente['creada_en']);

        unset($_SESSION['frase_pendiente']);
        $this->redirigir($adminPath . '/mi-cuenta?ok=1&m=frase');
    }

    public function cambiarPassword(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $frase = (string) ($_POST['frase_recuperacion'] ?? '');
        $password = (string) ($_POST['password_nueva'] ?? '');
        $password2 = (string) ($_POST['password_confirmacion'] ?? '');

        if (!csrf_valido($csrf)) {
            $this->render($pdo, $adminPath, $usuario, ['error_password' => 'La sesión ha caducado. Vuelve a intentarlo.', 'mensaje' => '', 'error' => ''], 400);
            return;
        }

        $modelo = new UsuarioModelo();
        $usuarioActual = $modelo->buscarPorId($pdo, (int) $usuario['id_usuario']);
        if (!is_array($usuarioActual)) {
            $this->redirigir($adminPath);
        }

        $fraseHash = (string) ($usuarioActual['frase_hash'] ?? '');
        if ($fraseHash === '') {
            $this->render($pdo, $adminPath, $usuarioActual, ['error_password' => 'Antes debes crear tu frase de recuperación.', 'mensaje' => '', 'error' => '']);
            return;
        }

        $ahora = new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid'));
        $bloqueoHasta = $usuarioActual['frase_bloqueo_hasta'] ?? null;
        if (is_string($bloqueoHasta) && $bloqueoHasta !== '') {
            $bloqueo = new DateTimeImmutable($bloqueoHasta, new DateTimeZone('Europe/Madrid'));
            if ($bloqueo > $ahora) {
                $this->render($pdo, $adminPath, $usuarioActual, ['error_password' => 'Has superado el número de intentos. Espera 15 minutos antes de volver a intentarlo.', 'mensaje' => '', 'error' => '']);
                return;
            }
        }

        $servicio = new FraseRecuperacionServicio();
        if (!$servicio->verificar($frase, $fraseHash)) {
            $fallos = ((int) ($usuarioActual['frase_fallos'] ?? 0)) + 1;
            $bloqueo = null;
            if ($fallos >= 5) {
                $bloqueo = $ahora->modify('+15 minutes')->format('Y-m-d H:i:s');
                $fallos = 0;
            }
            $modelo->registrarFalloFrase($pdo, (int) $usuarioActual['id_usuario'], $fallos, $bloqueo);
            $msg = $bloqueo !== null
                ? 'La frase no es correcta. Has superado el número de intentos. Espera 15 minutos antes de volver a intentarlo.'
                : 'La frase de recuperación no es correcta.';
            $usuarioActual['frase_fallos'] = $fallos;
            $usuarioActual['frase_bloqueo_hasta'] = $bloqueo;
            $this->render($pdo, $adminPath, $usuarioActual, ['error_password' => $msg, 'mensaje' => '', 'error' => '']);
            return;
        }

        $modelo->limpiarFallosFrase($pdo, (int) $usuarioActual['id_usuario']);

        if ($password === '' || $password2 === '' || $password !== $password2) {
            $this->render($pdo, $adminPath, $usuarioActual, ['error_password' => 'Las contraseñas no coinciden.', 'mensaje' => '', 'error' => '']);
            return;
        }

        if (!password_valida($password)) {
            $this->render($pdo, $adminPath, $usuarioActual, ['error_password' => 'La contraseña debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).', 'mensaje' => '', 'error' => '']);
            return;
        }

        $nuevoHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $modelo->actualizarPassword($pdo, (int) $usuarioActual['id_usuario'], $nuevoHash);
        $modelo->limpiarFallosFrase($pdo, (int) $usuarioActual['id_usuario']);

        $auth = new AuthServicio();
        $auth->invalidarSesionesRecordadas($pdo, (int) $usuarioActual['id_usuario']);

        $this->redirigir($adminPath . '/mi-cuenta?ok=1&m=password');
    }

    private function render(PDO $pdo, string $adminPath, array $usuario, array $datos = [], int $status = 200): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $tituloPagina = 'Mi cuenta | Panel MDR Nails';
        $seccionActiva = 'mi-cuenta';
        $rutaAdmin = $adminPath;
        $mensaje = (string) ($datos['mensaje'] ?? '');
        $error = (string) ($datos['error'] ?? '');
        $errorPassword = (string) ($datos['error_password'] ?? '');
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/panel/mi-cuenta.php';
    }

    private function renderFrase(PDO $pdo, string $adminPath, array $usuario, array $pendiente, string $error): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $tituloPagina = 'Crear frase de recuperación | Panel MDR Nails';
        $seccionActiva = 'mi-cuenta';
        $rutaAdmin = $adminPath;
        $palabras = is_array($pendiente['palabras'] ?? null) ? $pendiente['palabras'] : [];
        $posiciones = is_array($pendiente['posiciones'] ?? null) ? $pendiente['posiciones'] : [];
        http_response_code($error !== '' ? 400 : 200);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/panel/mi-cuenta-frase.php';
    }

    private function mensajeOk(string $codigo): string
    {
        return match ($codigo) {
            'frase' => 'La frase de recuperación se ha guardado correctamente.',
            'password' => 'La contraseña se ha actualizado correctamente. Las sesiones recordadas en otros dispositivos se han cerrado.',
            default => '',
        };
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

    private function redirigir(string $destino): void
    {
        header('Location: ' . $destino);
        exit;
    }
}
