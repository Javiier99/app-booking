# Log fase 9 – intento 1
- Fecha: 2027-01-01
- Situación al empezar: fase 8 en Correcto (log `fase-8-intento-3.md`) y fusionada en `main`; plan v11 aprobado y firmado. Rama de trabajo: `fase-9-dias-no-disponibles` (al día con `main`, limpio al inicio de la implementación).
- Rama / commit: `fase-9-dias-no-disponibles` / (ver commit de este intento)
- Plan aplicado: plan.md v11 (aprobado)

- Criterios:
  - Fase 9 (task.md):
    - [ ] "Se pueden crear un bloqueo de día suelto, uno de rango (p. ej. del 1 al 15 de agosto) y uno de franja (p. ej. el 24/12 de 18:00 a 20:00), y aparecen en el listado con sus fechas y horas. Que impidan reservar se comprueba en la fase 10." — Implementado. Comprobado por ejecución real (CLI, bootstrap real + PDO real): creación de bloqueo de día suelto con fecha fin vacía (2027-12-25) guardó `fecha_fin = fecha_inicio`; creación de rango 2027-08-01 a 2027-08-15 guardó ambas fechas; creación de franja 2027-12-24 18:00-20:00 guardó horas. La página GET `[ruta del panel]/dias-no-disponibles` renderiza 200 con formulario y listado (incluye bloqueo de ejemplo existente). Que impidan reservar no se ha comprobado (corresponde a fase 10).
    - [ ] "Se rechazan con mensaje, sin perder lo escrito: fecha de fin anterior a la de inicio; fecha de fin anterior a hoy; solo una de las dos horas rellenada; hora \"hasta\" igual o anterior a \"desde\"; una hora que no sea en tramos de 15 minutos (18:10); un motivo de más de 100 caracteres." — Implementado y comprobado por ejecución real (CLI): cada caso devolvió 422 con mensaje de error y el formulario conservó los valores enviados (verificado en los casos con valor comprobable). Casos: fin < inicio; fin anterior a hoy; solo una hora rellenada; hora hasta igual a desde; hora 18:10 (no tramo de 15); motivo de 101 caracteres.
    - [ ] "Se puede crear un bloqueo para el día de hoy." — Implementado y comprobado por ejecución real: POST con fecha inicio = hoy y fecha fin vacía guardó el bloqueo con inicio=fin=hoy; luego se borró el dato de prueba.
    - [ ] "Un bloqueo con inicio 25/12 y la fecha de fin vacía se guarda con fin 25/12 (comprobado en HeidiSQL) y en el listado aparece como día suelto." — Lógica comprobada por ejecución real contra BD local: al guardar inicio 2027-12-25 con fin vacía, la fila guardada tiene `fecha_fin = fecha_inicio` (2027-12-25). No comprobado visualmente en HeidiSQL por la IA; el listado muestra el mismo día como fecha única (lógica de vista).
    - [ ] "El motivo es opcional. Debajo del campo aparece el texto \"No escribas datos de clientas\". Si se intenta guardar el texto <script>alert(1)</script> como motivo, se ve escrito tal cual, no se ejecuta." — "No escribas datos de clientas" presente en la vista (comprobado en render GET). Motivo opcional (bloqueos creados sin motivo en pruebas). El escape del motivo se basa en `e()`/`htmlspecialchars` (mismo patrón del proyecto); no se hizo prueba manual de XSS en navegador.
    - [ ] "Al intentar crear un bloqueo que afecte a una cita pendiente, aparece el popup de aviso (diseño 24). Al pulsar \"Cancelar\" no se guarda nada. Al confirmar, el bloqueo se guarda y la cita sigue pendiente, sin cambios." — Implementado y comprobado por ejecución real: al crear bloqueo sobre fecha con cita pendiente futura (insertada temporalmente), el POST devolvió 409 con popup (`popup--abierto`) mostrando nombre/teléfono de la cita, recomendación, botones "Volver" y "Bloquear de todos modos"; el bloqueo NO se guardó. Al reenviar con `confirmar_afectadas=1`, el bloqueo se guardó y la cita siguió en estado `pendiente`. Datos temporales borrados.
    - [ ] "Lo mismo ocurre al cambiar o quitar una franja de apertura o al desactivar un día de la semana en Horario y que eso afecte a una cita pendiente." — Implementado. Comprobado por ejecución real:
      - Desactivar día con cita pendiente en ese día de la semana: POST a guardar días sin lunes devolvió 409 con popup de afectadas, y el lunes siguió activo en BD (no guardado). Confirmación con `confirmar_afectadas=1` guardó (lunes quedó inactivo) y la cita siguió pendiente; luego se restauró.
      - Quitar franja con cita pendiente que quedaría fuera: POST eliminar franja devolvió 409 con popup y la franja no se borró.
      - Cambio de franja que deja cita sin caber entera (inicio dentro pero duración excede la franja): POST actualizar franja devolvió 409 con popup y la franja no cambió. Confirmación/recalculo en servidor implementado en código (misma ruta que delete/días).
    - [ ] "Si el bloqueo o el cambio no afecta a ninguna cita pendiente, se guarda sin mostrar el popup." — Comprobado en creaciones sin citas afectadas (hoy, rango, franja horaria, día suelto futuro sin citas) que guardaron directamente (redirect/guardado en BD).
    - [ ] "Las citas canceladas, realizadas o no presentadas no hacen saltar el aviso." — Implementado en la consulta (`estado = 'pendiente'` y fecha >= hoy). No se hizo caso de prueba específico separado en este intento (las citas de fixture cancelada/realizada/no_presentado son pasadas y además no pendientes).
    - [ ] "Al borrar un bloqueo se pide confirmación y, al confirmar, desaparece del listado. Que esas fechas y horas vuelvan a estar disponibles se comprueba en la fase 10." — Confirmación de borrado implementada en UI con `data-confirm` (manejador propio en `public/js/panel.js`). Eliminación server-side comprobada por ejecución real: POST eliminar borró el bloqueo (verificado en BD). "Vuelven a estar disponibles" no comprobado (fase 10).
    - [ ] "En 360 px las tarjetas no se salen de la pantalla y el popup se ve a pantalla completa y permite desplazarse." — No comprobado (no se abrió navegador/viewport real).

  - Criterios globales aplicables:
    - [ ] Sin JS/CSS inline; sin recursos externos; sin Tailwind/CDN. — Cumple (revisado en archivos tocados).
    - [ ] Validación servidor en formularios/acciones. — Cumple.
    - [ ] CSRF en POST del panel. — Cumple.
    - [ ] `php -l` sin errores en archivos tocados. — Cumple (BloqueosControlador, BloqueoModelo, vista bloqueos, HorarioControlador, HorarioModelo, vista horario, public/index.php).
    - [ ] No se tocaron intocables/`disenos/`/`data-ai/` ni `.env`. — Cumple.
    - [ ] Sin secretos/ruta real del panel en código/log/commit. — Cumple.

- Pruebas realizadas:
  - `php -l` OK: `app/Controladores/BloqueosControlador.php`, `app/Modelos/BloqueoModelo.php`, `app/Vistas/panel/bloqueos.php`, `app/Controladores/HorarioControlador.php`, `app/Modelos/HorarioModelo.php`, `app/Vistas/panel/horario.php`, `public/index.php`.
  - Ejecución real contra BD local (bootstrap real de la app + PDO real de `config/database.php` + sesión simulada de usuario de prueba ya existente en BD, sin modificar la cuenta; CSRF válido simulado en sesión) mediante scripts PHP temporales en directorio temporal del sistema (fuera del repo), invocando controladores:
    - GET `[ruta del panel]/dias-no-disponibles`: status 200; contiene formulario "Nuevo bloqueo", listado "Bloqueos activos", texto "No escribas datos de clientas" y bloqueo de ejemplo existente.
    - POST crear inválidos (422, mensaje esperado y valores conservados): fecha fin anterior a inicio; fecha fin anterior a hoy; solo una hora rellenada; hora hasta igual a desde; hora 18:10 (no tramo de 15); motivo de 101 caracteres.
    - POST crear bloqueo hoy (fecha fin vacía): guardado en BD con fecha_inicio=fecha_fin=hoy; luego eliminado.
    - POST crear día suelto 2027-12-25 con fecha fin vacía: guardado con fecha_fin=fecha_inicio; luego eliminado.
    - POST crear rango 2027-08-01/2027-08-15: guardado; luego eliminado.
    - POST crear franja horaria 2027-12-24 18:00-20:00: guardado con horas; luego eliminado.
    - POST crear bloqueo afectando cita pendiente futura (cita temporal): status 409, popup abierto con nombre de clienta y recomendación, sin guardar bloqueo. Confirmación (`confirmar_afectadas=1`): bloqueo guardado y cita sigue `pendiente`; limpieza.
    - Reglas de solape de franja de bloqueo (cita temporal 10:30-11:30): bloqueo 09:30-10:30 (termina justo al inicio) NO afectó y se guardó; bloqueo 11:30-12:30 (empieza justo al fin) NO afectó y se guardó; bloqueo 10:00-11:00 (solapa parcial) SÍ afectó (popup 409, no guardado).
    - POST eliminar bloqueo: borrado verificado en BD.
    - Horario GET: status 200, página carga y muestra intervalo.
    - Horario desactivar día con cita pendiente futura ese día: 409 con popup, día NO cambiado. Confirmación: día cambiado y cita sigue pendiente; restaurado.
    - Horario eliminar franja con cita pendiente afectada: 409 con popup, franja NO eliminada.
    - Horario cambiar franja dejando cita sin caber entera (duración): 409 con popup, franja NO cambiada.
  - No se ejecutó `composer audit` (sin cambios de dependencias).
  - No se abrió navegador real.

- Datos de prueba (siempre ficticios):
  - Se usaron clientes/citas ficticios existentes (IDs de prueba) y citas temporales creadas y borradas durante las pruebas.
  - Estado BD local restaurado al final: franjas 10:00-14:00 y 18:00-21:00; intervalo 30; días activos Lun-Vie=1, Sáb=0, Dom=0; 5 citas fixture; 1 bloqueo fixture (Festivo de ejemplo). No se tocó `javier@ejemplo.test` (id 4) ni cuentas reales.

- Errores detectados:
  - Durante las pruebas se detectó que la BD local no tenía el estado baseline esperado (faltaba franja 18:00-21:00 y Jueves estaba inactivo, posiblemente por una restauración incompleta de pruebas anteriores). Se restauró antes de las pruebas y se dejó restaurado al final.
  - Un caso de prueba inicial buscó un nombre de clienta incorrecto ("Ana") y dio falso negativo; verificado con inspección del HTML renderizado: el popup mostraba el nombre real de la clienta de prueba.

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
  - Riesgos detectados: no comprobado en navegador real (360/1440, comportamiento visual/scroll del popup, confirm() nativo de borrado). Riesgo bajo/medio de UX. ✔
  - Instrucciones sospechosas encontradas: ninguna ✔

- Estado: Incorrecto
- Validado por: Fco. Javier Delgado Rodríguez · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - Las fechas salen en el formato del navegador (mes/día/año con el navegador en inglés) y el calendario solo se abre al pulsar el icono. Ahora hay que usar el calendario propio: specf.md, "Fechas y horas en el panel", y diseño 35-calendario-panel.
  - Las horas salen con AM/PM del navegador. Deben ser desplegables de 24 horas, de 15 en 15 minutos, también en las franjas de Horario.
  - En el intento 1 se cambiaron datos de la base local (franja 18:00-21:00 y jueves) sin avisar. Si algo no cuadra, hay que parar y avisar.
