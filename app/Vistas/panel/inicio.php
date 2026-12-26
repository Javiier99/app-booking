<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Inicio</h1>
        <p class="panel-texto">Bienvenida al panel de administración.</p>
      </div>

      <section class="panel-tarjeta" aria-labelledby="panel-inicio-titulo">
        <h2 class="tarjeta__titulo" id="panel-inicio-titulo">Panel provisional</h2>
        <p class="panel-texto">Has iniciado sesión correctamente. El dashboard completo se añadirá en una fase posterior.</p>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
