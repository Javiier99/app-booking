<?php
/** @var array $empresa */
/** @var string $token */
/** @var bool $tokenValido */
/** @var string $error */
/** @var bool $exito */
$tituloPagina = 'Nueva contraseña | MDR Nails';
$nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
$logo = (string) ($empresa['logo'] ?? 'logo.png');
$rutaLogo = '/img/' . ltrim($logo, '/');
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
<body class="pagina-login">
  <main class="login-contenedor">
    <section class="login-tarjeta">
      <header class="login-cabecera">
        <img src="<?= e($rutaLogo) ?>" alt="<?= e($nombreEmpresa) ?>" class="login-logo">
        <h1 class="login-titulo">Nueva contraseña</h1>
      </header>

      <?php if ($exito): ?>
        <div class="panel-alerta panel-alerta--exito" role="status">
          <p>Tu contraseña se ha actualizado. Ya puedes entrar al panel.</p>
        </div>
        <div class="login-pie">
          <a class="enlace" href="/">Ir a la página principal</a>
        </div>
      <?php elseif (!$tokenValido): ?>
        <div class="login-error" role="alert">
          <p class="login-error__texto">El enlace no es válido o ha caducado. Solicita uno nuevo.</p>
        </div>
        <div class="login-pie">
          <a class="enlace" href="/recuperar-contrasena">Solicitar nuevo enlace</a>
        </div>
      <?php else: ?>
        <?php if ($error !== ''): ?>
          <div class="login-error" role="alert">
            <p class="login-error__texto"><?= e($error) ?></p>
          </div>
        <?php endif; ?>

        <p class="panel-texto">Escribe una contraseña nueva. Debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).</p>

        <form method="post" action="/nueva-contrasena" class="login-formulario" novalidate data-validar>
          <?= csrf_campo() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="campo">
            <label class="campo__etiqueta" for="password">Nueva contraseña</label>
            <input class="campo-texto" id="password" name="password" type="password" autocomplete="new-password" required data-label="La nueva contraseña" data-validacion="password-fuerte">
          </div>
          <div class="campo">
            <label class="campo__etiqueta" for="password_confirmacion">Repite la contraseña</label>
            <input class="campo-texto" id="password_confirmacion" name="password_confirmacion" type="password" autocomplete="new-password" required data-label="La confirmación" data-validacion="confirmacion-password" data-match="password">
          </div>
          <button type="submit" class="boton boton--primario boton--bloque">Guardar contraseña</button>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
