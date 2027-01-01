<?php

declare(strict_types=1);

namespace App\Modelos;

use PDO;

final class BloqueoModelo
{
    public function listar(PDO $pdo): array
    {
        $consulta = $pdo->query(
            'SELECT id_bloqueo, fecha_inicio, fecha_fin, hora_desde, hora_hasta, motivo
             FROM bloqueos
             ORDER BY fecha_inicio DESC, fecha_fin DESC, id_bloqueo DESC'
        );
        $filas = $consulta->fetchAll();
        return is_array($filas) ? $filas : [];
    }

    public function obtener(PDO $pdo, int $idBloqueo): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_bloqueo, fecha_inicio, fecha_fin, hora_desde, hora_hasta, motivo
             FROM bloqueos WHERE id_bloqueo = :id LIMIT 1'
        );
        $consulta->execute(['id' => $idBloqueo]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function crear(PDO $pdo, string $fechaInicio, string $fechaFin, ?string $horaDesde, ?string $horaHasta, ?string $motivo): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO bloqueos (fecha_inicio, fecha_fin, hora_desde, hora_hasta, motivo)
             VALUES (:fecha_inicio, :fecha_fin, :hora_desde, :hora_hasta, :motivo)'
        );
        $consulta->execute([
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'hora_desde' => $horaDesde,
            'hora_hasta' => $horaHasta,
            'motivo' => $motivo,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function eliminar(PDO $pdo, int $idBloqueo): void
    {
        $consulta = $pdo->prepare('DELETE FROM bloqueos WHERE id_bloqueo = :id');
        $consulta->execute(['id' => $idBloqueo]);
    }

    /**
     * Citas pendientes afectadas por un bloqueo (hoy en adelante).
     * Devuelve filas con datos para mostrar en el popup.
     */
    public function citasAfectadasPorBloqueo(
        PDO $pdo,
        string $fechaInicio,
        string $fechaFin,
        ?string $horaDesde,
        ?string $horaHasta,
        string $hoy
    ): array {
        $sql = "SELECT c.id_cita, c.fecha, c.hora, c.duracion_minutos,
                       cl.nombre, cl.apellido, cl.telefono
                FROM citas c
                INNER JOIN clientes cl ON cl.id_cliente = c.id_cliente
                WHERE c.estado = 'pendiente'
                  AND c.fecha >= :hoy
                  AND c.fecha >= :fecha_inicio
                  AND c.fecha <= :fecha_fin
                ORDER BY c.fecha ASC, c.hora ASC, c.id_cita ASC";
        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            'hoy' => $hoy,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
        ]);
        $filas = $consulta->fetchAll();
        if (!is_array($filas) || $filas === []) {
            return [];
        }

        $afectadas = [];
        $bloqueoInicio = $horaDesde !== null ? self::horaASegundos($horaDesde) : null;
        $bloqueoFin = $horaHasta !== null ? self::horaASegundos($horaHasta) : null;
        $esFranjaHoraria = $bloqueoInicio !== null && $bloqueoFin !== null;

        foreach ($filas as $fila) {
            if (!is_array($fila)) {
                continue;
            }
            if (!$esFranjaHoraria) {
                // Bloqueo de día entero: cualquier cita pendiente en esos días.
                $afectadas[] = $fila;
                continue;
            }

            $horaCita = self::normalizarHora((string) ($fila['hora'] ?? ''));
            if ($horaCita === null) {
                continue;
            }
            $inicioCita = self::horaASegundos($horaCita);
            $duracion = (int) ($fila['duracion_minutos'] ?? 0);
            if ($duracion <= 0) {
                $duracion = 60;
            }
            $finCita = $inicioCita + ($duracion * 60);

            // Se solapa aunque sea en parte. No cuenta si termina justo al inicio del bloqueo
            // o empieza justo al fin del bloqueo.
            if ($inicioCita < $bloqueoFin && $finCita > $bloqueoInicio) {
                $afectadas[] = $fila;
            }
        }

        return $afectadas;
    }

    public static function normalizarHora(string $hora): ?string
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

    public static function horaASegundos(string $hora): int
    {
        $normalizada = self::normalizarHora($hora);
        if ($normalizada === null) {
            return 0;
        }
        $partes = explode(':', $normalizada);
        return ((int) $partes[0] * 3600) + ((int) $partes[1] * 60);
    }
}
