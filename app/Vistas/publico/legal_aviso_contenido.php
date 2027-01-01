<?php
/** @var array $empresa */
$nombre = trim((string) ($empresa['nombre'] ?? ''));
$nif = trim((string) ($empresa['nif'] ?? ''));
$direccion = trim((string) ($empresa['direccion'] ?? ''));
$email = trim((string) ($empresa['email'] ?? ''));
$telefono = trim((string) ($empresa['telefono'] ?? ''));
?>
      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">1. Titular del sitio web</h2>
        <p class="legal-texto">En cumplimiento de la normativa aplicable, se informa de los datos del titular de este sitio web:</p>
        <ul class="legal-lista">
          <li><strong>Titular / nombre comercial:</strong> <?= e($nombre !== '' ? $nombre : '—') ?></li>
          <?php if ($nif !== ''): ?>
            <li><strong>NIF/DNI:</strong> <?= e($nif) ?></li>
          <?php endif; ?>
          <li><strong>Dirección:</strong> <?= e($direccion !== '' ? $direccion : '—') ?></li>
          <li><strong>Email:</strong> <?= e($email !== '' ? $email : '—') ?></li>
          <li><strong>Teléfono:</strong> <?= e($telefono !== '' ? $telefono : '—') ?></li>
        </ul>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">2. Objeto</h2>
        <p class="legal-texto">Este sitio web ofrece información sobre los servicios de <?= e($nombre !== '' ? $nombre : 'el negocio') ?> y permite solicitar citas en línea.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">3. Uso del sitio web</h2>
        <p class="legal-texto">La persona usuaria se compromete a utilizar este sitio web de forma lícita y a no realizar actividades que puedan dañar, sobrecargar o deteriorar el servicio.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">4. Propiedad intelectual</h2>
        <p class="legal-texto">Los contenidos, textos, imágenes y elementos gráficos de este sitio web son titularidad de su responsable o se utilizan con la autorización correspondiente. No se permite su reproducción sin autorización.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">5. Responsabilidad</h2>
        <p class="legal-texto">El titular no se hace responsable del mal uso del sitio web por parte de la persona usuaria ni de incidencias derivadas de causas ajenas al servicio.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">6. Contacto</h2>
        <p class="legal-texto">Para cualquier consulta relacionada con este sitio web puedes escribir a <a class="enlace-inline" href="mailto:<?= e($email) ?>"><?= e($email !== '' ? $email : 'el email de contacto del titular') ?></a>.</p>
      </section>
