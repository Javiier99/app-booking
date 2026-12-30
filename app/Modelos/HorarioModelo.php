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
            // Asegurar que exista la fila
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

    public function contarCitasPendientesAfectadas(PDO $pdo, array $franjasNuevas): int
    {
        // Citas pendientes cuya hora de inicio no queda dentro de ninguna franja nueva.
        $consulta = $pdo->query(
            "SELECT id_cita, hora, fecha FROM citas WHERE estado = 'pendiente'"
        );
        $citas = $consulta->fetchAll();
        if (!is_array($citas) || $citas === []) {
            return 0;
        }
        $afectadas = 0;
        foreach ($citas as $cita) {
            $hora = (string) ($cita['hora'] ?? '');
            if ($hora === '') {
                continue;
            }
            $horaNorm = $this->normalizarHora($hora);
            if ($horaNorm === null) {
                continue;
            }
            $dentro = false;
            foreach ($franjasNuevas as $franja) {
                $ini = $this->normalizarHora((string) ($franja['hora_inicio'] ?? ''));
                $fin = $this->normalizarHora((string) ($franja['hora_fin'] ?? ''));
                if ($ini === null || $fin === null) {
                    continue;
                }
                // La hora de inicio debe estar dentro de una franja [inicio, fin)
                if ($horaNorm >= $ini && $horaNorm < $fin) {
                    $dentro = true;
                    break;
                }
            }
            if (!$dentro) {
                $afectadas++;
            }
        }
        return $afectadas;
    }

    private function normalizarHora(string $hora): ?string
    {
        $hora = trim($hora);
        if (preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $hora, $m)) {
            return $m[1] . ':' . $m[2] . ':00';
        }
        return null;
    }
}
