<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Modelos\ServicioModelo;
use App\Servicios\AuthServicio;
use PDO;
use PDOException;

final class ServiciosControlador
{
    public function mostrar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $servicios = (new ServicioModelo())->listarTodos($pdo);

        $estado = $this->estadoVacio();
        $editarId = $this->enteroPositivo($_GET['editar'] ?? null);

        $servicioEditar = null;
        if ($editarId !== null) {
            $servicioEditar = $this->buscarEnLista($servicios, $editarId);
        }
        if ($servicioEditar === null && $servicios !== []) {
            $servicioEditar = $servicios[0];
        }

        $this->render($empresa, $usuario, $adminPath, $servicios, $servicioEditar, $estado);
    }

    public function crear(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new ServicioModelo();
        $servicios = $modelo->listarTodos($pdo);

        $nombre = $this->normalizarNombre((string) ($_POST['nombre'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $precioEntrada = trim((string) ($_POST['precio'] ?? ''));
        $duracionEntrada = trim((string) ($_POST['duracion_minutos'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;
        $csrf = (string) ($_POST['_csrf'] ?? '');

        $estado = $this->estadoVacio();
        $estado['popup_abierto'] = true;
        $estado['crear'] = [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => $precioEntrada,
            'duracion_minutos' => $duracionEntrada,
            'activo' => $activo,
        ];

        try {
            if (!csrf_valido($csrf)) {
                $estado['error_popup'] = 'El formulario ha caducado. Vuelve a intentarlo.';
                $this->render($empresa, $usuario, $adminPath, $servicios, $this->seleccionadoPorDefecto($servicios, null), $estado, 400);
                return;
            }

            $errores = $this->validar($pdo, $modelo, $nombre, $descripcion, $precioEntrada, $duracionEntrada, null);
            if ($errores !== []) {
                $estado['errores_popup'] = $errores;
                $estado['error_popup'] = 'Revisa los campos marcados.';
                $this->render($empresa, $usuario, $adminPath, $servicios, $this->seleccionadoPorDefecto($servicios, null), $estado, 422);
                return;
            }

            $precio = $this->normalizarPrecio($precioEntrada);
            $duracion = $this->normalizarDuracion($duracionEntrada);

            try {
                $nuevoId = $modelo->crear($pdo, [
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'precio' => $precio,
                    'duracion_minutos' => $duracion,
                    'activo' => $activo,
                    'orden' => $modelo->siguienteOrden($pdo),
                ]);
            } catch (PDOException $e) {
                if ($this->esNombreDuplicado($e)) {
                    $estado['errores_popup']['nombre'] = 'Ya existe un servicio con ese nombre.';
                    $estado['error_popup'] = 'Revisa los campos marcados.';
                    $this->render($empresa, $usuario, $adminPath, $servicios, $this->seleccionadoPorDefecto($servicios, null), $estado, 422);
                    return;
                }
                throw $e;
            }

            iniciar_sesion_segura();
            $_SESSION['flash_servicios_ok'] = 'Servicio creado correctamente.';
            header('Location: ' . $adminPath . '/servicios?editar=' . $nuevoId, true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error_popup'] = 'No se ha podido guardar el servicio. Inténtalo de nuevo.';
            $this->render($empresa, $usuario, $adminPath, $servicios, $this->seleccionadoPorDefecto($servicios, null), $estado, 500);
            return;
        }
    }

    public function actualizar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $modelo = new ServicioModelo();
        $servicios = $modelo->listarTodos($pdo);

        $idServicio = $this->enteroPositivo($_POST['id_servicio'] ?? null);
        $nombre = $this->normalizarNombre((string) ($_POST['nombre'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $precioEntrada = trim((string) ($_POST['precio'] ?? ''));
        $duracionEntrada = trim((string) ($_POST['duracion_minutos'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;
        $csrf = (string) ($_POST['_csrf'] ?? '');

        $estado = $this->estadoVacio();
        $servicioEditar = $idServicio !== null ? $this->buscarEnLista($servicios, $idServicio) : null;

        if ($idServicio === null || $servicioEditar === null) {
            $estado['error'] = 'El servicio seleccionado no existe.';
            $this->render($empresa, $usuario, $adminPath, $servicios, $this->seleccionadoPorDefecto($servicios, null), $estado, 404);
            return;
        }

        $servicioEditar['nombre'] = $nombre;
        $servicioEditar['descripcion'] = $descripcion;
        $servicioEditar['precio'] = $precioEntrada;
        $servicioEditar['duracion_minutos'] = $duracionEntrada;
        $servicioEditar['activo'] = $activo;

        try {
            if (!csrf_valido($csrf)) {
                $estado['error'] = 'El formulario ha caducado. Vuelve a intentarlo.';
                $this->render($empresa, $usuario, $adminPath, $servicios, $servicioEditar, $estado, 400);
                return;
            }

            $errores = $this->validar($pdo, $modelo, $nombre, $descripcion, $precioEntrada, $duracionEntrada, $idServicio);
            if ($errores !== []) {
                $estado['errores'] = $errores;
                $estado['error'] = 'Revisa los campos marcados.';
                $this->render($empresa, $usuario, $adminPath, $servicios, $servicioEditar, $estado, 422);
                return;
            }

            $precio = $this->normalizarPrecio($precioEntrada);
            $duracion = $this->normalizarDuracion($duracionEntrada);

            try {
                $modelo->actualizar($pdo, $idServicio, [
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'precio' => $precio,
                    'duracion_minutos' => $duracion,
                    'activo' => $activo,
                ]);
            } catch (PDOException $e) {
                if ($this->esNombreDuplicado($e)) {
                    $estado['errores']['nombre'] = 'Ya existe un servicio con ese nombre.';
                    $estado['error'] = 'Revisa los campos marcados.';
                    $this->render($empresa, $usuario, $adminPath, $servicios, $servicioEditar, $estado, 422);
                    return;
                }
                throw $e;
            }

            iniciar_sesion_segura();
            $_SESSION['flash_servicios_ok'] = 'Servicio guardado correctamente.';
            header('Location: ' . $adminPath . '/servicios?editar=' . $idServicio, true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error'] = 'No se ha podido guardar el servicio. Inténtalo de nuevo.';
            $this->render($empresa, $usuario, $adminPath, $servicios, $servicioEditar, $estado, 500);
            return;
        }
    }

    public function mover(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $modelo = new ServicioModelo();

        $idServicio = $this->enteroPositivo($_POST['id_servicio'] ?? null);
        $direccion = (string) ($_POST['direccion'] ?? '');
        $csrf = (string) ($_POST['_csrf'] ?? '');
        $redirect = $adminPath . '/servicios' . ($idServicio !== null ? '?editar=' . $idServicio : '');

        try {
            if (!csrf_valido($csrf)) {
                $this->flash('El formulario ha caducado. Vuelve a intentarlo.', 'error');
                header('Location: ' . $redirect, true, 302);
                exit;
            }

            if ($idServicio === null || !in_array($direccion, ['subir', 'bajar'], true)) {
                $this->flash('No se ha podido cambiar el orden.', 'error');
                header('Location: ' . $adminPath . '/servicios', true, 302);
                exit;
            }

            $movido = $modelo->mover($pdo, $idServicio, $direccion);
            if (!$movido) {
                $this->flash('No se ha podido cambiar el orden.', 'error');
            }
        } catch (Throwable $e) {
            $this->flash('No se ha podido cambiar el orden. Inténtalo de nuevo.', 'error');
        }

        header('Location: ' . $redirect, true, 302);
        exit;
    }

    private function validar(PDO $pdo, ServicioModelo $modelo, string $nombre, string $descripcion, string $precioEntrada, string $duracionEntrada, ?int $idServicio): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($nombre) > 80) {
            $errores['nombre'] = 'El nombre no puede tener más de 80 caracteres.';
        } elseif ($modelo->existeNombre($pdo, $nombre, $idServicio)) {
            $errores['nombre'] = 'Ya existe un servicio con ese nombre.';
        }

        if (mb_strlen($descripcion) > 300) {
            $errores['descripcion'] = 'La descripción no puede tener más de 300 caracteres.';
        }

        $precio = $this->normalizarPrecio($precioEntrada);
        if ($precio === null) {
            $errores['precio'] = 'Introduce un precio válido (0 o mayor).';
        }

        $duracion = $this->normalizarDuracion($duracionEntrada);
        if ($duracion === null) {
            $errores['duracion_minutos'] = 'La duración debe ser entre 15 y 240 minutos, en tramos de 15.';
        }

        return $errores;
    }

    private function normalizarNombre(string $nombre): string
    {
        $nombre = trim($nombre);
        $nombre = preg_replace('/\s+/u', ' ', $nombre);
        return is_string($nombre) ? $nombre : trim($nombre);
    }

    private function normalizarPrecio(string $precioEntrada): ?string
    {
        $precioEntrada = trim($precioEntrada);
        if ($precioEntrada === '') {
            return null;
        }

        $normalizado = str_replace([' ', '€'], '', $precioEntrada);
        $normalizado = str_replace(',', '.', $normalizado);

        if (!preg_match('/^\d+(\.\d{1,2})?$/', $normalizado)) {
            return null;
        }

        $valor = (float) $normalizado;
        if ($valor < 0) {
            return null;
        }

        return number_format($valor, 2, '.', '');
    }

    private function normalizarDuracion(string $duracionEntrada): ?int
    {
        $duracionEntrada = trim($duracionEntrada);
        if ($duracionEntrada === '' || !ctype_digit($duracionEntrada)) {
            return null;
        }

        $duracion = (int) $duracionEntrada;
        if ($duracion < 15 || $duracion > 240 || $duracion % 15 !== 0) {
            return null;
        }

        return $duracion;
    }

    private function esNombreDuplicado(PDOException $e): bool
    {
        $sqlState = (string) $e->getCode();
        $mensaje = $e->getMessage();
        return $sqlState === '23000' || str_contains($mensaje, 'Duplicate') || str_contains($mensaje, '1062');
    }

    private function estadoVacio(): array
    {
        iniciar_sesion_segura();
        $ok = (string) ($_SESSION['flash_servicios_ok'] ?? '');
        $error = (string) ($_SESSION['flash_servicios_error'] ?? '');
        unset($_SESSION['flash_servicios_ok'], $_SESSION['flash_servicios_error']);

        return [
            'mensaje' => $ok,
            'error' => $error,
            'errores' => [],
            'popup_abierto' => false,
            'error_popup' => '',
            'errores_popup' => [],
            'crear' => [
                'nombre' => '',
                'descripcion' => '',
                'precio' => '',
                'duracion_minutos' => '',
                'activo' => 1,
            ],
        ];
    }

    private function flash(string $mensaje, string $tipo): void
    {
        iniciar_sesion_segura();
        if ($tipo === 'error') {
            $_SESSION['flash_servicios_error'] = $mensaje;
        } else {
            $_SESSION['flash_servicios_ok'] = $mensaje;
        }
    }

    private function seleccionadoPorDefecto(array $servicios, ?int $idServicio): ?array
    {
        if ($idServicio !== null) {
            $encontrado = $this->buscarEnLista($servicios, $idServicio);
            if ($encontrado !== null) {
                return $encontrado;
            }
        }
        return $servicios[0] ?? null;
    }

    private function buscarEnLista(array $servicios, int $idServicio): ?array
    {
        foreach ($servicios as $servicio) {
            if ((int) ($servicio['id_servicio'] ?? 0) === $idServicio) {
                return $servicio;
            }
        }
        return null;
    }

    private function enteroPositivo(mixed $valor): ?int
    {
        if (!is_scalar($valor)) {
            return null;
        }
        $texto = trim((string) $valor);
        if ($texto === '' || !ctype_digit($texto)) {
            return null;
        }
        $numero = (int) $texto;
        return $numero > 0 ? $numero : null;
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        $modelo = new EmpresaModelo();
        return $modelo->obtener($pdo);
    }

    private function exigirSesion(PDO $pdo, string $adminPath): array
    {
        $auth = new AuthServicio();
        $usuario = $auth->usuarioActual($pdo);
        if (!is_array($usuario)) {
            header('Location: ' . $adminPath . '/', true, 302);
            exit;
        }

        return $usuario;
    }

    private function render(array $empresa, array $usuario, string $adminPath, array $servicios, ?array $servicioEditar, array $estado, int $status = 200): void
    {
        $mensaje = (string) ($estado['mensaje'] ?? '');
        $error = (string) ($estado['error'] ?? '');
        $errores = is_array($estado['errores'] ?? null) ? $estado['errores'] : [];
        $popupAbierto = (bool) ($estado['popup_abierto'] ?? false);
        $errorPopup = (string) ($estado['error_popup'] ?? '');
        $erroresPopup = is_array($estado['errores_popup'] ?? null) ? $estado['errores_popup'] : [];
        $crear = is_array($estado['crear'] ?? null) ? $estado['crear'] : ['nombre' => '', 'descripcion' => '', 'precio' => '', 'duracion_minutos' => '', 'activo' => 1];

        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'Servicios | MDR Nails';
        $seccionActiva = 'servicios';
        $rutaAdmin = $adminPath;

        require dirname(__DIR__) . '/Vistas/panel/servicios.php';
    }
}
