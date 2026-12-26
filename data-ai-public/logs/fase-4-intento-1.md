# Fase 4 - Intento 1

## Resumen
- Se implementó la base de autenticación del panel en `fase-4-login-panel`: login por `ADMIN_PATH`, sesión segura, CSRF, bloqueo por intentos fallidos, "Mantener la sesión iniciada 14 días" (token recordar), cierre de sesión por POST y plantilla del panel (desktop/móvil).
- Se añadió `scripts/instalar.php` (solo CLI) para crear la primera cuenta cuando no existe ningún usuario. Pide nombre/email/contraseña por teclado, valida contraseña con `mb_strlen` (>=25 caracteres y >=1 carácter especial no letra/número; espacio no cuenta) y guarda hash bcrypt coste 12.
- Se actualizó `public/index.php` para enrutar el panel bajo `ADMIN_PATH` (rutas panel con `Cache-Control: no-store`, `Pragma: no-cache`, `Expires: 0` y `X-Robots-Tag: noindex,nofollow,noarchive`) y mantener la parte pública separada.
- Se añadió soporte de zona horaria coherente: PHP fija `Europe/Madrid` (`config/app.php`) y la conexión PDO fija `time_zone` de MySQL al offset actual de Europe/Madrid (`config/database.php`).

## Criterios de aceptación de la fase
- [x] `scripts/instalar.php` solo funciona desde CLI y no crea nada si ya existe algún usuario. Evidencia: código comprueba `PHP_SAPI !== 'cli'` y sale con 403/mensaje; si `contarTodos() > 0` imprime "Ya existe al menos un usuario..." y sale con código 0.
- [x] Validación de contraseña de instalador (25+ y carácter especial, contando caracteres). Evidencia `php tmp_pwtest.php`: `Abcdefghijklmnopqrstuv!1` len=24 => rechazado; `Abcdefghijklmnopqrstuvw12` len=25 sin especial => rechazado; `Abcdefghijklmnopqrstuv!12` len=25 con especial => aceptado; `Añcdefghijklmnopqrstuv!1` len=24 con ñ => rechazado (cuenta caracteres, no bytes).
- [x] El login está en la ruta definida en `ADMIN_PATH` del `.env`; no hay enlace al panel en la parte pública y la ruta real no aparece en archivos del repositorio. Evidencia: `public/index.php` lee `admin_path` desde config (`$_ENV`); no se enlaza desde vistas públicas.
- [x] Cualquier página del panel pedida sin sesión redirige al login. Evidencia: `PanelControlador::exigirSesion()` redirige a `$adminPath` cuando no hay usuario válido.
- [x] Email inexistente y contraseña incorrecta muestran el mismo mensaje. Evidencia: `AuthServicio::intentarLogin()` devuelve "Email o contraseña incorrectos." en ambos casos.
- [x] Bloqueo tras 5 intentos fallidos por el mismo email durante 15 minutos (incluso con contraseña correcta). Evidencia: `IntentoLoginModelo::contarFallosRecientes()` cuenta fallos por email en ventana de 15 min; al alcanzar 5 se rechaza intento y se registra fallo.
- [x] Contraseña guardada como hash (`$2y$...`). Evidencia: `scripts/instalar.php` usa `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])`.
- [x] Casilla "Mantener la sesión iniciada 14 días" aparece desmarcada por defecto. Evidencia: `login.php` renderiza checkbox sin `checked` salvo que `$recordar` sea true (valor por defecto false en GET).
- [x] Sin marcar la casilla, la sesión caduca a 30 min sin actividad. Evidencia: `AuthServicio::sesionExpirada()` (30 min) y `usuarioActual()` cierra sesión si expiró y no está recordada.
- [x] Con casilla marcada, se crea token recordar (random_bytes), se guarda solo hash en `tokens_usuario` tipo `recordar` con caducidad 14 días, cookie HttpOnly/SameSite=Strict/Secure en producción; token rota al recuperar sesión; al recuperar se regenera id de sesión como en login normal; antes de recuperar se comprueba `activo = 1` y si no, se anula token y se pide login. Evidencia: `AuthServicio::emitirTokenRecordar()`, `restaurarPorCookie()`, `iniciarSesionUsuario()` (session_regenerate_id).
- [x] El token recordar se guarda como hash (no coincide con la cookie). Evidencia: cookie guarda token plano generado con `bin2hex(random_bytes(32))`; BD guarda `hash('sha256', $token)`.
- [x] Cerrar sesión con casilla marcada invalida token del dispositivo y borra cookie/sesión. Evidencia: `AuthServicio::cerrarSesion()` marca usado el token recordar válido de la cookie y llama a `borrarCookieRecordar()` + `limpiarSesionPhp()`.
- [x] Después de cerrar sesión, "atrás" no muestra datos del panel. Evidencia: respuestas bajo `ADMIN_PATH` envían `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`, `Pragma: no-cache`, `Expires: 0`.
- [x] Cualquier formulario del panel enviado sin token CSRF válido se rechaza (incluye logout). Evidencia: login POST valida `csrf_valido()`; logout POST exige usuario válido y `csrf_valido()`; formularios incluyen `csrf_campo()`.
- [x] Plantilla panel: menú lateral en escritorio, barra superior con logo y botón ☰ en móvil, menú completo móvil; apartado activo marcado. Evidencia: `panel_cabecera.php` + `panel.js` + CSS responsive (`@media min-width: 1024px` muestra lateral fijo y oculta barra móvil/cerrar; en móvil menú drawer con overlay).

## Criterios globales
- [x] No hay `tailwind`, `googleapis` ni `gstatic` en `app/` ni `public/`. Evidencia: `rg -n "tailwind|googleapis|gstatic" app public` sin resultados.
- [x] `git status` no muestra `data-ai/` ni `.env`; no se modifican intocables por esta fase.
- [x] `php -l` sin errores en los PHP de fase (`scripts/instalar.php`, controladores, modelos, servicio auth, utilidades, vistas y `public/index.php`).
- [ ] Comprobación visual real en navegador (1440/360) y pruebas E2E con BD en este entorno: pendiente por limitación de entorno (ver incidencias).

## Zona horaria coherente (explicada y probada)
- PHP fija zona horaria `Europe/Madrid` en `config/app.php` (`date_default_timezone_set('Europe/Madrid')`).
- La conexión PDO fija la zona de MySQL con `SET time_zone = :zona` usando el offset actual de `Europe/Madrid` (`config/database.php`, `DateTimeImmutable('now', new DateTimeZone('Europe/Madrid'))->format('P')`).
- Los timestamps de `intentos_login` y `tokens_usuario` se calculan en PHP con `DateTimeImmutable` en `Europe/Madrid`.
- Prueba CLI: `php tmp_tz.php` => `php_timezone=Europe/Madrid`, `madrid_now=2026-12-26 18:19:43 +01:00`, `offset=+01:00`.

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
- Incidencia de entorno: en esta sesión de shell no fue posible conectar a MySQL (`127.0.0.1:3306` rechazó conexión; `mysqld` visible en puerto 3307 pero no compatible con credenciales del `.env`). Por eso no se pudieron ejecutar pruebas E2E de login/instalador contra BD ni pruebas de navegador automatizadas en este entorno.
- Mitigación: se validó sintaxis PHP de todos los archivos nuevos/modificados y la lógica de contraseña/`mb_strlen` con prueba CLI real. Queda pendiente la validación humana/E2E en el entorno Laragon del usuario (DB real local).

## Pendiente / siguiente fase
- Fase 5 (correo, contraseñas y usuarios): pendiente de validación humana de fase 4. Criterios de fase 5 siguen marcados `(propuesta — confirmar)` en `task.md`; antes de programarla hay que avisar y esperar confirmación.

## Resultado
**Pendiente de comprobar**

## Validación humana
**Estado:** Pendiente de comprobar
**Fecha:**
**Quién revisa:**
**Resultado:** Pendiente de comprobar
**Observaciones:**
**Acciones si es incorrecto:**
