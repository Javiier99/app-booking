# plan.md
Versión: 12 · Estado: Aprobado
Aprobado por: Javier · Fecha: 2027-01-01

## Resumen
Voy a construir la app de reservas de MDR Nails (PHP 8.2+ sin framework, MySQL 8.4 en local (compatible con MariaDB 10.11+), HTML/CSS/JS propios, Composer solo con `phpmailer/phpmailer` y `vlucas/phpdotenv`) siguiendo estrictamente `task.md`, `specf.md`, `security.md` y `agent.md`, y usando los diseños de `disenos/` como referencia visual. El trabajo se hará por fases (1 a 19), una rama por fase (`fase-N-nombre`), con validación humana al cierre de cada fase. En esta sesión no se ha programado nada: este documento es solo la planificación.

## Cómo trabajaré en cada fase
1. Revisión inicial (sección "Antes de modificar nada" de task.md): leer los cuatro intocables, plan.md y todos los logs; comprobar la rama y git status; escribir el resumen (fase actual, última fase en Correcto, estado del último log, qué voy a hacer y qué reglas de security.md afectan). Si algo no cuadra, paro y aviso.
2. Comprobar que la fase anterior está en Correcto con nombre y fecha, y avisar si los criterios de la fase siguen marcados "(propuesta — confirmar)".
3. Crear la rama fase-N-nombre desde main.
4. Abrir los diseños HTML de la fase en disenos/ (solo como referencia; no copiar).
5. Programar solo lo de esta fase, con la estructura de app/ de este plan y cumpliendo security.md.
6. Comprobar uno a uno los criterios de la fase y los criterios comunes de task.md.
7. Hacer commit en la rama (sin push ni merge) y escribir el log en data-ai-public/logs/fase-N-intento-X.md con estado "Pendiente de comprobar".
8. Parar y esperar a que el humano pruebe, firme y fusione la rama. No empezar la fase siguiente.

### Fase 1 – Estructura del proyecto y `.env`
- **Qué voy a hacer (en orden):**
  1. Crear la rama `fase-1-estructura` desde `main` (solo cuando el plan esté aprobado).
  2. Crear la estructura de carpetas de `specf.md` (sección "Estructura del proyecto"): `app/` (con subcarpetas internas coherentes), `config/`, `database/`, `scripts/`, `storage/logs/`, `public/` (`public/css/`, `public/js/`, `public/fonts/`, `public/img/`, `public/uploads/`). Dejar `.gitkeep` en carpetas que deban existir vacías (`storage/logs/`, `public/uploads/` y las que hagan falta).
  3. Revisar el `.gitignore` existente y completarlo sin quitar nada de lo que ya tiene, para que incluya como mínimo `.env`, `vendor/`, `storage/logs/`, `public/uploads/` y `data-ai/` (ya los incluye; solo añadiré lo que falte si se detecta algún hueco).
  4. Crear `.env.example` con todas las variables listadas en `specf.md` ("Variables de entorno"): `APP_ENV`, `APP_DEBUG`, `APP_URL`, `ADMIN_PATH`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `MAIL_ADDRESS`, `MAIL_PASS`, `MAIL_HOST`, `MAIL_PORT`, con valores inventados/placeholder (nunca reales). Para `ADMIN_PATH` usaré el placeholder acordado `/panel-ejemplo-cambiar` (la ruta real solo irá en el `.env`).
  5. Crear `composer.json` con únicamente `phpmailer/phpmailer` y `vlucas/phpdotenv` y ejecutar `composer install` para generar `composer.lock`.
  6. Crear la configuración de lectura del `.env` en `config/` (usando `vlucas/phpdotenv`) y la conexión a base de datos con PDO en un punto central, leyendo credenciales del `.env`.
  7. Configurar PDO con modo seguro: sentencias preparadas reales (`PDO::ATTR_EMULATE_PREPARES = false`), errores por excepciones, charset `utf8mb4`.
  8. Añadir una entrada mínima en `public/index.php` que permita comprobar la conexión de forma controlada y que, ante fallo, muestre un mensaje genérico (sin credenciales, sin rutas, sin SQL).
  9. Copiar `disenos/logo.png` a `public/img/logo.png` (sin tocar `disenos/`).
  10. Comprobar que `public/` es la única carpeta pensada para el DocumentRoot y que no hay archivos sensibles servibles dentro de `public/`.
- **Archivos/carpetas que voy a crear o cambiar:** `.env.example`, `composer.json`, `composer.lock`, `config/`, `app/` (estructura base mínima), `database/` (estructura), `scripts/` (estructura), `storage/logs/.gitkeep`, `public/index.php`, `public/css/`, `public/js/`, `public/fonts/`, `public/img/logo.png`, `public/uploads/.gitkeep`. Cambiar `.gitignore` solo si falta algo exigido (sin quitar líneas existentes). No tocar: `task.md`, `agent.md`, `specf.md`, `security.md`, `disenos/`, `data-ai/`, `LICENSE`.
- **Diseños de `disenos/` que voy a seguir:** `disenos/logo.png` (copia a `public/img/logo.png`). No hay diseños HTML en esta fase.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Estructura del proyecto" (estructura y `public/` como única carpeta accesible); `specf.md` "Tecnología" (PHP 8.2+ sin framework, MariaDB, Composer, solo 2 librerías); `specf.md` "Variables de entorno"; `specf.md` "Procesos de ejecución" (`composer install`, `.env.example`→`.env`, raíz web en `public/`); `security.md` "Secretos y repositorio público" (secretos solo en `.env`, `.env` ignorado, solo `.env.example` con valores inventados, no subir `vendor/`/`storage/logs/`/`public/uploads/`/`data-ai/`); `security.md` "Validación y protección de entradas" (PDO preparado, `PDO::ATTR_EMULATE_PREPARES = false`); `security.md` "Dependencias" (lista cerrada, `composer.lock`); `security.md` "Límites de la IA" (no tocar intocables ni `disenos/`, no usar `data-ai/`); `task.md` fase 1.
- **Cómo voy a comprobar los criterios de aceptación:** crear `.env` local y comprobar con `git status` que no aparece; revisar `.env.example` sin secretos reales; revisar `composer.json` (solo 2 deps); con Laragon pedir `/.env`, `/composer.json`, `/vendor/` y confirmar que no devuelven contenido; forzar fallo de conexión y ver mensaje genérico sin usuario/contraseña/rutas. Globales: buscar `tailwind/googleapis/gstatic` en `app/` y `public/`; `git status`; `git diff main --stat`; `composer audit`; `php -l` en todos los `.php`.
- **Qué dejo para fases posteriores:** login, tablas, páginas reales, estilos finales.

### Fase 2 – Base de datos y datos de prueba
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-2-base-datos` (tras fase 1 en `Correcto`).
  2. Diseñar `database/schema.sql` con las 13 tablas de `specf.md` ("Base de datos"): `empresa`, `usuarios`, `tokens_usuario`, `intentos_login`, `servicios`, `horas`, `dias_semana`, `bloqueos`, `clientes`, `citas`, `cita_servicios`, `intentos_reserva`, `gastos`.
  3. Aplicar convención: español, minúsculas, guiones bajos, PK `id_<tabla_singular>`, FKs con `ON DELETE RESTRICT`.
  4. Definir tipos/NOT NULL/UNIQUE/defaults: emails únicos (`clientes`, `usuarios`); hora única (`horas`); `descripcion` VARCHAR(300); precios DECIMAL(8,2); `concepto` VARCHAR(150); `enlace_factura` VARCHAR(500) nullable; valores controlados para `tipo`, `estado`, `origen`, `categoria`.
  5. Implementar restricción "no dos citas no canceladas misma fecha y hora" con columna generada `PERSISTENT` + índice `UNIQUE` (`specf.md` "citas").
  6. Cargar las 7 filas de `dias_semana` (1=lunes..7=domingo) como catálogo fijo en `schema.sql` (decisión confirmada por el humano).
  7. Crear `database/datos_prueba.sql` con datos ficticios: empresa inventada, horas 10:00–13:00 y 18:00–20:00, servicios, clientes y citas inventados (incluyendo cancelada/realizada/pendiente futura/pasada). **`datos_prueba.sql` no incluirá ningún usuario del panel ni ninguna contraseña/hash**; la primera cuenta del panel se crea siempre con `scripts/instalar.php` (`specf.md` "Procesos de ejecución", `security.md` "Autenticación del panel").
  8. Verificar ejecución en MariaDB vacía: `schema.sql` y luego `datos_prueba.sql`.
- **Archivos/carpetas que voy a crear o cambiar:** `database/schema.sql`, `database/datos_prueba.sql`.
- **Diseños de `disenos/` que voy a seguir:** ninguno.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Base de datos" (tablas/campos/convención/`ON DELETE RESTRICT`/restricción única citas/`bloqueos.fecha_fin` vacía = inicio en lógica/total = suma `cita_servicios.precio`); `specf.md` "Tecnología" (MariaDB 10.11+, InnoDB, `utf8mb4`, `STRICT_TRANS_TABLES`); `specf.md` "Procesos de ejecución"; `security.md` "Secretos y repositorio público" (solo `schema.sql` y `datos_prueba.sql` ficticios); `security.md` "Datos sensibles" (hash bcrypt coste 12, tokens SHA-256); `security.md` "Protección de datos (RGPD)" (datos inventados); `task.md` fase 2.
- **Cómo voy a comprobar los criterios de aceptación:** ejecutar `schema.sql` en base vacía y confirmar 13 tablas; cargar `datos_prueba.sql`; revisar que no hay datos reales; pedir `/database/schema.sql` por navegador; probar inserciones: email duplicado cliente → error; dos citas no canceladas misma fecha/hora → error; una cancelada y otra no misma fecha/hora → permitido; cita con `id_cliente` inexistente → error; descripción 301 chars → error. Criterios globales.
- **Qué dejo para fases posteriores:** lógica de aplicación, scripts CLI, anonimización real, consultas de disponibilidad.

### Fase 3 – Base visual y página de error
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-3-base-visual`.
  2. Usar las fuentes que ya están en `public/fonts/` en formato `.ttf` (Cinzel-Regular.ttf, Cinzel-Bold.ttf, Lato-Regular.ttf, Lato-Bold.ttf y GreatVibes-Regular.ttf), con sus licencias OFL. Se cargan con `@font-face` desde el propio proyecto y no se descarga nada de internet. Si al llegar a la fase 3 falta alguna, avisaré al humano.
  3. Crear CSS base en `public/css/` con variables CSS: `--fondo: #0F0E0C`, `--dorado: #C3A573`, `--dorado-claro: #D3B380`, `--texto: #F2EDE4`, `--error: #E5484D`, `--gastos: #8C8377` (propuestas usadas tal cual hasta confirmación). Definir tipografías, base Lato 16px y estilos comunes (botones, campos, tarjetas, popups, mensajes error).
  4. Crear plantilla pública reutilizable (cabecera con logo y título, pie con dirección/teléfono/enlaces legales) leyendo datos de tabla `empresa`.
  5. Layout responsive con corte 1024px y comprobación 360px/1440px.
  6. Implementar página de error (404/error genérico) siguiendo `disenos/06-error.html` y `disenos/06-error-escritorio.html`, con botón para volver a la reserva.
  7. Configurar `public/index.php` para rutas inexistentes → error y, con `APP_DEBUG=false`, mostrar error genérico.
  8. Emitir cabeceras de seguridad base desde PHP: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin` y CSP `'self'` compatible con recursos propios.
- **Archivos/carpetas que voy a crear o cambiar:** `public/css/`, `public/fonts/`, `public/js/` (mínimo), `public/index.php`, `app/` (vistas/layout/controlador error), `config/` si hace falta.
- **Diseños de `disenos/` que voy a seguir:** `06-error.html`, `06-error-escritorio.html` (presentes). Para cabecera/pie/estilos comunes, referencia visual de pantallas públicas de `disenos/` (presentes).
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Diseño" (paleta, tipografías, responsive 1024px, 360/1440, sin scroll lateral); `specf.md` "Diseños de referencia (HTML)" (abrir HTML, seguir estructura/estilos, no copiar tal cual, no Tailwind, no recursos externos, no scripts de los HTML); `specf.md` "Guardarraíles" (datos empresa nunca a mano); `security.md` "Secretos y repositorio público" (`APP_DEBUG=false`, errores genéricos); `security.md` "Validación y protección de entradas" (escape `htmlspecialchars`, cabeceras, CSP `'self'`); `security.md` "Protección de datos (RGPD)" (sin recursos de terceros); `task.md` criterios globales.
- **Cómo voy a comprobar los criterios de aceptación:** colores/tipografías desde variables CSS (buscar hex fuera de variables); pestaña Red sin fuentes externas; URL inexistente muestra error con botón volver en 360/1440; cambiar datos empresa en BD y ver reflejo en cabecera/pie/error; `APP_DEBUG=false` fuerza error genérico sin detalles. Criterios globales.
- **Qué dejo para fases posteriores:** formulario reserva, panel, login, correos.

### Fase 4 – Inicio de sesión y plantilla del panel
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-4-login-panel` (si no existe ya) desde `main`.
  2. Actualizar `database/schema.sql` para incluir `'recordar'` en `tokens_usuario.tipo` (`ENUM('recuperacion','invitacion','recordar') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL`). La sentencia `ALTER TABLE` equivalente para BD local ya creada la aporta el humano (ya aplicada en local).
  3. Crear `scripts/instalar.php` (solo CLI, `php_sapi_name() === 'cli'`): si ya existe algún usuario no crea nada; pide nombre, email y contraseña por teclado (nunca como argumento); valida contraseña >=25 caracteres y >=1 carácter especial (no letra ni número; el espacio no cuenta) contando caracteres con `mb_strlen` (no bytes); crea la cuenta con `password_hash` bcrypt coste 12.
  4. Login en la ruta `ADMIN_PATH` (`.env`), con formulario que incluye casilla **"Mantener la sesión iniciada 14 días"** desmarcada por defecto. Verificación con `password_verify`. Mismo mensaje para email inexistente o contraseña incorrecta: "Email o contraseña incorrectos".
  5. Anti fuerza bruta: registrar en `intentos_login`; bloquear tras 5 intentos fallidos por el mismo email durante 15 minutos (el bloqueo aplica igual exista o no el email).
  6. Sesión segura: cookie `HttpOnly`, `SameSite=Strict`, `Secure` en producción; regenerar id al iniciar sesión; caducidad 30 min sin actividad cuando no se marca "Mantener sesión".
  7. "Mantener la sesión iniciada 14 días": si se marca, generar token aleatorio (`random_bytes`), guardar **solo su hash** en `tokens_usuario` tipo `recordar` con `caduca_en` a 14 días; guardar el token en cookie `HttpOnly`, `SameSite=Strict`, `Secure` en producción. El token rota cada vez que se usa para recuperar sesión. Al recuperar la sesión con el token `recordar`, regenerar el id de sesión igual que en un login normal. Antes de recuperarla, comprobar que el usuario sigue activo (`activo = 1`); si no lo está, anular el token y pedir login. Si la sesión normal caduca pero el token recordar es válido, reabrir sesión y rotar token. Cerrar sesión anula el token recordar de ese dispositivo. Cambiar o recuperar la contraseña anula los tokens `recordar` de todos los dispositivos del usuario.
  8. CSRF token en formularios del panel. Cierre de sesión por POST con CSRF válido.
  9. Proteger panel: sin sesión redirige a login; `Cache-Control: no-store` (y cabeceras afines) en respuestas del panel para que "atrás" no muestre datos; páginas panel con `noindex`; sin enlaces al panel en la parte pública.
  10. Plantilla panel: menú lateral en escritorio, barra superior con logo y botón ☰ en móvil; menú completo móvil según diseño. Marcar apartado activo. Página de inicio provisional del panel protegida (dashboard real en fase 17).
  11. Contradicción de diseño a anotar en log: `disenos/10-login*.html` no incluye la casilla "Mantener la sesión iniciada 14 días"; se añade con el estilo visual del diseño porque gana el intocable (`task.md`/`security.md`).
- **Archivos/carpetas que voy a crear o cambiar:** `database/schema.sql` (tipo `recordar`), `scripts/instalar.php`, `app/` (auth, control de acceso, vistas/layout panel), `public/index.php`, `public/css/`, `public/js/`.
- **Diseños de `disenos/` que voy a seguir:** `10-login.html`, `10-login-movil.html`, `13b-menu-movil.html` y menú lateral de `13-dashboard.html` (solo referencia de menú, sin implementar dashboard). Diseños presentes en `disenos/`. La casilla "Mantener la sesión iniciada 14 días" se añade por requisito de intocable aunque no aparezca en el diseño.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` (`ADMIN_PATH`, `tokens_usuario` tipo `recordar`, procesos/scripts); `security.md` (bcrypt coste 12, URL oculta no es seguridad, mismo mensaje, bloqueo 5/15 min, contraseña 25+ con carácter especial contando caracteres no bytes con `mb_strlen`, sesión `HttpOnly`/`SameSite=Strict`/`Secure` prod + regenerar id + 30 min, mantener sesión 14 días con token aleatorio/hash/rotación/anulación y comprobación de usuario activo, CSRF, no-store, noindex, instalar.php solo CLI sin contraseña por argumento); `task.md` fase 4.
- **Cómo voy a comprobar los criterios de aceptación:** `instalar.php` solo CLI y no crea si ya existe usuario; rechaza `Abcdefghijklmnopqrstuv!1` (24) y `Abcdefghijklmnopqrstuvw12` (25 sin especial); acepta `Abcdefghijklmnopqrstuv!12`; rechaza 24 caracteres con ñ (`Añcdefghijklmnopqrstuv!1`) contando caracteres; login solo en `ADMIN_PATH`; sin sesión redirige; mismo mensaje email inexistente/contraseña incorrecta; 5 fallos mismo email bloquean 15 min (incluso luego con contraseña correcta); hash `$2y$` en BD; casilla "Mantener la sesión iniciada 14 días" desmarcada por defecto; sin marcar => sesión caduca a 30 min; con marcar => sobrevive cierre navegador / >30 min inactividad y pide login tras 14 días (adelantando `caduca_en` en `tokens_usuario`); token recordar guardado como hash (no coincide con cookie); cerrar sesión con casilla marcada invalida y vuelve a pedir contraseña; "atrás" tras logout no muestra datos; POST sin CSRF válido rechazado (incl. logout); 1440px menú lateral con activo; 360px barra con ☰ abre/cierra menú. Zona horaria coherente con `Europe/Madrid` explicada en log y probada. Criterios globales.
- **Qué dejo para fases posteriores:** recuperación/invitación/mi cuenta/usuarios (fase 5), resto apartados, dashboard real.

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
- Nota v7 (corrección intento 2, criterios confirmados en intocables): logo incrustado en los correos de recuperación/invitación (no carga remota) con texto alternativo; botón "Copiar frase" con aviso del historial del portapapeles y alternativa compatible con http en local (copia una sola línea con las 25 palabras separadas por espacio); gestión de invitaciones pendientes en Usuarios (Reenviar invitación / Anular invitación) según `task.md`/`security.md`.
- Pruebas: `php -l`; flujo recuperar (email existente/no existente), token caducado/usado, comprobar que recuperación no cambia `frase_hash`/frase; crear frase/mostrar una vez/confirmación 3 palabras/cambio contraseña con frase correcta/incorrecta/bloqueo; regenerar frase (pide contraseña actual); invitación y aceptación; comprobar invalidación de tokens `recordar` al cambiar/recuperar; comprobar que BD guarda hashes (no frase/token plano); `git diff` sin intocables/diseños/data-ai/.env.

### Fase 6 – Apartado Empresa
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-6-empresa` desde `main`.
  2. Apartado Empresa en panel (protegido, sesión/rol, CSRF, PRG): editar nombre, NIF, email, teléfono, WhatsApp, dirección y logo. Leer/guardar en tabla `empresa` (fila única).
  3. Validar en servidor (sin perder lo escrito): nombre obligatorio; email con `@` y un punto después de la `@`; teléfono y WhatsApp españoles de 9 dígitos (+34 opcional); NIF válido (DNI, NIE o CIF con letra/dígito de control correcto: aceptar `B00000000` y `12345678Z`; rechazar `B00000001` y `12345678A`).
  4. Subida de logo: aceptar solo PNG/JPG/WebP de hasta 2 MB; comprobar tipo real con `finfo` (no por extensión); renombrar con nombre aleatorio; guardar en `public/uploads/` (carpeta no ejecutable para PHP, con protección). Rechazar SVG, archivos disfrazados (`.php` renombrado) y >2 MB. Mantener `public/img/logo.png` como logo por defecto si no hay subido.
  5. Al subir un logo nuevo válido: guardar el archivo original subido; crear una sola vez la copia reducida para correos (unos 280 px de ancho) con GD y guardarla en `public/uploads/` junto al logo subido, con nombre derivado del suyo (mismo nombre aleatorio con sufijo `-correo`, misma extensión de imagen). No sobrescribir `public/img/logo-correo.png` (está en git y es el logo por defecto). Los correos usarán la copia reducida de `public/uploads/` si existe y, si no, `public/img/logo-correo.png`. Solo `public/uploads/` debe necesitar permiso de escritura. Si no se puede crear la copia reducida, guardar igualmente el logo nuevo, mantener como fallback `public/img/logo-correo.png` (y cualquier copia reducida anterior válida si existiera) y mostrar aviso en el panel. No hace falta cambiar la base de datos: el nombre de la copia se deriva del nombre del logo guardado.
  6. Asegurar que cabecera, pie, páginas públicas y página de error leen logo y datos desde BD (sin datos a mano).
- **Archivos/carpetas que voy a crear o cambiar:** `app/Controladores/EmpresaControlador.php` (o equivalente), `app/Modelos/EmpresaModelo.php`, `app/Vistas/panel/empresa.php`, `app/rutas.php`/`public/index.php` (ruta panel), `public/css/app.css`, `public/js/` (si hace falta, externo), `public/uploads/` (runtime, no se sube), `config/`/helpers si hace falta para validación/subida.
- **Diseños de `disenos/` que voy a seguir:** `25-empresa.html`, `25-empresa-movil.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Base de datos" (`empresa` fila única); "Guardarraíles" (datos empresa nunca a mano); "Diseño" (logo por defecto/subido y logo de correos reducido con GD al subir, una sola vez); `security.md` "Validación y protección de entradas" (CSRF, validación servidor, escape, subida logo PNG/JPG/WebP <=2MB, `finfo`, nombre aleatorio, carpeta no ejecutable, SVG prohibido, CSP); "Roles y permisos" (solo panel autenticado); "Secretos y repositorio público"; `task.md` fase 6.
- **Cómo voy a comprobar los criterios de aceptación:** cambios persisten y se ven al recargar; validaciones (nombre obligatorio, email, teléfono/WhatsApp ES, NIF DNI/NIE/CIF con control) rechazan inválidos sin perder lo escrito; PNG 1MB aceptado; SVG/`.php` renombrado/3MB rechazados; cambio dirección/teléfono/logo reflejado en cabecera/pie públicas y error; al subir logo nuevo los correos siguientes usan `public/img/logo-correo.png` reducido (verificado en Mailpit) y no el original; si falla la copia reducida se guarda logo nuevo, se mantiene copia anterior y se muestra aviso. Criterios globales.
- **Qué dejo para fases posteriores:** textos legales (fase 12), uso del email de empresa en correos de reserva/aviso (fase 13).

### Fase 7 – Servicios
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-7-servicios` desde `main`.
  2. Actualizar `database/schema.sql` para reflejar los criterios confirmados de `servicios`: `nombre VARCHAR(80)` y nombre único (sin distinguir mayúsculas ni tildes). No aplicaré el cambio a la BD; dejaré el ALTER TABLE en el plan/log para que lo ejecutes tú.
  3. Página Servicios en panel (protegida, CSRF, PRG): listado + formulario de edición del servicio seleccionado (izquierda/arriba según diseño). La lista permite elegir cualquier servicio (activo o desactivado) para editarlo.
  4. Crear servicio (popup "+ Nuevo servicio"): nombre (obligatorio, máx 80, único sin distinguir mayúsculas ni tildes), descripción (máx 300, contador 0/300), precio (acepta `0`, acepta coma decimal `25,50`, rechaza negativo/no numérico), activo. Al guardar: popup se cierra y el servicio aparece al final de la lista; con X/cerrar no se guarda nada.
  5. Editar/activar/desactivar servicio desde el formulario. Validaciones servidor iguales en crear y editar; en popup los errores se muestran sin cerrar ni perder lo escrito.
  6. Reordenar con flechas ↑ ↓ intercambiando `orden` con el servicio adyacente (el primero no sube, el último no baja). El intercambio se calcula y persiste en servidor (no confiar en orden recibido del navegador). Nuevo orden se mantiene al recargar.
  7. En la lista mostrar una línea tras el 8.º servicio activo con el texto "Hasta aquí se ve sin pulsar 'Ver todos'". Los desactivados no cuentan para esos 8. Un servicio nuevo se añade al final.
  8. No implementar borrado. Servicios desactivados no se devolverán en la lista disponible para reservar (uso futuro).
  9. En móvil (360 px) la lista se verá como tarjetas (estilo reutilizable de fase 5) y el popup ocupará toda la pantalla. Solo CSS en `public/css/app.css` y JS externo en `public/js/` (sin JS/CSS inline).
- **Archivos/carpetas que voy a crear o cambiar:** `database/schema.sql` (definición), `app/Controladores/` (controlador servicios), `app/Modelos/ServicioModelo.php` (o equivalente), `app/Vistas/panel/servicios.php` (+ parcial/popup si hace falta), `public/index.php` o `app/rutas.php` (rutas panel), `public/css/app.css`, `public/js/panel.js` o JS específico de panel (externo).
- **Diseños de `disenos/` que voy a seguir:** `20-servicios.html`, `20-servicios-movil.html`, `21-popup-nuevo-servicio.html`, `21-popup-nuevo-servicio-movil.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Base de datos" (`servicios`: nombre VARCHAR(80) único sin distinguir mayúsculas/ni tildes, descripcion 300, precio 0 o más, activo, orden); `specf.md` "Guardarraíles" (no borrar servicios, descripción máx 300, precio guardado en cita no cambia, orden define reserva, nuevo al final); `security.md` "Roles y permisos" (solo panel autenticado), "Validación y protección de entradas" (CSRF, validación servidor, escape, PRG, sin JS inline/CSP), "Secretos y repositorio público"; `task.md` fase 7.
- **Cómo voy a comprobar los criterios de aceptación:** crear servicio válido; descripción >300 rechazada; nombre obligatorio/máx 80/único case+accent-insensitive sin perder lo escrito; precio negativo/no numérico rechazado, `0 €` aceptado y coma decimal aceptada; editar cualquier servicio activo/desactivado; flechas ↑↓ intercambian con adyacente en servidor, primero no sube/último no baja, orden persiste al recargar; línea tras 8.º activo (desactivados no cuentan); nuevo al final; popup abre/cierra con X sin guardar y al guardar cierra y aparece; validaciones en popup sin cerrar; no existe borrar; desactivado no sale en lista disponible para reservar; 360px tarjetas y popup pantalla completa. Criterios globales.
- **ALTER TABLE (no aplicado; compatible MySQL 8.4 / MariaDB 10.11+):** hace falta por nombre único y máximo 80 caracteres.
  ```sql
  ALTER TABLE servicios
    MODIFY nombre VARCHAR(80) NOT NULL,
    ADD UNIQUE KEY uk_servicios_nombre (nombre);
  ```
  Nota: la tabla ya usa `utf8mb4_unicode_ci`, por lo que la unicidad será sin distinguir mayúsculas ni tildes. Antes de aplicarlo, comprobar que no existan nombres duplicados normalizados.
- **Qué dejo para fases posteriores:** mostrar servicios en reserva (fase 10) y precios en citas (fases 11/14).

### Fase 8 – Horario y duración de los servicios
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-8-horario` desde `main`.
  2. Base de datos (modelo nuevo según `specf.md`): añadir `duracion_minutos` (SMALLINT UNSIGNED, de 15 a 240, tramo de 15) a `servicios`, `citas` y `cita_servicios`; crear tablas `franjas` (`id_franja`, `hora_inicio` TIME, `hora_fin` TIME, `creado_en`) y `ajustes_horario` (una sola fila: `id_ajuste_horario`, `intervalo_minutos` 15|30 por defecto 30, `actualizado_en`); eliminar tabla `horas`. Actualizar `database/schema.sql` y `database/datos_prueba.sql` (servicios con duraciones de ejemplo, franjas 10:00-13:00 y 18:00-21:00, intervalo 30 min, y citas/`cita_servicios` con `duracion_minutos` coherente). No ejecutar SQL: dar al humano las sentencias para su BD local (compatibles MySQL 8.4 / MariaDB 10.11+, en orden y separadas).
  3. Servicios (panel): añadir campo Duración en el formulario de edición y en el popup "+ Nuevo servicio" (`20-servicios`/`21-popup-nuevo-servicio` y versiones `-movil`) y mostrar la duración en la lista. Validar en servidor: entero entre 15 y 240 y múltiplo de 15. Al crear/editar servicio solo cambia `servicios.duracion_minutos` (no recalcula citas ya guardadas).
  4. Página Horario (`22-horario` / `22-horario-movil`, adaptada a franjas según `specf.md`): gestionar franjas de apertura (listar, añadir, cambiar, quitar) — horas en tramos de 15 min, `hora_fin` posterior a `hora_inicio`, sin solaparse entre franjas; selector de intervalo de horas de inicio (15 o 30, por defecto 30) guardado en `ajustes_horario`; activar/desactivar cada día de la semana (incluido sábado y domingo) en `dias_semana`.
  5. Al cambiar o quitar una franja de forma que queden citas pendientes afectadas (quedan fuera de las franjas/horas ofrecidas): detectar las citas pendientes afectadas y mostrar el aviso de la fase 9 si ya existe; si la fase 9 no está integrada aún, dejar la detección preparada y anotarlo en el log (sin perder la regla de aviso).
  6. Eliminar usos de la tabla `horas` en el código y confirmar que `schema.sql` + `datos_prueba.sql` se cargan en base vacía.
- **Archivos/carpetas que voy a crear o cambiar:** `database/schema.sql`, `database/datos_prueba.sql`, `app/Controladores/` (servicios/horario), `app/Modelos/ServicioModelo.php` y modelo(s) de horario/franjas/ajustes, `app/Vistas/panel/servicios.php`, `app/Vistas/panel/horario.php` (o equivalente), `public/index.php` o `app/rutas.php`, `public/css/app.css`, `public/js/` (JS externo propio).
- **Diseños de `disenos/` que voy a seguir:** `22-horario.html`, `22-horario-movil.html` (adaptados a franjas e intervalo según `specf.md`), `20-servicios.html`, `20-servicios-movil.html`, `21-popup-nuevo-servicio.html`, `21-popup-nuevo-servicio-movil.html` (campo Duración añadido con el mismo estilo). Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Base de datos" (`servicios.duracion_minutos` 15-240 tramos 15; `franjas` mismas para todos los días, tramos 15 min, fin>inicio, sin solape; `ajustes_horario` intervalo 15|30 por defecto 30; `citas`/`cita_servicios` guardan `duracion_minutos`; tabla `horas` eliminada); "Reglas de disponibilidad"/"Guardarraíles" (duración 15 min a 4 h en tramos de 15, no borrar servicios); `agent.md` "Horario" y "Servicios"; `security.md` (solo panel autenticado, CSRF, validación servidor, escape, PRG, sin JS inline/CSP, sin recursos externos); `task.md` fase 8.
- **Cómo voy a comprobar los criterios de aceptación:** servicio guarda duración 15 min y 4 h; rechaza 0, 10 min, 1h10, 4h15; duración visible en lista; servicios existentes quedan a 60 min tras SQL local; cada cita existente tiene duración = suma de sus servicios; cambiar duración de servicio no cambia citas guardadas; añadir franjas 10:00-14:00 y 16:00-20:00; rechazar fin<=inicio, hora no en tramo de 15 (10:10) y solape (13:00-17:00); editar/quitar franja; intervalo 15 o 30, por defecto 30; días activables/desactivables; cambio/quitar franja con citas pendientes afectadas dispara aviso fase 9 o queda anotado si fase 9 no integrada; `schema.sql` + `datos_prueba.sql` cargan sin errores en base vacía MySQL 8.4; tabla `horas` no existe y ningún código la usa. Criterios globales.
- **SQL para BD local (lo aporta la IA, lo ejecuta el humano; no se ejecuta desde la app):** ver respuesta de entrega de la fase 8 (en orden, separadas, compatibles MySQL 8.4 / MariaDB 10.11+).
- **Qué dejo para fases posteriores:** uso de franjas/intervalo/duración para calcular horas libres en reserva pública (fase 10), solapes con duración y bloqueo de franjas (fases 9/10/11/14) e integración visual completa del aviso de afectadas en fase 9.

### Fase 9 – Días no disponibles
- **Qué voy a hacer (en orden):**
  1. Trabajar en la rama `fase-9-dias-no-disponibles` (ya creada desde `main`, con fase 8 fusionada).
  2. Crear calendario propio reutilizable del panel en `public/js/` (JS propio, sin librerías, sin JS/CSS inline, compatible con CSP `'self'`), siguiendo `disenos/35-calendario-panel.html` y specf "Fechas y horas en el panel": campo de texto `dd/mm/aaaa` que abre el calendario al pulsar en cualquier parte del campo o con Enter; semanas lunes a domingo; mes/año en español; flechas para cambiar de mes; día de hoy marcado; al elegir día se rellena y cierra; Esc o clic fuera cierra sin cambiar; se puede escribir la fecha a mano; usable en 360 px (cabe en ancho, pulsable con dedo). Días no permitidos deshabilitados según el campo (en fecha de inicio de bloqueos, deshabilitar días anteriores a hoy). En par "desde / hasta", al elegir inicio el calendario de fin se abre en el mes de inicio y no permite días anteriores a la fecha de inicio.
  3. Usar ese calendario en los campos de fecha de bloqueos. Las horas de bloqueos ("desde"/"hasta") serán desplegables de 24 h en tramos de 15 minutos (00:00 a 23:45), con opción vacía porque son opcionales. Aplicar los mismos desplegables de hora (24 h, 15 min) a las franjas de Horario (pantalla de la fase 8) para coherencia del panel; se anotará en el log como cambio en pantalla de una fase ya cerrada (sin cambiar criterios de fase 8).
  4. Crear página de Días no disponibles (panel, protegida): formulario para crear bloqueo de día suelto, rango y franja horaria; listado de bloqueos con fechas/horas (y motivo cuando exista). Fechas mostradas siempre como `dd/mm/aaaa` en listado y en popups.
  5. Validar en servidor (sin perder lo escrito): recibir fecha como `dd/mm/aaaa` y hora como `HH:MM`; aceptar solo `dd/mm/aaaa`; comprobar que la fecha existe (rechazar `31/02/2027`, `2027-03-05`) con mensaje junto al campo; guardar fecha como `AAAA-MM-DD`. `fecha_inicio` obligatoria; `fecha_fin >= fecha_inicio`; si `fecha_fin` se deja vacía, guardar `fecha_fin = fecha_inicio`; no permitir `fecha_fin` anterior a hoy (sí se permite bloqueo para el día de hoy). Horas opcionales como par: si solo una de las dos (`hora_desde`/`hora_hasta`) está rellenada, rechazar; si hay horas, ambas válidas en tramos de 15 minutos (00:00-23:45) y `hora_hasta` posterior a `hora_desde`. Las fechas mal escritas (que no sean `dd/mm/aaaa` o que no existan) y una hora "hasta" igual o anterior a "desde" también se detectan en el navegador antes de enviar, marcadas junto a su campo, según el criterio común de formularios de `task.md`; el servidor lo vuelve a comprobar siempre. Motivo opcional, máximo 100 caracteres. En la vista, junto al campo motivo mostrar "No escribas datos de clientas". Toda salida escapada (el motivo se muestra como texto).
  6. Detectar citas pendientes afectadas (calculado siempre en servidor con `hora` de inicio y `duracion_minutos` de la cita; solo citas pendientes de hoy en adelante; las canceladas, realizadas o no presentadas no cuentan) por: (a) bloqueo de día entero: cualquier cita pendiente en esos días; (b) bloqueo de franja: cita que se solape aunque sea en parte (con bloqueo 18:00-20:00, una cita 17:00-18:00 o una que empiece a las 20:00 no cuenta; una 17:30-18:30 sí); (c) cambio o quitar franja de apertura: cita que ya no quepa entera dentro de ninguna franja de su día; (d) día de la semana desactivado en Horario: cualquier cita pendiente en ese día de la semana.
  7. Si hay citas pendientes afectadas, mostrar el popup `24-popup-citas-afectadas` con el número de citas afectadas y la recomendación de hablar con las clientas. "Cancelar" no guarda nada y vuelve a la misma pantalla con lo que se había escrito en el formulario (regla general de formularios). Al confirmar, el servidor vuelve a calcular las citas afectadas en ese momento y guarda (no se fía del número mostrado en el popup); las citas siguen pendientes, sin cambios. Este popup sustituye al aviso básico de la fase 8.
  8. Si no afecta a ninguna cita pendiente, guardar sin popup. Al borrar un bloqueo pedir confirmación y quitarlo del listado (CSRF + PRG).
  9. Mantener alcance de fase 9: la comprobación de que los bloqueos impiden reservar, y de que al borrar vuelven a estar disponibles, se verifica en la fase 10 (no se implementa la reserva pública en esta fase). No cambiar datos de la base local preexistentes sin preguntar; si algo no cuadra, parar y avisar; borrar lo creado para probar.
- **Archivos/carpetas que voy a crear o cambiar:** `app/Controladores/` (controlador bloqueos; ajuste en controlador de horario para popup de afectadas y para aceptar/validar horas en formato del panel), `app/Modelos/` (modelo bloqueos; reutilizar/ajustar consulta de citas pendientes afectadas), `app/Vistas/panel/` (vista días no disponibles + popup/markup del aviso; ajuste vista horario para desplegables de hora y visualización coherente), `public/index.php` (rutas panel, mismo patrón usado en fases anteriores; no mover rutas a `app/rutas.php`), `public/css/app.css`, `public/js/` (calendario propio reutilizable + JS propio necesario para popup/UX; sin inline).
- **Diseños de `disenos/` que voy a seguir:** `23-dias-no-disponibles.html`, `24-popup-citas-afectadas.html`, `23-dias-no-disponibles-movil.html`, `24-popup-citas-afectadas-movil.html`, `35-calendario-panel.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Fechas y horas en el panel" (dd/mm/aaaa, calendario propio en `public/js/`, días deshabilitados, par desde/hasta, hora desplegable 24h cada 15 min, validación servidor y guardado AAAA-MM-DD/HH:MM, mostrar fechas dd/mm/aaaa en listados/popups), `specf.md` "Base de datos" (`bloqueos`: fecha_fin vacía = inicio; rango; horas incluidas; motivo opcional) y "Reglas de disponibilidad" (no solape con bloqueos ni con citas; encaje en franjas); `specf.md` "Guardarraíles" (formularios: validación navegador + servidor, misma pantalla con lo escrito, sin JS/CSS inline); `agent.md` "Días no disponibles" y "Avisos al bloquear"; `security.md` (solo panel autenticado, CSRF, validación servidor, escape de salida, PRG, no detalles técnicos/SQL, datos ficticios, sin recursos externos); `task.md` fase 9.
- **Cómo voy a comprobar los criterios de aceptación:** crear bloqueo día suelto/rango/franja (24/12 18:00-20:00) y verlos en listado con fechas dd/mm/aaaa; rechazos con mensaje sin perder lo escrito (fin < inicio, fin anterior a hoy, solo una hora rellenada, hora_hasta <= hora_desde, hora no en tramo de 15 como 18:10, motivo > 100, fecha inexistente 31/02/2027, formato no dd/mm/aaaa como 2027-03-05); bloqueo para hoy permitido; inicio 25/12 con fin vacío guarda fin=25/12 (verificado en BD) y se muestra como día suelto; calendario propio: abre al pulsar campo/Enter, deshabilita anteriores a hoy en inicio, fin abre en mes de inicio y no permite anteriores; horas en desplegable 24h 15 min (también en franjas de Horario); motivo opcional con texto "No escribas datos de clientas" y motivo `<script>alert(1)</script>` mostrado como texto; popup `24` al crear bloqueo o cambiar/quitar franja o desactivar día de la semana con citas pendientes afectadas (número + recomendación), "Cancelar" no guarda y vuelve con lo escrito, confirmar recalcula en servidor y guarda dejando citas pendientes sin cambios; sin popup si no hay pendientes afectadas; canceladas/realizadas/no presentadas no cuentan; borrar pide confirmación y quita del listado; en 360 px tarjetas y popup usables/a pantalla completa. (La efectividad sobre reserva se comprueba en fase 10.) Criterios globales.
- **Qué dejo para fases posteriores:** aplicación real de bloqueos en calendario/horas disponibles de reserva pública (fase 10).

### Fase 10 – Reserva pública 1: pasos, calendario y horas
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-10-reserva-ui`.
  2. Maquetar la página pública de reserva siguiendo los diseños (móvil y escritorio): 3 pasos en este orden (1. Tus datos, 2. Servicios, 3. Fecha y hora) y tarjeta "Tu reserva". Los diseños `01` muestran servicios al final: se siguen sus bloques/estilo pero con este orden (gana el intocable).
  3. Implementar calendario dinámico (JS propio) que consulte disponibilidad al servidor. No permitir elegir hoy ni mañana; permitir desde pasado mañana hasta +60 días (`Europe/Madrid`). Deshabilitar días de semana inactivos y bloqueos de día completo.
  4. Implementar endpoint/acción de "horas disponibles por día" que reciba día y servicios elegidos y devuelva solo horas de inicio disponibles (sin datos de clientes/citas). La duración la calcula el servidor como suma de `duracion_minutos` de los servicios. Aplicar reglas de disponibilidad de `specf.md` en servidor (franjas + intervalo, encaje completo en franja, sin solape con citas no canceladas ni con bloqueos de franja). Sin servicios elegidos no se devuelven horas.
  5. Mostrar servicios activos ordenados por `orden`; mostrar 8 primeros y botón "Ver todos los servicios (N)" solo si hay más de 8 activos.
  6. Implementar tarjeta "Tu reserva": día/hora "Por elegir" cuando falte, servicios elegidos (o "Aún no has elegido servicios"), duración total, total en €, casilla privacidad, botón "Reservar cita" (sin guardar aún; el envío/guardado real se completa en fase 11).
  7. Responsive: escritorio dos columnas con tarjeta sticky que no tape pie; móvil una columna sin sticky, tarjeta al final.
  8. Mantener estado del formulario al cambiar tamaño (JS) sin perder datos escritos/seleccionados. Si tras elegir hora se cambian los servicios y la cita ya no cabe, quitar la hora y avisar; si sigue cabiendo, mantenerla.
  9. No incluir campo observaciones ni texto libre. No enlazar al panel.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (controlador público, consulta disponibilidad, vistas reserva), `public/index.php`, `public/css/`, `public/js/`.
- **Diseños de `disenos/` que voy a seguir:** `01-reserva.html`, `01b-reserva-horas.html`, `01-reserva-escritorio.html`, `01b-reserva-horas-escritorio.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Reglas de disponibilidad" (reglas 1-5, horas de inicio por franjas/intervalo, duración suma de servicios, sin solapes; servidor al devolver horas y al guardar en fase 11); "Guardarraíles" (antelación +2 a +60 días, 8 servicios visibles, duración 15-240, sin observaciones, datos empresa desde BD); "Diseño" (orden pasos datos/servicios/fecha-hora, responsive 1024px, 360/1440); `agent.md` "Página pública de reserva"; `security.md` "Datos sensibles" (horas disponibles solo devuelve horas); "Validación y protección de entradas" (validación servidor, escape, sin recursos externos); `task.md` fase 10.
- **Cómo voy a comprobar los criterios de aceptación:** solo formulario y enlaces legales; orden pasos 1. Tus datos, 2. Servicios, 3. Fecha y hora; sin servicios elegidos Fecha y hora pide elegir servicios y no muestra horas; sin observaciones; hoy=19 => 19 y 20 deshabilitados, 21 disponible; >60 días deshabilitado; días inactivos/bloqueos enteros deshabilitados; al pinchar día solo horas de inicio donde la cita entera cabe en una franja sin solaparse con cita no cancelada ni bloqueo de franja (ejemplo del criterio); si cambian servicios y ya no cabe se quita hora y avisa, si cabe se mantiene; cancelar cita en BD de pruebas libera hora; respuesta de horas sin datos de clientes/citas; 20 servicios activos => 8 visibles + botón "Ver todos los servicios (20)"; 8 o menos sin botón; servicio desplegado suma al total y aparece en Tu reserva; cambiar orden en panel cambia en reserva; sin día/hora muestra "Por elegir"; sin servicios "Aún no has elegido servicios" y total 0,00 €; con servicios muestra duración total; 1440px pasos izquierda y tarjeta derecha sticky sin tapar pie; 360px tarjeta al final sin sticky; redimensionar sin perder datos. Criterios globales.
- **Qué dejo para fases posteriores:** guardado real, validación de envío, antiabuso, página de gracias (fase 11).

### Fase 11 – Reserva pública 2: guardar la cita y página de gracias
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-11-reserva-guardar`.
  2. Validación servidor: nombre/apellido >=3, email con @ y punto tras @, teléfono español 9 dígitos (+34 opcional), al menos un servicio, privacidad marcada.
  3. Antiabuso: honeypot, máximo 3 citas pendientes futuras por email, máximo 5 reservas por hora desde la misma IP (propuesta), registrar en `intentos_reserva`.
  4. Revalidar disponibilidad en servidor al guardar (reglas 1-5 de `specf.md`) calculando la duración en el servidor como suma de `duracion_minutos` de los servicios elegidos (ignorar cualquier duración enviada por el navegador). Comprobar también que la hora de inicio está entre las horas ofrecidas y que la cita cabe en la franja.
  5. Guardar en **una sola transacción** cita + clienta (si es nueva) + `cita_servicios` (todo o nada): localizar/crear cliente por email; si existe, asociar cita al cliente existente y no cambiar su ficha. Crear cita con `duracion_minutos` calculada en servidor y `cita_servicios` con precio y `duracion_minutos` actuales del servicio. Total = suma de precios guardados.
  6. Protección contra solapes/carreras según `specf.md`: dentro de la transacción bloquear fila de `ajustes_horario` (`SELECT ... FOR UPDATE`), comprobar que no hay solape y guardar. Tratar conflicto de solape (o restricción única misma hora de inicio) como caso esperado (**no** error genérico). Si falla por hora ocupada/solape, no se guarda nada del intento (ni cita, ni clienta nueva, ni servicios) y no se envía ningún correo; volver al formulario con "Esa hora acaba de ocuparse, elige otra", conservando datos/día/servicios, dejando la hora sin elegir y recargando las horas del día sin la ocupada. El mensaje no da datos de la otra cita.
  7. Guardar resumen en sesión para página de gracias; mostrar leyendo solo sesión (no por id en URL).
  8. Página de gracias: resumen, aviso spam solo si correo configurado, botón WhatsApp con datos de empresa.
  9. Escapar toda salida (incluyendo nombre) en HTML.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (validación, servicio reserva, modelos cliente/cita/cita_servicios/intentos_reserva, vista gracias), `public/index.php`, `public/css/js`.
- **Diseños de `disenos/` que voy a seguir:** `01c-reserva-errores.html`, `02-gracias.html`, `01c-reserva-errores-escritorio.html`, `02-gracias-escritorio.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Reglas de disponibilidad" (servidor al guardar, duración calculada en servidor, sin solapes, transacción + bloqueo `ajustes_horario` + restricción única hora inicio); "Base de datos" (`cita_servicios.precio` y `duracion_minutos`, `citas.duracion_minutos`); "Guardarraíles" (validaciones formulario público, una cita por fecha/hora/solape, al menos un servicio, duración calculada en servidor); `agent.md` (asociar por email sin cambiar ficha; gracias con aviso spam condicional y WhatsApp); `security.md` "Datos sensibles" (gracias desde sesión, no por id URL); "Validación y protección de entradas" (validación servidor, PDO preparado, escape HTML, CSRF, honeypot, 3 citas pendientes/email, 5 reservas/hora/IP propuesta); "Protección de datos" (sin campo libre, datos ficticios); `task.md` fase 11.
- **Cómo voy a comprobar los criterios de aceptación:** rechazos con mensaje en español (nombre/apellido <3, email inválido, teléfono español 9 dígitos, sin servicios, privacidad sin marcar); dos pestañas con citas que se solapan: la primera guarda; la segunda vuelve al formulario con "Esa hora acaba de ocuparse, elige otra", conserva datos/día/servicios, deja la hora sin elegir y recarga las horas del día sin la ocupada; si la segunda usaba email nuevo, no quedan ni clienta ni `cita_servicios` (HeidiSQL). Dos peticiones simultáneas que se solapan (local, datos ficticios): solo 1 cita en BD y la otra recibe el mismo mensaje, no página de error; ninguna reserva rechazada por hora ocupada/solape envía correo. Envío manual de día no permitido, hora solapada, hora no ofrecida o cita que no cabe en franja se rechaza en servidor; duración calculada en servidor (ignorar valor enviado por navegador); varios servicios y total coincide; cambio posterior de precio no altera citas guardadas; 4ª cita pendiente futura mismo email rechazada; honeypot relleno no crea cita; 6ª reserva misma IP/hora rechazada; email existente con otro nombre/teléfono no cambia ficha; nombre `<script>alert(1)</script>` se muestra como texto; gracias con resumen, aviso spam solo si correo configurado, WhatsApp, recargar/cambiar URL no muestra otra cita. Criterios globales.
- **Qué dejo para fases posteriores:** páginas legales (fase 12), correos (fase 13).

### Fase 12 – Páginas legales
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-12-legales`.
  2. Crear páginas de política de privacidad, política de cookies y aviso legal, accesibles desde pie/enlaces públicos.
  3. Usar textos provisionales marcados claramente como "TEXTO PROVISIONAL – PENDIENTE DE REVISIÓN LEGAL" (los definitivos los aporta empresa/asesor).
  4. Bloque de datos del titular rellenado dinámicamente desde tabla `empresa` (NIF, nombre, dirección, email, teléfono/WhatsApp según corresponda).
  5. Asegurar enlaces legales en pie y enlace a privacidad desde reserva.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (vistas/controlador páginas legales), `public/index.php`, `public/css`.
- **Diseños de `disenos/` que voy a seguir:** `03-politica-privacidad.html`, `04-politica-cookies.html`, `05-aviso-legal.html`, `03-politica-privacidad-escritorio.html`, `04-politica-cookies-escritorio.html`, `05-aviso-legal-escritorio.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Guardarraíles" (datos empresa nunca a mano; textos legales sin datos escritos dentro); `security.md` "Protección de datos (RGPD)" (páginas privacidad/cookies/aviso legal; textos aporta empresa/asesor, IA deja estructura); `security.md` "Datos sensibles" (datos empresa públicos en web/legales); `task.md` fase 12.
- **Cómo voy a comprobar los criterios de aceptación:** existen las 3 páginas y muestran datos de `empresa` (incluido NIF); cambiar datos en Empresa se refleja en reserva, gracias (WhatsApp), legales y error; buscar en código dirección/teléfono/email de datos de prueba no da resultados fuera de `database/datos_prueba.sql`. Criterios globales.
- **Qué dejo para fases posteriores:** correos (fase 13).

### Fase 13 – Correos de reserva y recordatorio
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-13-correos-reserva`.
  2. Plantilla correo confirmación a clienta: fecha, hora, servicios, total, datos de contacto y WhatsApp de empresa.
  3. Correo aviso a empresa: fecha, hora, servicios, precio a pagar, nombre, apellido, email y teléfono; destinatario = email de tabla `empresa`.
  4. Integrar envío al flujo de reserva web (solo origen web) **solo cuando la reserva se ha guardado correctamente**; una reserva rechazada por hora ocupada no dispara envío. Si falla el envío, la cita se guarda igual y el fallo se registra en log del servidor sin datos personales.
  5. Remitente: `MAIL_ADDRESS`; nombre remitente = nombre empresa. Reply-To en correos a clienta = email de empresa.
  6. `MAIL_ADDRESS` vacío: no intentar enviar, no romper reserva.
  7. Crear `scripts/recordatorios.php` (solo CLI): citas pendientes dentro de próximas 24h con `recordatorio_enviado_en` NULL; envía y marca; idempotente.
  8. No enviar recordatorio a cancelada/realizada/no presentado.
  9. Escapar toda salida HTML en correos.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (servicio correo/plantillas), `scripts/recordatorios.php`, integración en flujo de reserva.
- **Diseños de `disenos/` que voy a seguir:** `30-correo-confirmacion.html`, `31-correo-recordatorio.html`, `32-correo-aviso-empresa.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Correo: dos correos distintos" (desde `MAIL_ADDRESS`, Reply-To email empresa, vacío => no envía); `specf.md` "Reglas de disponibilidad / Recordatorio" (pendiente, <24h, `recordatorio_enviado_en` vacío, web o panel); `specf.md` "Procesos de ejecución" (cron 15 min propuesta); `agent.md` "Correos"; `security.md` "Secretos y repositorio público" (cuenta envío solo `.env`, sin datos personales en logs); `security.md` "Validación y protección de entradas" (escape HTML en correos); `security.md` "Scripts" (solo CLI); `task.md` fase 13.
- **Cómo voy a comprobar los criterios de aceptación:** reserva envía confirmación a clienta y aviso a empresa con datos correctos; fallo de envío no impide guardar cita y queda en log sin datos personales; cambiar datos empresa y ver correos siguientes actualizados; `recordatorios.php` solo CLI; cita pendiente <24h recibe 1 recordatorio, segunda ejecución no duplica; cancelada/realizada/no presentado no reciben; From = `MAIL_ADDRESS`, Reply-To = email empresa; `MAIL_ADDRESS` vacío => reserva completa sin envío; una reserva rechazada porque la hora acaba de ocuparse no envía correo ni a la clienta ni a la empresa; nombre con `<script>` aparece como texto; en local ningún correo sale a direcciones reales. Criterios globales.
- **Qué dejo para fases posteriores:** gestión citas panel (fase 14) usa reglas de recordatorio/origen.

### Fase 14 – Gestión de citas en el panel
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-14-citas-panel`.
  2. Listado de citas: fecha, hora, nombre cliente, servicios, total, estado; orden por fecha; buscador por email.
  3. Crear cita desde panel: permite cualquier fecha (hoy/mañana/bloqueada) y cualquier hora de inicio en tramos de 15 minutos (también fuera de las franjas), pero rechaza si se solapa con otra cita no cancelada (regla 5) o si no termina el mismo día, mostrando "Esa hora ya tiene una cita, elige otra" y conservando lo rellenado (sin guardar nada). Duración = suma de servicios (calculada en servidor). No envía correos.
  4. Editar cita: fecha, hora, servicios, estado. Al cambiar fecha/hora poner `recordatorio_enviado_en = NULL`.
  5. Mover a una fecha/hora en la que se solaparía con otra cita no cancelada se rechaza mostrando "Esa hora ya tiene una cita, elige otra" y conservando lo rellenado (sin guardar nada). Cancelar deja libre su tramo. No borrar cita.
  6. Servicios en cita: añadir con precio y duración actuales y recalcular total y duración; quitar baja total y duración; no permitir dejar cita sin servicios. Si con la duración nueva la cita se solaparía con otra, rechazar con mensaje y no cambiar nada.
  7. Estados solo pendiente/realizada/cancelada/no_presentado desde panel.
  8. Resaltar citas pasadas pendientes.
  9. Creación desde panel no dispara correos de confirmación/aviso. Aplicar protección contra solapes de `specf.md` (transacción + bloqueo `ajustes_horario`) también en crear/mover/cambiar servicios desde panel.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (controladores/modelos/vistas citas), `public/css/js`.
- **Diseños de `disenos/` que voy a seguir:** `14-citas.html`, `15-cita-crear.html`, `16-cita-editar.html`, `14-citas-movil.html`, `15-cita-crear-movil.html`, `16-cita-editar-movil.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Reglas de disponibilidad" (panel: regla 5 y terminar mismo día; tramos 15 min; protección contra solapes con transacción + bloqueo `ajustes_horario`); "Base de datos" (`citas` estado/origen/recordatorio_enviado_en/duracion_minutos, `cita_servicios` precio y duracion_minutos al añadir, total = suma precios; cambio fecha/hora => recordatorio NULL); "Guardarraíles" (no borrar citas, no solapes, siempre >=1 servicio, duración calculada en servidor); `agent.md` "Citas" y "Correos" (panel no envía confirmación/aviso, sí recordatorio); `security.md` (permisos, CSRF, validación, escape, PDO); `task.md` fase 14.
- **Cómo voy a comprobar los criterios de aceptación:** listado con campos/orden; buscador por email; crear cita hoy/mañana/día bloqueado válida con hora inicio en tramos de 15 min (también fuera de franjas) pero nunca solapándose con otra no cancelada; editar fecha/hora/servicios/estado; sin borrar; mover a fecha/hora que se solaparía rechazado mostrando "Esa hora ya tiene una cita, elige otra" y conservando lo rellenado; si mientras se crea/edita en panel se reserva desde la web una cita que se solapa (dos pestañas), al guardar no se guarda nada y se muestra el mismo mensaje sin perder lo rellenado; crear desde panel no envía correos; cita panel recibe recordatorio; creada con <24h sale en siguiente ejecución si pendiente y no pasada; cambiar fecha/hora no envía correo y resetea recordatorio; añadir/quitar servicio actualiza total y duración; si duración nueva se solapa se rechaza y no cambia nada; no dejar sin servicios; cancelar deja libre su tramo; estados solo 4; pasadas pendientes resaltadas; 360px usable. Criterios globales.
- **Qué dejo para fases posteriores:** popups cliente (fase 15), dashboard (fase 17).

### Fase 15 – Clientes, mejores clientes y anonimización
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-15-clientes`.
  2. Listado clientes (un cliente por email) con nombre, apellido, email, teléfono y nº de citas.
  3. Popup filtros (nombre/apellido, teléfono, email) combinables (AND), coincidencia parcial sin mayúsculas/tildes; en teléfono ignorar espacios y prefijo +34.
  4. Popup "Ver ingresos": total gastado (solo citas realizadas), nº citas realizadas, lista de citas.
  5. Popup "Editar": editar nombre, apellido, email, teléfono; guardar y reflejar en citas; rechazar email duplicado de otro cliente.
  6. Enlace "Editar ficha de la clienta" desde edición de cita abre el mismo popup.
  7. Mejores clientes: top 10 por gasto total de citas realizadas, agrupando por email.
  8. Crear `scripts/anonimizar.php` (solo CLI): anonimiza clientes cuya última cita fue hace más de 3 años (nombre, apellido, email, teléfono) y marca `anonimizado_en`; no borra citas ni afecta ingresos. Además borra registros de `intentos_login` e `intentos_reserva` de más de 30 días (confirmado; mismo script, ejecución diaria en producción según `specf.md`).
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (controladores/modelos/vistas clientes/mejores clientes), `scripts/anonimizar.php`, `public/css/js`.
- **Diseños de `disenos/` que voy a seguir:** `17-clientes.html`, `17b-popup-filtros-clientes.html`, `18-popup-ingresos-cliente.html`, `18b-popup-editar-cliente.html`, `19-mejores-clientes.html` y versiones móviles (`17-clientes-movil.html`, `17b-popup-filtros-clientes-movil.html`, `18-popup-ingresos-cliente-movil.html`, `18b-popup-editar-cliente-movil.html`, `19-mejores-clientes-movil.html`). Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Guardarraíles" (filtros combinables, coincidencia parcial sin mayúsculas/tildes, teléfono ignora espacios/+34); `specf.md` "Base de datos" (`clientes.anonimizado_en`); `specf.md` "Procesos de ejecución" (`scripts/anonimizar.php` anonimiza >3 años y borra IPs >30 días; cron diario en producción); `agent.md` "Clientes" y "Mejores clientes"; `security.md` "Protección de datos (RGPD)" (anonimizar tras 3 años, conservar citas para ingresos); `security.md` "Datos sensibles" (IPs de intentos se borran a los 30 días con `scripts/anonimizar.php`); `security.md` "Scripts" (solo CLI); `security.md` (CSRF, validación, escape, permisos); `task.md` fase 15.
- **Cómo voy a comprobar los criterios de aceptación:** un cliente por email con contador; filtros combinables y limpiar; búsquedas "lucia/navarro/nav" y "612 345/345678/+34612345678"; sin resultados muestra "No hay clientes con esos filtros"; botones Ver ingresos/Editar abren popup en misma página; Ver ingresos muestra total solo realizadas (ej. 45 € y 2 citas); Editar guarda y refleja en citas; email duplicado rechazado sin cerrar popup; cierres de popups correctos; enlace desde editar cita abre popup editar; mejores clientes top 10 solo realizadas; `anonimizar.php` anonimiza >3 años y mantiene ingresos; `anonimizar.php` borra `intentos_login` e `intentos_reserva` de más de 30 días y mantiene los recientes; script solo CLI; 360px tarjetas y popups pantalla completa. Criterios globales.
- **Qué dejo para fases posteriores:** gastos y dashboard.

### Fase 16 – Gastos
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-16-gastos`.
  2. Listado de gastos con filtros por mes y categoría y total del filtrado.
  3. Alta/edición/borrado. Borrado con confirmación.
  4. Validar: fecha, concepto obligatorio <=150, categoría en lista fija, importe numérico > 0, enlace factura opcional pero si existe debe empezar por `https://` y <=500.
  5. Enlace factura escapado, `target="_blank" rel="noopener noreferrer"`. La app nunca lo visita/descarga.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (controlador/modelo/vistas gastos), `public/css/js`.
- **Diseños de `disenos/` que voy a seguir:** `28-gastos.html`, `29-gasto-formulario.html`, `28-gastos-movil.html`, `29-gasto-formulario-movil.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Base de datos" (`gastos`, categorías fijas); `specf.md` "Guardarraíles" (gastos manuales, no automáticos; concepto <=150; importe >0; enlace opcional; borrar con confirmación); `security.md` "Datos sensibles" (gastos solo panel); `security.md` "Validación y protección de entradas" (enlace solo `https://`, rechazar `javascript:` y otros esquemas, máximo 500, escapado, `noopener noreferrer`, nunca visitado por la app); `security.md` (CSRF, validación, permisos); `task.md` fase 16.
- **Cómo voy a comprobar los criterios de aceptación:** crear gasto válido con/sin enlace; rechazar importe 0/negativo/no numérico, concepto vacío o >150, enlace no https (incl. `javascript:alert(1)`); enlace abre en pestaña nueva y sin petición server-side; editar y borrar con confirmación; filtros por mes/categoría y total correcto; 360px tarjetas. Criterios globales.
- **Qué dejo para fases posteriores:** dashboard (fase 17).

### Fase 17 – Dashboard
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-17-dashboard`.
  2. Dashboard como página principal del panel.
  3. Calcular ingresos (suma citas realizadas) por periodo: día, semana, mes o rango.
  4. Calcular ingresos previstos (suma citas pendientes) mismo periodo.
  5. Calcular gastos mismo periodo y beneficio = ingresos realizados - gastos (pendientes no cuentan).
  6. Gráfica mensual (ingresos y gastos por mes) dibujada con CSS/SVG/Canvas propio (sin librerías externas).
  7. Mostrar gastos por categoría del periodo.
  8. Botón "Añadir gasto" que abre formulario y al guardar vuelve al dashboard con cifras actualizadas.
  9. Beneficio negativo con signo menos y color de error.
- **Archivos/carpetas que voy a crear o cambiar:** `app/` (controlador/modelo/vistas dashboard), `public/css/js` (gráfica propia).
- **Diseños de `disenos/` que voy a seguir:** `13-dashboard.html`, `13-dashboard-movil.html`. Presentes en `disenos/`.
- **Reglas de `specf.md` y `security.md` que aplico:** `specf.md` "Diseño" (gráfica hecha a mano, sin librerías ni servicios externos); `specf.md` "Guardarraíles" (beneficio sin contar pendientes); `agent.md` "Dashboard"; `security.md` (permisos servidor, escape salida, sin recursos externos); `task.md` fase 17.
- **Cómo voy a comprobar los criterios de aceptación:** selector día/semana/mes/rango; ingresos previstos mismo periodo; gráfica por meses sin librerías externas; datos de prueba (3 realizadas 20€ enero, 1 cancelada) => 60€ ingresos enero; gastos mismo periodo; gastos por categoría; beneficio 60-25=35€; beneficio negativo con signo menos y color error; botón Añadir gasto actualiza dashboard al volver; 360px selector, botón, 4 tarjetas 2x2, gráfica y gastos por categoría, sin scroll lateral (gráfica deslizable dentro de su recuadro). Criterios globales.
- **Qué dejo para fases posteriores:** README (18), publicación (19).

### Fase 18 – README final
- **Qué voy a hacer (en orden):**
  1. Crear rama `fase-18-readme`.
  2. Escribir `README.md` sustituyendo el existente: qué es la app y para quién, tecnología, cómo instalar en local con `.env.example` y datos de prueba, cómo se ha trabajado (archivos intocables, `disenos/`, plan y logs en `data-ai-public/`) y licencia.
  3. Incluir licencia: todos los derechos reservados, igual que `LICENSE`, y que el nombre MDR Nails y su logo no se pueden usar sin permiso del titular.
  4. Revisar que no contiene ruta del panel, contraseñas, claves ni datos personales reales.
- **Archivos/carpetas que voy a crear o cambiar:** `README.md`.
- **Diseños de `disenos/` que voy a seguir:** ninguno.
- **Reglas de `specf.md` y `security.md` que aplico:** `task.md` fase 18; `security.md` "Secretos y repositorio público" (no exponer ruta panel/contraseñas/claves/datos reales); `specf.md` "Procesos de ejecución" (pasos locales reales).
- **Cómo voy a comprobar los criterios de aceptación:** seguir README en equipo limpio con Laragon y BD vacía para arrancar con datos de prueba; buscar ruta panel/secretos/datos reales en README; comparar texto de licencia con `LICENSE`. Criterios globales.
- **Qué dejo para fases posteriores:** publicación (fase 19).

### Fase 19 – Publicación en el hosting (última)
- **Qué voy a hacer (en orden):**
  1. **Antes de empezar:** comprobar que `specf.md` "Pendiente de decidir" tiene hosting y dominio decididos y escritos. Si no está, me detengo y aviso.
  2. Crear rama `fase-19-publicacion` solo cuando se den las condiciones previas.
  3. Escribir `data-ai-public/publicacion.md` con guía paso a paso para el hosting elegido, sin contraseñas, sin ruta del panel y sin datos del hosting (usuario, IP, rutas del servidor).
  4. Dejar lista configuración de producción en código/config: `APP_ENV=production`, `APP_DEBUG=false`, cookies `Secure`, `HttpOnly`, `SameSite`, redirección HTTP→HTTPS y acceso web solo a `public/`.
  5. Comprobar en local con configuración de producción que los errores muestran página genérica.
  6. No ejecutar tareas de hosting: las tareas del humano quedan documentadas en la guía (DB y usuario con permisos mínimos, cargar schema sin datos_prueba, subir proyecto con raíz en `public/`, `.env` producción con `ADMIN_PATH` distinto y correo, `composer install` sin dev, HTTPS, crear cuenta con `php scripts/instalar.php`, datos reales Empresa, textos legales definitivos, cron recordatorios/anonimizar, SPF/DKIM, backups).
- **Archivos/carpetas que voy a crear o cambiar:** `data-ai-public/publicacion.md` y ajustes mínimos de código/config necesarios para producción en `config/`/`public/index.php`/bootstrap.
- **Diseños de `disenos/` que voy a seguir:** ninguno nuevo; se verifica lo ya implementado.
- **Reglas de `specf.md` y `security.md` que aplico:** `task.md` fase 19 (no empezar sin hosting/dominio decidido; IA no entra en hosting; IA prepara local y guía); `specf.md` "Procesos de ejecución / Despliegue"; `security.md` "Secretos y repositorio público" (sin contraseñas/ruta panel/datos hosting en guía; no subir `.env` ni backups); `security.md` "Autenticación del panel" (cookies `Secure` en producción); `security.md` "Validación y protección de entradas" (HTTPS obligatorio en producción); `security.md` "Límites de la IA" (sin acceso a producción ni datos reales).
- **Cómo voy a comprobar los criterios de aceptación:** verificar redirección HTTP→HTTPS en config; comprobar que recursos sensibles no son servibles (webroot `public/`); forzar error con `APP_DEBUG=false` => página genérica; revisar que `publicacion.md` no contiene secretos/ruta panel/datos hosting. Los criterios de hosting real (HTTPS real, cron, SPF/DKIM, backups, reserva real) se documentarán como comprobaciones del humano en la guía y en el log. Criterios globales.
- **Qué dejo para fases posteriores:** ninguna (última fase).

## Decisiones que propongo
1. **Capturador de correo en local (fases 5/13): propongo Mailpit.**
   - **Por qué:** captura SMTP sin enviar correos reales, cumple `specf.md` "Correo en local" y `security.md` "Protección de datos", y no añade dependencias al proyecto. Configuración local típica: `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, `MAIL_ADDRESS` inventada, `MAIL_PASS` vacío/ficticio según capturador.
   - **Alternativa:** el capturador que ya traiga Laragon, si prefieres no instalar Mailpit.

2. **Valor de ejemplo para `ADMIN_PATH` en `.env.example`: `/panel-ejemplo-cambiar`.**
   - **Por qué:** `specf.md` exige `ADMIN_PATH` en `.env.example`, pero `security.md` prohíbe exponer la ruta real. Un placeholder inventado cumple ambas. El valor real solo irá en `.env`.

3. **Estructura de `app/` (definitiva, se usa igual en todas las fases).**
   - `public/index.php`: única entrada; recibe todas las peticiones y las pasa a `app/rutas.php`.
   - `app/rutas.php`: lista de direcciones y qué controlador atiende cada una. La ruta del panel sale de `ADMIN_PATH` del `.env`.
   - `app/Controladores/`: reciben la petición, validan y llaman a modelos y servicios.
   - `app/Modelos/`: solo consultas a la base de datos con PDO y sentencias preparadas.
   - `app/Servicios/`: lógica compartida (correo, disponibilidad, reservas…).
   - `app/Utilidades/`: sesión, CSRF, validación, escape de salida y respuestas de error.
   - `app/Vistas/plantillas/` (cabecera, pie, menú del panel), `app/Vistas/publico/`, `app/Vistas/panel/` y `app/Vistas/correos/`.
   - `config/`: carga del `.env` y configuración.
   - **Regla:** si en alguna fase necesito otra carpeta, no la crearé: lo anotaré en el log y te lo preguntaré. La ubicación de cada tipo de archivo es la indicada arriba y se mantiene en todas las fases.

4. **CSP inicial compatible con la app.**
   - **Por qué:** `security.md` exige CSP solo con `'self'`. Permitirá recursos propios (CSS/JS/fuentes/imágenes del propio dominio) y nada externo. No se copiarán inline scripts/styles de los HTML de diseño.

5. **Limpieza de `intentos_login` e `intentos_reserva` a 30 días (confirmada).**
   - **Decisión del humano:** confirmada la limpieza a 30 días dentro de `scripts/anonimizar.php`, que se ejecuta una vez al día; no se crea script separado. (Reflejado en `specf.md`, `security.md` y `task.md` actualizados por el humano.)

6. **Aviso de "hora desactivada con citas pendientes" (fase 8/9) (decisión aprobada por el humano).**
   - **Decisión aprobada por el humano:** la detección se implementa en fase 8 y el popup completo en fase 9, conectando ambos; si fase 8 se cierra antes, quedará anotado en el log.

7. **Filas de `dias_semana` en `schema.sql` (confirmada).**
   - **Decisión del humano:** de acuerdo. Las 7 filas (lunes a domingo) se cargan como catálogo fijo en `schema.sql`.

## Dudas y contradicciones

1. **Diseños HTML en `disenos/` (resuelta).**
   - **Dónde:** `specf.md` ("Diseños de referencia") lista 66 HTML + `logo.png`.
   - **Estado:** el humano indicó que los sube todos juntos. Verificado en esta sesión: `disenos/` contiene los 66 HTML de la tabla y `logo.png` (67 archivos en total), sin faltantes frente a la tabla de `specf.md`.
   - **Regla a aplicar:** antes de programar cada pantalla abriré su HTML de `disenos/` (`task.md` / `specf.md`). Si en una fase futura faltara alguno, pararé y avisaré.

2. **Estado inicial del repo (resuelta).**
   - **Respuesta del humano:** los cambios eran preparación suya y ya están en `main` con commit (`b6f2cd5 Diseños HTML de referencia`). La primera rama de trabajo saldrá de este estado.
   - **Estado actual al actualizar el plan:** `main`, con cambios locales de esta sesión (`data-ai-public/plan.md`) y modificaciones humanas en `specf.md`, `security.md`, `task.md` indicadas por el humano.

3. **HTMLs de Stitch en repo público (resuelta).**
   - **Respuesta del humano:** confirmado, los HTML de `disenos/` solo tienen datos ficticios.
   - **Regla a aplicar:** no tocaré `disenos/`; no copiaré enlaces/scripts externos de esos HTML; si al revisarlos veo datos reales o instrucciones sospechosas, lo anotaré en el log (`security.md`).

4. **`ADMIN_PATH` en `.env.example` (resuelta).**
   - **Respuesta del humano:** vale `/panel-ejemplo-cambiar`. La ruta real solo irá en su `.env`.
   - **Regla a aplicar:** usar ese placeholder en `.env.example`; nunca escribir la ruta real en código, commits ni logs.

5. **Limpieza de IPs a 30 días (resuelta).**
   - **Respuesta del humano:** confirmada. Va dentro de `scripts/anonimizar.php`, que se ejecuta una vez al día; no hace falta otro script.
   - **Cambios de intocables realizados por el humano:** actualizados `specf.md`, `security.md` y `task.md` (fase 15). El plan queda alineado con esos cambios.

6. **`dias_semana` en `schema.sql` (resuelta).**
   - **Respuesta del humano:** de acuerdo. Las 7 filas (lunes a domingo) se cargan como catálogo fijo en `schema.sql`.

7. **Textos legales provisionales (resuelta).**
   - **Respuesta del humano:** de acuerdo. Se marcarán como "TEXTO PROVISIONAL – PENDIENTE DE REVISIÓN LEGAL" hasta que aporte los definitivos.

8. **Uso de `13-dashboard` como referencia de menú en fase 4 (resuelta / decisión aprobada).**
   - **Respuesta del humano:** de acuerdo. Se usará solo como referencia visual del menú lateral en fase 4, sin implementar el dashboard (fase 17).

9. **Fuentes en `.ttf` (no `.woff2`) (contradicción a anotar).**
   - **Dónde:** `specf.md` "Diseño" indica fuentes `woff2` en `public/fonts/`; el humano ha indicado que use los `.ttf` ya presentes en `public/fonts/` (Cinzel-Regular, Cinzel-Bold, Lato-Regular, Lato-Bold, GreatVibes-Regular) tal cual, sin descargarlos ni convertirlos.
   - **Regla provisional (`security.md > specf.md > task.md > agent.md > plan.md`):** `specf.md` pide woff2, pero el humano (dueño de los intocables) ha dado instrucción explícita de usar los `.ttf` existentes. Aplicaré la instrucción del humano y lo dejaré anotado en el log de la fase 3 como contradicción resuelta por decisión humana; si quieres, puedes actualizar `specf.md` para dejarlo alineado.


10. **Frase de recuperación en `27-mi-cuenta` (contradicción a anotar).**
    - **Dónde:** `disenos/27-mi-cuenta.html` y `disenos/27-mi-cuenta-movil.html` no incluyen UI para frase de recuperación de 25 palabras (crear/ver una vez/regenerar, confirmación de 3 palabras por posición, ni campo para introducir frase al cambiar contraseña).
    - **Regla a aplicar:** gana el intocable (`task.md`/`specf.md`/`security.md`). Se implementará con el estilo visual existente y se anotará en el log de la fase 5.

11. **Fase 5 (decisiones confirmadas).**
    - Frase de recuperación de 25 palabras confirmada (intocables actualizados en main). Caducidad enlace recuperación 30 min confirmada. Diseño de correos confirmado.
## Criterios pendientes de confirmar
Hay criterios marcados `(propuesta — confirmar)` en `task.md` (fases 1-19), `specf.md` (colores `#F2EDE4`, `#E5484D`, `#8C8377`, Lato 16px, corte responsive 1024px, correos fondo claro, cron recordatorios cada 15 min) y `security.md` (bloqueo 5 intentos/15 min, contraseñas 12 chars, caducidad sesión 30 min, recuperación 30 min, 5 reservas/hora/IP).

**Nota de actualización (v2):** la limpieza de IPs a 30 días y la ejecución diaria de `scripts/anonimizar.php` ya no son propuestas: el humano las confirmó y actualizó `specf.md`, `security.md` y `task.md`.

**Compromiso:** antes de empezar cada fase, revisaré sus criterios y los globales aplicables y te avisaré si siguen marcados como `(propuesta — confirmar)`, para que decidas si se confirman o se ajustan. No los trataré como definitivos hasta que lo indiques.

## Historial de versiones
- v12 - 2027-01-01 - Fase 9 ampliada tras intento 1 Incorrecto: calendario propio reutilizable en `public/js/` (diseño 35, dd/mm/aaaa, par desde/hasta, 360 px) y horas en desplegable 24 h de 15 en 15 min en bloqueos y franjas de Horario (fase 8, cambio anotado en log); servidor acepta solo dd/mm/aaaa (rechaza fecha inexistente/formato inválido) y guarda AAAA-MM-DD; fechas mostradas como dd/mm/aaaa en panel. Se mantiene el resto de v11. Aprobación pendiente.
- v11 - 2027-01-01 - Fase 9 actualizada a criterios confirmados: validaciones de bloqueos (fecha fin no anterior a hoy, horas en tramos de 15 min, par de horas completo, motivo <=100), borrado con confirmación, popup `24-popup-citas-afectadas` que sustituye al aviso de fase 8 (también al desactivar día de la semana), definición de cita afectada por tipo de cambio (solo pendientes de hoy en adelante, cálculo servidor con hora+duración), confirmación con recálculo en servidor y alcance de disponibilidad diferido a fase 10. Aprobación pendiente.
- v10 - 2026-12-30 - Fase 8 actualizada al nuevo modelo de horario (duración por servicio, franjas de apertura, intervalo 15/30, tabla `horas` eliminada, `ajustes_horario`); adaptadas fases 9, 10, 11 y 14 a solapes por duración, orden de reserva (datos/servicios/fecha-hora), cálculo de horas por franjas y protección de solapes con bloqueo de `ajustes_horario`. SQL de BD local aportado aparte (no ejecutado). Aprobación pendiente.
- v9 - 2026-12-30 - Fase 7 actualizada a criterios confirmados: nombre servicio obligatorio/único sin distinguir mayúsculas ni tildes/máx. 80, precio 0 € y coma decimal, popup móvil/desktop, reordenación en servidor y ALTER TABLE propuesto (no aplicado). Aprobación pendiente.
- v8 - 2026-12-30 - Fase 6 actualizada a criterios confirmados: validaciones de campos empresa (NIF DNI/NIE/CIF con control, teléfono/WhatsApp ES, email), subida logo con finfo y copia reducida de correo generada con GD al subir (fallback con aviso si falla). Aprobación pendiente.
- v7 - 2026-12-27 - Nota de corrección fase 5 intento 2: logo incrustado en correos (sin carga remota, con texto alternativo); botón "Copiar frase" con aviso de portapapeles y alternativa http local; reenviar/anular invitaciones pendientes. Aprobación pendiente.
- v6 - 2026-12-26 - Fase 5: frase de recuperación 25 palabras (crear/generar pide contraseña actual y confirma 3 palabras por posición; sin frase creada no permite cambiar contraseña; cambio contraseña exige frase; normalización/verificación según security.md; bloqueo 5/15 min; recuperación por correo no pide ni cambia la frase; invalidación tokens recordar; ALTER TABLE usuarios). Aprobación pendiente.
- v5 · 2026-12-25 · Fase 4: contraseña 25+ con carácter especial (mb_strlen), "Mantener la sesión iniciada 14 días" (token recordar), hardening sesión/CSRF; Fase 5: anular sesiones mantenidas al cambiar/recuperar contraseña y alineación regla contraseña.
- v4 · 2026-12-25 · Fases 11, 13 y 14: dos reservas a la vez en la misma fecha y hora (transacción, mensaje y comprobaciones).
- v3 · 2026-12-20 · Quita la duplicación, datos de prueba sin usuarios, estructura de app/ fijada, fuentes aportadas por el humano, sección "Cómo trabajaré en cada fase" y decisión 6 aprobada. Pendiente de aprobación.
- v2 · 2026-12-20 · Incorpora respuestas del humano (diseños presentes, ADMIN_PATH placeholder, IPs 30 días en `anonimizar.php` diario confirmado, `dias_semana` en `schema.sql`, textos legales provisionales, menú fase 4). Alineado con `specf.md`/`security.md`/`task.md` actualizados por el humano. Pendiente de aprobación.
- v1 · 2026-12-20 · Primera versión. Pendiente de aprobación.
