<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var array $franjas */
/** @var array $ajustes */
/** @var array $dias */
/** @var array|null $franjaEditar */
/** @var string $mensaje */
/** @var string $error */
/** @var array $erroresFranja */
/** @var string $errorFranja */
/** @var array $erroresFranjaEditar */
/** @var string $errorFranjaEditar */
/** @var array $franjaNueva */
/** @var string $avisoAfectadas */
/** @var array $citasAfectadas */
/** @var int|null $confirmarFranjaId */
/** @var string $confirmarAccion */
/** @var array|null $diasOverride */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';

$intervaloActual = (int) ($ajustes['intervalo_minutos'] ?? 30);
if (!in_array($intervaloActual, [15, 30], true)) { $intervaloActual = 30; }

$valorNueva = static function (string $campo) use ($franjaNueva): string {
    $v = (string) ($franjaNueva[$campo] ?? '');
    return substr($v, 0, 5);
};
$errorNueva = static function (string $campo) use ($erroresFranja): string {
    return isset($erroresFranja[$campo]) ? (string) $erroresFranja[$campo] : '';
};
$valorEditar = static function (string $campo) use ($franjaEditar): string {
    if (!is_array($franjaEditar)) return '';
    $v = (string) ($franjaEditar[$campo] ?? '');
    return substr($v, 0, 5);
};
$errorEditar = static function (string $campo) use ($erroresFranjaEditar): string {
    return isset($erroresFranjaEditar[$campo]) ? (string) $erroresFranjaEditar[$campo] : '';
};
$opcionesHora = static function (string $seleccionada): string {
    $html = '<option value="">Selecciona una hora</option>';
    for ($h = 0; $h < 24; $h++) {
        for ($m = 0; $m < 60; $m += 15) {
            $valor = sprintf('%02d:%02d', $h, $m);
            $sel = ($seleccionada === $valor) ? ' selected' : '';
            $html .= '<option value="' . $valor . '"' . $sel . '>' . $valor . '</option>';
        }
    }
    return $html;
};
$popupAfectadasAbierto = $avisoAfectadas !== '' && $citasAfectadas !== [] && $confirmarAccion !== '';
?>
      <div class="panel-cabecera-pagina">
        <div>
          <h1 class="panel-titulo">Horario</h1>
          <p class="panel-texto">Configura las franjas de apertura, el intervalo de las horas de inicio y los días que abre el salón.</p>
        </div>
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

      <div class="horario-layout">
        <section class="panel-tarjeta" aria-labelledby="titulo-franjas">
          <h2 class="tarjeta__titulo" id="titulo-franjas">Franjas de apertura</h2>
          <p class="panel-texto">Las franjas son las mismas para todos los días abiertos. Usa horas en tramos de 15 minutos.</p>

          <?php if ($franjas === []): ?>
            <p class="panel-texto">Todavía no hay franjas de apertura.</p>
          <?php else: ?>
            <div class="horario-franjas">
              <?php foreach ($franjas as $franja): ?>
                <?php
                  $idFranja = (int) ($franja['id_franja'] ?? 0);
                  $ini = substr((string) ($franja['hora_inicio'] ?? ''), 0, 5);
                  $fin = substr((string) ($franja['hora_fin'] ?? ''), 0, 5);
                  $editandoEsta = is_array($franjaEditar) && (int) ($franjaEditar['id_franja'] ?? 0) === $idFranja;
                ?>
                <div class="horario-franja<?= $editandoEsta ? ' horario-franja--editando' : '' ?>">
                  <div class="horario-franja__info">
                    <span class="horario-franja__horas"><?= e($ini) ?> - <?= e($fin) ?></span>
                  </div>
                  <div class="horario-franja__acciones">
                    <a class="boton boton--secundario boton--pequeno" href="<?= e($rutaAdmin . '/horario?editar_franja=' . $idFranja) ?>">Editar</a>
                    <form method="post" action="<?= e($rutaAdmin . '/horario/franjas/eliminar') ?>" class="form-inline">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="id_franja" value="<?= e((string) $idFranja) ?>">
                      <button type="submit" class="boton boton--secundario boton--pequeno">Quitar</button>
                    </form>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <div class="horario-bloque-form">
            <h3 class="tarjeta__subtitulo"><?= is_array($franjaEditar) ? 'Editar franja' : 'Añadir franja' ?></h3>

            <?php if (is_array($franjaEditar)): ?>
              <?php if ($errorFranjaEditar !== ''): ?>
                <div class="login-error" role="alert"><p class="login-error__texto"><?= e($errorFranjaEditar) ?></p></div>
              <?php endif; ?>
              <form method="post" action="<?= e($rutaAdmin . '/horario/franjas/actualizar') ?>" class="login-formulario panel-form horario-form-franja" data-validar novalidate>
                <?= csrf_campo() ?>
                <input type="hidden" name="id_franja" value="<?= e((string) $franjaEditar['id_franja']) ?>">
                <div class="horario-form-franja__campos">
                  <div class="campo">
                    <label class="campo__etiqueta" for="editar-hora-inicio">Hora inicio</label>
                    <select class="campo-texto<?= $errorEditar('hora_inicio') !== '' ? ' campo-texto--error' : '' ?>" id="editar-hora-inicio" name="hora_inicio" required data-label="La hora de inicio">
                      <?= $opcionesHora($valorEditar('hora_inicio')) ?>
                    </select>
                    <?php if ($errorEditar('hora_inicio') !== ''): ?><p class="campo__error" role="alert"><?= e($errorEditar('hora_inicio')) ?></p><?php endif; ?>
                  </div>
                  <div class="campo">
                    <label class="campo__etiqueta" for="editar-hora-fin">Hora fin</label>
                    <select class="campo-texto<?= $errorEditar('hora_fin') !== '' ? ' campo-texto--error' : '' ?>" id="editar-hora-fin" name="hora_fin" required data-label="La hora de fin" data-mayor-que="#editar-hora-inicio">
                      <?= $opcionesHora($valorEditar('hora_fin')) ?>
                    </select>
                    <?php if ($errorEditar('hora_fin') !== ''): ?><p class="campo__error" role="alert"><?= e($errorEditar('hora_fin')) ?></p><?php endif; ?>
                  </div>
                </div>
                <div class="panel-form__acciones horario-form-franja__acciones">
                  <button type="submit" class="boton boton--primario">Guardar cambios</button>
                  <a class="boton boton--secundario" href="<?= e($rutaAdmin . '/horario') ?>">Cancelar</a>
                </div>
              </form>
            <?php else: ?>
              <?php if ($errorFranja !== ''): ?>
                <div class="login-error" role="alert"><p class="login-error__texto"><?= e($errorFranja) ?></p></div>
              <?php endif; ?>
              <form method="post" action="<?= e($rutaAdmin . '/horario/franjas/guardar') ?>" class="login-formulario panel-form horario-form-franja" data-validar novalidate>
                <?= csrf_campo() ?>
                <div class="horario-form-franja__campos">
                  <div class="campo">
                    <label class="campo__etiqueta" for="nueva-hora-inicio">Hora inicio</label>
                    <select class="campo-texto<?= $errorNueva('hora_inicio') !== '' ? ' campo-texto--error' : '' ?>" id="nueva-hora-inicio" name="hora_inicio" required data-label="La hora de inicio">
                      <?= $opcionesHora($valorNueva('hora_inicio')) ?>
                    </select>
                    <?php if ($errorNueva('hora_inicio') !== ''): ?><p class="campo__error" role="alert"><?= e($errorNueva('hora_inicio')) ?></p><?php endif; ?>
                  </div>
                  <div class="campo">
                    <label class="campo__etiqueta" for="nueva-hora-fin">Hora fin</label>
                    <select class="campo-texto<?= $errorNueva('hora_fin') !== '' ? ' campo-texto--error' : '' ?>" id="nueva-hora-fin" name="hora_fin" required data-label="La hora de fin" data-mayor-que="#nueva-hora-inicio">
                      <?= $opcionesHora($valorNueva('hora_fin')) ?>
                    </select>
                    <?php if ($errorNueva('hora_fin') !== ''): ?><p class="campo__error" role="alert"><?= e($errorNueva('hora_fin')) ?></p><?php endif; ?>
                  </div>
                </div>
                <div class="panel-form__acciones">
                  <button type="submit" class="boton boton--primario">Añadir franja</button>
                </div>
              </form>
            <?php endif; ?>
          </div>
        </section>

        <section class="panel-tarjeta" aria-labelledby="titulo-intervalo">
          <h2 class="tarjeta__titulo" id="titulo-intervalo">¿Cada cuánto pueden empezar las citas?</h2>
          <p class="panel-texto">Son las horas que verán las clientas al reservar en la web. Por ejemplo, con la franja de 10:00 a 14:00: cada 30 minutos verán 10:00, 10:30, 11:00…; cada 15 minutos verán 10:00, 10:15, 10:30… Solo salen las horas en las que la cita cabe entera. No afecta a las citas que crees desde el panel.</p>
          <form method="post" action="<?= e($rutaAdmin . '/horario/intervalo') ?>" class="login-formulario panel-form">
            <?= csrf_campo() ?>
            <div class="campo">
              <label class="campo__etiqueta" for="intervalo-minutos">Intervalo</label>
              <select class="campo-texto" id="intervalo-minutos" name="intervalo_minutos">
                <option value="30" <?= $intervaloActual === 30 ? 'selected' : '' ?>>Cada 30 minutos</option>
                <option value="15" <?= $intervaloActual === 15 ? 'selected' : '' ?>>Cada 15 minutos</option>
              </select>
            </div>
            <div class="panel-form__acciones">
              <button type="submit" class="boton boton--primario">Guardar intervalo</button>
            </div>
          </form>
        </section>

        <section class="panel-tarjeta" aria-labelledby="titulo-dias">
          <h2 class="tarjeta__titulo" id="titulo-dias">Días de la semana</h2>
          <p class="panel-texto">Marca los días en los que el salón abre.</p>
          <form method="post" action="<?= e($rutaAdmin . '/horario/dias') ?>" class="login-formulario panel-form">
            <?= csrf_campo() ?>
            <div class="horario-dias">
              <?php foreach ($dias as $dia): ?>
                <?php
                  $idDia = (int) ($dia['id_dia_semana'] ?? 0);
                  $nombreDia = (string) ($dia['nombre'] ?? '');
                  $activoDia = is_array($diasOverride) ? !empty($diasOverride[$idDia]) : ((int) ($dia['activo'] ?? 0) === 1);
                ?>
                <label class="horario-dia">
                  <input type="checkbox" name="dias_activos[]" value="<?= e((string) $idDia) ?>" <?= $activoDia ? 'checked' : '' ?>>
                  <span class="horario-dia__nombre"><?= e($nombreDia) ?></span>
                  <span class="pill <?= $activoDia ? 'pill--activa' : 'pill--inactiva' ?>"><?= $activoDia ? 'Abierto' : 'Cerrado' ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="panel-form__acciones">
              <button type="submit" class="boton boton--primario">Guardar días</button>
            </div>
          </form>
        </section>
      </div>

      <?php if ($popupAfectadasAbierto): ?>
        <div class="popup popup--abierto" id="popup-citas-afectadas" aria-hidden="false">
          <div class="popup__overlay" data-popup-cerrar></div>
          <div class="popup__panel popup__panel--afectadas" role="dialog" aria-modal="true" aria-labelledby="titulo-popup-afectadas">
            <div class="popup__cabecera">
              <div>
                <p class="popup__eyebrow">Aviso</p>
                <h2 class="tarjeta__titulo" id="titulo-popup-afectadas">Hay <?= e((string) count($citasAfectadas)) ?> cita<?= count($citasAfectadas) === 1 ? '' : 's' ?> pendiente<?= count($citasAfectadas) === 1 ? '' : 's' ?> afectada<?= count($citasAfectadas) === 1 ? '' : 's' ?></h2>
                <p class="panel-texto"><?= e($avisoAfectadas) ?></p>
              </div>
              <button type="button" class="popup__cerrar" data-popup-cerrar aria-label="Cerrar">✕</button>
            </div>

            <ul class="afectadas-lista">
              <?php foreach ($citasAfectadas as $citaA): ?>
                <?php
                  $nombreCA = trim((string) ($citaA['nombre'] ?? '') . ' ' . (string) ($citaA['apellido'] ?? ''));
                  $telCA = (string) ($citaA['telefono'] ?? '');
                  $fechaCA = (string) ($citaA['fecha'] ?? '');
                  $horaCA = substr((string) ($citaA['hora'] ?? ''), 0, 5);
                  $fechaFmt = $fechaCA;
                  $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fechaCA);
                  if ($dt instanceof DateTimeImmutable) {
                      $fechaFmt = $dt->format('d/m/Y');
                  }
                ?>
                <li class="afectadas-item">
                  <div class="afectadas-item__datos">
                    <span class="afectadas-item__nombre"><?= e($nombreCA !== '' ? $nombreCA : 'Cliente') ?></span>
                    <span class="afectadas-item__telefono"><?= e($telCA) ?></span>
                  </div>
                  <div class="afectadas-item__cita">
                    <span class="afectadas-item__fecha"><?= e($fechaFmt) ?></span>
                    <span class="afectadas-item__hora"><?= e($horaCA) ?></span>
                  </div>
                </li>
              <?php endforeach; ?>
            </ul>

            <p class="panel-texto panel-texto--aviso-popup">Te recomendamos hablar con las clientas para cambiar o cancelar sus citas. Las citas seguirán en pie hasta que las cambies.</p>

            <div class="popup__acciones popup__acciones--doble">
              <button type="button" class="boton boton--secundario" data-popup-cerrar>Volver</button>

              <?php if ($confirmarAccion === 'eliminar' && $confirmarFranjaId !== null): ?>
                <form method="post" action="<?= e($rutaAdmin . '/horario/franjas/eliminar') ?>">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="id_franja" value="<?= e((string) (int) $confirmarFranjaId) ?>">
                  <input type="hidden" name="confirmar_afectadas" value="1">
                  <button type="submit" class="boton boton--primario">Guardar de todos modos</button>
                </form>
              <?php elseif ($confirmarAccion === 'actualizar' && $confirmarFranjaId !== null && is_array($franjaEditar)): ?>
                <form method="post" action="<?= e($rutaAdmin . '/horario/franjas/actualizar') ?>">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="id_franja" value="<?= e((string) (int) $confirmarFranjaId) ?>">
                  <input type="hidden" name="hora_inicio" value="<?= e($valorEditar('hora_inicio')) ?>">
                  <input type="hidden" name="hora_fin" value="<?= e($valorEditar('hora_fin')) ?>">
                  <input type="hidden" name="confirmar_afectadas" value="1">
                  <button type="submit" class="boton boton--primario">Guardar de todos modos</button>
                </form>
              <?php elseif ($confirmarAccion === 'dias' && is_array($diasOverride)): ?>
                <form method="post" action="<?= e($rutaAdmin . '/horario/dias') ?>">
                  <?= csrf_campo() ?>
                  <?php foreach ($dias as $dia): ?>
                    <?php $idDia = (int) ($dia['id_dia_semana'] ?? 0); if (!empty($diasOverride[$idDia])): ?>
                      <input type="hidden" name="dias_activos[]" value="<?= e((string) $idDia) ?>">
                    <?php endif; ?>
                  <?php endforeach; ?>
                  <input type="hidden" name="confirmar_afectadas" value="1">
                  <button type="submit" class="boton boton--primario">Guardar de todos modos</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
