<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var string $mensaje */
/** @var string $aviso */
/** @var string $error */
/** @var array $errores */
/** @var array $valores */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';

$valor = static function (string $campo) use ($valores, $empresa): string {
    if (array_key_exists($campo, $valores)) {
        return (string) ($valores[$campo] ?? '');
    }
    return (string) ($empresa[$campo] ?? '');
};
$errorCampo = static function (string $campo) use ($errores): string {
    return isset($errores[$campo]) ? (string) $errores[$campo] : '';
};
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Empresa</h1>
        <p class="panel-texto">Estos datos se muestran en la web y en los correos.</p>
      </div>

      <?php if ($mensaje !== ''): ?>
        <div class="panel-alerta panel-alerta--exito" role="status">
          <p><?= e($mensaje) ?></p>
        </div>
      <?php endif; ?>

      <?php if ($aviso !== ''): ?>
        <div class="panel-alerta" role="status">
          <p><?= e($aviso) ?></p>
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="login-error" role="alert">
          <p class="login-error__texto"><?= e($error) ?></p>
        </div>
      <?php endif; ?>

      <section class="panel-tarjeta" aria-labelledby="datos-empresa">
        <h2 class="tarjeta__titulo" id="datos-empresa">Datos de la empresa</h2>

        <form method="post" action="<?= e($rutaAdmin . '/empresa/guardar') ?>" enctype="multipart/form-data" class="login-formulario panel-form" data-validar novalidate>
          <?= csrf_campo() ?>

          <div class="empresa-form-grid">
            <div class="empresa-form-grid__campos">
              <div class="campo">
                <label class="campo__etiqueta" for="nombre">Nombre</label>
                <input class="campo-texto<?= $errorCampo('nombre') !== '' ? ' campo-texto--error' : '' ?>" id="nombre" name="nombre" type="text" value="<?= e($valor('nombre')) ?>" required data-label="El nombre">
                <?php if ($errorCampo('nombre') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('nombre')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="nif">NIF / DNI</label>
                <input class="campo-texto<?= $errorCampo('nif') !== '' ? ' campo-texto--error' : '' ?>" id="nif" name="nif" type="text" value="<?= e($valor('nif')) ?>" data-label="El NIF / DNI" data-validacion="nif">
                <?php if ($errorCampo('nif') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('nif')) ?></p>
                <?php endif; ?>
                <?php if (trim($valor('nif')) === ''): ?>
                  <p class="campo__ayuda">El aviso legal necesita el NIF o DNI. Puedes guardarlo más tarde.</p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="email">Email</label>
                <input class="campo-texto<?= $errorCampo('email') !== '' ? ' campo-texto--error' : '' ?>" id="email" name="email" type="email" value="<?= e($valor('email')) ?>" autocomplete="email" data-label="El email" data-validacion="email">
                <?php if ($errorCampo('email') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('email')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="telefono">Teléfono</label>
                <input class="campo-texto<?= $errorCampo('telefono') !== '' ? ' campo-texto--error' : '' ?>" id="telefono" name="telefono" type="tel" value="<?= e($valor('telefono')) ?>" autocomplete="tel" data-label="El teléfono" data-validacion="telefono">
                <?php if ($errorCampo('telefono') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('telefono')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="whatsapp">WhatsApp</label>
                <input class="campo-texto<?= $errorCampo('whatsapp') !== '' ? ' campo-texto--error' : '' ?>" id="whatsapp" name="whatsapp" type="tel" value="<?= e($valor('whatsapp')) ?>" data-label="El WhatsApp" data-validacion="whatsapp">
                <?php if ($errorCampo('whatsapp') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('whatsapp')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="direccion">Dirección</label>
                <input class="campo-texto<?= $errorCampo('direccion') !== '' ? ' campo-texto--error' : '' ?>" id="direccion" name="direccion" type="text" value="<?= e($valor('direccion')) ?>" autocomplete="street-address" data-label="La dirección">
                <?php if ($errorCampo('direccion') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('direccion')) ?></p>
                <?php endif; ?>
              </div>
            </div>

            <div class="empresa-form-grid__logo">
              <p class="campo__etiqueta" id="etiqueta-logo">Logo del salón</p>
              <div class="empresa-logo">
                <div class="empresa-logo__preview">
                  <img src="<?= e(logo_publico_url($empresa)) ?>" alt="Logo actual de <?= e((string) ($empresa['nombre'] ?? 'la empresa')) ?>" class="empresa-logo__imagen">
                </div>
                <label class="boton boton--secundario empresa-logo__boton" for="logo">
                  <span>Cambiar logo</span>
                  <input class="empresa-logo__input" id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp">
                </label>
                <p class="panel-texto panel-texto--ayuda empresa-logo__ayuda">PNG, JPG o WebP. Máximo 2 MB.</p>
                <?php if ($errorCampo('logo') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorCampo('logo')) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="panel-form__acciones">
            <button type="submit" class="boton boton--primario">Guardar cambios</button>
          </div>
        </form>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
