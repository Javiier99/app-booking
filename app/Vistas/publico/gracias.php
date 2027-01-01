<?php
/** @var array $empresa */
/** @var array|null $resumen */
/** @var bool $mailConfigurado */

$nombreEmpresa = (string) ($empresa['nombre'] ?? 'MDR Nails');
$whatsappEmpresa = preg_replace('/\D+/', '', (string) ($empresa['whatsapp'] ?? ''));
$whatsappEmpresa = is_string($whatsappEmpresa) ? $whatsappEmpresa : '';
$telefonoEmpresa = trim((string) ($empresa['telefono'] ?? ''));
$tituloPagina = $nombreEmpresa . ' | Reserva confirmada';
$etiquetaDecorativa = '';
$tituloPrincipal = '';
$claseContenedor = 'contenedor-pagina--reserva';
$scriptsExtra = [];

function formatear_fecha_gracias(string $fecha): string {
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $fecha, new DateTimeZone('Europe/Madrid'));
    if (!$dt) { return $fecha; }
    $dias = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
    $meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    $diaSemana = $dias[(int) $dt->format('w')];
    $dia = (int) $dt->format('j');
    $mes = $meses[(int) $dt->format('n') - 1];
    $anio = $dt->format('Y');
    return ucfirst($diaSemana) . ' ' . $dia . ' de ' . $mes . ' de ' . $anio;
}

require __DIR__ . '/../plantillas/cabecera_publica.php';
?>
    <main class="gracias-principal" id="contenido-principal">
      <div class="gracias-bloque">
        <p class="reserva-intro__detalle"><?= e($nombreEmpresa) ?></p>
        <h1 class="gracias-titulo">Tu cita está reservada</h1>

        <?php if (is_array($resumen)): ?>
          <p class="gracias-texto">Gracias, <?= e((string) ($resumen['nombre'] ?? '')) ?>. Hemos recibido tu reserva.</p>

          <section class="gracias-tarjeta" aria-labelledby="resumen-cita-titulo">
            <h2 class="gracias-tarjeta__titulo" id="resumen-cita-titulo">Resumen de la cita</h2>

            <div class="gracias-linea">
              <span class="gracias-linea__etiqueta">Fecha</span>
              <span class="gracias-linea__valor"><?= e(formatear_fecha_gracias((string) ($resumen['fecha'] ?? ''))) ?></span>
            </div>
            <div class="gracias-linea">
              <span class="gracias-linea__etiqueta">Hora</span>
              <span class="gracias-linea__valor"><?= e((string) ($resumen['hora'] ?? '')) ?></span>
            </div>
            <div class="gracias-linea">
              <span class="gracias-linea__etiqueta">Duración</span>
              <span class="gracias-linea__valor"><?= e((string) ($resumen['duracion_texto'] ?? '')) ?></span>
            </div>

            <div class="gracias-servicios">
              <p class="gracias-linea__etiqueta">Servicios</p>
              <ul class="gracias-servicios__lista">
                <?php foreach ((array) ($resumen['servicios'] ?? []) as $servicio): ?>
                  <?php
                    $precio = number_format((float) ($servicio['precio'] ?? 0), 2, ',', '.');
                  ?>
                  <li class="gracias-servicios__item">
                    <span class="gracias-servicios__nombre"><?= e((string) ($servicio['nombre'] ?? '')) ?></span>
                    <span class="gracias-servicios__precio"><?= e($precio) ?> €</span>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>

            <div class="gracias-total">
              <span class="gracias-total__etiqueta">Total</span>
              <span class="gracias-total__valor"><?= e(number_format((float) ($resumen['total'] ?? 0), 2, ',', '.')) ?> €</span>
            </div>
          </section>

          <div class="gracias-avisos">
            <p class="gracias-aviso">Te llegará un correo con los datos de la reserva.</p>
            <?php if ($mailConfigurado): ?>
              <p class="gracias-aviso gracias-aviso--suave">Si no lo ves, revisa la carpeta de spam.</p>
            <?php endif; ?>
          </div>

          <div class="gracias-acciones">
            <?php if ($whatsappEmpresa !== ''): ?>
              <a class="boton boton--primario" href="https://wa.me/<?= e($whatsappEmpresa) ?>" target="_blank" rel="noopener noreferrer">Hablar por WhatsApp</a>
            <?php endif; ?>
            <a class="boton boton--secundario" href="/">Volver al inicio</a>
          </div>

        <?php else: ?>
          <p class="gracias-texto">No hay ninguna reserva reciente para mostrar.</p>
          <div class="gracias-acciones">
            <a class="boton boton--primario" href="/">Hacer una reserva</a>
          </div>
        <?php endif; ?>
      </div>
    </main>
<?php require __DIR__ . '/../plantillas/pie_publico.php'; ?>
