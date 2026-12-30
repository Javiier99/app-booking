<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var array $usuarios */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var string $error */
/** @var string $mensaje */
/** @var string $nombre */
/** @var string $email */
/** @var bool $correoConfigurado */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';
$hayHueco = count($usuarios) < 2;
$idSesion = (int) ($usuario['id_usuario'] ?? 0);
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Usuarios</h1>
        <p class="panel-texto">Gestiona los usuarios del panel.</p>
      </div>

      <?php if (!$correoConfigurado): ?>
        <div class="panel-alerta panel-alerta--separada" role="status">
          <p>El correo no está configurado. No se pueden enviar invitaciones ni recuperaciones por email hasta configurar MAIL_ADDRESS en el .env.</p>
        </div>
      <?php endif; ?>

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

      <section class="panel-tarjeta lista-bloque" aria-labelledby="usuarios-acceso">
        <div class="lista-bloque__cabecera">
          <h2 class="tarjeta__titulo" id="usuarios-acceso">Acceso al panel</h2>
          <p class="lista-bloque__meta">Máximo 2 usuarios</p>
        </div>

        <div class="lista-items">
          <?php foreach ($usuarios as $u): ?>
            <?php
              $activo = (int) ($u['activo'] ?? 0) === 1;
              $nombreMostrar = trim((string) ($u['nombre'] ?? ''));
              $emailMostrar = (string) ($u['email'] ?? '');
              $tituloTarjeta = $nombreMostrar !== '' ? $nombreMostrar : $emailMostrar;
              $mostrarEmail = $nombreMostrar !== '' && $emailMostrar !== '';
              $esTu = ((int) ($u['id_usuario'] ?? 0) === $idSesion);
            ?>
            <article class="tarjeta-item">
              <div class="tarjeta-item__principal">
                <div class="tarjeta-item__titulo-linea">
                  <p class="tarjeta-item__titulo<?= $mostrarEmail ? '' : ' tarjeta-item__titulo--email' ?>"><?= e($tituloTarjeta) ?></p>
                  <?php if ($esTu): ?>
                    <span class="pill pill--tu">Tú</span>
                  <?php endif; ?>
                </div>
                <?php if ($mostrarEmail): ?>
                  <p class="tarjeta-item__texto"><?= e($emailMostrar) ?></p>
                <?php endif; ?>
              </div>

              <div class="tarjeta-item__estado">
                <?php if ($activo): ?>
                  <span class="pill pill--activo">Activo</span>
                <?php else: ?>
                  <span class="pill pill--pendiente">Invitación pendiente</span>
                <?php endif; ?>
              </div>

              <?php if (!$activo): ?>
                <div class="tarjeta-item__acciones">
                  <form method="post" action="<?= e($rutaAdmin . '/usuarios/reenviar-invitacion') ?>">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id_usuario" value="<?= e((string) $u['id_usuario']) ?>">
                    <button type="submit" class="boton boton--secundario boton--sm">Reenviar invitación</button>
                  </form>
                  <form method="post" action="<?= e($rutaAdmin . '/usuarios/anular-invitacion') ?>" data-confirm="¿Anular esta invitación? Se borrará el usuario pendiente y sus enlaces.">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id_usuario" value="<?= e((string) $u['id_usuario']) ?>">
                    <button type="submit" class="boton boton--secundario boton--sm">Anular invitación</button>
                  </form>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="panel-tarjeta panel-seccion" aria-labelledby="invitar-usuario">
        <h2 class="tarjeta__titulo" id="invitar-usuario">Invitar usuario</h2>
        <?php if (!$hayHueco): ?>
          <p class="panel-texto">Ya existen 2 usuarios. No se pueden añadir más.</p>
        <?php else: ?>
          <form method="post" action="<?= e($rutaAdmin . '/usuarios/invitar') ?>" class="formulario-bloque" data-validar novalidate>
            <?= csrf_campo() ?>
            <div class="formulario-bloque__fila">
              <div class="campo formulario-bloque__campo">
                <label class="campo__etiqueta" for="email">Email</label>
                <div class="campo-con-icono">
                  <span class="campo-con-icono__icono" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16v12H4z"/><path d="m22 6-10 7L2 6"/></svg>
                  </span>
                  <input class="campo-texto campo-texto--con-icono" id="email" name="email" type="email" autocomplete="email" placeholder="nombre@mdrnails.es" required data-label="El email" data-validacion="email" value="<?= e($email) ?>">
                </div>
              </div>
              <div class="formulario-bloque__accion">
                <button type="submit" class="boton boton--primario">Enviar invitación</button>
              </div>
            </div>
            <p class="panel-texto panel-texto--ayuda">Le llegará un correo para crear su contraseña</p>
          </form>
        <?php endif; ?>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
