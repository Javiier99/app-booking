<?php

declare(strict_types=1);

namespace App\Servicios;

use RuntimeException;

final class FraseRecuperacionServicio
{
    private const NUM_PALABRAS = 25;
    private const NUM_CONFIRMACION = 3;

    public function normalizar(string $frase): string
    {
        $frase = mb_strtolower(trim($frase));
        $frase = preg_replace('/\s+/u', ' ', $frase);
        return is_string($frase) ? $frase : '';
    }

    public function hashFrase(string $frase): string
    {
        $normalizada = $this->normalizar($frase);
        $resumen = hash('sha256', $normalizada);
        return password_hash($resumen, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public function verificar(string $frase, string $hashGuardado): bool
    {
        if ($hashGuardado === '') {
            return false;
        }
        $normalizada = $this->normalizar($frase);
        $resumen = hash('sha256', $normalizada);
        return password_verify($resumen, $hashGuardado);
    }

    public function generarFrase(string $rutaLista): array
    {
        $palabras = $this->cargarLista($rutaLista);
        if (count($palabras) < 2048) {
            throw new RuntimeException('La lista de palabras no es válida.');
        }

        $seleccionadas = [];
        $total = count($palabras);
        for ($i = 0; $i < self::NUM_PALABRAS; $i++) {
            $indice = random_int(0, $total - 1);
            $seleccionadas[] = $palabras[$indice];
        }

        return $seleccionadas;
    }

    public function posicionesConfirmacion(): array
    {
        $posiciones = [];
        while (count($posiciones) < self::NUM_CONFIRMACION) {
            $pos = random_int(1, self::NUM_PALABRAS);
            if (!in_array($pos, $posiciones, true)) {
                $posiciones[] = $pos;
            }
        }
        sort($posiciones);
        return $posiciones;
    }

    public function comprobarConfirmacion(array $palabrasFrase, array $posiciones, array $respuestas): bool
    {
        if (count($palabrasFrase) !== self::NUM_PALABRAS) {
            return false;
        }

        foreach ($posiciones as $pos) {
            $esperada = $this->normalizar((string) ($palabrasFrase[$pos - 1] ?? ''));
            $respondida = $this->normalizar((string) ($respuestas[(string) $pos] ?? $respuestas[$pos] ?? ''));
            if ($esperada === '' || $respondida === '' || $respondida !== $esperada) {
                return false;
            }
        }

        return true;
    }

    public function cargarLista(string $rutaLista): array
    {
        if (!is_file($rutaLista)) {
            throw new RuntimeException('No se encontró la lista de palabras.');
        }

        $contenido = file_get_contents($rutaLista);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer la lista de palabras.');
        }

        $lineas = preg_split('/\R/', $contenido) ?: [];
        $palabras = [];
        foreach ($lineas as $linea) {
            $palabra = trim($linea);
            if ($palabra === '' || str_starts_with($palabra, '#')) {
                continue;
            }
            $palabras[] = $palabra;
        }

        return array_values(array_unique($palabras));
    }
}
