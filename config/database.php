<?php

declare(strict_types=1);

$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
$puerto = $_ENV['DB_PORT'] ?? '3306';
$nombre = $_ENV['DB_NAME'] ?? '';
$usuario = $_ENV['DB_USER'] ?? '';
$clave = $_ENV['DB_PASS'] ?? '';

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $puerto, $nombre);

$pdo = new PDO($dsn, $usuario, $clave, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$offset = (new DateTimeImmutable('now', new DateTimeZone('Europe/Madrid')))->format('P');
$consultaZona = $pdo->prepare('SET time_zone = :zona');
$consultaZona->execute(['zona' => $offset]);

return $pdo;