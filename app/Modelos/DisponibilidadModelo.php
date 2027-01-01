<?php

declare(strict_types=1);

namespace App\Modelos;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class DisponibilidadModelo
{
    public const ZONA = 'Europe/Madrid';

    public function serviciosActivosPorIds(PDO $pdo, array $ids): array
    {
        $ids = $this->idsValidos($ids);
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $consulta = $pdo->prepare(
            "SELECT id_servicio, nombre, descripcion, precio, duracion_minutos, orden
             FROM servicios
             WHERE activo = 1 AND id_servicio IN ($placeholders)
             ORDER BY orden ASC, id_servicio ASC"
        );
        $consulta->execute(array_values($ids));
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function listarServiciosActivos(PDO $pdo): array
    {
        $consulta = $pdo->query(
            'SELECT id_servicio, nombre, descripcion, precio, duracion_minutos, orden
             FROM servicios
             WHERE activo = 1
             ORDER BY orden ASC, id_servicio ASC'
        );
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function obtenerAjustes(PDO $pdo): array
    {
        $consulta = $pdo->query('SELECT intervalo_minutos FROM ajustes_horario ORDER BY id_ajuste_horario ASC LIMIT 1');
        $fila = $consulta->fetch();
        $intervalo = is_array($fila) ? (int) ($fila['intervalo_minutos'] ?? 30) : 30;
        if (!in_array($intervalo, [15, 30], true)) {
            $intervalo = 30;
        }
        return ['intervalo_minutos' => $intervalo];
    }

    public function listarFranjas(PDO $pdo): array
    {
        $consulta = $pdo->query('SELECT id_franja, hora_inicio, hora_fin FROM franjas ORDER BY hora_inicio ASC, hora_fin ASC');
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function listarDiasActivos(PDO $pdo): array
    {
        $consulta = $pdo->query('SELECT id_dia_semana, activo FROM dias_semana ORDER BY id_dia_semana ASC');
        $filas = $consulta->fetchAll();
        $mapa = [];
        if (is_array($filas)) {
            foreach ($filas as $fila) {
                $id = (int) ($fila['id_dia_semana'] ?? 0);
                $mapa[$id] = ((int) ($fila['activo'] ?? 0) === 1);
            }
        }
        return $mapa;
    }

    public function listarBloqueosEntre(PDO $pdo, string $desde, string $hasta): array
    {
        $consulta = $pdo->prepare(
            'SELECT fecha_inicio, fecha_fin, hora_desde, hora_hasta
             FROM bloqueos
             WHERE fecha_inicio <= :hasta AND fecha_fin >= :desde
             ORDER BY fecha_inicio ASC, id_bloqueo ASC'
        );
        $consulta->execute(['desde' => $desde, 'hasta' => $hasta]);
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function listarCitasOcupadasFecha(PDO $pdo, string $fecha): array
    {
        $consulta = $pdo->prepare(
            "SELECT hora, duracion_minutos
             FROM citas
             WHERE fecha = :fecha AND estado <> 'cancelada'
             ORDER BY hora ASC"
        );
        $consulta->execute(['fecha' => $fecha]);
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function listarFechasConCitasOcupadasEntre(PDO $pdo, string $desde, string $hasta): array
    {
        $consulta = $pdo->prepare(
            "SELECT fecha, hora, duracion_minutos
             FROM citas
             WHERE fecha >= :desde AND fecha <= :hasta AND estado <> 'cancelada'
             ORDER BY fecha ASC, hora ASC"
        );
        $consulta->execute(['desde' => $desde, 'hasta' => $hasta]);
        $filas = $consulta->fetchAll();
        $mapa = [];
        if (is_array($filas)) {
            foreach ($filas as $fila) {
                $f = (string) ($fila['fecha'] ?? '');
                if ($f === '') { continue; }
                if (!isset($mapa[$f])) { $mapa[$f] = []; }
                $mapa[$f][] = $fila;
            }
        }
        return $mapa;
    }

    public function duracionTotal(array $servicios): int
    {
        $total = 0;
        foreach ($servicios as $s) {
            $total += (int) ($s['duracion_minutos'] ?? 0);
        }
        return $total;
    }

    public function franjaMasLargaMinutos(array $franjas): int
    {
        $max = 0;
        foreach ($franjas as $franja) {
            $ini = $this->horaASegundos((string) ($franja['hora_inicio'] ?? ''));
            $fin = $this->horaASegundos((string) ($franja['hora_fin'] ?? ''));
            if ($fin > $ini) {
                $min = intdiv($fin - $ini, 60);
                if ($min > $max) { $max = $min; }
            }
        }
        return $max;
    }

    public function fechaHoy(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::ZONA)))->format('Y-m-d');
    }

    public function fechaMinimaReserva(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::ZONA)))->modify('+2 days')->format('Y-m-d');
    }

    public function fechaMaximaReserva(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::ZONA)))->modify('+60 days')->format('Y-m-d');
    }

    public function esFechaValidaYmd(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha, new DateTimeZone(self::ZONA));
        $errores = DateTimeImmutable::getLastErrors();
        if (!$dt instanceof DateTimeImmutable) { return false; }
        if (is_array($errores) && (($errores['warning_count'] ?? 0) > 0 || ($errores['error_count'] ?? 0) > 0)) { return false; }
        return $dt->format('Y-m-d') === $fecha;
    }

    public function diaSemanaIso(string $fecha): int
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha, new DateTimeZone(self::ZONA));
        if (!$dt instanceof DateTimeImmutable) { return 0; }
        return (int) $dt->format('N'); // 1=lunes..7=domingo
    }

    public function estaEnRangoReserva(string $fecha): bool
    {
        return $fecha >= $this->fechaMinimaReserva() && $fecha <= $this->fechaMaximaReserva();
    }

    public function diaBloqueadoEntero(string $fecha, array $bloqueos): bool
    {
        foreach ($bloqueos as $b) {
            $fi = (string) ($b['fecha_inicio'] ?? '');
            $ff = (string) ($b['fecha_fin'] ?? '');
            if ($fecha < $fi || $fecha > $ff) { continue; }
            $hd = $this->normalizarHora((string) ($b['hora_desde'] ?? ''));
            $hh = $this->normalizarHora((string) ($b['hora_hasta'] ?? ''));
            if ($hd === null || $hh === null) {
                return true;
            }
        }
        return false;
    }

    public function horasDisponibles(string $fecha, int $duracionMinutos, array $franjas, int $intervalo, array $bloqueos, array $citasOcupadas): array
    {
        $slots = [];
        if ($duracionMinutos <= 0) {
            return $slots;
        }
        $duracionSeg = $duracionMinutos * 60;
        $intervaloSeg = $intervalo * 60;
        if ($intervaloSeg <= 0) { $intervaloSeg = 1800; }

        $bloqueosDia = [];
        foreach ($bloqueos as $b) {
            $fi = (string) ($b['fecha_inicio'] ?? '');
            $ff = (string) ($b['fecha_fin'] ?? '');
            if ($fecha < $fi || $fecha > $ff) { continue; }
            $bloqueosDia[] = $b;
        }

        // Si hay bloqueo de día entero, no hay horas.
        foreach ($bloqueosDia as $b) {
            $hd = $this->normalizarHora((string) ($b['hora_desde'] ?? ''));
            $hh = $this->normalizarHora((string) ($b['hora_hasta'] ?? ''));
            if ($hd === null || $hh === null) {
                return [];
            }
        }

        $ocupadas = [];
        foreach ($citasOcupadas as $c) {
            $h = $this->normalizarHora((string) ($c['hora'] ?? ''));
            if ($h === null) { continue; }
            $dur = (int) ($c['duracion_minutos'] ?? 0);
            if ($dur <= 0) { $dur = 60; }
            $ini = $this->horaASegundos($h);
            $ocupadas[] = ['ini' => $ini, 'fin' => $ini + ($dur * 60)];
        }

        $bloqueosHora = [];
        foreach ($bloqueosDia as $b) {
            $hd = $this->normalizarHora((string) ($b['hora_desde'] ?? ''));
            $hh = $this->normalizarHora((string) ($b['hora_hasta'] ?? ''));
            if ($hd === null || $hh === null) { continue; }
            $bloqueosHora[] = ['ini' => $this->horaASegundos($hd), 'fin' => $this->horaASegundos($hh)];
        }

        foreach ($franjas as $franja) {
            $fi = $this->normalizarHora((string) ($franja['hora_inicio'] ?? ''));
            $ff = $this->normalizarHora((string) ($franja['hora_fin'] ?? ''));
            if ($fi === null || $ff === null) { continue; }
            $franjaIni = $this->horaASegundos($fi);
            $franjaFin = $this->horaASegundos($ff);
            for ($inicio = $franjaIni; $inicio + $duracionSeg <= $franjaFin; $inicio += $intervaloSeg) {
                $fin = $inicio + $duracionSeg;
                if ($this->solapaConAlguno($inicio, $fin, $ocupadas)) { continue; }
                if ($this->solapaConAlguno($inicio, $fin, $bloqueosHora)) { continue; }
                $slots[$inicio] = [
                    'inicio' => $this->segundosAHora($inicio),
                    'fin' => $this->segundosAHora($fin),
                ];
            }
        }

        ksort($slots);
        return array_values($slots);
    }

    public function formatearDuracion(int $minutos): string
    {
        if ($minutos <= 0) {
            return '0 min';
        }
        $horas = intdiv($minutos, 60);
        $resto = $minutos % 60;
        if ($horas === 0) {
            return $resto . ' min';
        }
        if ($resto === 0) {
            return $horas . ' h';
        }
        return $horas . ' h ' . $resto . ' min';
    }

    public function idsValidos(array $ids): array
    {
        $limpios = [];
        foreach ($ids as $id) {
            if (is_int($id)) {
                $n = $id;
            } elseif (is_string($id) && ctype_digit($id)) {
                $n = (int) $id;
            } else {
                continue;
            }
            if ($n > 0) {
                $limpios[$n] = $n;
            }
        }
        return array_values($limpios);
    }

    public function normalizarHora(string $hora): ?string
    {
        $hora = trim($hora);
        if (preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $hora, $m) === 1) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return sprintf('%02d:%02d:00', $h, $min);
            }
        }
        return null;
    }

    public function horaASegundos(string $hora): int
    {
        $n = $this->normalizarHora($hora);
        if ($n === null) { return 0; }
        $p = explode(':', $n);
        return ((int) $p[0] * 3600) + ((int) $p[1] * 60);
    }

    public function segundosAHora(int $segundos): string
    {
        $segundos = max(0, $segundos);
        $h = intdiv($segundos, 3600);
        $m = intdiv($segundos % 3600, 60);
        return sprintf('%02d:%02d', $h, $m);
    }

    private function solapaConAlguno(int $inicio, int $fin, array $rangos): bool
    {
        foreach ($rangos as $r) {
            $ri = (int) ($r['ini'] ?? 0);
            $rf = (int) ($r['fin'] ?? 0);
            if ($inicio < $rf && $fin > $ri) {
                return true;
            }
        }
        return false;
    }
}
