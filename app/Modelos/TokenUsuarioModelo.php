<?php

declare(strict_types=1);

namespace App\Modelos;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class TokenUsuarioModelo
{
    public function crear(PDO $pdo, int $idUsuario, string $tipo, string $tokenHash, string $caducaEn): void
    {
        $consulta = $pdo->prepare(
            'INSERT INTO tokens_usuario (id_usuario, tipo, token_hash, caduca_en, usado_en)
             VALUES (:id_usuario, :tipo, :token_hash, :caduca_en, NULL)'
        );
        $consulta->execute([
            'id_usuario' => $idUsuario,
            'tipo' => $tipo,
            'token_hash' => $tokenHash,
            'caduca_en' => $caducaEn,
        ]);
    }

    public function buscarRecordarValido(PDO $pdo, string $tokenHash): ?array
    {
        $ahora = $this->ahora();
        $consulta = $pdo->prepare(
            "SELECT t.id_token, t.id_usuario, t.token_hash, t.caduca_en, u.email, u.nombre, u.activo
             FROM tokens_usuario t
             INNER JOIN usuarios u ON u.id_usuario = t.id_usuario
             WHERE t.token_hash = :token_hash
               AND t.tipo = 'recordar'
               AND t.usado_en IS NULL
               AND t.caduca_en > :ahora
             LIMIT 1"
        );
        $consulta->execute([
            'token_hash' => $tokenHash,
            'ahora' => $ahora,
        ]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function buscarPorHashValido(PDO $pdo, string $tokenHash, string $tipo): ?array
    {
        $ahora = $this->ahora();
        $consulta = $pdo->prepare(
            "SELECT t.id_token, t.id_usuario, t.tipo, t.token_hash, t.caduca_en, t.usado_en,
                    u.email, u.nombre, u.activo
             FROM tokens_usuario t
             INNER JOIN usuarios u ON u.id_usuario = t.id_usuario
             WHERE t.token_hash = :token_hash
               AND t.tipo = :tipo
               AND t.usado_en IS NULL
               AND t.caduca_en > :ahora
             LIMIT 1"
        );
        $consulta->execute([
            'token_hash' => $tokenHash,
            'tipo' => $tipo,
            'ahora' => $ahora,
        ]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function marcarUsado(PDO $pdo, int $idToken): void
    {
        $ahora = $this->ahora();
        $consulta = $pdo->prepare(
            'UPDATE tokens_usuario
             SET usado_en = :ahora
             WHERE id_token = :id_token
               AND usado_en IS NULL'
        );
        $consulta->execute([
            'ahora' => $ahora,
            'id_token' => $idToken,
        ]);
    }

    public function anularRecordarPorUsuario(PDO $pdo, int $idUsuario): void
    {
        $ahora = $this->ahora();
        $consulta = $pdo->prepare(
            "UPDATE tokens_usuario
             SET usado_en = :ahora
             WHERE id_usuario = :id_usuario
               AND tipo = 'recordar'
               AND usado_en IS NULL"
        );
        $consulta->execute([
            'ahora' => $ahora,
            'id_usuario' => $idUsuario,
        ]);
    }

    public function anularPorUsuarioYTipo(PDO $pdo, int $idUsuario, string $tipo): void
    {
        $ahora = $this->ahora();
        $consulta = $pdo->prepare(
            "UPDATE tokens_usuario
             SET usado_en = :ahora
             WHERE id_usuario = :id_usuario
               AND tipo = :tipo
               AND usado_en IS NULL"
        );
        $consulta->execute([
            'ahora' => $ahora,
            'id_usuario' => $idUsuario,
            'tipo' => $tipo,
        ]);
    }

    public function eliminarPorUsuario(PDO $pdo, int $idUsuario): void
    {
        $consulta = $pdo->prepare('DELETE FROM tokens_usuario WHERE id_usuario = :id_usuario');
        $consulta->execute(['id_usuario' => $idUsuario]);
    }

    public function ahora(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))->format('Y-m-d H:i:s');
    }

    public function caducidadMinutos(int $minutos): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))
            ->modify('+' . $minutos . ' minutes')
            ->format('Y-m-d H:i:s');
    }

    public function caducidadDias(int $dias): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))
            ->modify('+' . $dias . ' days')
            ->format('Y-m-d H:i:s');
    }
}
