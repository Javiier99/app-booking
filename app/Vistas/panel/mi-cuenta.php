<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var string $mensaje */
/** @var string $error */
/** @var string $errorPassword */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';
$tieneFrase = trim((string) ($usuario['frase_hash'] ?? '')) !== '';
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Mi cuenta</h1>
        <p class="panel-texto">Gestiona tu contraseña y tu frase de recuperación.</p>
      </div>

      <?php if ($mensaje !== ''): ?>
        <div class="panel-alerta panel-alerta--exito" role="status">
          <p><?= e($mensaje) ?></p>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="login-error" role="alert">
          <p class="login-error__texto"><?= e($error) ?></p>
        </div>
      <?php endif; ?>

      <section class="panel-tarjeta" aria-labelledby="datos-cuenta">
        <h2 class="tarjeta__titulo" id="datos-cuenta">Datos de la cuenta</h2>
        <p class="panel-texto"><strong>Nombre:</strong> <?= e((string) ($usuario['nombre'] ?? '')) ?></p>
        <p class="panel-texto"><strong>Email:</strong> <?= e((string) ($usuario['email'] ?? '')) ?></p>
      </section>

      <section class="panel-tarjeta panel-seccion" aria-labelledby="frase-recuperacion">
        <h2 class="tarjeta__titulo" id="frase-recuperacion">Frase de recuperación</h2>

        <?php if (!$tieneFrase): ?>
          <p class="panel-texto">Todavía no has creado tu frase de recuperación. Debes crearla antes de poder cambiar la contraseña desde esta pantalla.</p>
          <p class="panel-texto">La app te mostrará 25 palabras una sola vez para que las apuntes en papel. Después te pedirá confirmar 3 palabras.</p>
          <form method="post" action="<?= e($rutaAdmin . '/mi-cuenta/frase/iniciar') ?>" class="login-formulario panel-form panel-form--estrecho" data-validar novalidate>
            <?= csrf_campo() ?>
            <div class="campo">
              <label class="campo__etiqueta" for="password_actual_frase">Contraseña actual</label>
              <input class="campo-texto" id="password_actual_frase" name="password_actual" type="password" autocomplete="current-password" required data-label="La contraseña actual">
            </div>
            <button type="submit" class="boton boton--primario">Crear frase de recuperación</button>
          </form>
        <?php else: ?>
          <p class="panel-texto">Ya tienes una frase de recuperación creada<?php if (!empty($usuario['frase_creada_en'])): ?> (<?= e((string) $usuario['frase_creada_en']) ?>)<?php endif; ?>.</p>
          <p class="panel-texto">Si generas una nueva frase, la anterior dejará de valer. La nueva frase se mostrará una sola vez.</p>
          <form method="post" action="<?= e($rutaAdmin . '/mi-cuenta/frase/iniciar') ?>" class="login-formulario panel-form panel-form--estrecho" data-validar novalidate>
            <?= csrf_campo() ?>
            <div class="campo">
              <label class="campo__etiqueta" for="password_actual_frase_nueva">Contraseña actual</label>
              <input class="campo-texto" id="password_actual_frase_nueva" name="password_actual" type="password" autocomplete="current-password" required data-label="La contraseña actual">
            </div>
            <button type="submit" class="boton boton--secundario">Generar nueva frase</button>
          </form>
        <?php endif; ?>
      </section>

      <section class="panel-tarjeta panel-seccion" aria-labelledby="cambiar-contrasena">
        <h2 class="tarjeta__titulo" id="cambiar-contrasena">Cambiar contraseña</h2>

        <?php if (!$tieneFrase): ?>
          <p class="panel-texto">Para cambiar la contraseña desde Mi cuenta primero debes crear tu frase de recuperación.</p>
        <?php else: ?>
          <p class="panel-texto">Para cambiar la contraseña escribe tu frase de recuperación. La nueva contraseña debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).</p>

          <?php if ($errorPassword !== ''): ?>
            <div class="login-error login-error--separado" role="alert">
              <p class="login-error__texto"><?= e($errorPassword) ?></p>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e($rutaAdmin . '/mi-cuenta/password') ?>" class="login-formulario panel-form panel-form--medio" data-validar novalidate>
            <?= csrf_campo() ?>
            <div class="campo">
              <label class="campo__etiqueta" for="frase_recuperacion">Frase de recuperación</label>
              <div class="campo-frase">
                <textarea class="campo-texto campo-frase__input campo-texto--oculto" id="frase_recuperacion" name="frase_recuperacion" rows="4" required autocomplete="off" spellcheck="false" data-label="La frase de recuperación"></textarea>
                <button type="button" class="boton-ojo" id="toggle-frase" aria-pressed="false" aria-label="Mostrar frase de recuperación">Mostrar</button>
              </div>
            </div>
            <div class="campo">
              <label class="campo__etiqueta" for="password_nueva">Nueva contraseña</label>
              <input class="campo-texto" id="password_nueva" name="password_nueva" type="password" autocomplete="new-password" required data-label="La nueva contraseña" data-validacion="password-fuerte">
            </div>
            <div class="campo">
              <label class="campo__etiqueta" for="password_confirmacion">Repite la nueva contraseña</label>
              <input class="campo-texto" id="password_confirmacion" name="password_confirmacion" type="password" autocomplete="new-password" required data-label="La confirmación" data-validacion="confirmacion-password" data-match="password_nueva">
            </div>
            <button type="submit" class="boton boton--primario">Cambiar contraseña</button>
          </form>
        <?php endif; ?>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
