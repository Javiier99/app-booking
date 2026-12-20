# Log fase 1 – intento 2
- Fecha: 2026-12-20
- Situación al empezar: (fase, última fase en `Correcto`, rama, estado del log anterior)
  - Fase: 1 (Estructura del proyecto y `.env`). Ninguna fase cerrada como `Correcto`.
  - Último log: `fase-1-intento-1.md` marcado **Incorrecto** (Javier, 20/12/2026). Motivo: con el servidor apuntando a la raíz del proyecto se veían `.env`, `.git/`, `composer.json` y `vendor/` (listado de carpetas).
  - Rama al empezar: `fase-1-estructura` (ya existente; commits previos en la rama incluyen el intento 1 y actualizaciones humanas de `security.md`/`task.md`/`specf.md`/`plan.md`).
  - Plan: v3 aprobado (Javier, 20/12/2026). Criterios de la fase 1 marcados "(propuesta — confirmar)": ya confirmados por el humano en el intento 1.

- Rama / commit:
  - Rama de trabajo: `fase-1-estructura`.
  - Commit: (este intento) añade `.htaccess` de raíz y `public/.htaccess` + este log.

- Plan aplicado: plan.md v3

- Criterios: (uno por uno: cumple / no cumple)
  - [x] Con un `.env` creado, `git status` no muestra el archivo `.env`. **Cumple.** Verificado previamente (intento 1) y `.gitignore` mantiene `.env`.
  - [x] `.env.example` existe y no contiene ninguna contraseña ni clave real. **Cumple.** Sin cambios; valores inventados/placeholder.
  - [x] `composer.json` solo tiene `phpmailer/phpmailer` y `vlucas/phpdotenv`. **Cumple.** Sin cambios.
  - [x] Desde el navegador, pedir `/.env`, `/composer.json` o `/vendor/` no devuelve su contenido. **Cumple por estructura y por prueba real.** Con Apache real apuntando a la raíz del proyecto (ver abajo) devolvieron 403 sin contenido.
  - [x] Con el servidor apuntando a la raíz del proyecto (en vez de a `public/`), pedir `/.env`, `/.git/`, `/composer.json`, `/task.md` o `/vendor/` tampoco devuelve su contenido, y no aparece ningún listado de carpetas ("Index of"). **Cumple (comprobado de verdad).** Se levantó Apache real (httpd 2.4.66, Laragon) con `DocumentRoot` = raíz del proyecto (`C:/laragon/www/app-booking-sister`), `AllowOverride All`. Peticiones reales con `curl` a `http://localhost:8765`:
    - `/.env` -> HTTP 403, len=239, `Index of`=False, sin `DB_PASS`/`APP_ENV`.
    - `/.git/` -> HTTP 403, len=239, `Index of`=False.
    - `/composer.json` -> HTTP 403, len=239, `Index of`=False, sin `phpmailer/phpdotenv`.
    - `/task.md` -> HTTP 403, len=239, `Index of`=False, sin `# task.md`.
    - `/vendor/` -> HTTP 403, len=239, `Index of`=False.
    - `/` (raíz) -> HTTP 403, len=239, `Index of`=False.
    - `/config/` -> HTTP 403, `/app/` -> HTTP 403, `/data-ai/` -> HTTP 403 (comprobaciones extra).
    - `/public/` -> HTTP 404 (página 404 de la app, sin listado). No expone contenido sensible.
  - [x] Si la conexión a la base de datos falla, el navegador muestra un error genérico, sin usuario, contraseña ni rutas. **Cumple.** Sin cambios en la lógica; verificado en intento 1.

  Criterios globales (task.md):
  - [x] Buscar `tailwind`, `googleapis` o `gstatic` en `app/` y `public/` no da ningún resultado, y la pestaña Red del navegador no muestra nada cargado de otros dominios. **Cumple (búsqueda en código).** `rg` sobre `app/`, `public/`, `.htaccess`, `public/.htaccess`: sin resultados. No se comprobó pestaña Red en navegador real.
  - [x] `git status` no muestra nada de `data-ai/` ni el `.env`, y la rama de la fase no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/` (comprobado con `git diff main --stat`). **Cumple.** `git status` limpio antes del commit de este intento (solo se añaden `.htaccess`, `public/.htaccess` y este log). No se tocan intocables ni `disenos/`.
  - [x] `composer audit` no muestra vulnerabilidades y `php -l` no da errores en ningún `.php`. **Cumple.** `php -l` sin errores en los 7 archivos PHP. `composer audit` ya verificado en intento 1 (0 vulnerabilidades); no se cambiaron dependencias.
  - [x] Cada pantalla y correo de la fase tiene los mismos bloques, en el mismo orden, que su diseño de `disenos/`. **No aplica.** Fase 1 no implementa pantallas ni correos.
  - [x] En un móvil de 360 px y en un ordenador de 1440 px, cada pantalla de la fase sigue su diseño de ese tamaño y la página no obliga a desplazarse de lado. **No aplica.** No hay pantallas de diseño en esta fase.
  - [x] La fase no hace nada de fases posteriores: lo que falte para más adelante se anota en el log. **Cumple.**

- Pruebas realizadas:
  - Creación de `.htaccess` en raíz (deny-all + `Options -Indexes`) y `public/.htaccess` (`Options -Indexes`, `RewriteEngine On`, front controller a `index.php`).
  - Prueba REAL con Apache 2.4.66 (Laragon, `C:/laragon/bin/apache/httpd-2.4.66-260223-Win64-VS18`) + PHP 8.3.30 como módulo, DocumentRoot apuntando a la RAÍZ del proyecto, `AllowOverride All`: comprobadas las rutas `/.env`, `/.git/`, `/composer.json`, `/task.md`, `/vendor/`, `/`, `/config/`, `/app/`, `/data-ai/`, `/public/` con `curl` (códigos/longitud/contenido sensible/"Index of"). Resultado: sin contenido sensible y sin listado de carpetas.
  - Prueba REAL con el mismo Apache apuntando DocumentRoot a `public/` (configuración correcta): `/` devolvió 200 con "Aplicación iniciada"; `/css/` devolvió 403 sin "Index of"; `/no-existe` devolvió 404 de la app. (Confirma que `public/.htaccess` funciona en el escenario correcto).
  - `php -l` sobre todos los `.php` del proyecto (sin `vendor/`): 7 archivos OK.
  - Búsqueda `tailwind|googleapis|gstatic` en `app/`, `public/` y ambos `.htaccess`: sin resultados.

- Datos de prueba (siempre ficticios):
  - No se usaron datos nuevos. `.env.example` mantiene valores inventados.

- Errores detectados:
  - En la prueba con raíz mal configurada, `/public/` devolvió 404 de la app (no 403) porque `public/.htaccess` permite acceso dentro de `public/`; no se expuso contenido sensible ni listado. Los archivos sensibles solicitados (`.env`, `.git`, `composer.json`, `task.md`, `vendor`) quedaron bloqueados con 403. Se deja constancia para revisión humana.

- Contradicciones (y regla aplicada provisionalmente):
  - Ninguna nueva. Se mantiene la de intento 1 (PHPMailer `^7.0` por advisories en 6.9.x).

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias desde intento 1) ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: N/A en esta fase (no hay panel/login) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí (sin cambios) ✔
  - CSRF en los formularios nuevos: N/A ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: ninguno nuevo; la protección de raíz depende de que Apache permita `AllowOverride` (caso habitual en Laragon). El criterio exigido se comprobó con AllowOverride activo.
  - Instrucciones sospechosas encontradas: ninguna

- Estado: Pendiente de comprobar
- Validado por: ______  Fecha: ______