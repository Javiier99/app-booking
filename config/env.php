<?php

declare(strict_types=1);

use Dotenv\Dotenv;

$rutaProyecto = dirname(__DIR__);
$rutaEnv = $rutaProyecto . '/.env';

if (is_file($rutaEnv)) {
    $dotenv = Dotenv::createImmutable($rutaProyecto);
    $dotenv->safeLoad();
}