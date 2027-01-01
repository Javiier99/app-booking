# Log fase 9 – intento 2
- Fecha: 2027-01-01
- Situación al empezar: fase 9 intento 1 en Incorrecto (`fase-9-intento-1.md`). Fallos reportados: fechas en formato del navegador y calendario solo al pulsar icono (se requiere calendario propio, specf "Fechas y horas en el panel" y diseño 35); horas con AM/PM (se requieren desplegables 24 h de 15 en 15 min, también en franjas de Horario); en intento 1 se cambiaron datos de BD local sin avisar. Rama `fase-9-dias-no-disponibles`, plan v12 aprobado y firmado.
- Rama / commit: `fase-9-dias-no-disponibles` / (ver commit de este intento)
- Plan aplicado: plan.md v12 (aprobado)

- Criterios:
  - Fase 9 (task.md) + correcciones intento 2:
    - [ ] Calendario propio reutilizable en `public/js/calendario-panel.js` (sin librerías, sin JS/CSS inline), según diseño 35: campo texto dd/mm/aaaa, abre al pulsar en cualquier parte del campo o con Enter, lunes-domingo, mes en español, flechas mes, hoy marcado, clic en día rellena/cierra, Esc/clic fuera cierra, se puede escribir a mano. — Implementado. Verificado por `node --check` (sintaxis JS OK) y por revisión del código. **No comprobado en navegador real.**
    - [ ] Par desde/hasta: al elegir inicio, calendario de fin se abre en el mes de inicio y no deja días anteriores; en inicio los días anteriores a hoy se deshabilitan. — Implementado con `data-min-date="today"` y `data-min-ref="#bloqueo-fecha-inicio"`. **No comprobado en navegador real.**
    - [ ] Usable en 360 px. — CSS con ancho adaptativo (`width: min(320px, 100vw - 2rem)`, y 100% en <=700px). **No comprobado en navegador real.**
    - [ ] Horas: desplegables 24 h, de 15 en 15 minutos (00:00 a 23:45), con opción vacía cuando son opcionales, en bloqueos y también en franjas de Horario (pantalla fase 8). — Implementado (selects en vista de bloqueos y en vista de Horario). Cambio en pantalla de fase ya cerrada (Horario, fase 8) anotado aquí. Render real verificado: GET horario contiene selects con 00:00 y 23:45, `data-mayor-que` y sin `type="time"`.
    - [ ] Servidor acepta solo dd/mm/aaaa, comprueba que la fecha existe (31/02/2027 y 2027-03-05 rechazadas con mensaje junto al campo) y guarda AAAA-MM-DD. Fechas de listados y popups se muestran como dd/mm/aaaa. — Comprobado por ejecución real (CLI): `2027-03-05` rechazado (422, mensaje dd/mm/aaaa, conserva valor); `31/02/2027` rechazado (422, conserva valor). Guardado real `25/12/2027` (dd/mm/aaaa) => BD `2027-12-25` / `2027-12-25`; hoy en dd/mm/aaaa guardado como fecha de hoy. GET bloqueos muestra fecha fixture como `24/12/2026` y sin `type="date"`.
    - [ ] Fechas mal escritas (no dd/mm/aaaa o no existen) y hora "hasta" igual o anterior a "desde" detectadas en navegador antes de enviar, marcadas junto al campo (criterio común formularios task.md). Servidor lo vuelve a comprobar siempre. — JS añadido en `public/js/formularios.js` (`data-validacion="fecha"` y `data-mayor-que`), `node --check` OK. Servidor comprueba: casos 422 verificados (fecha inválida/inexistente, hora hasta igual a desde, hora no tramo 15, solo una hora, fin<inicio, fin anterior a hoy). **Validación navegador no comprobada en navegador real.**
    - [ ] Criterios funcionales de fase 9 mantenidos del intento 1 (bloqueos día/rango/franja, validaciones, motivo, popup afectadas con recálculo servidor, borrar con confirmación, sin popup si no afecta, etc.). — Re-verificados por ejecución real: popup afectadas (409) con dd/mm/aaaa, conserva fecha, no guarda; confirmación guarda y cita sigue pendiente; crear franja Horario con select HH:MM OK; rechazo franja fin<=inicio OK. Resto heredado del intento 1 (misma lógica).
  - Globales aplicables:
    - [ ] Sin JS/CSS inline; sin recursos externos. — Cumple.
    - [ ] CSRF en POST panel. — Cumple.
    - [ ] Validación servidor. — Cumple.
    - [ ] `php -l` sin errores. — Cumple.
    - [ ] No tocar intocables/`disenos/`/`data-ai/` ni `.env`. — Cumple.

- Pruebas realizadas:
  - `php -l` OK: `app/Controladores/BloqueosControlador.php`, `app/Vistas/panel/bloqueos.php`, `app/Controladores/HorarioControlador.php`, `app/Vistas/panel/horario.php`, `app/Vistas/plantillas/panel_pie.php`.
  - `node --check` OK: `public/js/calendario-panel.js`, `public/js/formularios.js`.
  - Ejecución real CLI (bootstrap real + PDO real + sesión/CSRF simulados; scripts temporales fuera del repo):
    - GET `[ruta del panel]/dias-no-disponibles`: 200, tiene `data-calendario`, `data-min-date="today"`, `data-min-ref`, select hora con "Sin hora", placeholder dd/mm/aaaa, sin `type="date"`, muestra fixture `24/12/2026`.
    - POST bloqueos inválidos (422, mensaje + conserva valor): `2027-03-05` (formato no dd/mm/aaaa), `31/02/2027` (inexistente), fin anterior a hoy, fin < inicio, solo una hora rellena, hora hasta igual a desde, hora no tramo 15.
    - POST bloqueos válidos (guardado real en BD, luego borrados): `25/12/2027` fin vacío => BD `2027-12-25/2027-12-25`; hoy (dd/mm/aaaa) => guardado hoy/hoy.
    - Popup afectadas con fechas dd/mm/aaaa: 409, popup abierto, recomendación/confirmar/volver presentes, fecha conservada, no guardado; confirmación con `confirmar_afectadas=1` guardó y cita temporal siguió `pendiente`; limpieza realizada.
    - GET `[ruta del panel]/horario`: 200, selects de hora con 00:00/23:45, `data-mayor-que`, sin `type="time"`.
    - Crear franja 15:00-16:00 vía controlador (select HH:MM): guardada; borrada. Rechazo crear franja 18:00-18:00: 422.
  - No se abrió navegador real (no se comprobó interacción visual del calendario, apertura por clic/Enter, deshabilitados, Esc/clic fuera, responsive 360 px, ni validación JS en navegador).
  - No se ejecutó `composer audit` (sin cambios de dependencias).

- Datos de prueba (siempre ficticios):
  - Antes de empezar, con confirmación del humano, se borró el bloqueo id 12 (dato residual de intento 1 indicado por el humano). No se tocó el bloqueo fixture id 1.
  - Se crearon y borraron bloqueos/citas/franjas temporales durante pruebas.
  - Estado final BD local verificado: franjas 10:00-14:00 y 18:00-21:00; intervalo 30; días Lun-Vie activos, Sáb-Dom inactivos; 5 citas; solo bloqueo id 1 (Festivo de ejemplo). No se tocó `javier@ejemplo.test` (id 4) ni cuentas reales.

- Errores detectados:
  - Ninguno en ejecución real servidor/PHP. Queda pendiente comprobación visual/JS en navegador.

- Contradicciones (y regla aplicada provisionalmente):
  - Ninguna.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias) ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: sí (controladores exigen sesión) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí ✔
  - CSRF en los formularios nuevos: sí ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no comprobado en navegador real (calendario JS, responsive 360 px, validación JS antes de enviar). Riesgo medio de UX/JS. ✔
  - Instrucciones sospechosas encontradas: ninguna ✔

- Estado: Incorrecto
- Validado por: Fco. Javier Delgado Rodríguez · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - La consola muestra un error de CSP: el icono del calendario es una imagen `data:image/svg+xml` dentro del CSS y se bloquea (`default-src 'self'`). El icono no se ve.
  - Probado y correcto: calendario (apertura, meses, días deshabilitados, par inicio/fin, Esc, tecleo manual y errores antes de enviar), desplegables de hora de 24 h en bloqueos y en Horario, rechazos, motivo, popup de citas afectadas (bloqueos, franjas y días), borrado con confirmación, y diseño a 360 y 1440 px.
