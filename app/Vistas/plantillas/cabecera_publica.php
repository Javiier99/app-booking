<?php
/** @var array $empresa */
/** @var string $tituloPagina */
/** @var string $etiquetaDecorativa */
/** @var string $tituloPrincipal */
/** @var string $claseContenedor */

$claseContenedor = $claseContenedor ?? '';
$etiquetaDecorativa = $etiquetaDecorativa ?? '';
$tituloPrincipal = $tituloPrincipal ?? '';
$nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
$logo = (string) ($empresa['logo'] ?? 'logo.png');
$rutaLogo = '/img/' . ltrim($logo, '/');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tituloPagina) ?></title>
  <link rel="stylesheet" href="/css/app.css">
</head>
<body>
  <div class="contenedor-pagina<?= $claseContenedor !== '' ? ' ' . e($claseContenedor) : '' ?>">
    <header class="cabecera-publica">
      <a href="/" aria-label="Ir a la página de reserva">
        <img src="<?= e($rutaLogo) ?>" alt="<?= e($nombreEmpresa) ?>" class="cabecera-publica__logo">
      </a>
      <?php if ($etiquetaDecorativa !== '' || $tituloPrincipal !== ''): ?>
        <div class="cabecera-publica__texto">
          <?php if ($etiquetaDecorativa !== ''): ?>
            <p class="cabecera-publica__detalle"><?= e($etiquetaDecorativa) ?></p>
          <?php endif; ?>
          <?php if ($tituloPrincipal !== ''): ?>
            <h1 class="cabecera-publica__titulo"><?= e($tituloPrincipal) ?></h1>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </header>
