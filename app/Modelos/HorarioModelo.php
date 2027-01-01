<?php

declare(strict_types=1);

namespace App\Modelos;

use PDO;

final class HorarioModelo
{
    public function listarFranjas(PDO $pdo): array
    {
        $consulta = $pdo->query(
            'SELECT id_franja, hora_inicio, hora_fin
             FROM franjas
             ORDER BY hora_inicio ASC, hora_fin ASC, id_franja ASC'
        );
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function obtenerFranja(PDO $pdo, int $idFranja): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_franja, hora_inicio, hora_fin FROM franjas WHERE id_franja = :id LIMIT 1'
        );
        $consulta->execute(['id' => $idFranja]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function crearFranja(PDO $pdo, string $inicio, string $fin): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO franjas (hora_inicio, hora_fin) VALUES (:inicio, :fin)'
        );
        $consulta->execute(['inicio' => $inicio, 'fin' => $fin]);
        return (int) $pdo->lastInsertId();
    }

    public function actualizarFranja(PDO $pdo, int $idFranja, string $inicio, string $fin): void
    {
        $consulta = $pdo->prepare(
            'UPDATE franjas SET hora_inicio = :inicio, hora_fin = :fin WHERE id_franja = :id'
        );
        $consulta->execute(['inicio' => $inicio, 'fin' => $fin, 'id' => $idFranja]);
    }

    public function eliminarFranja(PDO $pdo, int $idFranja): void
    {
        $consulta = $pdo->prepare('DELETE FROM franjas WHERE id_franja = :id');
        $consulta->execute(['id' => $idFranja]);
    }

    public function solapaConOtra(PDO $pdo, string $inicio, string $fin, ?int $excluirId = null): bool
    {
        $sql = 'SELECT id_franja FROM franjas
                WHERE hora_inicio < :fin AND hora_fin > :inicio';
        $params = ['inicio' => $inicio, 'fin' => $fin];
        if ($excluirId !== null) {
            $sql .= ' AND id_franja <> :id';
            $params['id'] = $excluirId;
        }
        $sql .= ' LIMIT 1';
        $consulta = $pdo->prepare($sql);
        $consulta->execute($params);
        return is_array($consulta->fetch());
    }

    public function obtenerAjustes(PDO $pdo): array
    {
        $consulta = $pdo->query('SELECT id_ajuste_horario, intervalo_minutos FROM ajustes_horario ORDER BY id_ajuste_horario ASC LIMIT 1');
        $fila = $consulta->fetch();
        if (is_array($fila)) {
            return $fila;
        }
        return ['id_ajuste_horario' => 1, 'intervalo_minutos' => 30];
    }

    public function guardarIntervalo(PDO $pdo, int $intervalo): void
    {
        $consulta = $pdo->prepare(
            'UPDATE ajustes_horario SET intervalo_minutos = :intervalo WHERE id_ajuste_horario = 1'
        );
        $consulta->execute(['intervalo' => $intervalo]);
        if ($consulta->rowCount() === 0) {
            $existe = $pdo->query('SELECT id_ajuste_horario FROM ajustes_horario WHERE id_ajuste_horario = 1 LIMIT 1')->fetch();
            if (!is_array($existe)) {
                $ins = $pdo->prepare('INSERT INTO ajustes_horario (id_ajuste_horario, intervalo_minutos) VALUES (1, :intervalo)');
                $ins->execute(['intervalo' => $intervalo]);
            }
        }
    }

    public function listarDias(PDO $pdo): array
    {
        $consulta = $pdo->query(
            'SELECT id_dia_semana, nombre, activo FROM dias_semana ORDER BY id_dia_semana ASC'
        );
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function guardarDias(PDO $pdo, array $activosPorId): void
    {
        $consulta = $pdo->prepare('UPDATE dias_semana SET activo = :activo WHERE id_dia_semana = :id');
        foreach ($activosPorId as $id => $activo) {
            $consulta->execute(['activo' => $activo ? 1 : 0, 'id' => $id]);
        }
    }

    /**
     * Citas pendientes (hoy en adelante) que ya no caben enteras en ninguna franja.
     * $franjasNuevas: lista de franjas ['hora_inicio'=>..., 'hora_fin'=>...]
     */
    public function citasAfectadasPorFranjas(PDO $pdo, array $franjasNuevas, string $hoy): array
    {
        $citas = $this->listarCitasPendientesDesde($pdo, $hoy);
        $afectadas = [];
        foreach ($citas as $cita) {
            $inicio = self::horaASegundos((string) ($cita['hora'] ?? ''));
            $duracion = (int) ($cita['duracion_minutos'] ?? 0);
            if ($duracion <= 0) {
                $duracion = 60;
            }
            $fin = $inicio + ($duracion * 60);
            if (!$this->cabeEnAlgunaFranja($inicio, $fin, $franjasNuevas)) {
                $afectadas[] = $cita;
            }
        }
        return $afectadas;
    }

    /**
     * Citas pendientes (hoy en adelante) que caen en días de semana desactivados.
     * $diasActivosIds: ids de día (1=lunes..7=domingo) que quedan activos.
     */
    public function citasAfectadasPorDiasDesactivados(PDO $pdo, array $diasActivosIds, string $hoy): array
    {
        $citas = $this->listarCitasPendientesDesde($pdo, $hoy);
        $activos = [];
        foreach ($diasActivosIds as $id) {
            $activos[(int) $id] = true;
        }
        $afectadas = [];
        foreach ($citas as $cita) {
            $fecha = (string) ($cita['fecha'] ?? '');
            $ts = strtotime($fecha);
            if ($ts === false) {
                continue;
            }
            $diaSemana = (int) date('N', $ts); // 1=lunes..7=domingo
            if (!isset($activos[$diaSemana])) {
                $afectadas[] = $cita;
            }
        }
        return $afectadas;
    }

    public function contarCitasPendientesAfectadas(PDO $pdo, array $franjasNuevas): int
    {
        // Compatibilidad: delega al cálculo nuevo usando hoy.
        $hoy = date('Y-m-d');
        return count($this->citasAfectadasPorFranjas($pdo, $franjasNuevas, $hoy));
    }

    private function listarCitasPendientesDesde(PDO $pdo, string $hoy): array
    {
        $consulta = $pdo->prepare(
            "SELECT c.id_cita, c.fecha, c.hora, c.duracion_minutos,
                    cl.nombre, cl.apellido, cl.telefono
             FROM citas c
             INNER JOIN clientes cl ON cl.id_cliente = c.id_cliente
             WHERE c.estado = 'pendiente' AND c.fecha >= :hoy
             ORDER BY c.fecha ASC, c.hora ASC, c.id_cita ASC"
        );
        $consulta->execute(['hoy' => $hoy]);
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    private function cabeEnAlgunaFranja(int $inicioCita, int $finCita, array $franjas): bool
    {
        foreach ($franjas as $franja) {
            $ini = self::normalizarHora((string) ($franja['hora_inicio'] ?? ''));
            $fin = self::normalizarHora((string) ($franja['hora_fin'] ?? ''));
            if ($ini === null || $fin === null) {
                continue;
            }
            $iniS = self::horaASegundos($ini);
            $finS = self::horaASegundos($fin);
            // Debe caber entera dentro de la franja.
            if ($inicioCita >= $iniS && $finCita <= $finS) {
                return true;
            }
        }
        return false;
    }

    private static function normalizarHora(string $hora): ?string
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

    private static function horaASegundos(string $hora): int
    {
        $normalizada = self::normalizarHora($hora);
        if ($normalizada === null) {
            return 0;
        }
        $partes = explode(':', $normalizada);
        return ((int) $partes[0] * 3600) + ((int) $partes[1] * 60);
    }
}
