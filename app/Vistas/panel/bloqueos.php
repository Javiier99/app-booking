<?php
/** @var array $empresa */
/** @var array $usuario */
/** @var string $tituloPagina */
/** @var string $seccionActiva */
/** @var string $rutaAdmin */
/** @var array $bloqueos */
/** @var string $mensaje */
/** @var string $error */
/** @var array $erroresBloqueo */
/** @var string $errorBloqueo */
/** @var array $bloqueoNuevo */
/** @var string $avisoAfectadas */
/** @var array $citasAfectadas */
/** @var string $confirmarAccion */

require dirname(__DIR__) . '/plantillas/panel_cabecera.php';

$val = static function (string $campo) use ($bloqueoNuevo): string {
    return (string) ($bloqueoNuevo[$campo] ?? '');
};
$err = static function (string $campo) use ($erroresBloqueo): string {
    return isset($erroresBloqueo[$campo]) ? (string) $erroresBloqueo[$campo] : '';
};
$popupAfectadasAbierto = $avisoAfectadas !== '' && $citasAfectadas !== [] && $confirmarAccion === 'crear';

$formatearFecha = static function (string $fecha): string {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha);
    return $dt instanceof DateTimeImmutable ? $dt->format('d/m/Y') : $fecha;
};
$formatearHora = static function (?string $hora): string {
    if ($hora === null || $hora === '') { return ''; }
    return substr($hora, 0, 5);
};
$opcionesHora = static function (string $seleccionada, bool $conVacia): string {
    $html = '';
    if ($conVacia) {
        $sel = $seleccionada === '' ? ' selected' : '';
        $html .= '<option value=""' . $sel . '>Sin hora</option>';
    }
    for ($h = 0; $h < 24; $h++) {
        for ($m = 0; $m < 60; $m += 15) {
            $valor = sprintf('%02d:%02d', $h, $m);
            $sel = ($seleccionada === $valor) ? ' selected' : '';
            $html .= '<option value="' . $valor . '"' . $sel . '>' . $valor . '</option>';
        }
    }
    return $html;
};
?>
      <div class="panel-cabecera-pagina">
        <div>
          <h1 class="panel-titulo">Días no disponibles</h1>
          <p class="panel-texto">Bloquea días sueltos, rangos o franjas horarias para que no se puedan reservar.</p>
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

      <div class="bloqueos-layout">
        <section class="panel-tarjeta" aria-labelledby="titulo-nuevo-bloqueo">
          <h2 class="tarjeta__titulo" id="titulo-nuevo-bloqueo">Nuevo bloqueo</h2>

          <?php if ($errorBloqueo !== ''): ?>
            <div class="login-error" role="alert">
              <p class="login-error__texto"><?= e($errorBloqueo) ?></p>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e($rutaAdmin . '/dias-no-disponibles/guardar') ?>" class="login-formulario panel-form" data-validar novalidate>
            <?= csrf_campo() ?>

            <div class="bloqueos-form__grid">
              <div class="campo">
                <label class="campo__etiqueta" for="bloqueo-fecha-inicio">Fecha de inicio</label>
                <input class="campo-texto campo-texto--fecha<?= $err('fecha_inicio') !== '' ? ' campo-texto--error' : '' ?>" id="bloqueo-fecha-inicio" name="fecha_inicio" type="text" required data-label="La fecha de inicio" data-validacion="fecha" data-calendario data-min-date="today" value="<?= e($val('fecha_inicio')) ?>" placeholder="dd/mm/aaaa">
                <?php if ($err('fecha_inicio') !== ''): ?><p class="campo__error" role="alert"><?= e($err('fecha_inicio')) ?></p><?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="bloqueo-fecha-fin">Fecha de fin (opcional)</label>
                <input class="campo-texto campo-texto--fecha<?= $err('fecha_fin') !== '' ? ' campo-texto--error' : '' ?>" id="bloqueo-fecha-fin" name="fecha_fin" type="text" data-label="La fecha de fin" data-validacion="fecha" data-calendario data-min-date="today" data-min-ref="#bloqueo-fecha-inicio" value="<?= e($val('fecha_fin')) ?>" placeholder="dd/mm/aaaa">
                <?php if ($err('fecha_fin') !== ''): ?><p class="campo__error" role="alert"><?= e($err('fecha_fin')) ?></p><?php endif; ?>
              </div>
            </div>

            <div class="bloqueos-form__grid">
              <div class="campo">
                <label class="campo__etiqueta" for="bloqueo-hora-desde">Hora desde (opcional)</label>
                <select class="campo-texto<?= $err('hora_desde') !== '' ? ' campo-texto--error' : '' ?>" id="bloqueo-hora-desde" name="hora_desde" data-label="La hora desde">
                  <?= $opcionesHora(substr($val('hora_desde'), 0, 5), true) ?>
                </select>
                <?php if ($err('hora_desde') !== ''): ?><p class="campo__error" role="alert"><?= e($err('hora_desde')) ?></p><?php endif; ?>
              </div>

              <div class="campo">
                <label class="campo__etiqueta" for="bloqueo-hora-hasta">Hora hasta (opcional)</label>
                <select class="campo-texto<?= $err('hora_hasta') !== '' ? ' campo-texto--error' : '' ?>" id="bloqueo-hora-hasta" name="hora_hasta" data-label="La hora hasta" data-mayor-que="#bloqueo-hora-desde">
                  <?= $opcionesHora(substr($val('hora_hasta'), 0, 5), true) ?>
                </select>
                <?php if ($err('hora_hasta') !== ''): ?><p class="campo__error" role="alert"><?= e($err('hora_hasta')) ?></p><?php endif; ?>
              </div>
            </div>
            <p class="panel-texto panel-texto--ayuda">Déjalas vacías para bloquear el día entero.</p>

            <div class="campo">
              <label class="campo__etiqueta" for="bloqueo-motivo">Motivo (opcional)</label>
              <input class="campo-texto<?= $err('motivo') !== '' ? ' campo-texto--error' : '' ?>" id="bloqueo-motivo" name="motivo" type="text" maxlength="100" data-label="El motivo" value="<?= e($val('motivo')) ?>" placeholder="Ej. Vacaciones, festivo o formación">
              <p class="campo__ayuda">No escribas datos de clientas.</p>
              <?php if ($err('motivo') !== ''): ?><p class="campo__error" role="alert"><?= e($err('motivo')) ?></p><?php endif; ?>
            </div>

            <div class="panel-form__acciones">
              <button type="submit" class="boton boton--primario">Bloquear</button>
            </div>
          </form>
        </section>

        <section class="panel-tarjeta" aria-labelledby="titulo-bloqueos-activos">
          <h2 class="tarjeta__titulo" id="titulo-bloqueos-activos">Bloqueos activos</h2>

          <?php if ($bloqueos === []): ?>
            <p class="panel-texto">No hay bloqueos creados.</p>
          <?php else: ?>
            <div class="bloqueos-lista">
              <?php foreach ($bloqueos as $bloqueo): ?>
                <?php
                  $idBloqueo = (int) ($bloqueo['id_bloqueo'] ?? 0);
                  $fi = (string) ($bloqueo['fecha_inicio'] ?? '');
                  $ff = (string) ($bloqueo['fecha_fin'] ?? '');
                  $hd = $formatearHora(isset($bloqueo['hora_desde']) ? (string) $bloqueo['hora_desde'] : '');
                  $hh = $formatearHora(isset($bloqueo['hora_hasta']) ? (string) $bloqueo['hora_hasta'] : '');
                  $motivo = (string) ($bloqueo['motivo'] ?? '');
                  $mismaFecha = $fi !== '' && $fi === $ff;
                  $rangoFechas = $mismaFecha ? $formatearFecha($fi) : ($formatearFecha($fi) . ' – ' . $formatearFecha($ff));
                  $rangoHoras = ($hd !== '' && $hh !== '') ? ($hd . ' – ' . $hh) : 'Día completo';
                ?>
                <article class="bloqueo-item">
                  <div class="bloqueo-item__datos">
                    <p class="bloqueo-item__fechas"><?= e($rangoFechas) ?></p>
                    <p class="bloqueo-item__horas"><?= e($rangoHoras) ?></p>
                    <p class="bloqueo-item__motivo"><?= $motivo !== '' ? e($motivo) : '<span class="bloqueo-item__motivo-vacio">Sin motivo</span>' ?></p>
                  </div>
                  <div class="bloqueo-item__acciones">
                    <form method="post" action="<?= e($rutaAdmin . '/dias-no-disponibles/eliminar') ?>" data-confirm="¿Seguro que quieres quitar este bloqueo?">
                      <?= csrf_campo() ?>
                      <input type="hidden" name="id_bloqueo" value="<?= e((string) $idBloqueo) ?>">
                      <button type="submit" class="boton boton--secundario boton--pequeno">Quitar bloqueo</button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </div>

      <?php if ($popupAfectadasAbierto): ?>
        <div class="popup popup--abierto" id="popup-citas-afectadas" aria-hidden="false">
          <div class="popup__overlay" data-popup-cerrar></div>
          <div class="popup__panel popup__panel--afectadas" role="dialog" aria-modal="true" aria-labelledby="titulo-popup-afectadas">
            <div class="popup__cabecera">
              <div>
                <p class="popup__eyebrow">Aviso</p>
                <h2 class="tarjeta__titulo" id="titulo-popup-afectadas">Hay <?= e((string) count($citasAfectadas)) ?> cita<?= count($citasAfectadas) === 1 ? '' : 's' ?> pendiente<?= count($citasAfectadas) === 1 ? '' : 's' ?> en estas fechas</h2>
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
                  $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fechaCA);
                  $fechaFmt = $dt instanceof DateTimeImmutable ? $dt->format('d/m/Y') : $fechaCA;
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
              <form method="post" action="<?= e($rutaAdmin . '/dias-no-disponibles/guardar') ?>">
                <?= csrf_campo() ?>
                <input type="hidden" name="fecha_inicio" value="<?= e($val('fecha_inicio')) ?>">
                <input type="hidden" name="fecha_fin" value="<?= e($val('fecha_fin')) ?>">
                <input type="hidden" name="hora_desde" value="<?= e(substr($val('hora_desde'), 0, 5)) ?>">
                <input type="hidden" name="hora_hasta" value="<?= e(substr($val('hora_hasta'), 0, 5)) ?>">
                <input type="hidden" name="motivo" value="<?= e($val('motivo')) ?>">
                <input type="hidden" name="confirmar_afectadas" value="1">
                <button type="submit" class="boton boton--primario">Bloquear de todos modos</button>
              </form>
            </div>
          </div>
        </div>
      <?php endif; ?>
<?php require dirname(__DIR__) . '/plantillas/panel_pie.php'; ?>
