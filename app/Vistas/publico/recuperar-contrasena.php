<?php
/** @var array $empresa */
/** @var string $email */
/** @var string $mensaje */
/** @var string $error */
$tituloPagina = 'Recuperar contraseña | MDR Nails';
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
        <h1 class="login-titulo">Recuperar contraseña</h1>
      </header>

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

      <?php if ($mensaje === ''): ?>
      <p class="panel-texto">Escribe tu email y te enviaremos un enlace para crear una nueva contraseña.</p>
      <form method="post" action="/recuperar-contrasena" class="login-formulario" novalidate data-validar>
        <?= csrf_campo() ?>
        <div class="campo">
          <label class="campo__etiqueta" for="email">Email</label>
          <input class="campo-texto" id="email" name="email" type="email" autocomplete="email" required data-label="El email" data-validacion="email" value="<?= e($email) ?>" placeholder="tu@email.es">
        </div>
        <button type="submit" class="boton boton--primario boton--bloque">Enviar enlace</button>
      </form>
      <?php endif; ?>

      <div class="login-pie">
        <a class="enlace" href="/">Volver</a>
      </div>
    </section>
  </main>
</body>
</html>
