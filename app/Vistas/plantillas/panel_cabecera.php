<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */

$nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
$logo = (string) ($empresa['logo'] ?? 'logo.png');
$rutaLogo = '/img/' . ltrim($logo, '/');
$seccionActiva = $seccionActiva ?? '';

$itemsMenu = [
    ['id' => 'inicio', 'etiqueta' => 'Dashboard', 'href' => $rutaAdmin . '/inicio', 'icono' => 'dashboard'],
    ['id' => 'citas', 'etiqueta' => 'Citas', 'href' => $rutaAdmin . '/citas', 'icono' => 'citas'],
    ['id' => 'clientes', 'etiqueta' => 'Clientes', 'href' => $rutaAdmin . '/clientes', 'icono' => 'clientes'],
    ['id' => 'mejores-clientes', 'etiqueta' => 'Mejores clientes', 'href' => $rutaAdmin . '/mejores-clientes', 'icono' => 'mejores'],
    ['id' => 'gastos', 'etiqueta' => 'Gastos', 'href' => $rutaAdmin . '/gastos', 'icono' => 'gastos'],
    ['id' => 'servicios', 'etiqueta' => 'Servicios', 'href' => $rutaAdmin . '/servicios', 'icono' => 'servicios'],
    ['id' => 'horario', 'etiqueta' => 'Horario', 'href' => $rutaAdmin . '/horario', 'icono' => 'horario'],
    ['id' => 'dias-no-disponibles', 'etiqueta' => 'Días no disponibles', 'href' => $rutaAdmin . '/dias-no-disponibles', 'icono' => 'bloqueos'],
    ['id' => 'empresa', 'etiqueta' => 'Empresa', 'href' => $rutaAdmin . '/empresa', 'icono' => 'empresa'],
    ['id' => 'usuarios', 'etiqueta' => 'Usuarios', 'href' => $rutaAdmin . '/usuarios', 'icono' => 'usuarios'],
    ['id' => 'mi-cuenta', 'etiqueta' => 'Mi cuenta', 'href' => $rutaAdmin . '/mi-cuenta', 'icono' => 'cuenta'],
];

function icono_panel(string $tipo): string
{
    $iconos = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/></svg>',
        'citas' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M8 3V7M16 3V7M3 10H21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'clientes' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.5"/><path d="M3 19C3 16.2386 5.68629 14 9 14C12.3137 14 15 16.2386 15 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M16 11C17.6569 11 19 9.65685 19 8C19 6.34315 17.6569 5 16 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'mejores' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3L14.5 8.5L20 9.3L16 13.1L17 19L12 16L7 19L8 13.1L4 9.3L9.5 8.5L12 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>',
        'gastos' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M4 7H20V18H4V7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M16 12.5H16.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M7 7V5H17V7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'servicios' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M8 4L7 9C7 10.6569 8.34315 12 10 12C11.6569 12 13 10.6569 13 9L12 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M10 12V20M7 20H13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M16 4V20M16 10H19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'horario' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.5"/><path d="M12 8V12L15 14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'bloqueos' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M8 3V7M16 3V7M3 10H21M9 14L15 18M15 14L9 18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'empresa' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M4 10L12 4L20 10V20H4V10Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M10 20V14H14V20" stroke="currentColor" stroke-width="1.5"/></svg>',
        'usuarios' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.5"/><path d="M3 19C3 16.2386 5.68629 14 9 14C12.3137 14 15 16.2386 15 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M17 9V15M14 12H20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'cuenta' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="12" cy="8" r="3.25" stroke="currentColor" stroke-width="1.5"/><path d="M5 19C5 15.6863 8.13401 13 12 13C15.866 13 19 15.6863 19 19" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'salir' => '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M10 4H5V20H10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M14 16L18 12L14 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M18 12H9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
    ];

    return $iconos[$tipo] ?? '';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <title><?= e($tituloPagina) ?></title>
  <link rel="stylesheet" href="/css/app.css">
</head>
<body>
  <div class="panel-layout">
    <header class="panel-barra-movil">
      <a class="panel-barra-movil__marca" href="<?= e($rutaAdmin . '/inicio') ?>">
        <img src="<?= e($rutaLogo) ?>" alt="<?= e($nombreEmpresa) ?>" class="panel-barra-movil__logo">
      </a>
      <button type="button" class="panel-menu-boton" id="panel-menu-abrir" aria-label="Abrir menú" aria-expanded="false" aria-controls="panel-menu">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <path d="M4 7H20M4 12H20M4 17H20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
      </button>
    </header>

    <div class="panel-overlay" id="panel-overlay" aria-hidden="true"></div>

    <aside class="panel-lateral" id="panel-menu" aria-label="Menú del panel">
      <div class="panel-lateral__cabecera">
        <a href="<?= e($rutaAdmin . '/inicio') ?>" aria-label="Ir al inicio del panel">
          <img src="<?= e($rutaLogo) ?>" alt="<?= e($nombreEmpresa) ?>" class="panel-lateral__logo">
        </a>
        <button type="button" class="panel-lateral__cerrar" id="panel-menu-cerrar" aria-label="Cerrar menú">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M6 6L18 18M18 6L6 18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
        </button>
      </div>

      <nav class="panel-nav" aria-label="Navegación del panel">
        <?php foreach ($itemsMenu as $item): ?>
          <?php $activo = $seccionActiva === $item['id']; ?>
          <a
            class="panel-nav__enlace<?= $activo ? ' panel-nav__enlace--activo' : '' ?>"
            href="<?= e($item['href']) ?>"
            <?= $activo ? 'aria-current="page"' : '' ?>
          >
            <span class="panel-nav__icono" aria-hidden="true"><?= icono_panel($item['icono']) ?></span>
            <span><?= e($item['etiqueta']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="panel-lateral__pie">
        <form method="post" action="<?= e($rutaAdmin . '/salir') ?>">
          <?= csrf_campo() ?>
          <button type="submit" class="panel-cerrar-sesion">
            <span class="panel-nav__icono" aria-hidden="true"><?= icono_panel('salir') ?></span>
            <span>Cerrar sesión</span>
          </button>
        </form>
      </div>
    </aside>

    <main class="panel-contenido">
