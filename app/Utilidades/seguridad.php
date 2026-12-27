<?php

declare(strict_types=1);

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_ENV['APP_ENV'] ?? 'local') === 'production');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    session_start();
}

function csrf_token(): string
{
    iniciar_sesion_segura();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(?string $token): bool
{
    iniciar_sesion_segura();
    $esperado = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($esperado) && $esperado !== '' && hash_equals($esperado, $token);
}

function password_valida(string $password): bool
{
    if (mb_strlen($password) < 25) {
        return false;
    }

    // Al menos un caracter especial: no letra ni numero; el espacio no cuenta.
    return (bool) preg_match('/[^\p{L}\p{N}\s]/u', $password);
}

function hash_token(string $token): string
{
    return hash('sha256', $token);
}

function flash_guardar(string $clave, mixed $valor): void
{
    iniciar_sesion_segura();
    $_SESSION['_flash'][$clave] = $valor;
}

/**
 * @return mixed
 */
function flash_leer(string $clave, mixed $porDefecto = null)
{
    iniciar_sesion_segura();
    $valor = $_SESSION['_flash'][$clave] ?? $porDefecto;
    unset($_SESSION['_flash'][$clave]);
    return $valor;
}
