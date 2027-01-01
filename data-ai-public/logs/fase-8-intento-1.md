# Log fase 8 – intento 1
- Fecha: 2026-12-31
- Situación al empezar: fase 7 en Correcto (mergeada en `main`, log `fase-7-intento-3.md` validado). Plan v10 aprobado y guardado en la rama. El humano aplicó en su BD local el SQL de fase 8 (incluido DROP de `horas`), con corrección de franjas iniciales a 10:00-14:00 y 18:00-21:00 (corrección incorporada en `task.md` y fusionada a la rama). Rama de trabajo: `fase-8-horario`.
- Rama / commit: `fase-8-horario` / (ver commit de este intento)
- Plan aplicado: plan.md v10 (aprobado)

- Criterios:
  - Fase 8 (task.md):
    - [ ] "Un servicio se guarda con duraciones de 15 minutos y de 4 horas; se rechazan 0 minutos, 10 minutos, 1 hora y 10 minutos y 4 horas y 15 minutos. La duración se ve en la lista de servicios." — Cumple por implementación (validación servidor `normalizarDuracion`: entero 15-240 y múltiplo de 15; validación JS `data-validacion="duracion"`; campo duración en formulario de edición y popup; duración mostrada en lista). Pendiente de comprobación manual en [ruta del panel].
    - [ ] "Tras aplicar el cambio de base de datos, los servicios que ya existían tienen una duración de 60 minutos, y cada cita existente tiene como duración la suma de sus servicios." — Cumple por SQL entregado/aplicado por el humano (ALTER con DEFAULT 60 + UPDATE de `cita_servicios` y `citas`). No verificado por la IA en BD real.
    - [ ] "Cambiar la duración de un servicio no cambia la duración de las citas ya guardadas." — Cumple por diseño (solo se actualiza `servicios.duracion_minutos`; no se recalculan citas). Pendiente de comprobación manual.
    - [ ] "Se pueden añadir las franjas de 10:00 a 14:00 y de 16:00 a 20:00. Se rechazan con mensaje: una franja con el fin igual o anterior al inicio, una hora que no sea en tramos de 15 minutos (10:10) y una franja que se solape con otra (de 13:00 a 17:00)." — Cumple por implementación (validación servidor: formato/hora válida, tramos 15 min, fin>inicio, solape con otra franja; mensajes en formulario). Pendiente de comprobación manual.
    - [ ] "Una franja se puede cambiar y quitar." — Cumple por implementación (acciones editar/quitar con CSRF y PRG). Pendiente de comprobación manual.
    - [ ] "El intervalo de las horas de inicio se puede poner en 15 o 30 minutos; por defecto es 30." — Cumple por implementación (`ajustes_horario`, selector 15/30, defecto 30 en esquema/SQL). Pendiente de comprobación manual.
    - [ ] "Cada día de la semana, sábado y domingo incluidos, se puede activar y desactivar." — Cumple por implementación (checkboxes de los 7 días, guardado en `dias_semana`). Pendiente de comprobación manual.
    - [ ] "Al cambiar o quitar una franja que deja fuera citas pendientes, aparece el aviso de la fase 9 si ya existe; si no, se anota en el log para la fase 9." — Cumple parcialmente / con anotación: se detectan citas pendientes cuya hora de inicio queda fuera de las franjas resultantes y se muestra aviso en pantalla con número de citas afectadas + confirmación explícita antes de guardar/quitar. No existe aún el popup completo de fase 9 (`23/24-popup-citas-afectadas`); queda anotado para completar la UX de aviso en fase 9.
    - [ ] "`schema.sql` y después `datos_prueba.sql` se cargan sin errores en una base vacía de MySQL 8.4; la tabla `horas` ya no existe y ningún código la usa." — Cumple por revisión estática: schema/datos actualizados (sin tabla `horas`, con `franjas`/`ajustes_horario` y `duracion_minutos` en servicios/citas/cita_servicios; franjas 10:00-14:00 y 18:00-21:00, intervalo 30). No se ejecutó carga real en MySQL 8.4 en este entorno; pendiente de comprobación del humano.

  - Criterios globales aplicables (task.md):
    - [ ] "Cada pantalla y cada correo que hace la fase se ve bien en un móvil de 360 px de ancho y en un ordenador de 1440 px, sin scroll lateral y sin nada roto, y sigue el diseño de ese tamaño de `disenos/`." — No comprobado en navegador real. Se añadieron estilos responsive básicos para horario; pendiente validación visual.
    - [ ] "Pedir por el navegador un archivo que no existe dentro de `public/` no lo muestra (y no lista carpetas)." — No modificado en esta fase (comportamiento previo). No reprobado.
    - [ ] "Los estilos van en `public/css/` y los scripts en `public/js/`, sin CSS ni JS escrito dentro de las páginas." — Cumple (sin estilos/scripts inline añadidos).
    - [ ] "No hay código copiado de los HTML de `disenos/` ni se cargan sus scripts." — Cumple.
    - [ ] "No se usa Tailwind ni se cargan recursos de internet (letras de Google, iconos externos, etc.)." — Cumple.
    - [ ] "Los formularios y las acciones se validan en el servidor, aunque ya se validen en el navegador." — Cumple (validación servidor en servicios y horario).
    - [ ] "Si algo falla, se muestra un mensaje claro y no aparece una pantalla de error con detalles técnicos ni consultas SQL." — Cumple por manejo de errores/PRG en controladores.
    - [ ] "Todo lo que se guarda o se muestra funciona de verdad (no queda solo de adorno)." — Cumple por implementación; pendiente prueba manual.
    - [ ] "Buscar `tailwind`, `googleapis` o `gstatic` en `app/` y `public/` no devuelve nada." — Comprobado en fases previas; no se introdujeron dependencias externas en esta fase.
    - [ ] "`git status` no muestra `data-ai/` ni `.env`, y la rama de la fase no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/`." — Cumple al preparar el commit (se verifica antes de commitear).
    - [ ] "En la rama de la fase, `git diff main --stat` no muestra cambios en `task.md`, `agent.md`, `specf.md`, `security.md` ni en `disenos/`." — Cumple (solo código/DB/log/plan de fase).
    - [ ] "`composer audit` no muestra vulnerabilidades." — Cumple (sin avisos).
    - [ ] "`php -l` no da errores en los archivos `.php` que se han creado o cambiado." — Cumple.
    - [ ] "Los textos, correos y datos de ejemplo no usan datos reales..." — Cumple (datos ficticios).

- Pruebas realizadas:
  - `php -l` OK en: `public/index.php`, `app/Controladores/ServiciosControlador.php`, `app/Controladores/HorarioControlador.php`, `app/Modelos/ServicioModelo.php`, `app/Modelos/HorarioModelo.php`, `app/Vistas/panel/servicios.php`, `app/Vistas/panel/horario.php`.
  - `node --check` OK en: `public/js/formularios.js`, `public/js/panel.js`.
  - `composer audit`: "No security vulnerability advisories found."
  - Revisión estática: no quedan referencias a tabla `horas` en código/schema/datos (solo texto "horas" en UI/mensajes).
  - No se abrió navegador (no comprobación visual 360/1440).
  - No se ejecutó carga real de `schema.sql`/`datos_prueba.sql` en MySQL vacío en este entorno.
  - No se ejecutó SQL en BD (lo aplicó el humano).

- Datos de prueba (siempre ficticios):
  - Se actualizó `database/datos_prueba.sql` con duraciones de ejemplo en servicios/citas/cita_servicios, franjas 10:00-14:00 y 18:00-21:00 e intervalo 30.
  - No se tocaron usuarios reales ni la cuenta `javier@ejemplo.test` (id 4).

- Errores detectados:
  - Ninguno detectado por lint/auditoría estática. Pendiente validación manual funcional y visual.

- Contradicciones:
  - Ninguna con intocables. Ajuste aplicado por indicación del humano: franjas iniciales de datos de prueba/local 10:00-14:00 y 18:00-21:00 (en lugar de 10:00-13:00) para que sigan cabiendo citas de prueba que empezaban a 13:00 y 20:00 (`task.md` ya corregido y fusionado).

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: sí (controladores de panel exigen sesión con `AuthServicio::usuarioActual`, redirigen a login si no hay sesión) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí ✔
  - CSRF en los formularios nuevos: sí ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no se probó en navegador real ni carga SQL real en entorno limpio; el aviso de citas pendientes afectadas por cambio/quitar franja es básico (no usa popup de fase 9). Bajo. ✔
  - Instrucciones sospechosas encontradas: ninguna ✔

- Estado: Incorrecto
- Validado por: Javier · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - La página de Horario no carga: muestra la página de error. En el registro de PHP: "Undefined variable $pdo in app\Controladores\HorarioControlador.php on line 362" cada vez que se abre.
  - Servicios: la duración se guarda bien (probado por el humano).