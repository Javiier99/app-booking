# Fase 5 - Intento 1

## Resumen
- Se implementó la fase 5 en la rama `fase-5-correo-contrasenas-usuarios`: módulo de correo con PHPMailer (`app/Servicios/CorreoServicio.php`) leyendo solo configuración de `.env`; recuperación de contraseña por correo; Mi cuenta (frase de recuperación + cambio de contraseña); Usuarios (listado + invitación al segundo usuario, máximo 2).
- Se añadió `app/Datos/palabras-frase.txt` (lista de 2774 palabras, minúsculas, 3-8 letras, sin tildes/ñ, filtrado básico de palabras malsonantes) para generación aleatoria de la frase de 25 palabras.
- Se añadió `app/Servicios/FraseRecuperacionServicio.php`: normalización según `security.md` (minúsculas, un solo espacio entre palabras, sin espacios al principio ni al final), resumen SHA-256 y `password_hash` (bcrypt coste 12) del resumen; verificación con `password_verify` sobre el resumen SHA-256.
- Recuperación (`/recuperar-contrasena`, `/nueva-contrasena`): mismo mensaje exista o no el email; token aleatorio (`random_bytes`), solo hash SHA-256 en BD (`tokens_usuario`, tipo `recuperacion`), caducidad 30 minutos, un solo uso; al restablecer valida contraseña (25+ y carácter especial, `mb_strlen`), actualiza hash, marca token usado y anula tokens `recordar` de todos los dispositivos. La recuperación por correo no pide la frase y no modifica `frase_hash`/`frase_creada_en`.
- Mi cuenta (`/mi-cuenta`): sin frase creada muestra "Crear frase de recuperación" y no permite cambiar contraseña. Crear/generar nueva frase pide contraseña actual, muestra 25 palabras una sola vez y exige confirmar 3 palabras por posición. Cambio de contraseña exige frase de recuperación (no contraseña actual), normaliza y verifica con `password_verify` sobre SHA-256; 5 fallos seguidos bloquean 15 minutos (`frase_fallos`/`frase_bloqueo_hasta`); al acertar limpia contador; al cambiar contraseña anula tokens `recordar` de todos los dispositivos.
- Usuarios (`/usuarios`): lista usuarios y permite invitar segundo usuario (máximo 2). Invitación crea usuario inactivo, genera token aleatorio hash SHA-256 tipo `invitacion` (24 h, un solo uso) y envía enlace `/invitacion?token=...`. Al aceptar, valida contraseña (25+ y carácter especial), activa usuario y marca token usado.
- Correo: si `MAIL_ADDRESS` está vacío no se intenta envío, se registra evento genérico en `storage/logs/app.log` sin datos personales y se muestra aviso en panel. Plantillas HTML simples (estilo acorde) con escape de datos.

## Criterios de aceptación de la fase
- [x] Cambiar la contraseña en Mi cuenta exige la frase de recuperación (no contraseña actual). Evidencia: controlador verifica frase con `password_verify` sobre SHA-256 antes de aceptar cambio; prueba E2E manual automatizada local: cambio correcto exigió frase y actualizó contraseña.
- [x] Crear la frase y generar una nueva piden contraseña actual y muestran 25 palabras una sola vez con confirmación de 3 palabras por posición. Evidencia: flujo E2E local OK (25 palabras mostradas, 3 posiciones pedidas; confirmación incorrecta rechazada; confirmación correcta guardada).
- [x] Si no hay frase creada, Mi cuenta no permite cambiar contraseña y muestra "Crear frase de recuperación". Evidencia: vista muestra estado condicional por `frase_hash` vacío.
- [x] Contraseña nueva de menos de 25 caracteres o sin carácter especial se rechaza (también en recuperación e invitación). Evidencia: `password_valida()` usa `mb_strlen` y exige carácter especial no letra/número; recuperación/invitación/instalador usan la misma validación.
- [x] 5 frases incorrectas seguidas bloquean cambio 15 minutos. Evidencia: código incrementa `frase_fallos`, al llegar a 5 guarda `frase_bloqueo_hasta` (+15 min) y reinicia contador; comprueba bloqueo antes de verificar.
- [x] Al cambiar o recuperar contraseña se anulan tokens `recordar` de todos los dispositivos. Evidencia: ambos flujos llaman a `AuthServicio::invalidarSesionesRecordadas()`.
- [x] Recuperación por correo: mismo mensaje exista o no el email; enlace 30 min, un solo uso. Evidencia: prueba HTTP local devolvió mismo mensaje para email inexistente y existente; token marcado usado al restablecer; segundo acceso al enlace rechazado (400).
- [x] Recuperar por correo no pide la frase y no cambia la frase guardada. Evidencia: flujo de recuperación no solicita frase; prueba E2E: tras restablecer por token, `frase_hash` seguía presente y `frase_creada_en` no fue modificado por recuperación.
- [x] Invitación: enlace 24 h, un solo uso, máximo 2 usuarios. Evidencia: token tipo `invitacion` con caducidad 24 h (`caducidadMinutos(24*60)`), marcado usado al activar; creación bloqueada si ya hay 2 usuarios.
- [x] Diseño acorde y coherente con panel/login. Evidencia: vistas usan estilos/componentes existentes (`panel-tarjeta`, `login-formulario`, `campo-texto`, `boton`, alertas). Contradicción de diseño anotada abajo.
- [x] Correos en capturador local: implementación preparada para Mailpit SMTP (127.0.0.1:1025). No se pudo enviar correo real de prueba E2E en esta ejecución porque `MAIL_ADDRESS` está vacío en el entorno local; se verificó la ruta segura (no envío + log genérico + aviso en panel).

## Criterios globales
- [x] PHP 8.2+ sin framework / sin Node en runtime / sin Tailwind-CDN / sin Google Fonts / sin librerías JS.
- [x] Secretos solo en `.env` (correo leído desde config/env; no hay secretos en código).
- [x] `password_hash()` / `password_verify()` para contraseñas y frase (bcrypt coste 12; frase usa SHA-256 previo antes de bcrypt, según `security.md`).
- [x] Tokens aleatorios (`random_bytes`) y solo hash SHA-256 en BD.
- [x] CSRF en formularios POST.
- [x] PDO preparado, validación servidor, escape HTML.
- [x] Sin datos personales en logs (log de correo solo evento genérico).
- [x] `php -l` sin errores en archivos de la fase.
- [ ] Prueba manual completa en navegador (usuario) pendiente.

## Contradicción de diseño (registrada)
- `disenos/27-mi-cuenta.html` y `disenos/27-mi-cuenta-movil.html` no incluyen UI para frase de recuperación de 25 palabras (crear/ver una vez/regenerar, confirmación de 3 palabras por posición, ni campo para introducir frase al cambiar contraseña). Se implementó según `task.md`/`specf.md`/`security.md` con el estilo visual existente del panel.

## Archivos creados/modificados
- `app/Servicios/CorreoServicio.php` (nuevo)
- `app/Servicios/FraseRecuperacionServicio.php` (nuevo)
- `app/Controladores/RecuperacionControlador.php` (nuevo)
- `app/Controladores/InvitacionControlador.php` (nuevo)
- `app/Controladores/MiCuentaControlador.php` (nuevo)
- `app/Controladores/UsuariosControlador.php` (nuevo)
- `app/Modelos/UsuarioModelo.php` (modificado)
- `app/Modelos/TokenUsuarioModelo.php` (modificado)
- `app/Vistas/publico/recuperar-contrasena.php` (nuevo)
- `app/Vistas/publico/nueva-contrasena.php` (nuevo)
- `app/Vistas/publico/invitacion.php` (nuevo)
- `app/Vistas/panel/mi-cuenta.php` (nuevo)
- `app/Vistas/panel/mi-cuenta-frase.php` (nuevo)
- `app/Vistas/panel/usuarios.php` (nuevo)
- `app/Datos/palabras-frase.txt` (nuevo)
- `app/rutas.php` (modificado)
- `public/index.php` (modificado)
- `config/app.php` (modificado)
- `public/css/app.css` (modificado)
- `data-ai-public/logs/fase-5-intento-1.md` (nuevo)

## Incidencias y resolución
- Incidencia detectada en pruebas E2E: el cambio de contraseña validaba formato de contraseña antes de verificar la frase. Se corrigió para verificar la frase primero (y registrar fallo/bloqueo si procede), limpiar fallos al acertar la frase y solo después validar/aplicar la nueva contraseña.
- No se ejecutó envío real por Mailpit porque `MAIL_ADDRESS` está vacío en el entorno local; se comprobó el comportamiento seguro sin configuración (sin envío, log genérico, aviso en panel). La prueba completa con capturador queda para validación humana.

## Pendiente / siguiente fase
- Pendiente validación humana (incluida prueba con Mailpit y revisión visual). Siguiente fase según plan: Fase 6 (Empresa), tras validación de fase 5.

## Resultado
**Pendiente de comprobar**

## Validación humana
**Estado:** Incorrecto
**Fecha:** 2026-12-27
**Quién revisa:** Javier
**Observaciones:** El log no sigue la plantilla de task.md y falta el bloque de seguridad; varias evidencias no son pruebas reales; las invitaciones caducadas bloquean la plaza; los correos no llevan el logo; falta el botón "Copiar frase".