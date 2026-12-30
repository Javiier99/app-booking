<?php
/** @var array $empresa */
/** @var string $token */
/** @var bool $tokenValido */
/** @var string $email */
/** @var string $nombre */
/** @var string $error */
/** @var bool $exito */
/** @var bool $sesionPanelActiva */
$tituloPagina = 'Activar cuenta | MDR Nails';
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
        <h1 class="login-titulo">Activar cuenta</h1>
      </header>

      <?php if ($exito): ?>
        <div class="panel-alerta panel-alerta--exito" role="status">
          <p>Tu cuenta ya está activa. Ya puedes entrar al panel.</p>
        </div>
        <div class="login-pie">
          <a class="enlace" href="/">Ir a la página principal</a>
        </div>
      <?php elseif (!empty($sesionPanelActiva)): ?>
        <div class="panel-alerta" role="status">
          <p>Hay una sesión del panel iniciada en este navegador. Cierra la sesión del panel antes de activar esta cuenta.</p>
        </div>
        <div class="login-pie">
          <a class="enlace" href="/">Ir a la página principal</a>
        </div>
      <?php elseif (!$tokenValido): ?>
        <div class="login-error" role="alert">
          <p class="login-error__texto">El enlace no es válido o ha caducado.</p>
        </div>
      <?php else: ?>
        <?php if ($error !== ''): ?>
          <div class="login-error" role="alert">
            <p class="login-error__texto"><?= e($error) ?></p>
          </div>
        <?php endif; ?>

        <p class="panel-texto">Crea tu cuenta<?= $email !== '' ? ' (' . e($email) . ')' : '' ?>.</p>
        <p class="panel-texto">Elige tu nombre y una contraseña. La contraseña debe tener 25 caracteres o más y al menos un carácter especial (no letra ni número; el espacio no cuenta).</p>

        <form method="post" action="/invitacion" class="login-formulario" novalidate data-validar>
          <?= csrf_campo() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="campo">
            <label class="campo__etiqueta" for="nombre">Nombre</label>
            <input class="campo-texto" id="nombre" name="nombre" type="text" autocomplete="name" required data-label="El nombre" value="<?= e($nombre) ?>">
          </div>
          <div class="campo">
            <label class="campo__etiqueta" for="password">Contraseña</label>
            <input class="campo-texto" id="password" name="password" type="password" autocomplete="new-password" required data-label="La contraseña" data-validacion="password-fuerte">
          </div>
          <div class="campo">
            <label class="campo__etiqueta" for="password_confirmacion">Repite la contraseña</label>
            <input class="campo-texto" id="password_confirmacion" name="password_confirmacion" type="password" autocomplete="new-password" required data-label="La confirmación" data-validacion="confirmacion-password" data-match="password">
          </div>
          <button type="submit" class="boton boton--primario boton--bloque">Activar cuenta</button>
        </form>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
