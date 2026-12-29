<?php

declare(strict_types=1);

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function logo_publico_url(array $empresa): string
{
    $nombre = basename(trim((string) ($empresa['logo'] ?? '')));
    if ($nombre !== '' && $nombre !== 'logo.png') {
        $archivo = dirname(__DIR__, 2) . '/public/uploads/' . $nombre;
        if (is_file($archivo)) {
            return '/uploads/' . rawurlencode($nombre);
        }
    }

    return '/img/logo.png';
}

function logo_correo_nombre_derivado(string $nombreLogo): string
{
    $base = basename(trim($nombreLogo));
    if ($base === '' || $base === 'logo.png') {
        return '';
    }

    $punto = strrpos($base, '.');
    if ($punto === false || $punto === 0) {
        return $base . '-correo';
    }

    return substr($base, 0, $punto) . '-correo' . substr($base, $punto);
}

function logo_correo_archivo(array $empresa): string
{
    $raizPublic = dirname(__DIR__, 2) . '/public';
    $nombre = basename(trim((string) ($empresa['logo'] ?? '')));

    if ($nombre !== '' && $nombre !== 'logo.png') {
        $reducida = logo_correo_nombre_derivado($nombre);
        if ($reducida !== '') {
            $rutaReducida = $raizPublic . '/uploads/' . $reducida;
            if (is_file($rutaReducida)) {
                return $rutaReducida;
            }
        }
    }

    $porDefecto = $raizPublic . '/img/logo-correo.png';
    if (is_file($porDefecto)) {
        return $porDefecto;
    }

    $logo = $raizPublic . '/img/logo.png';
    return is_file($logo) ? $logo : $porDefecto;
}