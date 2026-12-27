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
?>
      <div class="panel-cabecera-pagina">
        <h1 class="panel-titulo">Usuarios</h1>
        <p class="panel-texto">Gestiona los usuarios del panel. Máximo 2 usuarios.</p>
      </div>

      <?php if (!$correoConfigurado): ?>
        <div class="panel-alerta" role="status" style="margin-bottom:1rem;">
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

      <section class="panel-tarjeta">
        <h2 class="tarjeta__titulo">Usuarios actuales</h2>
        <div class="tabla-contenedor">
          <table class="tabla">
            <thead>
              <tr>
                <th>Nombre</th>
                <th>Email</th>
                <th>Estado</th>
                <th>Frase</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios as $u): ?>
                <?php $activo = (int) ($u['activo'] ?? 0) === 1; ?>
                <tr>
                  <td><?= e((string) $u['nombre']) ?></td>
                  <td><?= e((string) $u['email']) ?></td>
                  <td><?= $activo ? 'Activo' : 'Pendiente de activación' ?></td>
                  <td><?= !empty($u['frase_creada_en']) ? 'Creada' : 'Sin crear' ?></td>
                  <td>
                    <?php if (!$activo): ?>
                      <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <form method="post" action="<?= e($rutaAdmin . '/usuarios/reenviar-invitacion') ?>">
                          <?= csrf_campo() ?>
                          <input type="hidden" name="id_usuario" value="<?= e((string) $u['id_usuario']) ?>">
                          <button type="submit" class="boton boton--secundario">Reenviar invitación</button>
                        </form>
                        <form method="post" action="<?= e($rutaAdmin . '/usuarios/anular-invitacion') ?>" onsubmit="return confirm('¿Anular esta invitación? Se borrará el usuario pendiente y sus enlaces.');">
                          <?= csrf_campo() ?>
                          <input type="hidden" name="id_usuario" value="<?= e((string) $u['id_usuario']) ?>">
                          <button type="submit" class="boton boton--secundario">Anular invitación</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <span class="panel-texto">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="panel-tarjeta" style="margin-top:1.5rem;" aria-labelledby="invitar-usuario">
        <h2 class="tarjeta__titulo" id="invitar-usuario">Invitar usuario</h2>
        <?php if (!$hayHueco): ?>
          <p class="panel-texto">Ya existen 2 usuarios. No se pueden añadir más.</p>
        <?php else: ?>
          <p class="panel-texto">Envía una invitación por correo al segundo usuario. El enlace caduca en 24 horas y solo funciona una vez.</p>
          <form method="post" action="<?= e($rutaAdmin . '/usuarios/invitar') ?>" class="login-formulario" style="margin-top:1rem;max-width:32rem;">
            <?= csrf_campo() ?>
            <div class="campo">
              <label class="campo__etiqueta" for="nombre">Nombre</label>
              <input class="campo-texto" id="nombre" name="nombre" type="text" required value="<?= e($nombre) ?>">
            </div>
            <div class="campo">
              <label class="campo__etiqueta" for="email">Email</label>
              <input class="campo-texto" id="email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>">
            </div>
            <button type="submit" class="boton boton--primario">Enviar invitación</button>
          </form>
        <?php endif; ?>
      </section>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
