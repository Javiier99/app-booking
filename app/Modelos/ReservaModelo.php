<?php

declare(strict_types=1);

namespace App\Modelos;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class ReservaModelo
{
    public function normalizarEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function normalizarTelefono(string $telefono): string
    {
        $t = preg_replace('/[\s\-\.\(\)]+/', '', trim($telefono));
        if (!is_string($t)) {
            $t = trim($telefono);
        }
        $t = strtoupper($t);
        if (str_starts_with($t, '+34')) {
            $t = substr($t, 3);
        } elseif (str_starts_with($t, '0034')) {
            $t = substr($t, 4);
        }
        $t = preg_replace('/\D+/', '', $t);
        return is_string($t) ? $t : '';
    }

    public function emailValido(string $email): bool
    {
        if ($email === '' || mb_strlen($email) > 150) {
            return false;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $pos = strpos($email, '@');
        if ($pos === false) {
            return false;
        }
        $dominio = substr($email, $pos + 1);
        return strpos($dominio, '.') !== false;
    }

    public function telefonoValidoEs(string $telefono): bool
    {
        return (bool) preg_match('/^[6789]\d{8}$/', $this->normalizarTelefono($telefono));
    }

    public function contarCitasPendientesFuturasPorEmail(PDO $pdo, string $emailNormalizado, string $hoy): int
    {
        $consulta = $pdo->prepare(
            "SELECT COUNT(*)
             FROM citas c
             INNER JOIN clientes cl ON cl.id_cliente = c.id_cliente
             WHERE cl.email = :email
               AND c.estado = 'pendiente'
               AND c.fecha >= :hoy"
        );
        $consulta->execute(['email' => $emailNormalizado, 'hoy' => $hoy]);
        return (int) $consulta->fetchColumn();
    }

    public function contarReservasGuardadasPorIpUltimaHora(PDO $pdo, string $ip): int
    {
        $consulta = $pdo->prepare(
            "SELECT COUNT(*)
             FROM intentos_reserva
             WHERE ip = :ip
               AND creado_en >= (NOW() - INTERVAL 1 HOUR)"
        );
        $consulta->execute(['ip' => $ip]);
        return (int) $consulta->fetchColumn();
    }

    public function registrarIntentoReserva(PDO $pdo, string $ip): void
    {
        $consulta = $pdo->prepare('INSERT INTO intentos_reserva (ip, creado_en) VALUES (:ip, NOW())');
        $consulta->execute(['ip' => $ip]);
    }

    public function buscarClientePorEmail(PDO $pdo, string $emailNormalizado): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_cliente, nombre, apellido, email, telefono
             FROM clientes
             WHERE email = :email
             LIMIT 1'
        );
        $consulta->execute(['email' => $emailNormalizado]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function buscarClientePorEmailParaActualizar(PDO $pdo, string $emailNormalizado): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_cliente, nombre, apellido, email, telefono
             FROM clientes
             WHERE email = :email
             LIMIT 1
             FOR UPDATE'
        );
        $consulta->execute(['email' => $emailNormalizado]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function crearCliente(PDO $pdo, string $nombre, string $apellido, string $email, string $telefono): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO clientes (nombre, apellido, email, telefono, creado_en, actualizado_en)
             VALUES (:nombre, :apellido, :email, :telefono, NOW(), NOW())'
        );
        $consulta->execute([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'telefono' => $telefono,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function crearCita(PDO $pdo, array $datos): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO citas (id_cliente, fecha, hora, duracion_minutos, estado, origen, permiso_fotos_en, permiso_redes_en, creado_en, actualizado_en)
             VALUES (:id_cliente, :fecha, :hora, :duracion_minutos, :estado, :origen, :permiso_fotos_en, :permiso_redes_en, NOW(), NOW())'
        );
        $consulta->execute([
            'id_cliente' => $datos['id_cliente'],
            'fecha' => $datos['fecha'],
            'hora' => $datos['hora'],
            'duracion_minutos' => $datos['duracion_minutos'],
            'estado' => $datos['estado'],
            'origen' => $datos['origen'],
            'permiso_fotos_en' => $datos['permiso_fotos_en'],
            'permiso_redes_en' => $datos['permiso_redes_en'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function crearCitaServicio(PDO $pdo, int $idCita, int $idServicio, string $precio, int $duracionMinutos): void
    {
        $consulta = $pdo->prepare(
            'INSERT INTO cita_servicios (id_cita, id_servicio, precio, duracion_minutos)
             VALUES (:id_cita, :id_servicio, :precio, :duracion_minutos)'
        );
        $consulta->execute([
            'id_cita' => $idCita,
            'id_servicio' => $idServicio,
            'precio' => $precio,
            'duracion_minutos' => $duracionMinutos,
        ]);
    }

    public function haySolape(PDO $pdo, string $fecha, string $horaInicio, int $duracionMinutos, ?int $excluirCitaId = null): bool
    {
        $sql = "SELECT id_cita, hora, duracion_minutos
                FROM citas
                WHERE fecha = :fecha
                  AND estado <> 'cancelada'";
        $params = ['fecha' => $fecha];
        if ($excluirCitaId !== null) {
            $sql .= ' AND id_cita <> :id_excluir';
            $params['id_excluir'] = $excluirCitaId;
        }
        $consulta = $pdo->prepare($sql);
        $consulta->execute($params);
        $citas = $consulta->fetchAll();
        if (!is_array($citas)) {
            return false;
        }
        $inicio = $this->horaASegundos($horaInicio);
        $fin = $inicio + ($duracionMinutos * 60);
        foreach ($citas as $cita) {
            $h = $this->normalizarHora((string) ($cita['hora'] ?? ''));
            if ($h === null) { continue; }
            $ini2 = $this->horaASegundos($h);
            $dur2 = (int) ($cita['duracion_minutos'] ?? 0);
            if ($dur2 <= 0) { $dur2 = 60; }
            $fin2 = $ini2 + ($dur2 * 60);
            if ($inicio < $fin2 && $fin > $ini2) {
                return true;
            }
        }
        return false;
    }

    public function bloquearAjustesHorario(PDO $pdo): void
    {
        $consulta = $pdo->query('SELECT id_ajuste_horario FROM ajustes_horario ORDER BY id_ajuste_horario ASC LIMIT 1 FOR UPDATE');
        $consulta->fetch();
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

    public function ipCliente(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $ip = trim($ip);
        if ($ip === '' || mb_strlen($ip) > 45) {
            return '0.0.0.0';
        }
        return $ip;
    }
}
