<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Modelos\EmpresaModelo;
use App\Servicios\AuthServicio;
use PDO;

final class EmpresaControlador
{
    public function mostrar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);
        $this->render($empresa, $usuario, $adminPath, $this->estadoVacio());
    }

    public function guardar(array $config, PDO $pdo, string $adminPath): void
    {
        $usuario = $this->exigirSesion($pdo, $adminPath);
        $empresa = $this->cargarEmpresa($pdo);

        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $nif = trim((string) ($_POST['nif'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $telefono = trim((string) ($_POST['telefono'] ?? ''));
        $whatsapp = trim((string) ($_POST['whatsapp'] ?? ''));
        $direccion = trim((string) ($_POST['direccion'] ?? ''));
        $csrf = (string) ($_POST['_csrf'] ?? '');

        $estado = $this->estadoVacio();
        $estado['valores'] = [
            'nombre' => $nombre,
            'nif' => $nif,
            'email' => $email,
            'telefono' => $telefono,
            'whatsapp' => $whatsapp,
            'direccion' => $direccion,
        ];

        if (!csrf_valido($csrf)) {
            $estado['error'] = 'El formulario ha caducado. Vuelve a intentarlo.';
            $this->render($empresa, $usuario, $adminPath, $estado, 400);
            return;
        }

        $errores = $this->validar($nombre, $nif, $email, $telefono, $whatsapp);
        if ($errores !== []) {
            $estado['errores'] = $errores;
            $estado['error'] = 'Revisa los campos marcados.';
            $this->render($empresa, $usuario, $adminPath, $estado, 422);
            return;
        }

        $nombreLogoActual = basename(trim((string) ($empresa['logo'] ?? 'logo.png')));
        $nombreLogoNuevo = $nombreLogoActual;
        $avisoLogo = '';

        $archivoLogo = $_FILES['logo'] ?? null;
        if (is_array($archivoLogo) && (int) ($archivoLogo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$nombreLogoNuevo, $errorLogo, $avisoLogo] = $this->procesarLogo($archivoLogo, $nombreLogoActual);
            if ($errorLogo !== '') {
                $estado['errores']['logo'] = $errorLogo;
                $estado['error'] = 'Revisa los campos marcados.';
                $this->render($empresa, $usuario, $adminPath, $estado, 422);
                return;
            }
        }

        $modelo = new EmpresaModelo();
        $idEmpresa = (int) ($empresa['id_empresa'] ?? 0);
        if ($idEmpresa <= 0) {
            $estado['error'] = 'No se ha podido guardar la empresa.';
            $this->render($empresa, $usuario, $adminPath, $estado, 500);
            return;
        }

        try {
            $modelo->actualizar($pdo, $idEmpresa, [
                'nombre' => $nombre,
                'nif' => $nif,
                'email' => $email,
                'telefono' => $telefono,
                'whatsapp' => $whatsapp,
                'direccion' => $direccion,
                'logo' => $nombreLogoNuevo,
            ]);

            if ($nombreLogoNuevo !== $nombreLogoActual && $nombreLogoActual !== '' && $nombreLogoActual !== 'logo.png') {
                $this->eliminarArchivoSubido($nombreLogoActual);
                $reducidaAnterior = logo_correo_nombre_derivado($nombreLogoActual);
                $reducidaNueva = logo_correo_nombre_derivado($nombreLogoNuevo);
                if ($reducidaAnterior !== '' && $reducidaAnterior !== $reducidaNueva) {
                    $rutaReducidaNueva = dirname(__DIR__, 2) . '/public/uploads/' . $reducidaNueva;
                    if (is_file($rutaReducidaNueva)) {
                        $this->eliminarArchivoSubido($reducidaAnterior);
                    }
                }
            }

            iniciar_sesion_segura();
            $_SESSION['flash_empresa_ok'] = 'Datos de la empresa guardados correctamente.';
            $_SESSION['flash_empresa_aviso'] = $avisoLogo;
            header('Location: ' . $adminPath . '/empresa', true, 302);
            exit;
        } catch (Throwable $e) {
            $estado['error'] = 'No se ha podido guardar la empresa. Inténtalo de nuevo.';
            $this->render($empresa, $usuario, $adminPath, $estado, 500);
            return;
        }
    }

    private function validar(string $nombre, string $nif, string $email, string $telefono, string $whatsapp): array
    {
        $errores = [];

        if ($nombre === '') {
            $errores['nombre'] = 'El nombre es obligatorio.';
        }

        if ($email !== '' && !$this->emailValido($email)) {
            $errores['email'] = 'Introduce un email válido (debe tener @ y un punto después de la @).';
        }

        if ($telefono !== '' && !$this->telefonoEsValido($telefono)) {
            $errores['telefono'] = 'Introduce un teléfono español válido de 9 dígitos (+34 opcional).';
        }

        if ($whatsapp !== '' && !$this->telefonoEsValido($whatsapp)) {
            $errores['whatsapp'] = 'Introduce un WhatsApp español válido de 9 dígitos (+34 opcional).';
        }

        if ($nif !== '' && !$this->nifValido($nif)) {
            $errores['nif'] = 'Introduce un NIF / DNI válido (DNI, NIE o CIF con letra o dígito de control correcto).';
        }

        return $errores;
    }

    private function emailValido(string $email): bool
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $posArroba = strpos($email, '@');
        if ($posArroba === false) {
            return false;
        }
        $dominio = substr($email, $posArroba + 1);
        return strpos($dominio, '.') !== false;
    }

    private function telefonoEsValido(string $telefono): bool
    {
        $normalizado = strtoupper(str_replace([' ', '-', '.', '(', ')'], '', trim($telefono)));
        if (str_starts_with($normalizado, '+34')) {
            $normalizado = substr($normalizado, 3);
        } elseif (str_starts_with($normalizado, '0034')) {
            $normalizado = substr($normalizado, 4);
        }

        return (bool) preg_match('/^[6789]\d{8}$/', $normalizado);
    }

    private function nifValido(string $nif): bool
    {
        $nif = strtoupper(trim($nif));
        if (!preg_match('/^[A-Z0-9]\d{7}[A-Z0-9]$/', $nif)) {
            return false;
        }

        if (preg_match('/^\d{8}[A-Z]$/', $nif)) {
            return $this->dniValido($nif);
        }

        if (preg_match('/^[XYZ]\d{7}[A-Z]$/', $nif)) {
            return $this->nieValido($nif);
        }

        if (preg_match('/^[ABCDEFGHJKLMNPQRSUVW]\d{7}[A-J0-9]$/', $nif)) {
            return $this->cifValido($nif);
        }

        return false;
    }

    private function dniValido(string $dni): bool
    {
        $letras = 'TRWAGMYFPDXBNJZSQVHLCKE';
        $numero = (int) substr($dni, 0, 8);
        $letra = substr($dni, -1);
        return $letras[$numero % 23] === $letra;
    }

    private function nieValido(string $nie): bool
    {
        $prefijo = ['X' => '0', 'Y' => '1', 'Z' => '2'][substr($nie, 0, 1)] ?? null;
        if ($prefijo === null) {
            return false;
        }
        $dni = $prefijo . substr($nie, 1);
        return $this->dniValido($dni);
    }

    private function cifValido(string $cif): bool
    {
        $letrasControl = 'JABCDEFGHI';
        $digitos = substr($cif, 1, 7);
        $control = substr($cif, -1);

        $sumaPar = 0;
        for ($i = 1; $i <= 5; $i += 2) {
            $sumaPar += (int) $digitos[$i];
        }

        $sumaImpar = 0;
        for ($i = 0; $i <= 6; $i += 2) {
            $doble = ((int) $digitos[$i]) * 2;
            $sumaImpar += intdiv($doble, 10) + ($doble % 10);
        }

        $total = $sumaPar + $sumaImpar;
        $numeroControl = (10 - ($total % 10)) % 10;
        $letraControl = $letrasControl[$numeroControl];

        return $control === (string) $numeroControl || $control === $letraControl;
    }

    /**
     * @return array{0:string,1:string,2:string} [nombreNuevo, error, aviso]
     */
    private function procesarLogo(array $archivo, string $logoActual): array
    {
        $errorSubida = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorSubida !== UPLOAD_ERR_OK) {
            if ($errorSubida === UPLOAD_ERR_INI_SIZE || $errorSubida === UPLOAD_ERR_FORM_SIZE) {
                return [$logoActual, 'El logo debe ser PNG, JPG o WebP y pesar como máximo 2 MB.', ''];
            }
            return [$logoActual, 'No se ha podido subir el logo. Inténtalo de nuevo.', ''];
        }

        $tamano = (int) ($archivo['size'] ?? 0);
        if ($tamano <= 0 || $tamano > 2 * 1024 * 1024) {
            return [$logoActual, 'El logo debe ser PNG, JPG o WebP y pesar como máximo 2 MB.', ''];
        }

        $tmp = (string) ($archivo['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return [$logoActual, 'No se ha podido subir el logo. Inténtalo de nuevo.', ''];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmp) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        $extensiones = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];

        if (!is_string($mime) || !isset($extensiones[$mime])) {
            return [$logoActual, 'El logo debe ser una imagen PNG, JPG o WebP válida.', ''];
        }

        $extension = $extensiones[$mime];
        $nombreBase = bin2hex(random_bytes(16));
        $nombreNuevo = $nombreBase . '.' . $extension;

        $dirUploads = dirname(__DIR__, 2) . '/public/uploads';
        if (!is_dir($dirUploads) && !mkdir($dirUploads, 0755, true) && !is_dir($dirUploads)) {
            return [$logoActual, 'No se ha podido guardar el logo.', ''];
        }

        $destino = $dirUploads . '/' . $nombreNuevo;
        if (!move_uploaded_file($tmp, $destino)) {
            return [$logoActual, 'No se ha podido guardar el logo.', ''];
        }

        @chmod($destino, 0644);

        $info = @getimagesize($destino);
        if (!is_array($info) || (int) ($info[0] ?? 0) <= 0 || (int) ($info[1] ?? 0) <= 0) {
            @unlink($destino);
            return [$logoActual, 'El logo debe ser una imagen PNG, JPG o WebP válida.', ''];
        }

        $aviso = '';
        $rutaReducidaNueva = $dirUploads . '/' . logo_correo_nombre_derivado($nombreNuevo);
        $reducidaOk = $this->generarLogoCorreo($destino, $mime, $rutaReducidaNueva);

        if (!$reducidaOk) {
            $aviso = 'El logo se ha guardado, pero no se ha podido crear la copia reducida para los correos. Se usará la copia anterior si existe o la imagen por defecto.';
            $this->conservarCopiaReducidaAnterior($logoActual, $rutaReducidaNueva);
        }

        return [$nombreNuevo, '', $aviso];
    }

    private function conservarCopiaReducidaAnterior(string $logoActual, string $rutaReducidaNueva): void
    {
        $anterior = basename(trim($logoActual));
        if ($anterior === '' || $anterior === 'logo.png') {
            return;
        }
        $nombreReducidaAnterior = logo_correo_nombre_derivado($anterior);
        if ($nombreReducidaAnterior === '') {
            return;
        }
        $rutaAnterior = dirname(__DIR__, 2) . '/public/uploads/' . $nombreReducidaAnterior;
        if (!is_file($rutaAnterior)) {
            return;
        }
        if (is_file($rutaReducidaNueva)) {
            return;
        }
        @copy($rutaAnterior, $rutaReducidaNueva);
        @chmod($rutaReducidaNueva, 0644);
    }

    private function generarLogoCorreo(string $origen, string $mime, string $destino): bool
    {
        if (!extension_loaded('gd')) {
            return false;
        }

        $info = @getimagesize($origen);
        if (!is_array($info) || ($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0) {
            return false;
        }

        $anchoOrigen = (int) $info[0];
        $altoOrigen = (int) $info[1];
        $anchoDestino = min(280, $anchoOrigen);
        $altoDestino = (int) max(1, round($altoOrigen * ($anchoDestino / $anchoOrigen)));

        $imagen = $this->crearImagenDesdeArchivo($origen, $mime);
        if ($imagen === null) {
            return false;
        }

        $lienzo = imagecreatetruecolor($anchoDestino, $altoDestino);
        if ($lienzo === false) {
            imagedestroy($imagen);
            return false;
        }

        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        $transparente = imagecolorallocatealpha($lienzo, 0, 0, 0, 127);
        imagefilledrectangle($lienzo, 0, 0, $anchoDestino, $altoDestino, $transparente);
        imagealphablending($lienzo, true);

        $resample = imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $anchoDestino, $altoDestino, $anchoOrigen, $altoOrigen);
        if (!$resample) {
            imagedestroy($imagen);
            imagedestroy($lienzo);
            return false;
        }

        $ok = $this->guardarImagen($lienzo, $mime, $destino);
        imagedestroy($imagen);
        imagedestroy($lienzo);

        if ($ok) {
            @chmod($destino, 0644);
        }

        return $ok;
    }

    private function crearImagenDesdeArchivo(string $ruta, string $mime)
    {
        return match ($mime) {
            'image/png' => @imagecreatefrompng($ruta),
            'image/jpeg' => @imagecreatefromjpeg($ruta),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($ruta) : null,
            default => null,
        };
    }

    private function guardarImagen($imagen, string $mime, string $destino): bool
    {
        return match ($mime) {
            'image/png' => @imagepng($imagen, $destino),
            'image/jpeg' => @imagejpeg($imagen, $destino, 90),
            'image/webp' => function_exists('imagewebp') ? @imagewebp($imagen, $destino, 85) : false,
            default => false,
        };
    }

    private function eliminarArchivoSubido(string $nombre): void
    {
        $base = basename(trim($nombre));
        if ($base === '' || $base === 'logo.png') {
            return;
        }
        $ruta = dirname(__DIR__, 2) . '/public/uploads/' . $base;
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }

    private function cargarEmpresa(PDO $pdo): array
    {
        $modelo = new EmpresaModelo();
        return $modelo->obtener($pdo);
    }

    private function estadoVacio(): array
    {
        iniciar_sesion_segura();
        $mensaje = (string) ($_SESSION['flash_empresa_ok'] ?? '');
        $aviso = (string) ($_SESSION['flash_empresa_aviso'] ?? '');
        unset($_SESSION['flash_empresa_ok'], $_SESSION['flash_empresa_aviso']);

        return [
            'mensaje' => $mensaje,
            'aviso' => $aviso,
            'error' => '',
            'errores' => [],
            'valores' => null,
        ];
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

    private function render(array $empresa, array $usuario, string $adminPath, array $estado, int $status = 200): void
    {
        $mensaje = (string) ($estado['mensaje'] ?? '');
        $aviso = (string) ($estado['aviso'] ?? '');
        $error = (string) ($estado['error'] ?? '');
        $errores = is_array($estado['errores'] ?? null) ? $estado['errores'] : [];
        $valores = is_array($estado['valores'] ?? null) ? $estado['valores'] : $empresa;

        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');

        $tituloPagina = 'Empresa | MDR Nails';
        $seccionActiva = 'empresa';
        $rutaAdmin = $adminPath;

        require dirname(__DIR__) . '/Vistas/panel/empresa.php';
    }
}
