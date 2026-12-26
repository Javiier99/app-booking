<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var array $palabras */
/** @var array $posiciones */
/** @var string $error */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Tu frase de recuperación</h1>
        <p class="panel-texto">Apunta estas 25 palabras en papel y guárdalas en un lugar seguro. Se muestran una sola vez.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="login-error" role="alert">
          <p class="login-error__texto"><?= e($error) ?></p>
        </div>
      <?php endif; ?>

      <section class="panel-tarjeta" aria-labelledby="frase-generada">
        <h2 class="tarjeta__titulo" id="frase-generada">Tus 25 palabras</h2>
        <p class="panel-texto">Cópialas en papel ahora. No se volverán a mostrar.</p>
        <ol class="frase-lista" style="margin-top:1rem;display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0.5rem 1rem;padding-left:1.25rem;">
          <?php foreach ($palabras as $i => $palabra): ?>
            <li><strong><?= e((string) ($i + 1)) ?>.</strong> <?= e((string) $palabra) ?></li>
          <?php endforeach; ?>
        </ol>
      </section>

      <section class="panel-tarjeta" aria-labelledby="confirmar-frase" style="margin-top:1.5rem;">
        <h2 class="tarjeta__titulo" id="confirmar-frase">Confirmar frase</h2>
        <p class="panel-texto">Para terminar, escribe las palabras que se indican por su posición.</p>

        <form method="post" action="<?= e($rutaAdmin . '/mi-cuenta/frase/confirmar') ?>" class="login-formulario" style="margin-top:1rem;max-width:32rem;">
          <?= csrf_campo() ?>
          <?php foreach ($posiciones as $pos): ?>
            <div class="campo">
              <label class="campo__etiqueta" for="palabra_<?= e((string) $pos) ?>">Palabra nº <?= e((string) $pos) ?></label>
              <input class="campo-texto" id="palabra_<?= e((string) $pos) ?>" name="palabra_<?= e((string) $pos) ?>" type="text" autocomplete="off" spellcheck="false" required>
            </div>
          <?php endforeach; ?>
          <button type="submit" class="boton boton--primario">Guardar frase de recuperación</button>
        </form>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
