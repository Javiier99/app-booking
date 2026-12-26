# plan.md
Versión: 6 · Estado: Pendiente de aprobación
Aprobado por: ______  Fecha: ______

## Resumen
Voy a construir la app de reservas de MDR Nails (PHP 8.2+ sin framework, MySQL 8.4 en local (compatible con MariaDB 10.11+), HTML/CSS/JS propios, Composer solo con `phpmailer/phpmailer` y `vlucas/phpdotenv`) siguiendo estrictamente `task.md`, `specf.md`, `security.md` y `agent.md`, y usando los diseños de `disenos/` como referencia visual. El trabajo se hará por fases (1 a 19), una rama por fase (`fase-N-nombre`), con validación humana al cierre de cada fase. La fase 5 incluye la frase de recuperación de 25 palabras confirmada en los intocables.

## Cómo trabajaré en cada fase
- Antes de tocar nada: revisar `git status`, rama actual y último commit, y releer `task.md`, `specf.md`, `security.md` y `agent.md`. Reportaré resumen, fase, qué haré y reglas de `security.md` que afectan.
- Crearé rama `fase-N-nombre` desde `main` (una fase = una rama).
- Haré solo las tareas y criterios de esa fase. No adelantaré fases siguientes.
- Si faltan decisiones de diseño/negocio: parar y preguntar.
- Si detecto un problema de seguridad: parar, avisar y proponer alternativa segura.
- Al terminar: comprobaré criterios de aceptación + criterios globales + checklist de `security.md`, haré commit en la rama, escribiré `data-ai-public/logs/fase-N-intento-M.md` (plantilla de `task.md`) y pararé. No marcaré “Correcto”: la validación la hace el humano.
- No haré push/merge a `main` ni pasaré a la siguiente fase hasta validación humana.

## Fases

### Fase 1 – Estructura y esqueleto técnico
- Objetivo: proyecto arrancable, estructura base, dependencias, config por `.env` y seguridad mínima de arranque.
- Tareas:
  1. Crear estructura: `public/` (front controller `index.php`, `.htaccess`, `css/`, `js/`, `img/`, `fonts/`), `app/` (`Controladores/`, `Modelos/`, `Vistas/`, `Servicios/`, `Utilidades/`), `config/`, `database/` (vacío en esta fase salvo `.gitkeep` si hace falta), `scripts/`, `data-ai-public/logs/`.
  2. Inicializar Composer (`composer.json`/`composer.lock`) con `phpmailer/phpmailer` y `vlucas/phpdotenv` (últimas estables compatibles). `.gitignore` para `vendor/`, `.env`, y temporales.
  3. Crear `.env.example` con claves de `specf.md` (APP, ADMIN_PATH, DB, MAIL) y valores de ejemplo; crear `.env` local (no versionado) para mi entorno de pruebas.
  4. `config/` para cargar `.env` y exponer config; conexión PDO en utf8mb4, errores en excepción, consultas preparadas por defecto.
  5. Router/front controller mínimo: enruta a una página pública de prueba y a un placeholder de panel bajo `ADMIN_PATH` (sin login aún, solo estructura).
  6. `public/.htaccess`: redirigir todo a `index.php` y bloquear acceso directo a rutas sensibles.
  7. Copiar el logo a `public/img/` para uso de la app.
- Criterios de aceptación (task.md): estructura creada, `composer install` ejecutable, `.env`/`.env.example` según spec, carga de config y conexión PDO lista (aunque BD aún no tenga tablas).
- Pruebas: `php -l` en archivos PHP; `composer validate`; carga de home de prueba en local; verificar que `.env` no queda trackeado.

### Fase 2 – Base de datos
- Objetivo: esquema completo y datos iniciales coherentes con la especificación.
- Tareas:
  1. Crear `database/schema.sql` con las 13 tablas de `specf.md` (empresa, usuarios, tokens_usuario, intentos_login, servicios, horas, dias_semana, dias_bloqueados, clientes, citas, cita_servicios, gastos, pagos) y relaciones/FK con `ON DELETE RESTRICT` donde aplique.
  2. Incluir tablas/columnas de soporte exigidas por seguridad: `tokens_usuario` (token_hash, tipo, caducidad, usado), `intentos_login` (ip/email/fecha/contador o registro).
  3. Definir tipos/constraints: `utf8mb4_unicode_ci`, precios DECIMAL, duración > 0, unicidades razonables (email usuario, email cliente, hora, fecha+bloqueo, día semana, token hash).
  4. Semilla mínima: 1 fila `empresa` con datos reales de MDR Nails; 7 filas `dias_semana` (lunes-domingo) con valores por defecto coherentes; horas por defecto (10:00-14:00 y 16:00-20:00) si se confirma como dato inicial (si no, solo estructura).
  5. Crear `database/datos_prueba.sql` con servicios/horarios/bloqueos/clientes/citas/gastos de ejemplo (datos ficticios, sin datos reales sensibles).
- Criterios de aceptación (task.md): SQL ejecuta desde cero en MariaDB, crea las 13 tablas con relaciones, y deja datos iniciales/dummy.
- Pruebas: ejecutar `schema.sql` en BD limpia local; ejecutar `datos_prueba.sql`; verificar constraints básicas (FK, únicos, NOT NULL).

### Fase 3 – Base visual
- Objetivo: maquetación reusable y fiel a diseños para público y panel.
- Tareas:
  1. Inventariar `disenos/` y mapear cada HTML a ruta/función (tabla interna en el log de fase).
  2. Crear layout público (header/footer, contenedor, tipografía, colores, componentes) tomando como referencia `01-reserva` y páginas legales.
  3. Crear layout panel (sidebar desktop + menú móvil + topbar) tomando como referencia `13-dashboard` y `13b-menu-movil`.
  4. Implementar `public/css/app.css` (tokens/variables, utilidades mínimas propias, responsive móvil/desktop). Sin Tailwind, sin Google Fonts, sin CDNs.
  5. Descargar localmente (con licencia adecuada) las fuentes necesarias y servir desde `public/fonts/`; documentar fuente/licencia en comentario interno del log.
  6. Maquetar componentes comunes: botones, campos, alertas, tablas, tarjetas, modales, badges de estado, paginación.
  7. Crear páginas de error/estado básicas (404, error genérico) con estilo coherente.
- Criterios de aceptación (task.md): estilos en `public/css`, responsive 360/1440, sin Tailwind/CDNs/Google Fonts; estructura común de panel.
- Pruebas: revisión visual manual en móvil y escritorio; comprobar en código que no hay enlaces a `fonts.googleapis.com`, `gstatic`, `cdn.tailwindcss.com`.

### Fase 4 – Login y plantilla del panel
- Objetivo: acceso privado seguro y navegación interna.
- Tareas:
  1. `scripts/instalar.php` CLI: si no existe ningún usuario, pide nombre, email y contraseña por teclado (sin argumentos con contraseña), valida contraseña (25+ caracteres y al menos 1 carácter especial, contando caracteres con `mb_strlen`), la hashea con `password_hash` (bcrypt, coste 12) y crea el primer usuario; si ya existe, no hace nada.
  2. Modelo/servicio de usuarios y de intentos de login.
  3. Login en `ADMIN_PATH`: formulario, validación, mensaje genérico ante fallo, sesión segura (`HttpOnly`, `SameSite=Strict`, `Secure` en producción), regeneración de ID al iniciar sesión, timeout 30 min.
  4. Casilla "Mantener la sesión iniciada 14 días" (desmarcada por defecto): si se marca, crear token aleatorio (`random_bytes`), guardar solo hash en `tokens_usuario` tipo `recordar` con caducidad 14 días, cookie `HttpOnly`/`SameSite=Strict`/`Secure` en producción. Si no se marca, no crear cookie/token de recordar. Al recuperar sesión por cookie válida, rotar token y regenerar ID de sesión. Antes de recuperar, comprobar que el usuario siga activo; si no, invalidar token y exigir login. Al cerrar sesión o cambiar/recuperar contraseña, invalidar tokens recordar del usuario.
  5. Límite de 5 intentos fallidos / 15 min (por IP y/o cuenta según diseño seguro) y registro en `intentos_login`.
  6. Middleware/guard para rutas `/panel/*`: sin sesión válida -> redirigir a login.
  7. Logout por POST con CSRF; al salir invalidar sesión/cookie recordar y redirigir.
  8. Plantilla autenticada del panel con menú (Dashboard, Citas, Clientes, Servicios, Horario, Días no disponibles, Empresa, Usuarios, Mi cuenta, Cerrar sesión) y marcas de sección activa.
  9. CSRF en formularios; cabeceras anti-caché en zona privada; `robots`/meta noindex donde aplique.
- Criterios de aceptación (task.md): login funcional con sesión segura; sin sesión no hay acceso a `/panel/*`; logout correcto.
- Pruebas: login correcto/incorrecto; bloqueo por intentos; acceso directo a ruta panel sin sesión; logout; reenvío de formulario sin CSRF.

### Fase 5 – Correo, contraseñas y usuarios
- Objetivo: envío de correo configurable por `.env`, recuperación de contraseña por correo, Mi cuenta (frase de recuperación + cambio de contraseña) y alta/invitación del segundo usuario.
- Tareas:
  1. Actualizar `database/schema.sql` en la rama de fase 5 para añadir a `usuarios`: `frase_hash`, `frase_creada_en`, `frase_fallos`, `frase_bloqueo_hasta` (según `specf.md`). Entregar al humano la sentencia `ALTER TABLE` compatible MySQL 8.4 / MariaDB 10.11+ para su BD local.
  2. Crear `app/Datos/palabras-frase.txt` (una palabra por línea, >=2048, minúsculas, 3-8 letras, sin tildes/ñ/palabras malsonantes), según `specf.md`. Revisable por humano.
  3. Módulo de correo con PHPMailer usando solo `MAIL_ADDRESS`, `MAIL_PASS`, `MAIL_HOST`, `MAIL_PORT` del `.env`. Si `MAIL_ADDRESS` está vacío: no intentar envío, registrar en log interno sin datos personales y mostrar aviso en panel. En local usar capturador (Mailpit). Plantillas HTML de correo basadas en `disenos/33-*` y `34-*` (escape de datos).
  4. Recuperación (`11-recuperar-contrasena`, `12-nueva-contrasena`): formulario pide email; mismo mensaje exista o no. Si existe y correo configurado, genera token aleatorio (`random_bytes`), guarda solo hash SHA-256 en `tokens_usuario` tipo `recuperacion`, caduca 30 min, 1 uso. Enlace con token abre pantalla de nueva contraseña; valida token vigente/no usado, contraseña 25+ y carácter especial (`mb_strlen`), guarda `password_hash` bcrypt coste 12, marca token usado y anula tokens `recordar` de todos los dispositivos del usuario. Recuperar la contraseña por correo no pide la frase y no la cambia (según `security.md` / criterio de fase 5).
  5. Mi cuenta (`27-mi-cuenta`): ver datos básicos. Sin frase creada, Mi cuenta muestra "Crear frase de recuperación" y no deja cambiar la contraseña. Crear la frase y generar una nueva piden la contraseña actual; la app elige 25 palabras al azar de la lista y las muestra una sola vez; para terminar de crearla, el usuario escribe 3 palabras que la app le pide por su posición. Al guardar frase: normalizar antes de comparar/guardar (minúsculas, un solo espacio entre palabras, sin espacios al principio ni al final), calcular resumen SHA-256 y guardar `password_hash` (bcrypt, coste 12) de ese resumen; guardar `frase_creada_en`; no registrar frase ni resumen. Generar una nueva invalida la anterior. Cambio de contraseña exige la frase de recuperación (no la contraseña actual): comprobar bloqueo 15 min tras 5 fallos (`frase_fallos`/`frase_bloqueo_hasta`), normalizar frase introducida, verificar con `password_verify` sobre el resumen SHA-256; validar nueva contraseña (25+ y especial, `mb_strlen`), actualizar hash, limpiar fallos, anular tokens `recordar` de todos los dispositivos. Contradicción: `27-mi-cuenta` no trae UI de frase; se añade con estilo del diseño y se anota en log.
  6. Usuarios (`26-usuarios`): listar usuarios (máx. 2), invitar segundo usuario por correo. Invitación: token aleatorio hash SHA-256, tipo `invitacion`, caduca 24 h, 1 uso. Al aceptar, crea/activa usuario con contraseña válida (25+ y especial) y marca token usado. Si ya hay 2 usuarios, bloquear invitación. Respeta límite y estados.
  7. Todas las acciones POST con CSRF; validación servidor; mensajes claros; sin enumeración de usuarios; sin secretos/tokens/frases/contraseñas en logs ni correos de log.
- Criterios de aceptación (task.md, fase 5): los confirmados en `task.md` (frase 25 palabras una sola vez; crear/generar nueva frase pide contraseña actual y confirmación de 3 palabras por posición; cambio contraseña exige frase; bloqueo 5 fallos/15 min; invalidación sesiones recordadas al cambiar/recuperar; misma respuesta email exista/no exista; enlace recuperación 30 min 1 uso; recuperar por correo no pide la frase y no cambia la frase guardada; invitación 24 h; límite 2 usuarios; diseño acorde; correos en capturador local con datos ficticios).
- Pruebas: `php -l`; flujo recuperar (email existente/no existente), token caducado/usado, comprobar que recuperación no cambia `frase_hash`/frase; crear frase/mostrar una vez/confirmación 3 palabras/cambio contraseña con frase correcta/incorrecta/bloqueo; regenerar frase (pide contraseña actual); invitación y aceptación; comprobar invalidación de tokens `recordar` al cambiar/recuperar; comprobar que BD guarda hashes (no frase/token plano); `git diff` sin intocables/diseños/data-ai/.env.

### Fase 6 – Empresa
- Objetivo: datos del negocio editables y usados por toda la app.
- Tareas:
  1. Modelo Empresa (obtener/actualizar la única fila).
  2. Pantalla panel Empresa (`22-empresa`) con campos: nombre, NIF, email, teléfono, WhatsApp, dirección, logo.
  3. Subida de logo: validar tipo real (MIME), tamaño máximo, extensión permitida; nombre seguro; guardar en `public/img/` o carpeta definida; actualizar BD.
  4. Mostrar datos de empresa en cabecera/pie público y en panel donde corresponda.
- Criterios de aceptación (task.md): se ve y se guarda; datos se reflejan en la parte pública.
- Pruebas: editar datos; subir logo válido e inválido; comprobar refresco en reserva.

### Fase 7 – Servicios
- Objetivo: CRUD completo de servicios.
- Tareas:
  1. Modelo Servicio (listar, crear, editar, activar/desactivar, obtener).
  2. Pantalla listado (`16-servicios`) con estado activo/inactivo.
  3. Pantalla crear/editar (`17-servicio-editar`): nombre, descripción, precio, activo.
  4. Validación servidor: nombre obligatorio, precio >= 0, campos saneados.
  5. No borrar físicamente servicios con citas: solo desactivar.
- Criterios de aceptación (task.md): alta/edición/desactivación funciona y se ve en el listado.
- Pruebas: crear, editar, desactivar, reactivar; intentar datos inválidos.

### Fase 8 – Horario y días no disponibles
- Objetivo: configurar disponibilidad base.
- Tareas:
  1. Modelo Horas y DíasSemana: listar horas, activar/desactivar; listar días y marcar abierto/cerrado.
  2. Pantalla Horario (`19-horario`): horas mañana/tarde con activar/desactivar; días abiertos/cerrados.
  3. Modelo DiasBloqueados: crear, listar, eliminar.
  4. Pantalla Días no disponibles (`20-dias-no-disponibles`, `21-dia-no-disponible-editar`): alta de fecha, motivo opcional, listado, eliminación.
  5. Validaciones: fecha válida, no duplicar bloqueo, no bloquear fechas pasadas salvo decisión (preguntar si aparece).
- Criterios de aceptación (task.md): se pueden activar/desactivar horas, marcar días y añadir/quitar bloqueos.
- Pruebas: cambiar horario; bloquear día; comprobar persistencia.

### Fase 9 – Clientes
- Objetivo: gestión interna de clientes.
- Tareas:
  1. Modelo Cliente: listar con búsqueda/filtro, crear, editar, ficha.
  2. Listado (`23-clientes`) con búsqueda por nombre/teléfono/email.
  3. Ficha/edición (`25-cliente-detalle`): datos y notas internas editables.
  4. Alta manual (`24-cliente-editar`).
  5. Validación de email/teléfono y unicidad de email.
- Criterios de aceptación (task.md): se pueden buscar, ver, crear y editar clientes.
- Pruebas: alta, búsqueda, edición, duplicado de email.

### Fase 10 – Agenda interna
- Objetivo: operar citas desde el panel.
- Tareas:
  1. Modelo Cita: listar por rango/fecha/estado, crear, editar, cambiar estado.
  2. Agenda (`14-agenda`) con vista operativa (día/semana según diseño) y acceso a detalle.
  3. Nueva cita (`15-cita-nueva`) y edición/gestión (`15b-cita-editar`): cliente, fecha, hora, servicios, estado, notas internas.
  4. Calcular/guardar total y duración (snapshot) con servicios seleccionados.
  5. Validar conflicto de horario también desde panel (ver Fase 11 para regla transaccional).
- Criterios de aceptación (task.md): se pueden crear, consultar y editar citas.
- Pruebas: crear cita, editar estado, comprobar que aparece en agenda.

### Fase 11 – Disponibilidad y reserva pública
- Objetivo: flujo público completo de reserva con reglas de negocio.
- Tareas:
  1. Servicio de disponibilidad: recibe fecha + servicio(s); calcula duración total; obtiene horas activas; filtra por día cerrado, día bloqueado y solapes con citas existentes.
  2. Endpoint AJAX (JSON) para consultar horas disponibles.
  3. Pantalla reserva (`01-reserva`): selector de servicio(s), fecha, horas disponibles, datos cliente, aceptación de política de privacidad obligatoria.
  4. Crear/obtener cliente por email dentro de la reserva (sin cuenta). Guardar solo datos necesarios.
  5. Crear cita y líneas `cita_servicios` con precio/duración snapshot en transacción.
  6. Regla anti-solape: comprobar conflicto dentro de la misma transacción; si la hora ya no está libre, no guardar cita ni datos de clienta a medias, mostrar "Esa hora acaba de reservarse. Elige otra." y recargar horas disponibles conservando lo que la clienta había escrito.
  7. Pantalla gracias (`04-gracias`).
  8. Textos legales visibles (`05-privacidad`, `06-aviso-legal`, `07-cookies`).
- Criterios de aceptación (task.md): flujo selección->datos->confirmación; no permite horas ocupadas/bloqueadas; guarda cita y servicios con snapshot.
- Pruebas: reservar hueco libre; intentar reservar hueco ocupado (debe fallar); día cerrado/bloqueado; servicio inactivo.

### Fase 12 – Dashboard y métricas
- Objetivo: resumen útil para la dueña.
- Tareas:
  1. Consultas de métricas: citas hoy/semana, próximas citas, ingresos/gastos del periodo, servicios más reservados (según diseño).
  2. Pantalla dashboard (`13-dashboard`) con tarjetas/listados.
  3. Manejar estados vacíos (sin citas, sin datos).
- Criterios de aceptación (task.md): dashboard muestra métricas coherentes con datos reales.
- Pruebas: comparar métricas con consultas SQL manuales sobre datos de prueba.

### Fase 13 – Confirmación por email al crear cita
- Objetivo: notificar al negocio y a la clienta.
- Tareas:
  1. Plantilla correo nueva cita negocio (`29-correo-nueva-cita-negocio`) con datos de cita/cliente/servicios.
  2. Plantilla correo confirmación clienta (`28-correo-confirmacion-cita`) con resumen y aviso de revisar spam.
  3. Envío tras crear cita en panel y en reserva pública.
  4. Si `MAIL_ADDRESS` está vacío: no enviar, registrar aviso interno sin datos personales, y mostrar mensaje adecuado en panel; en reserva pública no romper el flujo.
  5. Si el envío falla: la cita ya guardada no se pierde; registrar error técnico sin datos personales.
  6. No enviar correo de confirmación a la clienta si la reserva se rechaza por conflicto de hora ocupada (carrera): en ese caso no se guarda la cita.
- Criterios de aceptación (task.md): al crear cita se envían correos correctos; con correo no configurado no se rompe la app.
- Pruebas: crear cita con Mailpit; crear cita sin MAIL_ADDRESS; simular fallo SMTP.

### Fase 14 – Cancelación con antelación
- Objetivo: permitir cancelación segura dentro de plazo.
- Tareas:
  1. Generar token de cancelación al crear cita; guardar hash y caducidad/reglas asociadas.
  2. Enlace en correo de confirmación a `/cancelar-cita?token=...`.
  3. Pantalla cancelación (`02-cancelar-cita`) con datos de cita y confirmación.
  4. Validar plazo: mínimo 24 h antes. Si falta menos, mostrar mensaje de llamar por teléfono.
  5. Cancelación transaccional: cambia estado, libera hueco, invalida token para reutilización.
  6. Correos de cita cancelada (`30` negocio, `31` clienta).
  7. Programar/implementar tarea de anonimización de citas/clientes > 12 meses (`scripts/anonimizar.php`) y documentar ejecución cron; ejecutar también al aplicar en hosting y al cierre de proyecto.
- Criterios de aceptación (task.md): enlace funciona; >=24h cancela y notifica; <24h no cancela y muestra teléfono.
- Pruebas: token válido dentro/fuera de plazo; token inválido/reutilizado; cita ya cancelada.

### Fase 15 – Aviso 24 horas
- Objetivo: recordatorio automático.
- Tareas:
  1. Script CLI `scripts/enviar-avisos.php` ejecutable por cron.
  2. Seleccionar citas confirmadas/pendientes (según regla) cuya cita sea en ~24h y que no tengan aviso enviado.
  3. Plantilla correo (`32-correo-aviso-24h`) y envío.
  4. Marcar `aviso_24h_enviado_at` (o campo equivalente) para no duplicar.
  5. Log técnico de ejecución sin datos personales.
- Criterios de aceptación (task.md): script localizable, selecciona solo pendientes de aviso, marca enviadas.
- Pruebas: ejecutar script con datos de prueba; segunda ejecución no reenvía.

### Fase 16 – Facturas, tickets y gastos
- Objetivo: control básico económico.
- Tareas:
  1. Modelo Gasto: alta, listado, filtros por fecha/categoría, edición/eliminación controlada.
  2. Pantalla gastos (`18-gastos`).
  3. Definir e implementar comportamiento de factura/ticket según decisión pendiente (bloqueante hasta confirmar).
  4. Generar documento imprimible/PDF solo con datos ya guardados.
  5. Registro de pagos/estado si aplica a factura.
- Criterios de aceptación (task.md): se pueden registrar gastos y verlos; se puede generar factura simple asociada a cita.
- Pruebas: crear gasto; generar factura de cita; verificar totales.

### Fase 17 – RGPD visible
- Objetivo: información legal y privacidad visibles y coherentes.
- Tareas:
  1. Revisar/enlazar `05-privacidad`, `06-aviso-legal`, `07-cookies` desde footer y reserva.
  2. Mostrar texto de consentimiento en reserva y guardar evidencia mínima necesaria (aceptación + fecha/hora/contexto).
  3. Revisar textos para no prometer funciones inexistentes.
  4. Documentar rutina de anonimización (script fase 14) y revisión manual.
- Criterios de aceptación (task.md): documentos accesibles, consentimiento visible, sin promesas incumplidas.
- Pruebas: navegación footer/reserva; verificar registro de aceptación.

### Fase 18 – Accesibilidad AA y SEO local
- Objetivo: remate de calidad visible.
- Tareas:
  1. Revisión semántica: h1-h2, labels, focus visible, teclado, contraste, botones/enlaces.
  2. Meta title/description por página pública.
  3. Schema.org `BeautySalon` con datos reales de Empresa.
  4. `sitemap.xml` y `robots.txt` (indexar público, no indexar panel).
  5. Favicon/logo y revisión móvil final.
  6. Ejecutar `scripts/anonimizar.php` al cierre de proyecto/instalación final y documentar cron en hosting.
- Criterios de aceptación (task.md): checklist WCAG AA básica cumplida; sitemap/robots/schema presentes.
- Pruebas: Lighthouse/inspección manual accesibilidad; validar sitemap/robots; rich result/schema check.

### Fase 19 – Revisión final y despliegue
- Objetivo: entrega segura y operativa.
- Tareas:
  1. Revisión integral de flujos: reserva, cancelación, panel, correos, horarios.
  2. Checklist de `security.md` completo.
  3. Preparar `.env` de producción (sin subirlo), `APP_DEBUG=false`, HTTPS, permisos de carpetas.
  4. Verificar cron de avisos y de anonimización.
  5. Backup BD y procedimiento de restauración.
  6. Despliegue manual a hosting y smoke test final.
- Criterios de aceptación (task.md): checklist seguridad OK, app en hosting, correo funciona, backups y cron activos.
- Pruebas: smoke test en producción (reserva real de prueba, login, cancelación, correo).

## Contradicciones detectadas (a registrar en logs cuando aplique)
- Las ya registradas en v5.
- Fase 5: `disenos/27-mi-cuenta`/`27-mi-cuenta-movil` no incluyen UI para frase de recuperación de 25 palabras (crear/ver una vez/regenerar / confirmación de 3 palabras por posición / campo para introducir frase al cambiar contraseña). Se implementará según `task.md`/`specf.md`/`security.md` con el estilo visual existente y se anotará en el log.

## Decisiones del humano ya confirmadas
- Las de v5.
- Fase 5: frase de recuperación de 25 palabras confirmada (intocables actualizados en main). Caducidad enlace recuperación 30 min confirmada. Diseño de correos confirmado.

## Historial de cambios
- v1: Plan inicial creado.
- v2: `scripts/anonimizar.php` pasa a la fase 14; nota aclaratoria en fase 12.
- v3: `scripts/anonimizar.php` se ejecuta también en la fase 18.
- v4 (2026-12-26): alineadas las fases 11, 13 y 14 con `task.md`/`specf.md`/`security.md` para la reserva transaccional y la carrera por la misma hora.
- v5 (2026-12-26): fase 4 ampliada con contraseña 25+ y carácter especial (`mb_strlen`), casilla “Mantener la sesión iniciada 14 días”, token `recordar` y nota de contradicción 10-login. Fase 5 alineada para invalidar sesiones recordadas al cambiar/recuperar contraseña.
- v6 (propuesta, 2026-12-26): fase 5 detallada según intocables actualizados (frase de recuperación de 25 palabras: crear/generar pide contraseña actual y confirmar 3 palabras por posición; cambio de contraseña exige frase; normalización y verificación según `security.md`; bloqueo 5/15 min; lista `app/Datos/palabras-frase.txt`; recuperación por correo no pide ni cambia la frase; invalidación de tokens `recordar`; ALTER TABLE usuarios). Criterios fase 5 confirmados en `task.md`.
