<?php
/** @var array $empresa */
$nombre = trim((string) ($empresa['nombre'] ?? 'MDR Nails'));
?>
      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">1. Qué son las cookies</h2>
        <p class="legal-texto">Las cookies son pequeños archivos que el sitio web guarda en el navegador para que la web funcione correctamente. Esta web utiliza únicamente cookies técnicas.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">2. Cookies que utiliza esta web</h2>
        <p class="legal-texto">Esta web solo utiliza las siguientes cookies técnicas:</p>
        <div class="legal-tabla-wrap">
          <table class="legal-tabla">
            <thead>
              <tr>
                <th>Nombre</th>
                <th>Finalidad</th>
                <th>Duración</th>
                <th>Quién la usa</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><code>PHPSESSID</code></td>
                <td>Mantener la sesión técnica necesaria para el funcionamiento de la web y la protección de formularios (por ejemplo, la reserva).</td>
                <td>De sesión (se elimina al cerrar el navegador).</td>
                <td>Parte pública y panel</td>
              </tr>
              <tr>
                <td><code>mdr_recordar</code></td>
                <td>Mantener la sesión iniciada en el panel en ese dispositivo cuando la persona usuaria marca la opción "Mantener la sesión iniciada 14 días".</td>
                <td>14 días.</td>
                <td>Solo panel (no se crea en la reserva pública)</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">3. Cookies de analítica o publicidad</h2>
        <p class="legal-texto">Esta web no utiliza cookies de analítica, publicidad ni de terceros con fines de seguimiento. Por eso no se muestra ningún banner de cookies.</p>
      </section>

      <section class="legal-seccion">
        <h2 class="legal-seccion__titulo">4. Cómo gestionarlas</h2>
        <p class="legal-texto">Puedes borrar o bloquear las cookies desde la configuración de tu navegador. Si bloqueas la cookie técnica de sesión, algunas funciones de la web (como la reserva o el acceso al panel) pueden no funcionar correctamente.</p>
      </section>
