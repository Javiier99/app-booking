<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var array $servicios */
/** @var array|null $servicioEditar */
/** @var string $mensaje */
/** @var string $error */
/** @var array $errores */
/** @var bool $popupAbierto */
/** @var string $errorPopup */
/** @var array $erroresPopup */
/** @var array $crear */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';

$valorEditar = static function (string $campo) use ($servicioEditar): string {
    if (!is_array($servicioEditar)) {
        return '';
    }
    if ($campo === 'precio') {
        $precio = (string) ($servicioEditar['precio'] ?? '');
        if ($precio !== '') {
            $precio = number_format((float) $precio, 2, ',', '');
        }
        return $precio;
    }
    return (string) ($servicioEditar[$campo] ?? '');
};
$errorEditar = static function (string $campo) use ($errores): string {
    return isset($errores[$campo]) ? (string) $errores[$campo] : '';
};
$errorCrear = static function (string $campo) use ($erroresPopup): string {
    return isset($erroresPopup[$campo]) ? (string) $erroresPopup[$campo] : '';
};
$valorCrear = static function (string $campo) use ($crear): string {
    return (string) ($crear[$campo] ?? '');
};
$activoCrear = (int) ($crear['activo'] ?? 1) === 1;
$activosVistos = 0;
?>
      <div class="panel-cabecera-pagina panel-cabecera-pagina--acciones">
        <div>
          <h1 class="panel-titulo">Servicios</h1>
          <p class="panel-texto">Gestiona los servicios que se ofrecen en la reserva.</p>
        </div>
        <button type="button" class="boton boton--primario" id="btn-nuevo-servicio" data-popup-abrir="popup-nuevo-servicio">+ Nuevo servicio</button>
      </div>

      <?php if ($mensaje !== ''): ?>
        <div class="panel-alerta panel-alerta--exito" role="status">
          <p><?= e($mensaje) ?></p>
        </div>
      <?php endif; ?>

      <?php if ($error !== '' && !$popupAbierto): ?>
        <div class="login-error" role="alert">
          <p class="login-error__texto"><?= e($error) ?></p>
        </div>
      <?php endif; ?>

      <div class="servicios-layout">
        <section class="panel-tarjeta servicios-edicion" aria-labelledby="titulo-editar-servicio">
          <h2 class="tarjeta__titulo" id="titulo-editar-servicio">Editar servicio</h2>

          <?php if (!is_array($servicioEditar)): ?>
            <p class="panel-texto">Todavía no hay servicios. Crea el primero con el botón “Nuevo servicio”.</p>
          <?php else: ?>
            <?php if ($error !== '' && !$popupAbierto): ?>
              <!-- error ya mostrado arriba -->
            <?php endif; ?>
            <form method="post" action="<?= e($rutaAdmin . '/servicios/actualizar') ?>" class="login-formulario panel-form" data-validar novalidate>
              <?= csrf_campo() ?>
              <input type="hidden" name="id_servicio" value="<?= e((string) $servicioEditar['id_servicio']) ?>">

              <div class="campo">
                <label class="campo__etiqueta" for="editar-nombre">Nombre</label>
                <input class="campo-texto<?= $errorEditar('nombre') !== '' ? ' campo-texto--error' : '' ?>" id="editar-nombre" name="nombre" type="text" maxlength="80" required data-label="El nombre" value="<?= e($valorEditar('nombre')) ?>">
                <?php if ($errorEditar('nombre') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorEditar('nombre')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="editar-descripcion">Descripción</label>
                <textarea class="campo-texto campo-texto--area<?= $errorEditar('descripcion') !== '' ? ' campo-texto--error' : '' ?>" id="editar-descripcion" name="descripcion" rows="4" maxlength="300" data-label="La descripción"><?= e($valorEditar('descripcion')) ?></textarea>
                <?php if ($errorEditar('descripcion') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorEditar('descripcion')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="editar-precio">Precio (€)</label>
                <input class="campo-texto<?= $errorEditar('precio') !== '' ? ' campo-texto--error' : '' ?>" id="editar-precio" name="precio" type="text" inputmode="decimal" placeholder="0,00" required data-label="El precio" data-validacion="precio" value="<?= e($valorEditar('precio')) ?>">
                <?php if ($errorEditar('precio') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorEditar('precio')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="editar-duracion">Duración (minutos)</label>
                <input class="campo-texto<?= $errorEditar('duracion_minutos') !== '' ? ' campo-texto--error' : '' ?>" id="editar-duracion" name="duracion_minutos" type="number" min="15" max="240" step="15" inputmode="numeric" required data-label="La duración" data-validacion="duracion" value="<?= e($valorEditar('duracion_minutos')) ?>">
                <?php if ($errorEditar('duracion_minutos') !== ''): ?>
                  <p class="campo__error" role="alert"><?= e($errorEditar('duracion_minutos')) ?></p>
                <?php endif; ?>
              </div>

              <div class="campo campo--check">
                <label class="check-linea">
                  <input type="checkbox" name="activo" value="1" <?= ((int) ($servicioEditar['activo'] ?? 0) === 1) ? 'checked' : '' ?>>
                  <span>Activo</span>
                </label>
              </div>

              <div class="panel-form__acciones">
                <button type="submit" class="boton boton--primario">Guardar cambios</button>
              </div>
            </form>
          <?php endif; ?>
        </section>

        <section class="panel-tarjeta servicios-listado" aria-labelledby="titulo-lista-servicios">
          <div class="servicios-listado__cabecera">
            <h2 class="tarjeta__titulo" id="titulo-lista-servicios">Lista de servicios</h2>
          </div>

          <?php if ($servicios === []): ?>
            <p class="panel-texto">No hay servicios todavía.</p>
          <?php else: ?>
            <div class="servicios-lista">
              <?php $total = count($servicios); ?>
              <?php foreach ($servicios as $indice => $servicio): ?>
                <?php
                  $idServicio = (int) $servicio['id_servicio'];
                  $esSeleccionado = is_array($servicioEditar) && (int) $servicioEditar['id_servicio'] === $idServicio;
                  $esActivo = (int) ($servicio['activo'] ?? 0) === 1;
                  $precioServicio = number_format((float) ($servicio['precio'] ?? 0), 2, ',', '');
                  if ($esActivo) { $activosVistos++; }
                ?>
                <article class="servicio-item<?= $esSeleccionado ? ' servicio-item--seleccionado' : '' ?><?= !$esActivo ? ' servicio-item--inactivo' : '' ?>">
                  <div class="servicio-item__orden">
                    <form method="post" action="<?= e($rutaAdmin . '/servicios/mover') ?>" class="servicio-item__mover">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="id_servicio" value="<?= e((string) $idServicio) ?>">
                      <input type="hidden" name="direccion" value="subir">
                      <button type="submit" class="servicio-flecha" aria-label="Subir <?= e((string) $servicio['nombre']) ?>" <?= $indice === 0 ? 'disabled' : '' ?>>↑</button>
                    </form>
                    <form method="post" action="<?= e($rutaAdmin . '/servicios/mover') ?>" class="servicio-item__mover">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="id_servicio" value="<?= e((string) $idServicio) ?>">
                      <input type="hidden" name="direccion" value="bajar">
                      <button type="submit" class="servicio-flecha" aria-label="Bajar <?= e((string) $servicio['nombre']) ?>" <?= $indice === $total - 1 ? 'disabled' : '' ?>>↓</button>
                    </form>
                  </div>

                  <a class="servicio-item__enlace" href="<?= e($rutaAdmin . '/servicios?editar=' . $idServicio) ?>">
                    <span class="servicio-item__nombre"><?= e((string) $servicio['nombre']) ?></span>
                    <span class="servicio-item__meta">
                      <span class="servicio-item__precio"><?= e($precioServicio) ?> €</span>
                      <span class="servicio-item__duracion"><?= e((string) ((int) ($servicio['duracion_minutos'] ?? 0))) ?> min</span>
                      <span class="pill <?= $esActivo ? 'pill--activa' : 'pill--inactiva' ?>"><?= $esActivo ? 'Activo' : 'Desactivado' ?></span>
                    </span>
                  </a>
                </article>

                <?php if ($esActivo && $activosVistos === 8): ?>
                  <div class="servicios-limite" aria-label="Límite de servicios visibles en reserva">
                    <span class="servicios-limite__linea" aria-hidden="true"></span>
                    <p class="servicios-limite__texto">Hasta aquí se ve sin pulsar "Ver todos"</p>
                    <span class="servicios-limite__linea" aria-hidden="true"></span>
                  </div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <div class="popup<?= $popupAbierto ? ' popup--abierto' : '' ?>" id="popup-nuevo-servicio" <?= $popupAbierto ? '' : 'hidden' ?> aria-hidden="<?= $popupAbierto ? 'false' : 'true' ?>">
        <div class="popup__overlay" data-popup-cerrar></div>
        <div class="popup__panel" role="dialog" aria-modal="true" aria-labelledby="titulo-popup-servicio">
          <div class="popup__cabecera">
            <div>
              <h2 class="tarjeta__titulo" id="titulo-popup-servicio">Nuevo servicio</h2>
              <p class="panel-texto">Añade un servicio a la lista.</p>
            </div>
            <button type="button" class="popup__cerrar" data-popup-cerrar aria-label="Cerrar">✕</button>
          </div>

          <?php if ($errorPopup !== ''): ?>
            <div class="login-error" role="alert">
              <p class="login-error__texto"><?= e($errorPopup) ?></p>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e($rutaAdmin . '/servicios/guardar') ?>" class="login-formulario panel-form" id="form-nuevo-servicio" data-validar novalidate>
            <?= csrf_campo() ?>

            <div class="campo">
              <label class="campo__etiqueta" for="nuevo-nombre">Nombre</label>
              <input class="campo-texto<?= $errorCrear('nombre') !== '' ? ' campo-texto--error' : '' ?>" id="nuevo-nombre" name="nombre" type="text" maxlength="80" required data-label="El nombre" value="<?= e($valorCrear('nombre')) ?>">
              <?php if ($errorCrear('nombre') !== ''): ?>
                <p class="campo__error" role="alert"><?= e($errorCrear('nombre')) ?></p>
              <?php endif; ?>
            </div>

            <div class="campo">
              <div class="campo__fila">
                <label class="campo__etiqueta" for="nuevo-descripcion">Descripción</label>
                <span class="campo__contador" id="contador-descripcion">0/300</span>
              </div>
              <textarea class="campo-texto campo-texto--area<?= $errorCrear('descripcion') !== '' ? ' campo-texto--error' : '' ?>" id="nuevo-descripcion" name="descripcion" rows="4" maxlength="300" data-contador="contador-descripcion" data-label="La descripción"><?= e($valorCrear('descripcion')) ?></textarea>
              <?php if ($errorCrear('descripcion') !== ''): ?>
                <p class="campo__error" role="alert"><?= e($errorCrear('descripcion')) ?></p>
              <?php endif; ?>
            </div>

            <div class="campo">
              <label class="campo__etiqueta" for="nuevo-precio">Precio (€)</label>
              <input class="campo-texto<?= $errorCrear('precio') !== '' ? ' campo-texto--error' : '' ?>" id="nuevo-precio" name="precio" type="text" inputmode="decimal" placeholder="0,00" required data-label="El precio" data-validacion="precio" value="<?= e($valorCrear('precio')) ?>">
              <?php if ($errorCrear('precio') !== ''): ?>
                <p class="campo__error" role="alert"><?= e($errorCrear('precio')) ?></p>
              <?php endif; ?>
            </div>

            <div class="campo">
              <label class="campo__etiqueta" for="nuevo-duracion">Duración (minutos)</label>
              <input class="campo-texto<?= $errorCrear('duracion_minutos') !== '' ? ' campo-texto--error' : '' ?>" id="nuevo-duracion" name="duracion_minutos" type="number" min="15" max="240" step="15" inputmode="numeric" required data-label="La duración" data-validacion="duracion" value="<?= e($valorCrear('duracion_minutos')) ?>">
              <?php if ($errorCrear('duracion_minutos') !== ''): ?>
                <p class="campo__error" role="alert"><?= e($errorCrear('duracion_minutos')) ?></p>
              <?php endif; ?>
            </div>

            <div class="campo campo--check">
              <label class="check-linea">
                <input type="checkbox" name="activo" value="1" <?= $activoCrear ? 'checked' : '' ?>>
                <span>Activo</span>
              </label>
            </div>

            <div class="panel-form__acciones popup__acciones">
              <button type="submit" class="boton boton--primario">Guardar servicio</button>
            </div>
          </form>
        </div>
      </div>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
