<?php
/** @var array $empresa */
/** @var string $tituloPagina */
/** @var string $tituloError */
/** @var string $mensajeError */
/** @var string $textoBoton */
/** @var string $enlaceBoton */

$tituloPagina = $tituloPagina ?? 'Página no encontrada | MDR Nails';
$tituloError = $tituloError ?? 'Página no encontrada';
$mensajeError = $mensajeError ?? 'La página que buscas no existe.';
$textoBoton = $textoBoton ?? 'Volver a la reserva';
$enlaceBoton = $enlaceBoton ?? '/';
$etiquetaDecorativa = '';
$tituloPrincipal = '';
$claseContenedor = '';

require __DIR__ . '/../plantillas/cabecera_publica.php';
?>
    <main class="contenido-principal">
      <section class="error-pagina" aria-labelledby="titulo-error">
        <div class="error-pagina__icono" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="12" r="8.25" stroke="currentColor" stroke-width="1.5"/>
            <path d="M12 7.5V12.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            <circle cx="12" cy="15.75" r="0.75" fill="currentColor"/>
          </svg>
        </div>

        <div class="error-pagina__bloque">
          <h1 id="titulo-error" class="error-pagina__titulo"><?= e($tituloError) ?></h1>
          <p class="error-pagina__texto"><?= e($mensajeError) ?></p>
        </div>

        <div class="error-pagina__accion">
          <a class="boton boton--primario boton--bloque" href="<?= e($enlaceBoton) ?>"><?= e($textoBoton) ?></a>
        </div>
      </section>
    </main>
<?php require __DIR__ . '/../plantillas/pie_publico.php'; ?>
