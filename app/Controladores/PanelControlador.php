<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Servicios\AuthServicio;
use PDO;

final class PanelControlador
{
    public function inicio(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);

        $tituloPagina = 'Inicio | Panel MDR Nails';
        $seccionActiva = 'inicio';
        $rutaAdmin = $adminPath;

        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/Vistas/panel/inicio.php';
    }

    private function exigirSesion(PDO $pdo, string $adminPath): array
    {
        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);
        if (!is_array($usuario)) {
            header('Location: ' . $adminPath);
            exit;
        }

        return $usuario;
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        try {
            $modelo = new EmpresaModelo();
            return $modelo->obtener($pdo);
        } catch (\Throwable $e) {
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
