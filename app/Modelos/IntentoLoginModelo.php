<?php

declare(strict_types=1);

namespace App\Modelos;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class IntentoLoginModelo
{
    public function registrar(PDO $pdo, string $email, string $ip, bool $exito): void
    {
        $ahora = (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))->format('Y-m-d H:i:s');

        $consulta = $pdo->prepare(
            'INSERT INTO intentos_login (email, ip, exito, creado_en)
             VALUES (:email, :ip, :exito, :creado_en)'
        );
        $consulta->execute([
            'email' => $email,
            'ip' => $ip,
            'exito' => $exito ? 1 : 0,
            'creado_en' => $ahora,
        ]);
    }

    public function contarFallosRecientes(PDO $pdo, string $email, int $minutos): int
    {
        $desde = (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))
            ->modify('-' . $minutos . ' minutes')
            ->format('Y-m-d H:i:s');

        $consulta = $pdo->prepare(
            'SELECT COUNT(*)
             FROM intentos_login
             WHERE email = :email
               AND exito = 0
               AND creado_en >= :desde'
        );
        $consulta->execute([
            'email' => $email,
            'desde' => $desde,
        ]);

        return (int) $consulta->fetchColumn();
    }
}
