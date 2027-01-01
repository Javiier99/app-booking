<?php
/** @var array $empresa */
/** @var array $serviciosActivos */
/** @var int $franjaMasLarga */
/** @var array $valores */
/** @var array $errores */
/** @var string $mensajeGlobal */

$nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
$whatsappEmpresa = preg_replace('/\D+/', '', (string) ($empresa['whatsapp'] ?? ''));
$whatsappEmpresa = is_string($whatsappEmpresa) ? $whatsappEmpresa : '';
$tituloPagina = $nombreEmpresa . ' | Reserva tu cita';
$etiquetaDecorativa = '';
$tituloPrincipal = '';
$claseContenedor = 'contenedor-pagina--reserva';
$scriptsExtra = ['/js/reserva.js'];

$totalServicios = count($serviciosActivos);
$mostrarBotonVerTodos = $totalServicios > 8;
$valores = is_array($valores ?? null) ? $valores : [];
$errores = is_array($errores ?? null) ? $errores : [];
$mensajeGlobal = is_string($mensajeGlobal ?? null) ? $mensajeGlobal : '';
$valorNombre = (string) ($valores['nombre'] ?? '');
$valorApellido = (string) ($valores['apellido'] ?? '');
$valorEmail = (string) ($valores['email'] ?? '');
$valorTelefono = (string) ($valores['telefono'] ?? '');
$valorFecha = (string) ($valores['fecha'] ?? '');
$valorHora = (string) ($valores['hora'] ?? '');
$valorPrivacidad = (string) ($valores['privacidad'] ?? '') === '1';
$valorPermiteFicha = (string) ($valores['permite_fotos_ficha'] ?? '') === '1';
$valorPermiteWeb = (string) ($valores['permite_fotos_web'] ?? '') === '1';
$serviciosSeleccionados = is_array($valores['servicios'] ?? null) ? array_map('strval', $valores['servicios']) : [];

require __DIR__ . '/../plantillas/cabecera_publica.php';
?>
    <main class="reserva-principal" id="contenido-principal">
      <div class="reserva-intro">
        <p class="reserva-intro__detalle"><?= e($nombreEmpresa) ?></p>
        <h1 class="reserva-intro__titulo">Reserva tu cita</h1>
        <p class="reserva-intro__texto">Elige los servicios y la hora que mejor te venga. Te confirmaremos la reserva al instante.</p>
      </div>

      <form id="form-reserva" class="reserva-layout" action="/reservar" method="post" novalidate data-franja-max="<?= e((string) $franjaMasLarga) ?>" data-whatsapp="<?= e($whatsappEmpresa) ?>" data-fecha-min="<?= e((string) ($fechaMinReserva ?? '')) ?>" data-fecha-max="<?= e((string) ($fechaMaxReserva ?? '')) ?>" data-fecha-hoy="<?= e((string) ($fechaHoy ?? '')) ?>">
        <?= csrf_campo() ?>
        <div class="campo-hp" aria-hidden="true">
          <label for="empresa_web">Web</label>
          <input type="text" id="empresa_web" name="empresa_web" value="" tabindex="-1" autocomplete="off">
        </div>
        <input type="hidden" name="fecha" id="reserva-fecha" value="<?= e($valorFecha) ?>">
        <input type="hidden" name="hora" id="reserva-hora" value="<?= e($valorHora) ?>">

        <?php if ($mensajeGlobal !== ''): ?>
          <div class="reserva-mensaje-global reserva-mensaje-global--error" role="alert">
            <p class="reserva-mensaje-global__texto"><?= e($mensajeGlobal) ?></p>
          </div>
        <?php endif; ?>

        <div class="reserva-pasos">

          <section class="reserva-paso" aria-labelledby="paso-datos">
            <h2 class="reserva-paso__titulo" id="paso-datos"><span class="reserva-paso__numero">1</span> Tus datos</h2>
            <div class="reserva-paso__cuerpo">
              <div class="reserva-campos reserva-campos--dos">
                <div class="campo">
                  <label class="campo__etiqueta" for="nombre">Nombre</label>
                  <input class="campo-texto<?= isset($errores['nombre']) ? ' campo-texto--error' : '' ?>" id="nombre" name="nombre" type="text" autocomplete="given-name" required minlength="3" maxlength="100" data-label="Nombre" placeholder="Ej. Lucía" value="<?= e($valorNombre) ?>"<?= isset($errores['nombre']) ? ' aria-invalid="true"' : '' ?>>
                  <?php if (isset($errores['nombre'])): ?><p class="campo__error" role="alert"><?= e((string) $errores['nombre']) ?></p><?php endif; ?>
                </div>
                <div class="campo">
                  <label class="campo__etiqueta" for="apellido">Apellido</label>
                  <input class="campo-texto<?= isset($errores['apellido']) ? ' campo-texto--error' : '' ?>" id="apellido" name="apellido" type="text" autocomplete="family-name" required minlength="3" maxlength="100" data-label="Apellido" placeholder="Ej. Navarro" value="<?= e($valorApellido) ?>"<?= isset($errores['apellido']) ? ' aria-invalid="true"' : '' ?>>
                  <?php if (isset($errores['apellido'])): ?><p class="campo__error" role="alert"><?= e((string) $errores['apellido']) ?></p><?php endif; ?>
                </div>
              </div>
              <div class="reserva-campos reserva-campos--dos">
                <div class="campo">
                  <label class="campo__etiqueta" for="email">Email</label>
                  <div class="campo-icono">
                    <span class="campo-icono__icono" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" width="20" height="20"><path d="M4 7l8 6 8-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/></svg>
                    </span>
                    <input class="campo-texto campo-texto--con-icono<?= isset($errores['email']) ? ' campo-texto--error' : '' ?>" id="email" name="email" type="email" autocomplete="email" required maxlength="150" data-label="Email" data-validacion="email" placeholder="tucorreo@ejemplo.com" value="<?= e($valorEmail) ?>"<?= isset($errores['email']) ? ' aria-invalid="true"' : '' ?>>
                  </div>
                  <?php if (isset($errores['email'])): ?><p class="campo__error" role="alert"><?= e((string) $errores['email']) ?></p><?php endif; ?>
                </div>
                <div class="campo">
                  <label class="campo__etiqueta" for="telefono">Teléfono</label>
                  <div class="campo-icono">
                    <span class="campo-icono__icono" aria-hidden="true">
                      <svg viewBox="0 0 24 24" fill="none" width="20" height="20"><path d="M7 4h3l2 5-2 1c1 2 2.5 3.5 4.5 4.5l1-2 5 2v3c0 1-1 2-2 2-8 0-14.5-6.5-14.5-14.5 0-1 1-2 2-2h1z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <input class="campo-texto campo-texto--con-icono<?= isset($errores['telefono']) ? ' campo-texto--error' : '' ?>" id="telefono" name="telefono" type="tel" autocomplete="tel" inputmode="tel" required maxlength="20" data-label="Teléfono" data-validacion="telefono" placeholder="612 345 678" value="<?= e($valorTelefono) ?>"<?= isset($errores['telefono']) ? ' aria-invalid="true"' : '' ?>>
                  </div>
                  <?php if (isset($errores['telefono'])): ?><p class="campo__error" role="alert"><?= e((string) $errores['telefono']) ?></p><?php endif; ?>
                </div>
              </div>
            </div>
          </section>

          <section class="reserva-paso" aria-labelledby="paso-servicios">
            <h2 class="reserva-paso__titulo" id="paso-servicios"><span class="reserva-paso__numero">2</span> Servicios</h2>
            <div class="reserva-paso__cuerpo">
              <p class="reserva-paso__ayuda">Elige uno o varios servicios.</p>

              <div class="reserva-aviso reserva-aviso--oculto" id="aviso-no-cabe-servicios" role="status" aria-live="polite">
                <p class="reserva-aviso__texto" id="aviso-no-cabe-servicios-texto"></p>
                <a class="boton boton--secundario reserva-aviso__boton reserva-aviso__boton--oculto" id="aviso-no-cabe-servicios-wa" href="#" target="_blank" rel="noopener noreferrer">Hablar por WhatsApp</a>
              </div>
              <?php if (isset($errores['servicios'])): ?><p class="campo__error" role="alert"><?= e((string) $errores['servicios']) ?></p><?php endif; ?>

              <div class="servicios-lista" id="lista-servicios">
                <?php foreach ($serviciosActivos as $indice => $servicio): ?>
                  <?php
                    $idServicio = (int) ($servicio['id_servicio'] ?? 0);
                    $nombreServicio = (string) ($servicio['nombre'] ?? '');
                    $descripcionServicio = (string) ($servicio['descripcion'] ?? '');
                    $precioServicio = (float) ($servicio['precio'] ?? 0);
                    $duracionServicio = (int) ($servicio['duracion_minutos'] ?? 0);
                    $precioFormateado = number_format($precioServicio, 2, ',', '.') . ' €';
                    $horasDuracion = intdiv(max(0, $duracionServicio), 60);
                    $minDuracion = max(0, $duracionServicio) % 60;
                    if ($horasDuracion === 0) {
                        $duracionTexto = $minDuracion . ' min';
                    } elseif ($minDuracion === 0) {
                        $duracionTexto = $horasDuracion . ' h';
                    } else {
                        $duracionTexto = $horasDuracion . ' h ' . $minDuracion . ' min';
                    }
                    $esExtra = $indice >= 8;
                  ?>
                  <label class="servicio-opcion<?= $esExtra ? ' servicio-opcion--extra servicio-opcion--oculto' : '' ?>" data-servicio-extra="<?= $esExtra ? '1' : '0' ?>">
                    <input class="servicio-opcion__check" type="checkbox" name="servicios[]" value="<?= e((string) $idServicio) ?>" data-nombre="<?= e($nombreServicio) ?>" data-precio="<?= e(number_format($precioServicio, 2, '.', '')) ?>" data-duracion="<?= e((string) $duracionServicio) ?>"<?= in_array((string) $idServicio, $serviciosSeleccionados, true) ? ' checked' : '' ?>>
                    <span class="servicio-opcion__cuerpo">
                      <span class="servicio-opcion__cabecera">
                        <span class="servicio-opcion__nombre"><?= e($nombreServicio) ?></span>
                        <span class="servicio-opcion__precio"><?= e($precioFormateado) ?></span>
                      </span>
                      <?php if ($descripcionServicio !== ''): ?>
                        <span class="servicio-opcion__descripcion"><?= e($descripcionServicio) ?></span>
                      <?php endif; ?>
                      <span class="servicio-opcion__duracion">Duración: <?= e($duracionTexto) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>

              <?php if ($mostrarBotonVerTodos): ?>
                <button type="button" class="boton boton--secundario boton--bloque" id="btn-ver-servicios" data-total="<?= e((string) $totalServicios) ?>" data-expandido="0">
                  Ver todos los servicios (<?= e((string) $totalServicios) ?>)
                </button>
              <?php endif; ?>

              <p class="campo__error reserva-servicios-error" id="error-servicios" role="alert" aria-live="polite"></p>
            </div>
          </section>

          <section class="reserva-paso" aria-labelledby="paso-fecha-hora">
            <h2 class="reserva-paso__titulo" id="paso-fecha-hora"><span class="reserva-paso__numero">3</span> Fecha y hora</h2>
            <div class="reserva-paso__cuerpo">
              <div class="reserva-aviso reserva-aviso--oculto" id="aviso-no-cabe-horas" role="status" aria-live="polite">
                <p class="reserva-aviso__texto" id="aviso-no-cabe-horas-texto"></p>
                <a class="boton boton--secundario reserva-aviso__boton reserva-aviso__boton--oculto" id="aviso-no-cabe-horas-wa" href="#" target="_blank" rel="noopener noreferrer">Hablar por WhatsApp</a>
              </div>

              <p class="reserva-fecha-aviso" id="aviso-elegir-servicios">Elige primero los servicios para ver los días y horas disponibles.</p>

              <div class="reserva-calendario-horas" id="bloque-calendario-horas">
                <div class="calendario-publico" id="calendario-publico">
                  <div class="calendario-publico__cabecera">
                    <button type="button" class="calendario-publico__nav" id="cal-mes-anterior" aria-label="Mes anterior">
                      <svg viewBox="0 0 24 24" fill="none" width="20" height="20" aria-hidden="true"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <p class="calendario-publico__mes" id="cal-mes-label">Mes</p>
                    <button type="button" class="calendario-publico__nav" id="cal-mes-siguiente" aria-label="Mes siguiente">
                      <svg viewBox="0 0 24 24" fill="none" width="20" height="20" aria-hidden="true"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                  </div>
                  <div class="calendario-publico__semana" aria-hidden="true">
                    <span class="calendario-publico__dia-semana">L</span>
                    <span class="calendario-publico__dia-semana">M</span>
                    <span class="calendario-publico__dia-semana">X</span>
                    <span class="calendario-publico__dia-semana">J</span>
                    <span class="calendario-publico__dia-semana">V</span>
                    <span class="calendario-publico__dia-semana">S</span>
                    <span class="calendario-publico__dia-semana">D</span>
                  </div>
                  <div class="calendario-publico__rejilla" id="cal-rejilla" role="grid" aria-label="Calendario de disponibilidad"></div>
                  <p class="calendario-publico__leyenda" id="cal-leyenda">Los días disponibles se marcarán al elegir servicios.</p>
                </div>

                <div class="horas-disponibles" id="bloque-horas">
                  <p class="horas-disponibles__titulo">Horas disponibles</p>
                  <p class="horas-disponibles__fecha" id="horas-fecha-label"></p>
                  <p class="horas-disponibles__vacio" id="horas-vacio">Elige un día para ver las horas disponibles.</p>
                  <div class="horas-disponibles__lista" id="horas-lista" aria-label="Horas disponibles" role="radiogroup"></div>
                </div>
              </div>

              <p class="campo__error reserva-fecha-error" id="error-fecha-hora" role="alert" aria-live="polite"><?= isset($errores['fecha_hora']) ? e((string) $errores['fecha_hora']) : '' ?></p>
            </div>
          </section>
        </div>

        <aside class="reserva-resumen" aria-labelledby="titulo-resumen">
          <div class="reserva-resumen__tarjeta">
            <h2 class="reserva-resumen__titulo" id="titulo-resumen">Tu reserva</h2>

            <div class="reserva-resumen__bloque">
              <p class="reserva-resumen__etiqueta">Día y hora</p>
              <p class="reserva-resumen__valor" id="resumen-fecha-hora">Por elegir</p>
            </div>

            <div class="reserva-resumen__bloque">
              <p class="reserva-resumen__etiqueta">Servicios</p>
              <div class="reserva-resumen__servicios" id="resumen-servicios">
                <p class="reserva-resumen__vacio" id="resumen-servicios-vacio">Aún no has elegido servicios</p>
                <ul class="reserva-resumen__lista" id="resumen-servicios-lista"></ul>
              </div>
            </div>

            <div class="reserva-resumen__linea">
              <span class="reserva-resumen__etiqueta">Duración total</span>
              <span class="reserva-resumen__valor reserva-resumen__valor--dato" id="resumen-duracion">—</span>
            </div>

            <div class="reserva-resumen__total" aria-live="polite">
              <span class="reserva-resumen__total-label">Total</span>
              <span class="reserva-resumen__total-valor" id="resumen-total">0,00 €</span>
            </div>

            <div class="reserva-resumen__legal">
              <label class="campo-check">
                <input class="campo-check__input" type="checkbox" id="privacidad" name="privacidad" value="1" required data-label="Política de privacidad"<?= $valorPrivacidad ? ' checked' : '' ?>>
                <span class="campo-check__texto">He leído y acepto la <a class="enlace-inline" href="/politica-privacidad" target="_blank" rel="noopener noreferrer">política de privacidad</a></span>
              </label>
              <p class="campo__error" id="error-privacidad" role="alert" aria-live="polite"><?= isset($errores['privacidad']) ? e((string) $errores['privacidad']) : '' ?></p>

              <div class="reserva-resumen__fotos">
                <label class="campo-check">
                  <input class="campo-check__input" type="checkbox" id="permite_fotos_ficha" name="permite_fotos_ficha" value="1"<?= $valorPermiteFicha ? ' checked' : '' ?>>
                  <span class="campo-check__texto">Permito que el negocio guarde las fotos de esta cita y las añada a mi ficha de clienta</span>
                </label>
                <label class="campo-check campo-check--dependiente">
                  <input class="campo-check__input" type="checkbox" id="permite_fotos_web" name="permite_fotos_web" value="1"<?= $valorPermiteWeb ? ' checked' : '' ?>>
                  <span class="campo-check__texto">Quiero que las fotos de esta cita puedan usarse de forma anónima (sin mi nombre ni datos de contacto) en redes o en la web</span>
                </label>
              </div>
            </div>

            <button type="submit" class="boton boton--primario boton--bloque reserva-resumen__submit" id="btn-reservar">Reservar cita</button>
            <p class="reserva-resumen__nota">Al reservar aceptas que usemos tus datos para gestionar la cita.</p>
          </div>
        </aside>
      </form>
    </main>
<?php require __DIR__ . '/../plantillas/pie_publico.php'; ?>
