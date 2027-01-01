<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\DisponibilidadModelo;
use App\Modelos\EmpresaModelo;
use App\Modelos\ReservaModelo;
use App\Modelos\ServicioModelo;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class ReservaControlador
{
    public function mostrar(array $config, PDO $pdo): void
    {
        $this->renderFormulario($config, $pdo);
    }

    public function guardar(array $config, PDO $pdo): void
    {
        iniciar_sesion_segura();

        $empresa = $this->cargarEmpresa($pdo);
        $servicioModelo = new ServicioModelo();
        $servicios = $servicioModelo->listarTodos($pdo);
        $serviciosActivos = [];
        foreach ($servicios as $s) {
            if ((int) ($s['activo'] ?? 0) === 1) {
                $serviciosActivos[] = $s;
            }
        }
        $disponibilidad = new DisponibilidadModelo();
        $franjas = $disponibilidad->listarFranjas($pdo);
        $franjaMasLarga = $disponibilidad->franjaMasLargaMinutos($franjas);

        $valores = $this->leerValoresPost();
        $errores = [];
        $mensajeGlobal = '';
        $mensajeGlobalTipo = 'error';

        // CSRF
        $token = $_POST['_csrf'] ?? null;
        if (!csrf_valido(is_string($token) ? $token : null)) {
            $mensajeGlobal = 'No hemos podido comprobar la solicitud. Vuelve a intentarlo.';
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 400);
            return;
        }

        // Honeypot
        $honeypot = trim((string) ($_POST['empresa_web'] ?? ''));
        if ($honeypot !== '') {
            $mensajeGlobal = 'No hemos podido completar la reserva. Inténtalo de nuevo o escríbenos por WhatsApp.';
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 200);
            return;
        }

        $reservaModelo = new ReservaModelo();
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $apellido = trim((string) ($_POST['apellido'] ?? ''));
        $emailRaw = (string) ($_POST['email'] ?? '');
        $email = $reservaModelo->normalizarEmail($emailRaw);
        $telefonoRaw = (string) ($_POST['telefono'] ?? '');
        $telefonoNormalizado = $reservaModelo->normalizarTelefono($telefonoRaw);
        $telefonoValido = $reservaModelo->telefonoValidoEs($telefonoRaw);
        $fecha = trim((string) ($_POST['fecha'] ?? ''));
        $hora = trim((string) ($_POST['hora'] ?? ''));
        $privacidad = isset($_POST['privacidad']) && (string) $_POST['privacidad'] === '1';
        $idsServicios = $this->leerIdsServicios($_POST ?? []);
        $permisoFotos = isset($_POST['permite_fotos_ficha']) && (string) $_POST['permite_fotos_ficha'] === '1';
        $permisoRedes = isset($_POST['permite_fotos_web']) && (string) $_POST['permite_fotos_web'] === '1';
        if (!$permisoFotos) {
            $permisoRedes = false; // nunca guardar redes sin registro
        }

        // Actualizar valores normalizados para repintado
        $valores['nombre'] = $nombre;
        $valores['apellido'] = $apellido;
        $valores['email'] = $email;
        $valores['telefono'] = $telefonoRaw !== '' ? $telefonoRaw : $telefonoNormalizado;
        $valores['fecha'] = $fecha;
        $valores['hora'] = $hora;
        $valores['privacidad'] = $privacidad ? '1' : '';
        $valores['servicios'] = array_map('strval', $idsServicios);
        $valores['permite_fotos_ficha'] = $permisoFotos ? '1' : '';
        $valores['permite_fotos_web'] = $permisoRedes ? '1' : '';

        if (mb_strlen($nombre) < 3) {
            $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres.';
        } elseif (mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre es demasiado largo.';
        }
        if (mb_strlen($apellido) < 3) {
            $errores['apellido'] = 'El apellido debe tener al menos 3 caracteres.';
        } elseif (mb_strlen($apellido) > 100) {
            $errores['apellido'] = 'El apellido es demasiado largo.';
        }
        if ($email === '' || !$reservaModelo->emailValido($email)) {
            $errores['email'] = 'Introduce un email válido (debe tener @ y un punto después de la @).';
        }
        if (!$telefonoValido) {
            $errores['telefono'] = 'Introduce un teléfono español válido de 9 dígitos (+34 opcional).';
        }
        $valores['telefono'] = $telefonoValido ? $telefonoNormalizado : $telefonoRaw;

        $serviciosSeleccionados = [];
        if ($idsServicios === []) {
            $errores['servicios'] = 'Elige al menos un servicio para continuar.';
        } else {
            $serviciosSeleccionados = $disponibilidad->serviciosActivosPorIds($pdo, $idsServicios);
            if (count($serviciosSeleccionados) !== count($idsServicios)) {
                $errores['servicios'] = 'Alguno de los servicios seleccionados ya no está disponible. Revisa tu selección.';
                $serviciosSeleccionados = [];
            }
        }

        if (!$privacidad) {
            $errores['privacidad'] = 'Debes aceptar la política de privacidad para reservar tu cita.';
        }

        $duracion = $disponibilidad->duracionTotal($serviciosSeleccionados);
        $duracionTexto = $disponibilidad->formatearDuracion($duracion);
        $franjaMasLargaCalc = $disponibilidad->franjaMasLargaMinutos($franjas);

        $horaNormalizada = $reservaModelo->normalizarHora($hora);
        $fechaValida = $disponibilidad->esFechaValidaYmd($fecha);

        if (!$fechaValida) {
            $errores['fecha_hora'] = 'Elige un día y una hora disponibles para tu cita.';
        }
        if ($horaNormalizada === null) {
            $errores['fecha_hora'] = 'Elige un día y una hora disponibles para tu cita.';
        }

        // Si servicios no caben en la franja más larga -> rechazo servidor con aviso specf
        if (empty($errores['servicios']) && $serviciosSeleccionados !== [] && $franjaMasLargaCalc > 0 && $duracion > $franjaMasLargaCalc) {
            $whatsapp = $this->normalizarWhatsapp((string) ($empresa['whatsapp'] ?? ''));
            $msg = 'Los servicios elegidos suman ' . $duracionTexto . ' y no caben en una sola cita. Puedes reservarlos en dos citas distintas o escribirnos por WhatsApp';
            if ($whatsapp !== '') {
                $msg .= ' al ' . $this->formatearTelefonoVisible((string) ($empresa['whatsapp'] ?? '')) . ' y te buscamos hueco.';
            } else {
                $msg .= ' y te buscamos hueco.';
            }
            $errores['fecha_hora'] = $msg;
            $valores['hora'] = '';
        }

        if (!empty($errores)) {
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 422, $serviciosActivos, $empresa);
            return;
        }

        // Revalidar disponibilidad en servidor (reglas 1-5)
        $hoy = $disponibilidad->fechaHoy();
        $min = $disponibilidad->fechaMinimaReserva();
        $max = $disponibilidad->fechaMaximaReserva();
        $slotValido = false;
        $motivoRechazoDisponibilidad = 'Esa hora ya no está disponible. Elige otra.';

        if ($fecha < $min || $fecha > $max) {
            $errores['fecha_hora'] = 'Elige un día disponible para tu cita.';
        } else {
            $diasActivos = $disponibilidad->listarDiasActivos($pdo);
            $diaSemana = $disponibilidad->diaSemanaIso($fecha);
            if (empty($diasActivos[$diaSemana])) {
                $errores['fecha_hora'] = 'Elige un día disponible para tu cita.';
            } else {
                $bloqueos = $disponibilidad->listarBloqueosEntre($pdo, $fecha, $fecha);
                if ($disponibilidad->diaBloqueadoEntero($fecha, $bloqueos)) {
                    $errores['fecha_hora'] = 'Elige un día disponible para tu cita.';
                } else {
                    $ocupadas = $disponibilidad->listarCitasOcupadasFecha($pdo, $fecha);
                    $slots = $disponibilidad->horasDisponibles($fecha, $duracion, $franjas, (int) ($disponibilidad->obtenerAjustes($pdo)['intervalo_minutos'] ?? 30), $bloqueos, $ocupadas);
                    foreach ($slots as $slot) {
                        if ($slot['inicio'] === substr((string) $horaNormalizada, 0, 5)) {
                            $slotValido = true;
                            break;
                        }
                    }
                    if (!$slotValido) {
                        $errores['fecha_hora'] = 'Esa hora acaba de ocuparse, elige otra.';
                        $valores['hora'] = '';
                    }
                }
            }
        }

        if (!empty($errores)) {
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 422, $serviciosActivos, $empresa);
            return;
        }

        // Límite IP: solo reservas guardadas en la última hora
        $ip = $reservaModelo->ipCliente();
        $guardadasIp = $reservaModelo->contarReservasGuardadasPorIpUltimaHora($pdo, $ip);
        if ($guardadasIp >= 5) {
            $mensajeGlobal = 'Has hecho muchas reservas seguidas. Inténtalo más tarde o escríbenos por WhatsApp.';
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 429, $serviciosActivos, $empresa);
            return;
        }

        // Límite 3 citas pendientes futuras por email (normalizado)
        $pendientes = $reservaModelo->contarCitasPendientesFuturasPorEmail($pdo, $email, $hoy);
        if ($pendientes >= 3) {
            $mensajeGlobal = 'Ya tienes 3 citas pendientes. Si necesitas otra, escríbenos por WhatsApp.';
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 422, $serviciosActivos, $empresa);
            return;
        }

        $horaGuardar = (string) $horaNormalizada;

        try {
            $pdo->beginTransaction();

            // Bloqueo anti carrera
            $reservaModelo->bloquearAjustesHorario($pdo);

            // Revalidar disponibilidad dentro de transacción (solape/carrera)
            $bloqueosTx = $disponibilidad->listarBloqueosEntre($pdo, $fecha, $fecha);
            $diasActivosTx = $disponibilidad->listarDiasActivos($pdo);
            $diaSemanaTx = $disponibilidad->diaSemanaIso($fecha);
            $sigueDisponible = false;
            if (!empty($diasActivosTx[$diaSemanaTx]) && !$disponibilidad->diaBloqueadoEntero($fecha, $bloqueosTx) && $fecha >= $min && $fecha <= $max) {
                $ocupadasTx = $disponibilidad->listarCitasOcupadasFecha($pdo, $fecha);
                $slotsTx = $disponibilidad->horasDisponibles($fecha, $duracion, $franjas, (int) ($disponibilidad->obtenerAjustes($pdo)['intervalo_minutos'] ?? 30), $bloqueosTx, $ocupadasTx);
                foreach ($slotsTx as $slot) {
                    if ($slot['inicio'] === substr($horaGuardar, 0, 5)) {
                        $sigueDisponible = true;
                        break;
                    }
                }
                // comprobación extra solape directa
                if ($sigueDisponible && $reservaModelo->haySolape($pdo, $fecha, $horaGuardar, $duracion)) {
                    $sigueDisponible = false;
                }
            }

            if (!$sigueDisponible) {
                $pdo->rollBack();
                $mensajeGlobal = 'Esa hora acaba de ocuparse, elige otra.';
                $valores['hora'] = '';
                $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 409, $serviciosActivos, $empresa);
                return;
            }

            // Cliente: buscar por email normalizado; si existe no cambiar ficha
            $cliente = $reservaModelo->buscarClientePorEmailParaActualizar($pdo, $email);
            if ($cliente) {
                $idCliente = (int) $cliente['id_cliente'];
            } else {
                try {
                    $idCliente = $reservaModelo->crearCliente($pdo, $nombre, $apellido, $email, $telefonoNormalizado);
                } catch (Throwable $e) {
                    // carrera: mismo email creado en paralelo
                    $cliente2 = $reservaModelo->buscarClientePorEmailParaActualizar($pdo, $email);
                    if (!$cliente2) {
                        throw $e;
                    }
                    $idCliente = (int) $cliente2['id_cliente'];
                }
            }

            $ahora = (new DateTimeImmutable('now', new DateTimeZone(DisponibilidadModelo::ZONA)))->format('Y-m-d H:i:s');
            $idCita = $reservaModelo->crearCita($pdo, [
                'id_cliente' => $idCliente,
                'fecha' => $fecha,
                'hora' => $horaGuardar,
                'duracion_minutos' => $duracion,
                'estado' => 'pendiente',
                'origen' => 'web',
                'permiso_fotos_en' => $permisoFotos ? $ahora : null,
                'permiso_redes_en' => ($permisoFotos && $permisoRedes) ? $ahora : null,
            ]);

            $total = 0.0;
            $serviciosResumen = [];
            foreach ($serviciosSeleccionados as $s) {
                $precio = (float) ($s['precio'] ?? 0);
                $durMin = (int) ($s['duracion_minutos'] ?? 0);
                $total += $precio;
                $reservaModelo->crearCitaServicio($pdo, $idCita, (int) $s['id_servicio'], number_format($precio, 2, '.', ''), $durMin);
                $serviciosResumen[] = [
                    'nombre' => (string) ($s['nombre'] ?? ''),
                    'precio' => number_format($precio, 2, '.', ''),
                    'duracion_minutos' => $durMin,
                ];
            }

            // Contar como reserva guardada (para límite 5/hora/IP) solo tras guardado OK
            $reservaModelo->registrarIntentoReserva($pdo, $ip);

            $pdo->commit();

            // Resumen en sesión para gracias
            $_SESSION['reserva_gracias'] = [
                'id_cita' => $idCita,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'fecha' => $fecha,
                'hora' => substr($horaGuardar, 0, 5),
                'duracion_texto' => $duracionTexto,
                'servicios' => $serviciosResumen,
                'total' => number_format($total, 2, '.', ''),
            ];

            header('Location: /gracias', true, 303);
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Conflicto de solape por unique/colisión -> caso esperado
            $msg = $e->getMessage();
            $sqlState = '';
            if ($e instanceof \PDOException) {
                $sqlState = (string) ($e->getCode());
            }
            $esConflicto = ($sqlState === '23000') || str_contains(mb_strtolower($msg), 'duplicate') || str_contains(mb_strtolower($msg), 'unique');
            if ($esConflicto) {
                $mensajeGlobal = 'Esa hora acaba de ocuparse, elige otra.';
                $valores['hora'] = '';
                $this->renderFormulario($config, $pdo, $valores, [], $mensajeGlobal, $mensajeGlobalTipo, 409, $serviciosActivos, $empresa);
                return;
            }

            $mensajeGlobal = 'No hemos podido guardar la reserva. Inténtalo de nuevo.';
            $this->renderFormulario($config, $pdo, $valores, $errores, $mensajeGlobal, $mensajeGlobalTipo, 500, $serviciosActivos, $empresa);
            return;
        }
    }

    public function gracias(array $config, PDO $pdo): void
    {
        iniciar_sesion_segura();
        $empresa = $this->cargarEmpresa($pdo);
        $resumen = $_SESSION['reserva_gracias'] ?? null;
        // Se muestra una vez; si no hay resumen, pantalla neutra
        if (is_array($resumen)) {
            unset($_SESSION['reserva_gracias']);
        } else {
            $resumen = null;
        }

        $mailConfigurado = trim((string) ($_ENV['MAIL_ADDRESS'] ?? '')) !== '';

        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');

        $nombreEmpresa = trim((string) ($empresa['nombre'] ?? 'MDR Nails'));
        $tituloPagina = $nombreEmpresa . ' | Reserva confirmada';
        $etiquetaDecorativa = '';
        $tituloPrincipal = '';
        $claseContenedor = 'contenedor-pagina--reserva';

        require dirname(__DIR__) . '/Vistas/publico/gracias.php';
    }

    public function diasDisponibles(array $config, PDO $pdo): void
    {
        $this->responderJsonDisponibilidad($pdo, 'dias');
    }

    public function horasDisponibles(array $config, PDO $pdo): void
    {
        $this->responderJsonDisponibilidad($pdo, 'horas');
    }

    private function renderFormulario(array $config, PDO $pdo, array $valores = [], array $errores = [], string $mensajeGlobal = '', string $mensajeGlobalTipo = 'error', int $status = 200, ?array $serviciosActivos = null, ?array $empresa = null): void
    {
        if ($empresa === null) {
            $empresa = $this->cargarEmpresa($pdo);
        }
        if ($serviciosActivos === null) {
            $servicioModelo = new ServicioModelo();
            $servicios = $servicioModelo->listarTodos($pdo);
            $serviciosActivos = [];
            foreach ($servicios as $s) {
                if ((int) ($s['activo'] ?? 0) === 1) {
                    $serviciosActivos[] = $s;
                }
            }
        }

        $disponibilidad = new DisponibilidadModelo();
        $franjas = $disponibilidad->listarFranjas($pdo);
        $franjaMasLarga = $disponibilidad->franjaMasLargaMinutos($franjas);
        $fechaMinReserva = $disponibilidad->fechaMinimaReserva();
        $fechaMaxReserva = $disponibilidad->fechaMaximaReserva();
        $fechaHoy = $disponibilidad->fechaHoy();

        $nombreEmpresa = trim((string) ($empresa['nombre'] ?? 'MDR Nails'));
        $tituloPagina = $nombreEmpresa . ' | Reserva tu cita';
        $etiquetaDecorativa = '';
        $tituloPrincipal = '';
        $claseContenedor = 'contenedor-pagina--reserva';

        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');

        require dirname(__DIR__) . '/Vistas/publico/reserva.php';
    }

    private function leerValoresPost(): array
    {
        $servicios = $_POST['servicios'] ?? [];
        if (!is_array($servicios)) {
            $servicios = [];
        }
        $limpios = [];
        foreach ($servicios as $s) {
            if (is_string($s) && ctype_digit($s)) {
                $limpios[] = $s;
            } elseif (is_int($s) && $s > 0) {
                $limpios[] = (string) $s;
            }
        }
        return [
            'nombre' => trim((string) ($_POST['nombre'] ?? '')),
            'apellido' => trim((string) ($_POST['apellido'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'telefono' => trim((string) ($_POST['telefono'] ?? '')),
            'fecha' => trim((string) ($_POST['fecha'] ?? '')),
            'hora' => trim((string) ($_POST['hora'] ?? '')),
            'privacidad' => isset($_POST['privacidad']) && (string) $_POST['privacidad'] === '1' ? '1' : '',
            'permite_fotos_ficha' => isset($_POST['permite_fotos_ficha']) && (string) $_POST['permite_fotos_ficha'] === '1' ? '1' : '',
            'permite_fotos_web' => isset($_POST['permite_fotos_web']) && (string) $_POST['permite_fotos_web'] === '1' ? '1' : '',
            'servicios' => $limpios,
        ];
    }

    private function normalizarWhatsapp(string $whatsapp): string
    {
        $n = preg_replace('/\D+/', '', $whatsapp);
        return is_string($n) ? $n : '';
    }

    private function formatearTelefonoVisible(string $telefono): string
    {
        return trim($telefono);
    }

    private function responderJsonDisponibilidad(PDO $pdo, string $tipo): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        try {
            $resultado = $this->calcularDisponibilidad($pdo, $tipo);
            http_response_code(200);
            echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            // Sin detalles técnicos.
            http_response_code(200);
            if ($tipo === 'dias') {
                echo json_encode(['ok' => false, 'dias' => []], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['ok' => false, 'horas' => [], 'duracion_texto' => '', 'duracion_minutos' => 0], JSON_UNESCAPED_UNICODE);
            }
        }
        exit;
    }

    private function calcularDisponibilidad(PDO $pdo, string $tipo): array
    {
        $modelo = new DisponibilidadModelo();
        $params = $_GET ?? [];

        $permitidos = $tipo === 'dias'
            ? ['mes' => true, 'servicios' => true, 'servicios[]' => true]
            : ['fecha' => true, 'servicios' => true, 'servicios[]' => true];
        foreach ($params as $k => $v) {
            if (!isset($permitidos[$k])) {
                return $tipo === 'dias' ? ['ok' => false, 'dias' => []] : ['ok' => false, 'horas' => [], 'duracion_texto' => '', 'duracion_minutos' => 0];
            }
        }

        $idsServicios = $this->leerIdsServicios($params);
        if ($idsServicios === []) {
            return $tipo === 'dias' ? ['ok' => false, 'dias' => []] : ['ok' => false, 'horas' => [], 'duracion_texto' => '', 'duracion_minutos' => 0];
        }

        $servicios = $modelo->serviciosActivosPorIds($pdo, $idsServicios);
        // Deben existir TODOS y ser activos
        if (count($servicios) !== count($idsServicios)) {
            return $tipo === 'dias' ? ['ok' => false, 'dias' => []] : ['ok' => false, 'horas' => [], 'duracion_texto' => '', 'duracion_minutos' => 0];
        }

        $duracion = $modelo->duracionTotal($servicios);
        $duracionTexto = $modelo->formatearDuracion($duracion);
        $franjas = $modelo->listarFranjas($pdo);
        $franjaMasLarga = $modelo->franjaMasLargaMinutos($franjas);
        $ajustes = $modelo->obtenerAjustes($pdo);
        $intervalo = (int) ($ajustes['intervalo_minutos'] ?? 30);

        if ($duracion <= 0 || $franjaMasLarga <= 0 || $duracion > $franjaMasLarga) {
            if ($tipo === 'dias') {
                return ['ok' => true, 'dias' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => $duracion > $franjaMasLarga && $franjaMasLarga > 0];
            }
            return ['ok' => true, 'horas' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => $duracion > $franjaMasLarga && $franjaMasLarga > 0];
        }

        $diasActivos = $modelo->listarDiasActivos($pdo);
        $min = $modelo->fechaMinimaReserva();
        $max = $modelo->fechaMaximaReserva();

        if ($tipo === 'dias') {
            $mes = (string) ($params['mes'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}$/', $mes)) {
                return ['ok' => false, 'dias' => []];
            }
            $inicioMes = $mes . '-01';
            if (!$modelo->esFechaValidaYmd($inicioMes)) {
                return ['ok' => false, 'dias' => []];
            }
            $dtMes = DateTimeImmutable::createFromFormat('Y-m-d', $inicioMes, new DateTimeZone(DisponibilidadModelo::ZONA));
            if (!$dtMes) { return ['ok' => false, 'dias' => []]; }
            $finMes = $dtMes->modify('last day of this month')->format('Y-m-d');

            // limitar al rango permitido
            $desde = $inicioMes < $min ? $min : $inicioMes;
            $hasta = $finMes > $max ? $max : $finMes;
            if ($desde > $hasta) {
                return ['ok' => true, 'dias' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
            }

            $bloqueos = $modelo->listarBloqueosEntre($pdo, $desde, $hasta);
            $citasPorFecha = $modelo->listarFechasConCitasOcupadasEntre($pdo, $desde, $hasta);

            $diasDisponibles = [];
            $cursor = DateTimeImmutable::createFromFormat('Y-m-d', $desde, new DateTimeZone(DisponibilidadModelo::ZONA));
            $limite = DateTimeImmutable::createFromFormat('Y-m-d', $hasta, new DateTimeZone(DisponibilidadModelo::ZONA));
            if (!$cursor || !$limite) {
                return ['ok' => true, 'dias' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
            }
            while ($cursor <= $limite) {
                $fecha = $cursor->format('Y-m-d');
                $diaSemana = (int) $cursor->format('N');
                if (!empty($diasActivos[$diaSemana]) && !$modelo->diaBloqueadoEntero($fecha, $bloqueos)) {
                    $ocupadas = $citasPorFecha[$fecha] ?? [];
                    $slots = $modelo->horasDisponibles($fecha, $duracion, $franjas, $intervalo, $bloqueos, $ocupadas);
                    if ($slots !== []) {
                        $diasDisponibles[] = $fecha;
                    }
                }
                $cursor = $cursor->modify('+1 day');
            }

            return ['ok' => true, 'dias' => $diasDisponibles, 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
        }

        // horas
        $fecha = (string) ($params['fecha'] ?? '');
        if (!$modelo->esFechaValidaYmd($fecha)) {
            return ['ok' => false, 'horas' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion];
        }
        if (!$modelo->estaEnRangoReserva($fecha)) {
            return ['ok' => true, 'horas' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
        }
        $diaSemana = $modelo->diaSemanaIso($fecha);
        if (empty($diasActivos[$diaSemana])) {
            return ['ok' => true, 'horas' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
        }
        $bloqueos = $modelo->listarBloqueosEntre($pdo, $fecha, $fecha);
        if ($modelo->diaBloqueadoEntero($fecha, $bloqueos)) {
            return ['ok' => true, 'horas' => [], 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
        }
        $ocupadas = $modelo->listarCitasOcupadasFecha($pdo, $fecha);
        $slots = $modelo->horasDisponibles($fecha, $duracion, $franjas, $intervalo, $bloqueos, $ocupadas);
        $horas = [];
        foreach ($slots as $slot) {
            $horas[] = [
                'inicio' => $slot['inicio'],
                'fin' => $slot['fin'],
                'texto' => $slot['inicio'] . ' – ' . $slot['fin'],
            ];
        }

        return ['ok' => true, 'horas' => $horas, 'duracion_texto' => $duracionTexto, 'duracion_minutos' => $duracion, 'no_cabe' => false];
    }

    private function leerIdsServicios(array $params): array
    {
        $raw = $params['servicios'] ?? $params['servicios[]'] ?? null;
        $ids = [];
        if (is_array($raw)) {
            foreach ($raw as $v) {
                if (is_string($v) && ctype_digit($v)) { $ids[] = (int) $v; }
                elseif (is_int($v)) { $ids[] = $v; }
                else { return []; }
            }
        } elseif (is_string($raw)) {
            $raw = trim($raw);
            if ($raw === '') { return []; }
            $partes = explode(',', $raw);
            foreach ($partes as $p) {
                $p = trim($p);
                if ($p === '' || !ctype_digit($p)) { return []; }
                $ids[] = (int) $p;
            }
        } else {
            return [];
        }
        $ids = array_values(array_unique($ids));
        foreach ($ids as $id) {
            if ($id <= 0) { return []; }
        }
        return $ids;
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        try {
            $modelo = new EmpresaModelo();
            return $modelo->obtener($pdo);
        } catch (Throwable $e) {
            return [
                'nombre' => 'MDR Nails',
                'nif' => '',
                'email' => '',
                'telefono' => '',
                'whatsapp' => '',
                'direccion' => '',
                'logo' => 'logo.png',
            ];
        }
    }
}
