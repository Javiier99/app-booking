<?php
declare(strict_types=1);

/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var array $palabras */
/** @var array $posiciones */
/** @var string $error */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';
$fraseLinea = implode(' ', array_map(static fn($p) => (string) $p, $palabras));
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Tu frase de recuperación</h1>
      </div>

      <section class="panel-tarjeta" aria-labelledby="frase-generada">
        <h2 class="panel-seccion-titulo" id="frase-generada">Guarda esta frase</h2>
        <p class="panel-texto">Esta frase permite cambiar tu contraseña si la olvidas. Está formada por 25 palabras en un orden concreto. Guárdala en un lugar seguro (por ejemplo, escrita en papel). No se vuelve a mostrar.</p>

        <?php if ($error !== ''): ?>
          <div class="login-error" role="alert">
            <p><?= e($error) ?></p>
          </div>
        <?php endif; ?>

        <ol class="frase-lista frase-lista--grid">
          <?php foreach ($palabras as $i => $palabra): ?>
            <li><strong><?= e((string) ($i + 1)) ?>.</strong> <?= e((string) $palabra) ?></li>
          <?php endforeach; ?>
        </ol>

        <div class="frase-acciones">
          <button type="button" class="boton boton--secundario" id="btn-copiar-frase">Copiar frase</button>
          <span id="estado-copia-frase" class="panel-texto" aria-live="polite"></span>
        </div>
        <p class="panel-texto frase-aviso">
          Aviso: el historial del portapapeles (en Windows, Win + V) puede guardar lo copiado. Conviene borrarlo después de usarlo.
        </p>
        <textarea id="frase-copiar" class="frase-copiar-fuente" readonly hidden><?= e($fraseLinea) ?></textarea>
      </section>

      <section class="panel-tarjeta panel-seccion" aria-labelledby="confirmar-frase">
        <h2 class="panel-seccion-titulo" id="confirmar-frase">Confirmar que la has guardado</h2>
        <p class="panel-texto">Escribe las palabras que se piden para confirmar que has guardado la frase. Después no podrás volver a verla.</p>

        <form method="post" action="<?= e($rutaAdmin . '/mi-cuenta/frase/confirmar') ?>" class="login-formulario panel-form panel-form--estrecho">
          <?= csrf_campo() ?>
          <?php foreach ($posiciones as $pos): ?>
            <div class="campo">
              <label class="campo__etiqueta" for="palabra_<?= e((string) $pos) ?>">Palabra número <?= e((string) $pos) ?></label>
              <input class="campo__input" type="text" id="palabra_<?= e((string) $pos) ?>" name="palabra_<?= e((string) $pos) ?>" required autocomplete="off" spellcheck="false">
            </div>
          <?php endforeach; ?>
          <button type="submit" class="boton boton--primario">Guardar frase de recuperación</button>
        </form>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
