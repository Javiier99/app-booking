<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use PDO;
use Throwable;

final class LegalControlador
{
    public function privacidad(array $config, PDO $pdo): void
    {
        $this->render('privacidad', 'Política de privacidad', $pdo);
    }

    public function cookies(array $config, PDO $pdo): void
    {
        $this->render('cookies', 'Política de cookies', $pdo);
    }

    public function avisoLegal(array $config, PDO $pdo): void
    {
        $this->render('aviso_legal', 'Aviso legal', $pdo);
    }

    private function render(string $vista, string $tituloLegal, PDO $pdo): void
    {
        $empresa = $this->cargarEmpresa($pdo);
        $nombreEmpresa = trim((string) ($empresa['nombre'] ?? 'MDR Nails'));
        if ($nombreEmpresa === '') {
            $nombreEmpresa = 'MDR Nails';
        }

        $tituloPagina = $tituloLegal . ' | ' . $nombreEmpresa;
        $etiquetaDecorativa = '';
        $tituloPrincipal = '';
        $claseContenedor = 'contenedor-pagina--legal';
        $tituloLegalPagina = $tituloLegal;

        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');

        require dirname(__DIR__) . '/Vistas/publico/' . $vista . '.php';
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        try {
            $modelo = new EmpresaModelo();
            return $modelo->obtener($pdo);
        } catch (Throwable $e) {
            return [
                'nombre' => 'MDR Nails',
                'nif' => '',
                'email' => '',
                'telefono' => '',
                'whatsapp' => '',
                'direccion' => '',
                'logo' => 'logo.png',
            ];
        }
    }
}
