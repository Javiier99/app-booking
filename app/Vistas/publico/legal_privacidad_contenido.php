<?php
/** @var array $empresa */
$nombre = trim((string) ($empresa['nombre'] ?? ''));
$nif = trim((string) ($empresa['nif'] ?? ''));
$direccion = trim((string) ($empresa['direccion'] ?? ''));
$email = trim((string) ($empresa['email'] ?? ''));
$telefono = trim((string) ($empresa['telefono'] ?? ''));
$whatsapp = trim((string) ($empresa['whatsapp'] ?? ''));
?>
      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">1. Responsable del tratamiento</h2>
        <p class="legal-texto">El responsable del tratamiento de los datos personales recogidos en esta web es:</p>
        <ul class="legal-lista">
          <li><strong>Nombre comercial:</strong> <?= e($nombre !== '' ? $nombre : '—') ?></li>
          <?php if ($nif !== ''): ?>
            <li><strong>NIF/DNI:</strong> <?= e($nif) ?></li>
          <?php endif; ?>
          <li><strong>Dirección:</strong> <?= e($direccion !== '' ? $direccion : '—') ?></li>
          <li><strong>Email de contacto:</strong> <?= e($email !== '' ? $email : '—') ?></li>
          <li><strong>Teléfono:</strong> <?= e($telefono !== '' ? $telefono : '—') ?></li>
          <?php if ($whatsapp !== ''): ?>
            <li><strong>WhatsApp:</strong> <?= e($whatsapp) ?></li>
          <?php endif; ?>
        </ul>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">2. Qué datos se recogen</h2>
        <p class="legal-texto">A través del formulario de reserva y del funcionamiento del servicio se pueden recoger los siguientes datos:</p>
        <ul class="legal-lista">
          <li>Nombre y apellido.</li>
          <li>Dirección de correo electrónico.</li>
          <li>Teléfono.</li>
          <li>Datos de la cita (fecha, hora, servicios solicitados y estado).</li>
          <li>Permisos de fotos (si se conceden o no).</li>
          <li>Fotos de la cita, solo si la clienta da su permiso para guardarlas.</li>
          <li>Dirección IP de la reserva, por motivos de seguridad y control de abuso.</li>
        </ul>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">3. Para qué se usan los datos</h2>
        <p class="legal-texto">Los datos se utilizan para:</p>
        <ul class="legal-lista">
          <li>Gestionar las citas solicitadas (crear, modificar, cancelar o atender la reserva).</li>
          <li>Enviar la confirmación de la cita.</li>
          <li>Enviar el recordatorio de la cita.</li>
          <li>Contactar con la clienta si es necesario por motivos relacionados con su cita.</li>
        </ul>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">4. Base legal</h2>
        <p class="legal-texto">La base legal para el tratamiento de los datos es la ejecución de la solicitud de reserva y la prestación del servicio solicitado por la clienta. Cuando la clienta marque permisos opcionales relacionados con fotos, la base legal será su consentimiento, que podrá retirar en cualquier momento.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">5. Cuánto tiempo se guardan</h2>
        <ul class="legal-lista">
          <li>Los datos de las clientas se anonimizan a los 3 años de su última cita.</li>
          <li>Las direcciones IP asociadas a reservas se borran a los 30 días.</li>
          <li>Las fotos se borran al retirar el permiso de registro o al anonimizar a la clienta.</li>
        </ul>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">6. Quién más trata los datos</h2>
        <p class="legal-texto">Los datos pueden ser tratados por el proveedor del hosting que aloja esta web, únicamente para prestar el servicio técnico necesario. No se ceden datos a terceros con fines comerciales.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">7. Derechos de la clienta</h2>
        <p class="legal-texto">La clienta puede ejercer sus derechos de acceso, rectificación, supresión, oposición, limitación del tratamiento y portabilidad escribiendo a <a class="enlace-inline" href="mailto:<?= e($email) ?>"><?= e($email !== '' ? $email : 'el email de contacto del responsable') ?></a>. También tiene derecho a reclamar ante la Agencia Española de Protección de Datos (AEPD).</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">8. Fotos de las citas</h2>
        <p class="legal-texto">Las fotos de las citas solo se guardan si la clienta da su permiso para ello. Estos permisos son opcionales y se pueden retirar en cualquier momento.</p>
        <ul class="legal-lista">
          <li><strong>Permiso de registro:</strong> permite guardar las fotos de la cita en la ficha de la clienta.</li>
          <li><strong>Permiso de uso en redes/web:</strong> solo se puede dar junto con el permiso de registro. Permite usar las fotos de forma anónima (sin nombre ni datos de contacto) en redes o en la web.</li>
          <li>Los dos permisos son opcionales y se pueden retirar.</li>
          <li>Las fotos se borran al retirar el permiso de registro o al anonimizar a la clienta.</li>
        </ul>
      </section>
