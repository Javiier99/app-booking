<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Modelos\HorarioModelo;
use App\Servicios\AuthServicio;
use PDO;
use Throwable;

final class HorarioControlador
{
    public function mostrar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new HorarioModelo();

        $estado = $this->estadoVacio();
        $editarId = $this->enteroPositivo($_GET['editar_franja'] ?? null);
        $franjaEditar = null;
        if ($editarId !== null) {
            $franjaEditar = $modelo->obtenerFranja($pdo, $editarId);
        }

        $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar);
    }

    public function guardarIntervalo(array $config, PDO $pdo, string $adminPath): void
    {
        $this->exigirSesion($pdo, $adminPath);
        $modelo = new HorarioModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $intervalo = (int) ($_POST['intervalo_minutos'] ?? 0);

        if (!csrf_valido($csrf)) {
            $this->flash('error', 'El formulario ha caducado. Vuelve a intentarlo.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        if (!in_array($intervalo, [15, 30], true)) {
            $this->flash('error', 'El intervalo debe ser de 15 o 30 minutos.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        try {
            $modelo->guardarIntervalo($pdo, $intervalo);
            $this->flash('ok', 'Intervalo guardado correctamente.');
        } catch (Throwable $e) {
            $this->flash('error', 'No se ha podido guardar el intervalo. Inténtalo de nuevo.');
        }

        header('Location: ' . $adminPath . '/horario', true, 302);
        exit;
    }

    public function guardarDias(array $config, PDO $pdo, string $adminPath): void
    {
        $this->exigirSesion($pdo, $adminPath);
        $modelo = new HorarioModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');

        if (!csrf_valido($csrf)) {
            $this->flash('error', 'El formulario ha caducado. Vuelve a intentarlo.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        $activos = $_POST['dias_activos'] ?? [];
        if (!is_array($activos)) {
            $activos = [];
        }
        $mapa = [];
        for ($i = 1; $i <= 7; $i++) {
            $mapa[$i] = in_array((string) $i, array_map('strval', $activos), true);
        }

        try {
            $modelo->guardarDias($pdo, $mapa);
            $this->flash('ok', 'Días de apertura guardados correctamente.');
        } catch (Throwable $e) {
            $this->flash('error', 'No se han podido guardar los días. Inténtalo de nuevo.');
        }

        header('Location: ' . $adminPath . '/horario', true, 302);
        exit;
    }

    public function crearFranja(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new HorarioModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $inicio = $this->normalizarHoraEntrada((string) ($_POST['hora_inicio'] ?? ''));
        $fin = $this->normalizarHoraEntrada((string) ($_POST['hora_fin'] ?? ''));

        $estado = $this->estadoVacio();
        $estado['franja_nueva'] = ['hora_inicio' => (string) ($_POST['hora_inicio'] ?? ''), 'hora_fin' => (string) ($_POST['hora_fin'] ?? '')];

        if (!csrf_valido($csrf)) {
            $estado['error_franja'] = 'El formulario ha caducado. Vuelve a intentarlo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, null, 400);
            return;
        }

        $errores = $this->validarFranja($inicio, $fin, $pdo, $modelo, null);
        if ($errores !== []) {
            $estado['errores_franja'] = $errores;
            $estado['error_franja'] = 'Revisa los campos marcados.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, null, 422);
            return;
        }

        try {
            $modelo->crearFranja($pdo, $inicio, $fin);
            $this->flash('ok', 'Franja añadida correctamente.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error_franja'] = 'No se ha podido guardar la franja. Inténtalo de nuevo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, null, 500);
            return;
        }
    }

    public function actualizarFranja(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new HorarioModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $idFranja = $this->enteroPositivo($_POST['id_franja'] ?? null);
        $inicio = $this->normalizarHoraEntrada((string) ($_POST['hora_inicio'] ?? ''));
        $fin = $this->normalizarHoraEntrada((string) ($_POST['hora_fin'] ?? ''));
        $confirmar = (string) ($_POST['confirmar_afectadas'] ?? '') === '1';

        $estado = $this->estadoVacio();
        $franjaActual = $idFranja !== null ? $modelo->obtenerFranja($pdo, $idFranja) : null;
        if ($idFranja === null || $franjaActual === null) {
            $this->flash('error', 'La franja seleccionada no existe.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        $franjaEditar = $franjaActual;
        $franjaEditar['hora_inicio'] = (string) ($_POST['hora_inicio'] ?? $franjaActual['hora_inicio']);
        $franjaEditar['hora_fin'] = (string) ($_POST['hora_fin'] ?? $franjaActual['hora_fin']);

        if (!csrf_valido($csrf)) {
            $estado['error_franja_editar'] = 'El formulario ha caducado. Vuelve a intentarlo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 400);
            return;
        }

        $errores = $this->validarFranja($inicio, $fin, $pdo, $modelo, $idFranja);
        if ($errores !== []) {
            $estado['errores_franja_editar'] = $errores;
            $estado['error_franja_editar'] = 'Revisa los campos marcados.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 422);
            return;
        }

        try {
            $afectadas = $this->contarAfectadasSiCambia($pdo, $modelo, $idFranja, $inicio, $fin, false);
            if ($afectadas > 0 && !$confirmar) {
                $estado['aviso_afectadas'] = 'Este cambio deja fuera ' . $afectadas . ' cita(s) pendiente(s). Revisa las citas afectadas antes de continuar. Si confirmas, la franja se guardará igualmente.';
                $estado['confirmar_franja_id'] = $idFranja;
                $estado['confirmar_accion'] = 'actualizar';
                $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 409);
                return;
            }

            $modelo->actualizarFranja($pdo, $idFranja, $inicio, $fin);
            $this->flash('ok', 'Franja guardada correctamente.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error_franja_editar'] = 'No se ha podido guardar la franja. Inténtalo de nuevo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 500);
            return;
        }
    }

    public function eliminarFranja(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new HorarioModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $idFranja = $this->enteroPositivo($_POST['id_franja'] ?? null);
        $confirmar = (string) ($_POST['confirmar_afectadas'] ?? '') === '1';

        $franjaActual = $idFranja !== null ? $modelo->obtenerFranja($pdo, $idFranja) : null;
        if ($idFranja === null || $franjaActual === null) {
            $this->flash('error', 'La franja seleccionada no existe.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        $estado = $this->estadoVacio();
        if (!csrf_valido($csrf)) {
            $this->flash('error', 'El formulario ha caducado. Vuelve a intentarlo.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        try {
            $afectadas = $this->contarAfectadasSiCambia($pdo, $modelo, $idFranja, null, null, true);
            if ($afectadas > 0 && !$confirmar) {
                $estado['aviso_afectadas'] = 'Quitar esta franja deja fuera ' . $afectadas . ' cita(s) pendiente(s). Revisa las citas afectadas antes de continuar. Si confirmas, la franja se quitará igualmente.';
                $estado['confirmar_franja_id'] = $idFranja;
                $estado['confirmar_accion'] = 'eliminar';
                $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, null, 409);
                return;
            }

            $modelo->eliminarFranja($pdo, $idFranja);
            $this->flash('ok', 'Franja eliminada correctamente.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        } catch (Throwable $e) {
            $this->flash('error', 'No se ha podido eliminar la franja. Inténtalo de nuevo.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }
    }

    private function contarAfectadasSiCambia(PDO $pdo, HorarioModelo $modelo, int $idFranja, ?string $inicio, ?string $fin, bool $eliminar): int
    {
        $franjas = $modelo->listarFranjas($pdo);
        $nuevas = [];
        foreach ($franjas as $franja) {
            $id = (int) ($franja['id_franja'] ?? 0);
            if ($id === $idFranja) {
                if ($eliminar) {
                    continue;
                }
                $nuevas[] = ['hora_inicio' => $inicio, 'hora_fin' => $fin];
                continue;
            }
            $nuevas[] = $franja;
        }
        if (!$eliminar) {
            $encontrada = false;
            foreach ($franjas as $franja) {
                if ((int) ($franja['id_franja'] ?? 0) === $idFranja) {
                    $encontrada = true;
                    break;
                }
            }
            if (!$encontrada) {
                return 0;
            }
        }
        return $modelo->contarCitasPendientesAfectadas($pdo, $nuevas);
    }

    private function validarFranja(?string $inicio, ?string $fin, PDO $pdo, HorarioModelo $modelo, ?int $excluirId): array
    {
        $errores = [];
        if ($inicio === null) {
            $errores['hora_inicio'] = 'Introduce una hora de inicio válida en tramos de 15 minutos (ej. 10:00).';
        }
        if ($fin === null) {
            $errores['hora_fin'] = 'Introduce una hora de fin válida en tramos de 15 minutos (ej. 14:00).';
        }
        if ($inicio !== null && $fin !== null) {
            if ($fin <= $inicio) {
                $errores['hora_fin'] = 'La hora de fin debe ser posterior a la hora de inicio.';
            } elseif ($modelo->solapaConOtra($pdo, $inicio, $fin, $excluirId)) {
                $errores['hora_inicio'] = 'Esta franja se solapa con otra franja existente.';
            }
        }
        return $errores;
    }

    private function normalizarHoraEntrada(string $valor): ?string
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

    private function estadoVacio(): array
    {
        iniciar_sesion_segura();
        $ok = (string) ($_SESSION['flash_horario_ok'] ?? '');
        $error = (string) ($_SESSION['flash_horario_error'] ?? '');
        unset($_SESSION['flash_horario_ok'], $_SESSION['flash_horario_error']);

        return [
            'mensaje' => $ok,
            'error' => $error,
            'errores_franja' => [],
            'error_franja' => '',
            'errores_franja_editar' => [],
            'error_franja_editar' => '',
            'franja_nueva' => ['hora_inicio' => '', 'hora_fin' => ''],
            'aviso_afectadas' => '',
            'confirmar_franja_id' => null,
            'confirmar_accion' => '',
        ];
    }

    private function flash(string $tipo, string $mensaje): void
    {
        iniciar_sesion_segura();
        if ($tipo === 'error') {
            $_SESSION['flash_horario_error'] = $mensaje;
        } else {
            $_SESSION['flash_horario_ok'] = $mensaje;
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

    private function render(array $empresa, array $usuario, string $adminPath, PDO $pdo, HorarioModelo $modelo, array $estado, ?array $franjaEditar, int $status = 200): void
    {
        $franjas = $modelo->listarFranjas($pdo);
        $ajustes = $modelo->obtenerAjustes($pdo);
        $dias = $modelo->listarDias($pdo);

        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'Horario | MDR Nails';
        $seccionActiva = 'horario';
        $rutaAdmin = $adminPath;

        $mensaje = (string) ($estado['mensaje'] ?? '');
        $error = (string) ($estado['error'] ?? '');
        $erroresFranja = is_array($estado['errores_franja'] ?? null) ? $estado['errores_franja'] : [];
        $errorFranja = (string) ($estado['error_franja'] ?? '');
        $erroresFranjaEditar = is_array($estado['errores_franja_editar'] ?? null) ? $estado['errores_franja_editar'] : [];
        $errorFranjaEditar = (string) ($estado['error_franja_editar'] ?? '');
        $franjaNueva = is_array($estado['franja_nueva'] ?? null) ? $estado['franja_nueva'] : ['hora_inicio' => '', 'hora_fin' => ''];
        $avisoAfectadas = (string) ($estado['aviso_afectadas'] ?? '');
        $confirmarFranjaId = $estado['confirmar_franja_id'] ?? null;
        $confirmarAccion = (string) ($estado['confirmar_accion'] ?? '');

        require dirname(__DIR__) . '/Vistas/panel/horario.php';
    }
}
