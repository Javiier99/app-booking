<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\BloqueoModelo;
use App\Modelos\EmpresaModelo;
use App\Servicios\AuthServicio;
use DateTimeImmutable;
use PDO;
use Throwable;

final class BloqueosControlador
{
    public function mostrar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new BloqueoModelo();
        $estado = $this->estadoVacio();
        $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado);
    }

    public function crear(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new BloqueoModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');

        $entrada = [
            'fecha_inicio' => trim((string) ($_POST['fecha_inicio'] ?? '')),
            'fecha_fin' => trim((string) ($_POST['fecha_fin'] ?? '')),
            'hora_desde' => trim((string) ($_POST['hora_desde'] ?? '')),
            'hora_hasta' => trim((string) ($_POST['hora_hasta'] ?? '')),
            'motivo' => trim((string) ($_POST['motivo'] ?? '')),
        ];

        $estado = $this->estadoVacio();
        $estado['bloqueo_nuevo'] = $entrada;

        if (!csrf_valido($csrf)) {
            $estado['error_bloqueo'] = 'El formulario ha caducado. Vuelve a intentarlo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, 400);
            return;
        }

        $errores = [];
        $hoy = date('Y-m-d');

        $fechaInicio = $this->normalizarFecha($entrada['fecha_inicio']);
        $fechaFinRaw = $entrada['fecha_fin'] === '' ? null : $this->normalizarFecha($entrada['fecha_fin']);
        $horaDesdeRaw = $entrada['hora_desde'];
        $horaHastaRaw = $entrada['hora_hasta'];
        $motivo = $entrada['motivo'];

        if ($entrada['fecha_inicio'] === '') {
            $errores['fecha_inicio'] = 'La fecha de inicio es obligatoria.';
        } elseif ($fechaInicio === null) {
            $errores['fecha_inicio'] = 'Introduce una fecha de inicio válida (dd/mm/aaaa).';
        }

        if ($entrada['fecha_fin'] !== '' && $fechaFinRaw === null) {
            $errores['fecha_fin'] = 'Introduce una fecha de fin válida (dd/mm/aaaa).';
        }

        $fechaFin = $fechaFinRaw;
        if ($fechaInicio !== null) {
            if ($entrada['fecha_fin'] === '') {
                $fechaFin = $fechaInicio;
            }
            if ($fechaFin !== null && $fechaFin < $fechaInicio) {
                $errores['fecha_fin'] = 'La fecha de fin no puede ser anterior a la fecha de inicio.';
            }
        }

        if ($fechaFin !== null && $fechaFin < $hoy && !isset($errores['fecha_fin'])) {
            $errores['fecha_fin'] = 'La fecha de fin no puede ser anterior a hoy.';
        }

        $horaDesde = null;
        $horaHasta = null;
        $hayDesde = $horaDesdeRaw !== '';
        $hayHasta = $horaHastaRaw !== '';
        if ($hayDesde xor $hayHasta) {
            $msg = 'Rellena las dos horas o deja ambas vacías.';
            if (!$hayDesde) { $errores['hora_desde'] = $msg; }
            if (!$hayHasta) { $errores['hora_hasta'] = $msg; }
        } elseif ($hayDesde && $hayHasta) {
            $horaDesde = $this->normalizarHora($horaDesdeRaw);
            $horaHasta = $this->normalizarHora($horaHastaRaw);
            if ($horaDesde === null) {
                $errores['hora_desde'] = 'Introduce una hora válida en tramos de 15 minutos (ej. 18:00).';
            }
            if ($horaHasta === null) {
                $errores['hora_hasta'] = 'Introduce una hora válida en tramos de 15 minutos (ej. 20:00).';
            }
            if ($horaDesde !== null && $horaHasta !== null && $horaHasta <= $horaDesde) {
                $errores['hora_hasta'] = 'La hora hasta debe ser posterior a la hora desde.';
            }
        }

        if ($motivo !== '' && mb_strlen($motivo) > 100) {
            $errores['motivo'] = 'El motivo no puede superar los 100 caracteres.';
        }
        $motivoGuardar = $motivo === '' ? null : $motivo;

        if ($errores !== []) {
            $estado['errores_bloqueo'] = $errores;
            $estado['error_bloqueo'] = 'Revisa los campos marcados.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, 422);
            return;
        }

        // Valores normalizados para guardar/confirmar.
        $fechaInicio = (string) $fechaInicio;
        $fechaFin = (string) $fechaFin;

        $confirmado = (string) ($_POST['confirmar_afectadas'] ?? '') === '1';
        $afectadas = $modelo->citasAfectadasPorBloqueo($pdo, $fechaInicio, $fechaFin, $horaDesde, $horaHasta, $hoy);

        if ($afectadas !== [] && !$confirmado) {
            $estado['aviso_afectadas'] = $this->mensajeAfectadas($afectadas);
            $estado['citas_afectadas'] = $afectadas;
            $estado['confirmar_accion'] = 'crear';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, 409);
            return;
        }

        if ($confirmado) {
            // Recalcular en el momento de confirmar (no fiarse del número mostrado).
            $afectadas = $modelo->citasAfectadasPorBloqueo($pdo, $fechaInicio, $fechaFin, $horaDesde, $horaHasta, $hoy);
            // Se guarda igualmente.
        }

        try {
            $modelo->crear($pdo, $fechaInicio, $fechaFin, $horaDesde, $horaHasta, $motivoGuardar);
            $this->flash('ok', 'El bloqueo se ha guardado.');
            header('Location: ' . $adminPath . '/dias-no-disponibles', true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error_bloqueo'] = 'No se ha podido guardar el bloqueo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, 500);
            return;
        }
    }

    public function eliminar(array $config, PDO $pdo, string $adminPath): void
    {
        $this->exigirSesion($pdo, $adminPath);
        $modelo = new BloqueoModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $id = $this->enteroPositivo($_POST['id_bloqueo'] ?? null);

        if (!csrf_valido($csrf)) {
            $this->flash('error', 'El formulario ha caducado. Vuelve a intentarlo.');
            header('Location: ' . $adminPath . '/dias-no-disponibles', true, 302);
            exit;
        }

        if ($id === null || $modelo->obtener($pdo, $id) === null) {
            $this->flash('error', 'El bloqueo indicado no existe.');
            header('Location: ' . $adminPath . '/dias-no-disponibles', true, 302);
            exit;
        }

        try {
            $modelo->eliminar($pdo, $id);
            $this->flash('ok', 'El bloqueo se ha eliminado.');
        } catch (Throwable $e) {
            $this->flash('error', 'No se ha podido eliminar el bloqueo.');
        }

        header('Location: ' . $adminPath . '/dias-no-disponibles', true, 302);
        exit;
    }

    private function normalizarFecha(string $valor): ?string
    {
        $valor = trim($valor);
        if ($valor === '') {
            return null;
        }
        // Solo dd/mm/aaaa
        if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $valor)) {
            return null;
        }
        $dt = DateTimeImmutable::createFromFormat('d/m/Y', $valor);
        $errores = DateTimeImmutable::getLastErrors();
        if (!$dt instanceof DateTimeImmutable) {
            return null;
        }
        if (is_array($errores) && (($errores['warning_count'] ?? 0) > 0 || ($errores['error_count'] ?? 0) > 0)) {
            return null;
        }
        if ($dt->format('d/m/Y') !== $valor) {
            return null;
        }
        return $dt->format('Y-m-d');
    }

    private function normalizarHora(string $valor): ?string
    {
        $valor = trim($valor);
        if (!preg_match('/^(\d{1,2}):(\d{2})$/', $valor, $m)) {
            return null;
        }
        $h = (int) $m[1];
        $min = (int) $m[2];
        if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
            return null;
        }
        if ($min % 15 !== 0) {
            return null;
        }
        return sprintf('%02d:%02d:00', $h, $min);
    }

    private function mensajeAfectadas(array $afectadas): string
    {
        $n = count($afectadas);
        $sufijo = $n === 1 ? '' : 's';
        return 'Hay ' . $n . ' cita' . $sufijo . ' pendiente' . $sufijo . ' en estas fechas.';
    }

    private function estadoVacio(): array
    {
        iniciar_sesion_segura();
        $ok = (string) ($_SESSION['flash_bloqueos_ok'] ?? '');
        $error = (string) ($_SESSION['flash_bloqueos_error'] ?? '');
        unset($_SESSION['flash_bloqueos_ok'], $_SESSION['flash_bloqueos_error']);

        return [
            'mensaje' => $ok,
            'error' => $error,
            'errores_bloqueo' => [],
            'error_bloqueo' => '',
            'bloqueo_nuevo' => [
                'fecha_inicio' => '',
                'fecha_fin' => '',
                'hora_desde' => '',
                'hora_hasta' => '',
                'motivo' => '',
            ],
            'aviso_afectadas' => '',
            'citas_afectadas' => [],
            'confirmar_accion' => '',
        ];
    }

    private function flash(string $tipo, string $mensaje): void
    {
        iniciar_sesion_segura();
        if ($tipo === 'error') {
            $_SESSION['flash_bloqueos_error'] = $mensaje;
        } else {
            $_SESSION['flash_bloqueos_ok'] = $mensaje;
        }
    }

    private function enteroPositivo(mixed $valor): ?int
    {
        if (!is_scalar($valor)) {
            return null;
        }
        $texto = trim((string) $valor);
        if ($texto === '' || !ctype_digit($texto)) {
            return null;
        }
        $numero = (int) $texto;
        return $numero > 0 ? $numero : null;
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        $modelo = new EmpresaModelo();
        return $modelo->obtener($pdo);
    }

    private function exigirSesion(PDO $pdo, string $adminPath): array
    {
        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);
        if (!is_array($usuario)) {
            header('Location: ' . $adminPath . '/', true, 302);
            exit;
        }
        return $usuario;
    }

    private function render(array $empresa, array $usuario, string $adminPath, PDO $pdo, BloqueoModelo $modelo, array $estado, int $status = 200): void
    {
        $bloqueos = $modelo->listar($pdo);

        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'Días no disponibles | MDR Nails';
        $seccionActiva = 'dias-no-disponibles';
        $rutaAdmin = $adminPath;

        $mensaje = (string) ($estado['mensaje'] ?? '');
        $error = (string) ($estado['error'] ?? '');
        $erroresBloqueo = is_array($estado['errores_bloqueo'] ?? null) ? $estado['errores_bloqueo'] : [];
        $errorBloqueo = (string) ($estado['error_bloqueo'] ?? '');
        $bloqueoNuevo = is_array($estado['bloqueo_nuevo'] ?? null) ? $estado['bloqueo_nuevo'] : [];
        $avisoAfectadas = (string) ($estado['aviso_afectadas'] ?? '');
        $citasAfectadas = is_array($estado['citas_afectadas'] ?? null) ? $estado['citas_afectadas'] : [];
        $confirmarAccion = (string) ($estado['confirmar_accion'] ?? '');

        require dirname(__DIR__) . '/Vistas/panel/bloqueos.php';
    }
}
