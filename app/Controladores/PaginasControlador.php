<?php

declare(strict_types=1);

namespace App\Controladores;

final class PaginasControlador
{
    public function inicio(array $config): void
    {
        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');

        echo '<!doctype html>';
        echo '<html lang="es">';
        echo '<head>';
        echo '<meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>MDR Nails</title>';
        echo '</head>';
        echo '<body>';
        echo '<p>Aplicación iniciada.</p>';
        echo '</body>';
        echo '</html>';
    }
}