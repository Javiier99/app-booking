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
            $this->flash('error', 'El intervalo debe ser 15 o 30 minutos.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        try {
            $modelo->guardarIntervalo($pdo, $intervalo);
            $this->flash('ok', 'El intervalo se ha guardado.');
        } catch (Throwable $e) {
            $this->flash('error', 'No se ha podido guardar el intervalo.');
        }

        header('Location: ' . $adminPath . '/horario', true, 302);
        exit;
    }

    public function guardarDias(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $modelo = new HorarioModelo();
        $csrf = (string) ($_POST['_csrf'] ?? '');

        if (!csrf_valido($csrf)) {
            $this->flash('error', 'El formulario ha caducado. Vuelve a intentarlo.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        $dias = $modelo->listarDias($pdo);
        $activosIds = [];
        $post = $_POST['dias_activos'] ?? [];
        if (!is_array($post)) {
            $post = [];
        }
        $postIds = [];
        foreach ($post as $v) {
            $id = $this->enteroPositivo($v);
            if ($id !== null) {
                $postIds[$id] = true;
            }
        }

        $mapa = [];
        foreach ($dias as $dia) {
            $id = (int) ($dia['id_dia_semana'] ?? 0);
            $activo = isset($postIds[$id]);
            $mapa[$id] = $activo;
            if ($activo) {
                $activosIds[] = $id;
            }
        }

        $hoy = date('Y-m-d');
        $afectadas = $modelo->citasAfectadasPorDiasDesactivados($pdo, $activosIds, $hoy);
        $confirmado = (string) ($_POST['confirmar_afectadas'] ?? '') === '1';

        if ($afectadas !== [] && !$confirmado) {
            $empresa = $this->cargarEmpresa($pdo);
            $estado = $this->estadoVacio();
            $estado['aviso_afectadas'] = $this->mensajeAfectadas($afectadas, 'desactivar estos días');
            $estado['citas_afectadas'] = $afectadas;
            $estado['confirmar_accion'] = 'dias';
            $estado['dias_override'] = $mapa;
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, null, 409);
            return;
        }

        if ($confirmado) {
            // Recalcular en el momento de confirmar (no fiarse del popup).
            $afectadas = $modelo->citasAfectadasPorDiasDesactivados($pdo, $activosIds, $hoy);
            // Se guarda igualmente aunque la lista haya cambiado.
        }

        try {
            $modelo->guardarDias($pdo, $mapa);
            $this->flash('ok', 'Los días de apertura se han guardado.');
        } catch (Throwable $e) {
            $this->flash('error', 'No se han podido guardar los días.');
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
            $modelo->crearFranja($pdo, (string) $inicio, (string) $fin);
            $this->flash('ok', 'La franja se ha añadido.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error_franja'] = 'No se ha podido guardar la franja.';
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
        $id = $this->enteroPositivo($_POST['id_franja'] ?? null);
        $inicio = $this->normalizarHoraEntrada((string) ($_POST['hora_inicio'] ?? ''));
        $fin = $this->normalizarHoraEntrada((string) ($_POST['hora_fin'] ?? ''));
        $confirmado = (string) ($_POST['confirmar_afectadas'] ?? '') === '1';

        $franjaEditar = $id !== null ? $modelo->obtenerFranja($pdo, $id) : null;
        if ($id === null || $franjaEditar === null) {
            $this->flash('error', 'La franja indicada no existe.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        // Mantener valores enviados en el formulario.
        $franjaEditar['hora_inicio'] = (string) ($_POST['hora_inicio'] ?? $franjaEditar['hora_inicio']);
        $franjaEditar['hora_fin'] = (string) ($_POST['hora_fin'] ?? $franjaEditar['hora_fin']);

        $estado = $this->estadoVacio();

        if (!csrf_valido($csrf)) {
            $estado['error_franja_editar'] = 'El formulario ha caducado. Vuelve a intentarlo.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 400);
            return;
        }

        $errores = $this->validarFranja($inicio, $fin, $pdo, $modelo, $id);
        if ($errores !== []) {
            $estado['errores_franja_editar'] = $errores;
            $estado['error_franja_editar'] = 'Revisa los campos marcados.';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 422);
            return;
        }

        $franjasNuevas = $this->franjasSimuladas($pdo, $modelo, $id, (string) $inicio, (string) $fin, false);
        $hoy = date('Y-m-d');
        $afectadas = $modelo->citasAfectadasPorFranjas($pdo, $franjasNuevas, $hoy);
        if ($afectadas !== [] && !$confirmado) {
            $estado['aviso_afectadas'] = $this->mensajeAfectadas($afectadas, 'cambiar esta franja');
            $estado['citas_afectadas'] = $afectadas;
            $estado['confirmar_franja_id'] = $id;
            $estado['confirmar_accion'] = 'actualizar';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, $franjaEditar, 409);
            return;
        }

        if ($confirmado) {
            // Recalcular en el momento de confirmar.
            $afectadas = $modelo->citasAfectadasPorFranjas($pdo, $franjasNuevas, $hoy);
        }

        try {
            $modelo->actualizarFranja($pdo, $id, (string) $inicio, (string) $fin);
            $this->flash('ok', 'La franja se ha actualizado.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error_franja_editar'] = 'No se ha podido actualizar la franja.';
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
        $id = $this->enteroPositivo($_POST['id_franja'] ?? null);
        $confirmado = (string) ($_POST['confirmar_afectadas'] ?? '') === '1';

        if (!csrf_valido($csrf)) {
            $this->flash('error', 'El formulario ha caducado. Vuelve a intentarlo.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        $franja = $id !== null ? $modelo->obtenerFranja($pdo, $id) : null;
        if ($id === null || $franja === null) {
            $this->flash('error', 'La franja indicada no existe.');
            header('Location: ' . $adminPath . '/horario', true, 302);
            exit;
        }

        $franjasNuevas = $this->franjasSimuladas($pdo, $modelo, $id, '', '', true);
        $hoy = date('Y-m-d');
        $afectadas = $modelo->citasAfectadasPorFranjas($pdo, $franjasNuevas, $hoy);
        if ($afectadas !== [] && !$confirmado) {
            $estado = $this->estadoVacio();
            $estado['aviso_afectadas'] = $this->mensajeAfectadas($afectadas, 'quitar esta franja');
            $estado['citas_afectadas'] = $afectadas;
            $estado['confirmar_franja_id'] = $id;
            $estado['confirmar_accion'] = 'eliminar';
            $this->render($empresa, $usuario, $adminPath, $pdo, $modelo, $estado, null, 409);
            return;
        }

        if ($confirmado) {
            // Recalcular en el momento de confirmar.
            $afectadas = $modelo->citasAfectadasPorFranjas($pdo, $franjasNuevas, $hoy);
        }

        try {
            $modelo->eliminarFranja($pdo, $id);
            $this->flash('ok', 'La franja se ha eliminado.');
        } catch (Throwable $e) {
            $this->flash('error', 'No se ha podido eliminar la franja.');
        }

        header('Location: ' . $adminPath . '/horario', true, 302);
        exit;
    }

    private function franjasSimuladas(PDO $pdo, HorarioModelo $modelo, int $idAfectado, string $inicio, string $fin, bool $eliminar): array
    {
        $franjas = $modelo->listarFranjas($pdo);
        $nuevas = [];
        foreach ($franjas as $franja) {
            $fid = (int) ($franja['id_franja'] ?? 0);
            if ($fid === $idAfectado) {
                if ($eliminar) {
                    continue;
                }
                $nuevas[] = ['hora_inicio' => $inicio, 'hora_fin' => $fin];
                continue;
            }
            $nuevas[] = $franja;
        }
        return $nuevas;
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

    private function mensajeAfectadas(array $afectadas, string $accion): string
    {
        $n = count($afectadas);
        $sufijo = $n === 1 ? '' : 's';
        return 'Hay ' . $n . ' cita' . $sufijo . ' pendiente' . $sufijo . ' afectada' . $sufijo . ' al ' . $accion . '.';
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
            'citas_afectadas' => [],
            'confirmar_franja_id' => null,
            'confirmar_accion' => '',
            'dias_override' => null,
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
        $citasAfectadas = is_array($estado['citas_afectadas'] ?? null) ? $estado['citas_afectadas'] : [];
        $confirmarFranjaId = $estado['confirmar_franja_id'] ?? null;
        $confirmarAccion = (string) ($estado['confirmar_accion'] ?? '');
        $diasOverride = is_array($estado['dias_override'] ?? null) ? $estado['dias_override'] : null;

        require dirname(__DIR__) . '/Vistas/panel/horario.php';
    }
}
