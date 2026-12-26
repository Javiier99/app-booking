<?php
/** @var array $empresa */
/** @var string $email */
/** @var bool $recordar */
/** @var string $error */
/** @var string $action */

$tituloPagina = 'Acceso al panel | MDR Nails';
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
        <h1 class="login-titulo">Acceso al panel</h1>
      </header>

      <?php if ($error !== ''): ?>
        <div class="login-error" role="alert">
          <span class="login-error__icono" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <circle cx="12" cy="12" r="8.25" stroke="currentColor" stroke-width="1.5"/>
              <path d="M12 7.5V12.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
              <circle cx="12" cy="15.75" r="0.75" fill="currentColor"/>
            </svg>
          </span>
          <p class="login-error__texto"><?= e($error) ?></p>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e($action) ?>" class="login-formulario" novalidate>
        <?= csrf_campo() ?>

        <div class="campo">
          <label class="campo__etiqueta" for="email">Email</label>
          <div class="campo-icono">
            <span class="campo-icono__icono" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 7L12 13L20 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/>
              </svg>
            </span>
            <input class="campo-texto campo-texto--con-icono<?= $error !== '' ? ' campo-texto--error' : '' ?>" id="email" name="email" type="email" autocomplete="email" inputmode="email" required value="<?= e($email) ?>" placeholder="tu@email.es">
          </div>
        </div>

        <div class="campo">
          <label class="campo__etiqueta" for="password">Contraseña</label>
          <div class="campo-icono">
            <span class="campo-icono__icono" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="5" y="10" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.5"/>
                <path d="M8 10V7C8 4.79086 9.79086 3 12 3C14.2091 3 16 4.79086 16 7V10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
              </svg>
            </span>
            <input class="campo-texto campo-texto--con-icono campo-texto--con-boton<?= $error !== '' ? ' campo-texto--error' : '' ?>" id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="button" class="campo-icono__boton" id="toggle-password" aria-label="Mostrar u ocultar contraseña" aria-pressed="false">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M2 12C3.8 7.8 7.5 5 12 5C16.5 5 20.2 7.8 22 12C20.2 16.2 16.5 19 12 19C7.5 19 3.8 16.2 2 12Z" stroke="currentColor" stroke-width="1.5"/>
                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.5"/>
              </svg>
            </button>
          </div>
        </div>

        <label class="casilla">
          <input class="casilla__input" type="checkbox" name="recordar" value="1"<?= $recordar ? ' checked' : '' ?>>
          <span class="casilla__marca" aria-hidden="true"></span>
          <span class="casilla__texto">Mantener la sesión iniciada 14 días</span>
        </label>

        <button type="submit" class="boton boton--primario boton--bloque">Entrar</button>
      </form>

      <div class="login-pie">
        <a class="enlace" href="/recuperar-contrasena">¿Has olvidado tu contraseña?</a>
      </div>
    </section>
  </main>

  <script>
    (function () {
      var boton = document.getElementById('toggle-password');
      var input = document.getElementById('password');
      if (!boton || !input) return;
      boton.addEventListener('click', function () {
        var mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
        boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
      });
    }());
  </script>
</body>
</html>
