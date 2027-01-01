<?php
/** @var array $empresa */
/** @var string $tituloLegalPagina */
$tituloPrincipal = $tituloPrincipal ?? '';
$etiquetaDecorativa = $etiquetaDecorativa ?? '';
$claseContenedor = $claseContenedor ?? 'contenedor-pagina--legal';
require __DIR__ . '/../plantillas/cabecera_publica.php';
?>
    <main class="legal-principal" id="contenido-principal">
      <div class="legal-cabecera">
        <p class="legal-aviso-provisional">TEXTO PROVISIONAL – PENDIENTE DE REVISIÓN LEGAL</p>
        <h1 class="legal-titulo"><?= e($tituloLegalPagina ?? '') ?></h1>
      </div>
      <div class="legal-contenido">
        <?php require __DIR__ . '/legal_privacidad_contenido.php'; ?>
      </div>
    </main>
<?php require __DIR__ . '/../plantillas/pie_publico.php'; ?>
