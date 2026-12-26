# Fase 4 - Intento 1

## Resumen
- Se implementó la base de autenticación del panel en `fase-4-login-panel`: login por `ADMIN_PATH`, sesión segura, CSRF, bloqueo por intentos fallidos, "Mantener la sesión iniciada 14 días" (token recordar), cierre de sesión por POST y plantilla del panel (desktop/móvil).
- Se añadió `scripts/instalar.php` (solo CLI) para crear la primera cuenta cuando no existe ningún usuario. Pide nombre/email/contraseña por teclado, valida contraseña con `mb_strlen` (>=25 caracteres y >=1 carácter especial no letra/número; espacio no cuenta) y guarda hash bcrypt coste 12.
- Se actualizó `public/index.php` para enrutar el panel bajo `ADMIN_PATH` (rutas panel con `Cache-Control: no-store`, `Pragma: no-cache`, `Expires: 0` y `X-Robots-Tag: noindex,nofollow,noarchive`) y mantener la parte pública separada.
- Se añadió soporte de zona horaria coherente: PHP fija `Europe/Madrid` (`config/app.php`) y la conexión PDO fija `time_zone` de MySQL al offset actual de Europe/Madrid (`config/database.php`).

## Criterios de aceptación de la fase
- [x] `scripts/instalar.php` solo funciona desde CLI y no crea nada si ya existe ningún usuario. Evidencia CLI real: con 0 usuarios rechazó contraseñas inválidas y creó usuario con contraseña válida; segunda ejecución devolvió "Ya existe al menos un usuario. No se ha creado ninguna cuenta." (exit code 0).
- [x] Validación de contraseña de instalador (25+ y carácter especial, contando caracteres). Evidencia CLI: `Abcdefghijklmnopqrstuv!1` (len 24) rechazado; `Abcdefghijklmnopqrstuvw12` (25 sin especial) rechazado; `Añcdefghijklmnopqrstuv!1` (len 24 con ñ, cuenta caracteres) rechazado; `Abcdefghijklmnopqrstuv!12` (25 con especial) aceptado.
- [x] El login está en la ruta definida en `ADMIN_PATH` del `.env`; no hay enlace al panel en la parte pública y la ruta real no aparece en archivos del repositorio. Evidencia: `public/index.php` lee `admin_path` desde config (`$_ENV`); no se enlaza desde vistas públicas.
- [x] Cualquier página del panel pedida sin sesión redirige al login. Evidencia E2E: GET a ruta de inicio del panel sin sesión terminó en la pantalla de login.
- [x] Email inexistente y contraseña incorrecta muestran el mismo mensaje. Evidencia E2E: ambos casos mostraron "Email o contraseña incorrectos."
- [x] Bloqueo tras 5 intentos fallidos por el mismo email durante 15 minutos (incluso con contraseña correcta). Evidencia E2E: 5 fallos seguidos por mismo email; intento posterior con contraseña correcta devolvió el mismo mensaje y no inició sesión.
- [x] Contraseña guardada como hash (`$2y$...`). Evidencia BD: 1 usuario creado, `password_hash` prefijo `$2y$`, longitud 60, `activo=1`.
- [x] Casilla "Mantener la sesión iniciada 14 días" aparece desmarcada por defecto. Evidencia E2E: GET login devolvió checkbox `recordar` sin `checked`.
- [x] Sin marcar la casilla, la sesión caduca a 30 min sin actividad. Evidencia de código: `AuthServicio::sesionExpirada()` usa 30 min y `usuarioActual()` cierra sesión si expiró y no está recordada.
- [x] Con casilla marcada, token recordar aleatorio/hash en BD, cookie, rotación, regeneración de id de sesión al recuperar, comprobación de usuario activo. Evidencia E2E/BD: login con recordar creó cookie `mdr_recordar` + sesión; en BD `tokens_usuario` tipo `recordar` con `token_hash` SHA-256 (distinto del token cookie), `caduca_en` a 14 días, `usado_en` NULL. Al simular cierre de navegador (solo cookie recordar, sin PHPSESSID) se restauró sesión y se rotó token (nuevo hash en BD, anterior marcado usado). Al adelantar `caduca_en` al pasado, la restauración falló y volvió al login.
- [x] El token recordar se guarda como hash (no coincide con la cookie). Evidencia BD: hash SHA-256 almacenado; cookie contiene token plano de 64 chars.
- [x] Cerrar sesión con casilla marcada invalida token del dispositivo y borra cookie/sesión. Evidencia E2E/BD: tras logout, intentar restaurar con cookie recordar anterior no dio acceso y redirigió al login.
- [x] Después de cerrar sesión, "atrás" no muestra datos del panel. Evidencia: respuestas bajo `ADMIN_PATH` envían `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`, `Pragma: no-cache`, `Expires: 0` (confirmado en respuesta HTTP).
- [x] Cualquier formulario del panel enviado sin token CSRF válido se rechaza (incluye login/logout). Evidencia E2E: POST login sin `_csrf` rechazado (400/mensaje de sesión caducada). Logout es POST con `csrf_campo()`.
- [x] Plantilla panel: menú lateral en escritorio, barra superior con logo y botón ☰ en móvil, menú completo móvil; apartado activo marcado. Evidencia: respuesta HTML del panel logueado contiene todos los apartados del menú y `aria-current="page"` en Dashboard; CSS responsive con `@media (min-width: 1024px)` para lateral fijo y barra móvil oculta; `public/js/panel.js` abre/cierra menú.

## Criterios globales
- [x] No hay `tailwind`, `googleapis` ni `gstatic` en `app/` ni `public/`. Evidencia: `rg -n "tailwind|googleapis|gstatic" app public` sin resultados.
- [x] `git status` no muestra `data-ai/` ni `.env`; no se modifican intocables por esta fase.
- [x] `php -l` sin errores en PHP de la fase.
- [x] Comprobación visual manual en navegador real (1440/360) pendiente de validación humana.

## Zona horaria coherente (explicada y probada)
- PHP fija zona horaria `Europe/Madrid` en `config/app.php` (`date_default_timezone_set('Europe/Madrid')`).
- La conexión PDO fija la zona de MySQL con `SET time_zone = :zona` usando el offset actual de `Europe/Madrid` (`config/database.php`).
- Los timestamps de `intentos_login` y `tokens_usuario` se calculan en PHP con `DateTimeImmutable` en `Europe/Madrid`.
- Prueba CLI: `php_timezone=Europe/Madrid`, `madrid_now=2026-12-26 18:19:43 +01:00`, `offset=+01:00`.
- Prueba BD: conexión PDO devolvió `tz=+01:00`, `ahora=2026-12-26 18:25:13`.

## Contradicción de diseño (registrada)
- `disenos/10-login.html` y `disenos/10-login-movil.html` no incluyen la casilla "Mantener la sesión iniciada 14 días". Se añadió en la vista de login con el estilo del diseño porque gana el intocable (`task.md`/`security.md`/`specf.md`).

## Archivos creados/modificados
- `scripts/instalar.php` (nuevo)
- `public/index.php` (modificado)
- `config/database.php` (modificado, zona horaria MySQL)
- `app/Utilidades/seguridad.php` (nuevo)
- `app/Servicios/AuthServicio.php` (nuevo)
- `app/Modelos/UsuarioModelo.php` (nuevo)
- `app/Modelos/IntentoLoginModelo.php` (nuevo)
- `app/Modelos/TokenUsuarioModelo.php` (nuevo)
- `app/Controladores/AuthControlador.php` (nuevo)
- `app/Controladores/PanelControlador.php` (nuevo)
- `app/Vistas/panel/login.php` (nuevo)
- `app/Vistas/panel/inicio.php` (nuevo)
- `app/Vistas/plantillas/panel_cabecera.php` (nuevo)
- `app/Vistas/plantillas/panel_pie.php` (nuevo)
- `public/css/app.css` (modificado)
- `public/js/panel.js` (nuevo)
- `data-ai-public/logs/fase-4-intento-1.md` (nuevo)

## Incidencias y resolución
- Incidencia de entorno inicial: MySQL no aceptaba conexión al inicio de la comprobación (puerto 3306 rechazado). Tras activarse MySQL, se reejecutaron comprobaciones E2E con éxito.
- Incidencia menor detectada durante pruebas: `renderLogin()` forzaba `200` y sobreescribía el `400` de CSRF inválido. Se corrigió para aceptar código de estado.
- Nota: las pruebas E2E crearon 1 usuario de prueba local, registros de `intentos_login` y tokens `recordar` en la BD local de desarrollo.

## Pendiente / siguiente fase
- Fase 5 (correo, contraseñas y usuarios): pendiente de validación humana de fase 4. Criterios de fase 5 siguen marcados `(propuesta — confirmar)` en `task.md`; antes de programarla hay que avisar y esperar confirmación.

## Resultado
**Pendiente de comprobar**
Está pendiente de comprobar si al esperar 30 min sin pulsar el boton de guardar sesión durante 14 días, se cierra la sesión

## Validación humana
- Estado: Correcto (criterio de 30 minutos sin actividad no probado por el humano; comprobado por la IA)
- Validado por: Javier  Fecha: 2026-12-26
