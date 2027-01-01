# Log fase 8 – intento 2
- Fecha: 2027-01-01
- Situación al empezar: fase 8 intento 1 en Incorrecto (log `fase-8-intento-1.md`). Fallo reportado: `[ruta del panel]/horario` mostraba error genérico y el registro PHP indicaba `Undefined variable $pdo in app\Controladores\HorarioControlador.php on line 362`. Rama actual: `fase-8-horario` (con merge previo de `main`).
- Rama / commit: `fase-8-horario` / (ver commit de este intento)
- Plan aplicado: plan.md v10 (aprobado)

- Criterios:
  - Corrección del fallo reportado:
    - [ ] "La página de Horario del panel ([ruta del panel]/horario) carga sin página de error genérica." — Corregido. Causa: `render()` en `HorarioControlador` usaba `$pdo` sin recibirlo por parámetro. Fix: se añadió `PDO $pdo` a la firma de `render()` y se pasó en todas las llamadas. Verificado con ejecución real contra BD local (ver pruebas).
  - Fase 8 (task.md) — estado heredado del intento 1, no reprobado manualmente en navegador:
    - [ ] Duración en servicios (15 min / 4 h válidos; rechazos 0/10/70/255; visible en lista): implementado en intento 1; no modificado. Pendiente comprobación manual.
    - [ ] SQL local ya aplicado por humano (servicios existentes 60 min; citas con suma de servicios): no verificado por IA.
    - [ ] Cambiar duración de servicio no cambia citas guardadas: por diseño. Pendiente comprobación manual.
    - [ ] Franjas añadir/rechazos/editar/quitar: implementado; acciones ejecutadas sin error en prueba real contra BD (ver pruebas). Pendiente comprobación manual UI.
    - [ ] Intervalo 15/30, defecto 30: implementado; acción ejecutada sin error y valor restaurado. Pendiente comprobación manual UI.
    - [ ] Días semana activables/desactivables: implementado; acción ejecutada sin error y valores restaurados. Pendiente comprobación manual UI.
    - [ ] Aviso al cambiar/quitar franja con citas pendientes afectadas: aviso básico implementado (detección + confirmación). Probado el camino de aviso sin error (409 + página renderizada) al intentar quitar/cambiar franja que deja fuera citas pendientes; no se modificaron datos. Popup completo de fase 9 sigue pendiente.
    - [ ] `schema.sql` + `datos_prueba.sql` cargan en MySQL 8.4 vacío / sin tabla `horas`: revisión estática OK; no ejecutada carga real en este entorno.

  - Criterios globales aplicables:
    - [ ] Sin JS/CSS inline; sin recursos externos; sin Tailwind/CDN. — Cumple.
    - [ ] Validación servidor en formularios/acciones. — Cumple.
    - [ ] `php -l` sin errores en archivos tocados. — Cumple.
    - [ ] `composer audit` sin vulnerabilidades. — Cumple (sin cambios de dependencias).
    - [ ] No se tocaron intocables/`disenos/`/`data-ai/` ni `.env`. — Cumple.

- Pruebas realizadas:
  - Revisión estática de archivos nuevos/cambiados de fase 8 (`HorarioControlador`, `HorarioModelo`, vista `horario.php`, rutas, servicios): búsqueda de usos de `$pdo` y revisión de firmas/llamadas; no se encontraron otras variables no definidas evidentes.
  - `php -l` OK: `app/Controladores/HorarioControlador.php`, `app/Modelos/HorarioModelo.php`, `app/Vistas/panel/horario.php`, `public/index.php`.
  - Ejecución real contra BD local (bootstrap real de la app + PDO real de `config/database.php` + sesión simulada de usuario de prueba ya existente en BD, sin modificar la cuenta; CSRF válido simulado en sesión) mediante scripts PHP temporales en directorio temporal del sistema (fuera del repo), invocando los métodos del controlador:
    - `GET /horario` (`mostrar`): status 200, HTML con secciones Horario/Franjas/Intervalo/Días, sin página de error. (Antes fallaba por `$pdo` indefinido.)
    - `POST /horario/intervalo` (15): redirect 302; BD cambió a 15; luego restaurado a 30 y verificado = 30.
    - `POST /horario/dias` (cambio temporal): redirect 302; BD reflejó el cambio; luego restaurado a Lun-Vie activos, Sáb-Dom inactivos y verificado.
    - `POST /horario/franjas/guardar` (franja temporal 16:00-17:00): redirect 302; franja creada.
    - `POST /horario/franjas/actualizar` (misma franja a 16:00-17:30): redirect 302; franja actualizada.
    - `POST /horario/franjas/eliminar` (franja temporal): redirect 302; franja eliminada. Franjas finales verificadas = 10:00-14:00 y 18:00-21:00.
    - `POST /horario/franjas/eliminar` sobre franja 18:00-21:00 SIN confirmación (afecta citas pendientes de prueba): status 409, página Horario renderizada con aviso (no error); BD verificada sin cambios (franja sigue existiendo).
    - `POST /horario/franjas/actualizar` sobre franja 18:00-21:00 a 19:00-21:00 SIN confirmación (afecta citas pendientes): status 409, página Horario renderizada con aviso; BD verificada sin cambios.
  - Registro PHP (`C:/laragon/tmp/php_errors.log`): las entradas `Undefined variable $pdo` de HorarioControlador son anteriores (12:29). Tras las pruebas de este intento no aparecieron nuevas advertencias de HorarioControlador. (Nota: durante la preparación de pruebas fallaron 2 comandos CLI por error de escape en PowerShell y dejaron 2 líneas `PHP Parse error ... Command line code` ajenas a la app; no son warnings de la app.)
  - No se abrió navegador real (no comprobación visual 360/1440).
  - No se ejecutó `composer audit` en este intento (sin cambios de dependencias).

- Datos de prueba (siempre ficticios):
  - BD local verificada/restaurada tras pruebas: franjas 10:00-14:00 y 18:00-21:00; intervalo 30; días activos Lun-Vie=1, Sáb=0, Dom=0.
  - No se tocaron usuarios reales ni la cuenta `javier@ejemplo.test` (id 4); no se modificaron citas/clientes de prueba.

- Errores detectados:
  - Causa del fallo: `HorarioControlador::render()` usaba `$pdo` pero no lo recibía. Corregido pasando `PDO $pdo` a `render()` y en todas las llamadas.

- Contradicciones (y regla aplicada provisionalmente):
  - Ninguna.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias; última ejecución intento 1) ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: sí (controladores exigen sesión) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí ✔
  - CSRF en los formularios nuevos: sí ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no comprobado en navegador real. Bajo. ✔
  - Instrucciones sospechosas encontradas: ninguna ✔

- Estado: Incorrecto
- Validado por: Javier · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - El texto del intervalo no se entiende. Ahora está fijado en specf.md (fila 22-horario de la tabla de diseños).
  - Probado y correcto: la página de Horario carga, las franjas se pueden añadir, cambiar y quitar, el aviso de citas afectadas sale (2 citas pendientes), el intervalo y los días funcionan, y Servicios funciona.
