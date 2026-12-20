<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use PDO;
use Throwable;

final class PaginasControlador
{
    public function inicio(array $config, PDO $pdo): void
    {
        $empresa = $this->cargarEmpresa($pdo);

        http_response_code(200);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'MDR Nails | Reserva tu cita';
        $etiquetaDecorativa = '';
        $tituloPrincipal = '';
        $claseContenedor = '';

        require dirname(__DIR__) . '/Vistas/plantillas/cabecera_publica.php';
        echo '<main class="contenido-principal"><section class="error-pagina" aria-labelledby="inicio-titulo">';
        echo '<div class="error-pagina__bloque">';
        echo '<h1 id="inicio-titulo" class="error-pagina__titulo">Reserva tu cita</h1>';
        echo '<p class="error-pagina__texto">La página de reserva se construirá en la siguiente fase.</p>';
        echo '</div>';
        echo '</section></main>';
        require dirname(__DIR__) . '/Vistas/plantillas/pie_publico.php';
    }

    public function noEncontrada(array $config, PDO $pdo): void
    {
        $empresa = $this->cargarEmpresa($pdo);

        http_response_code(404);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'Página no encontrada | MDR Nails';
        $tituloError = 'Página no encontrada';
        $mensajeError = 'La página que buscas no existe.';
        $textoBoton = 'Volver a la reserva';
        $enlaceBoton = '/';

        require dirname(__DIR__) . '/Vistas/publico/error.php';
    }

    public function errorGenerico(array $config, ?PDO $pdo = null): void
    {
        $empresa = $this->empresaPorDefecto();
        if ($pdo instanceof PDO) {
            $empresa = $this->cargarEmpresa($pdo);
        }

        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'Error | MDR Nails';
        $tituloError = 'Ha ocurrido un error';
        $mensajeError = 'No hemos podido cargar la página en este momento. Inténtalo de nuevo más tarde.';
        $textoBoton = 'Volver a la reserva';
        $enlaceBoton = '/';

        require dirname(__DIR__) . '/Vistas/publico/error.php';
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        try {
            $modelo = new EmpresaModelo();
            return $modelo->obtener($pdo);
        } catch (Throwable $e) {
            return $this->empresaPorDefecto();
        }
    }

    private function empresaPorDefecto(): array
    {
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
