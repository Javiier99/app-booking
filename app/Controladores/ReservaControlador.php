<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\DisponibilidadModelo;
use App\Modelos\EmpresaModelo;
use App\Modelos\ServicioModelo;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use Throwable;

final class ReservaControlador
{
    public function mostrar(array $config, PDO $pdo): void
    {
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
        $fechaMinReserva = $disponibilidad->fechaMinimaReserva();
        $fechaMaxReserva = $disponibilidad->fechaMaximaReserva();
        $fechaHoy = $disponibilidad->fechaHoy();

        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');

        $nombreEmpresa = trim((string) ($empresa['nombre'] ?? 'MDR Nails'));
        $tituloPagina = $nombreEmpresa . ' | Reserva tu cita';
        $etiquetaDecorativa = '';
        $tituloPrincipal = '';
        $claseContenedor = 'contenedor-pagina--reserva';

        require dirname(__DIR__) . '/Vistas/publico/reserva.php';
    }

    public function diasDisponibles(array $config, PDO $pdo): void
    {
        $this->responderJsonDisponibilidad($pdo, 'dias');
    }

    public function horasDisponibles(array $config, PDO $pdo): void
    {
        $this->responderJsonDisponibilidad($pdo, 'horas');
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
