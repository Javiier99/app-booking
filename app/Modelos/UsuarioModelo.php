<?php

declare(strict_types=1);

namespace App\Modelos;

use PDO;

final class UsuarioModelo
{
    public function contarTodos(PDO $pdo): int
    {
        $consulta = $pdo->prepare('SELECT COUNT(*) FROM usuarios');
        $consulta->execute();
        return (int) $consulta->fetchColumn();
    }

    public function buscarPorEmail(PDO $pdo, string $email): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_usuario, nombre, email, password_hash, activo
             FROM usuarios
             WHERE email = :email
             LIMIT 1'
        );
        $consulta->execute(['email' => $email]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function buscarPorId(PDO $pdo, int $idUsuario): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_usuario, nombre, email, password_hash, activo
             FROM usuarios
             WHERE id_usuario = :id
             LIMIT 1'
        );
        $consulta->execute(['id' => $idUsuario]);
        $fila = $consulta->fetch();
        return is_array($fila) ? $fila : null;
    }

    public function crear(PDO $pdo, string $nombre, string $email, string $passwordHash): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, activo, creado_en, actualizado_en)
             VALUES (:nombre, :email, :password_hash, 1, NOW(), NOW())'
        );
        $consulta->execute([
            'nombre' => $nombre,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
