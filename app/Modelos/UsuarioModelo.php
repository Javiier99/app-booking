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

    public function listar(PDO $pdo): array
    {
        $consulta = $pdo->prepare(
            'SELECT id_usuario, nombre, email, activo, frase_creada_en, creado_en
             FROM usuarios
             ORDER BY id_usuario ASC'
        );
        $consulta->execute();
        return $consulta->fetchAll();
    }

    public function buscarPorEmail(PDO $pdo, string $email): ?array
    {
        $consulta = $pdo->prepare(
            'SELECT id_usuario, nombre, email, password_hash, frase_hash, frase_creada_en, frase_fallos, frase_bloqueo_hasta, activo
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
            'SELECT id_usuario, nombre, email, password_hash, frase_hash, frase_creada_en, frase_fallos, frase_bloqueo_hasta, activo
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
            'INSERT INTO usuarios (nombre, email, password_hash, frase_hash, frase_creada_en, frase_fallos, frase_bloqueo_hasta, activo, creado_en, actualizado_en)
             VALUES (:nombre, :email, :password_hash, \'\', NULL, 0, NULL, 1, NOW(), NOW())'
        );
        $consulta->execute([
            'nombre' => $nombre,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function crearInvitado(PDO $pdo, string $nombre, string $email, string $passwordHash): int
    {
        $consulta = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, frase_hash, frase_creada_en, frase_fallos, frase_bloqueo_hasta, activo, creado_en, actualizado_en)
             VALUES (:nombre, :email, :password_hash, \'\', NULL, 0, NULL, 0, NOW(), NOW())'
        );
        $consulta->execute([
            'nombre' => $nombre,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function activar(PDO $pdo, int $idUsuario): void
    {
        $consulta = $pdo->prepare('UPDATE usuarios SET activo = 1, actualizado_en = NOW() WHERE id_usuario = :id');
        $consulta->execute(['id' => $idUsuario]);
    }

    public function actualizarNombre(PDO $pdo, int $idUsuario, string $nombre): void
    {
        $consulta = $pdo->prepare('UPDATE usuarios SET nombre = :nombre, actualizado_en = NOW() WHERE id_usuario = :id');
        $consulta->execute([
            'nombre' => $nombre,
            'id' => $idUsuario,
        ]);
    }

    public function actualizarPassword(PDO $pdo, int $idUsuario, string $passwordHash): void
    {
        $consulta = $pdo->prepare(
            'UPDATE usuarios SET password_hash = :password_hash, actualizado_en = NOW() WHERE id_usuario = :id'
        );
        $consulta->execute([
            'password_hash' => $passwordHash,
            'id' => $idUsuario,
        ]);
    }

    public function guardarFrase(PDO $pdo, int $idUsuario, string $fraseHash, string $creadaEn): void
    {
        $consulta = $pdo->prepare(
            'UPDATE usuarios
             SET frase_hash = :frase_hash,
                 frase_creada_en = :frase_creada_en,
                 frase_fallos = 0,
                 frase_bloqueo_hasta = NULL,
                 actualizado_en = NOW()
             WHERE id_usuario = :id'
        );
        $consulta->execute([
            'frase_hash' => $fraseHash,
            'frase_creada_en' => $creadaEn,
            'id' => $idUsuario,
        ]);
    }

    public function limpiarFrase(PDO $pdo, int $idUsuario): void
    {
        $consulta = $pdo->prepare(
            "UPDATE usuarios
             SET frase_hash = '',
                 frase_creada_en = NULL,
                 frase_fallos = 0,
                 frase_bloqueo_hasta = NULL,
                 actualizado_en = NOW()
             WHERE id_usuario = :id"
        );
        $consulta->execute(['id' => $idUsuario]);
    }

    public function registrarFalloFrase(PDO $pdo, int $idUsuario, int $fallos, ?string $bloqueoHasta): void
    {
        $consulta = $pdo->prepare(
            'UPDATE usuarios
             SET frase_fallos = :fallos,
                 frase_bloqueo_hasta = :bloqueo_hasta,
                 actualizado_en = NOW()
             WHERE id_usuario = :id'
        );
        $consulta->execute([
            'fallos' => $fallos,
            'bloqueo_hasta' => $bloqueoHasta,
            'id' => $idUsuario,
        ]);
    }

    public function limpiarFallosFrase(PDO $pdo, int $idUsuario): void
    {
        $consulta = $pdo->prepare(
            'UPDATE usuarios
             SET frase_fallos = 0,
                 frase_bloqueo_hasta = NULL,
                 actualizado_en = NOW()
             WHERE id_usuario = :id'
        );
        $consulta->execute(['id' => $idUsuario]);
    }

    public function eliminar(PDO $pdo, int $idUsuario): void
    {
        $consulta = $pdo->prepare('DELETE FROM usuarios WHERE id_usuario = :id');
        $consulta->execute(['id' => $idUsuario]);
    }
}
