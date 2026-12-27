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
        iniciar_sesion_segura();
        // Si el usuario abandona el proceso de frase (sale de la pantalla), se descarta.
        if (isset($_SESSION['frase_pendiente'])) {
            unset($_SESSION['frase_pendiente']);
        }

        $mensajeFlash = (string) flash_leer('mi_cuenta_mensaje', '');
        $errorFlash = (string) flash_leer('mi_cuenta_error', '');
        $errorPasswordFlash = (string) flash_leer('mi_cuenta_error_password', '');

        $mensaje = $mensajeFlash !== ''
            ? $mensajeFlash
            : ((string) ($_GET['ok'] ?? '') === '1' ? $this->mensajeOk((string) ($_GET['m'] ?? '')) : '');

        $this->render($pdo, $adminPath, $usuario, [
            'mensaje' => $mensaje,
            'error' => $errorFlash,
            'error_password' => $errorPasswordFlash,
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

        $error = (string) flash_leer('mi_cuenta_frase_error', '');
        $this->renderFrase($pdo, $adminPath, $usuario, $pendiente, $error);
    }

    public function iniciarFrase(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $passwordActual = (string) ($_POST['password_actual'] ?? '');

        if (!csrf_valido($csrf)) {
            flash_guardar('mi_cuenta_error', 'El formulario ha caducado. Vuelve a intentarlo.');
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        if ($passwordActual === '' || !password_verify($passwordActual, (string) $usuario['password_hash'])) {
            flash_guardar('mi_cuenta_error', 'La contraseña actual no es correcta.');
            $this->redirigir($adminPath . '/mi-cuenta');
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
            flash_guardar('mi_cuenta_error', 'El formulario ha caducado. Vuelve a empezar.');
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        $palabras = is_array($pendiente['palabras'] ?? null) ? $pendiente['palabras'] : [];
        $posiciones = is_array($pendiente['posiciones'] ?? null) ? $pendiente['posiciones'] : [];
        $respuestas = [];
        foreach ($posiciones as $pos) {
            $respuestas[(string) $pos] = (string) ($_POST['palabra_' . $pos] ?? '');
        }

        $servicio = new FraseRecuperacionServicio();
        if (!$servicio->comprobarConfirmacion($palabras, $posiciones, $respuestas)) {
            flash_guardar('mi_cuenta_frase_error', 'Las palabras indicadas no coinciden. Revisa las posiciones y vuelve a intentarlo.');
            $this->redirigir($adminPath . '/mi-cuenta/frase');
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
            flash_guardar('mi_cuenta_error_password', 'El formulario ha caducado. Vuelve a intentarlo.');
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        $modelo = new UsuarioModelo();
        $usuarioActual = $modelo->buscarPorId($pdo, (int) $usuario['id_usuario']);
        if (!is_array($usuarioActual)) {
            $this->redirigir($adminPath);
        }

        $fraseHash = (string) ($usuarioActual['frase_hash'] ?? '');
        if ($fraseHash === '') {
            flash_guardar('mi_cuenta_error_password', 'Antes debes crear tu frase de recuperación.');
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        $ahora = new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid'));
        $bloqueoHasta = $usuarioActual['frase_bloqueo_hasta'] ?? null;
        if (is_string($bloqueoHasta) && $bloqueoHasta !== '') {
            $bloqueo = new DateTimeImmutable($bloqueoHasta, new DateTimeZone('Europe/Madrid'));
            if ($bloqueo > $ahora) {
                flash_guardar('mi_cuenta_error_password', 'Has superado el número de intentos. Espera 15 minutos antes de volver a intentarlo.');
                $this->redirigir($adminPath . '/mi-cuenta');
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
            flash_guardar('mi_cuenta_error_password', $msg);
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        $modelo->limpiarFallosFrase($pdo, (int) $usuarioActual['id_usuario']);

        if ($password === '' || $password2 === '' || $password !== $password2) {
            flash_guardar('mi_cuenta_error_password', 'Las contraseñas no coinciden.');
            $this->redirigir($adminPath . '/mi-cuenta');
        }

        if (!password_valida($password)) {
            flash_guardar('mi_cuenta_error_password', 'La contraseña debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).');
            $this->redirigir($adminPath . '/mi-cuenta');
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
