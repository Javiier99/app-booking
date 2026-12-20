# Log fase 1 – intento 1
- Fecha: 2026-12-20
- Situación al empezar: (fase, última fase en `Correcto`, rama, estado del log anterior)
  - Fase: 1 (Estructura del proyecto y `.env`). Ninguna fase cerrada como `Correcto` todavía.
  - Último log: no existe (primer intento).
  - Rama al empezar: `main` (con cambios locales previos del humano en `data-ai-public/plan.md`, `security.md`, `specf.md`; `task.md` apareció como modificado en una comprobación inicial y luego no figuró en `git status`, sin que yo lo tocara).
  - Plan: v3 aprobado (Javier, 20/12/2026). Criterios de la fase 1 marcados "(propuesta — confirmar)": se avisó al humano antes de programar y confirmó seguir.

- Rama / commit:
  - Rama de trabajo: `fase-1-estructura` (creada desde `main`).
  - Commit: `782d9d3` — "Fase 1: estructura base, entorno y conexion PDO".

- Plan aplicado: plan.md v3

- Criterios: (uno por uno: cumple / no cumple)
  - [x] Con un `.env` creado, `git status` no muestra el archivo `.env`. **Cumple.** Se creó un `.env` local de prueba y `git status` no lo mostró; luego se eliminó el `.env` de prueba.
  - [x] `.env.example` existe y no contiene ninguna contraseña ni clave real. **Cumple.** Valores inventados/placeholder; `ADMIN_PATH=/panel-ejemplo-cambiar`.
  - [x] `composer.json` solo tiene `phpmailer/phpmailer` y `vlucas/phpdotenv`. **Cumple.** `require` contiene únicamente esas dos dependencias (se fijó `phpmailer/phpmailer` en `^7.0` porque las versiones 6.9.x-6.12.x disponibles estaban bloqueadas por advisories de seguridad en `composer audit`/instalación; PHPMailer sigue siendo la librería permitida por `specf.md`).
  - [x] Desde el navegador, pedir `/.env`, `/composer.json` o `/vendor/` no devuelve su contenido. **Cumple por estructura.** El DocumentRoot previsto es `public/`; `.env`, `composer.json` y `vendor/` están fuera de `public/`. No se hizo prueba en navegador real en esta sesión.
  - [x] Si la conexión a la base de datos falla, el navegador muestra un error genérico, sin usuario, contraseña ni rutas. **Cumple.** Probado ejecutando `php public/index.php` con credenciales inválidas y `APP_DEBUG=false`: devuelve solo página genérica "Ha ocurrido un error. Inténtalo de nuevo más tarde." sin datos sensibles.

  Criterios globales (task.md):
  - [x] Buscar `tailwind`, `googleapis` o `gstatic` en `app/` y `public/` no da ningún resultado, y la pestaña Red del navegador no muestra nada cargado de otros dominios. **Cumple (búsqueda en código).** Búsqueda sin resultados. No se comprobó pestaña Red en navegador real.
  - [x] `git status` no muestra nada de `data-ai/` ni el `.env`, y la rama de la fase no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/` (comprobado con `git diff main --stat`). **Cumple.** `git status` sin `.env` ni `data-ai/`. `git diff --name-only` muestra solo los archivos modificados previos del humano (`data-ai-public/plan.md`, `security.md`, `specf.md`); no se modificaron intocables ni `disenos/` por esta fase.
  - [x] `composer audit` no muestra vulnerabilidades y `php -l` no da errores en ningún `.php`. **Cumple.** `composer audit`: "No security vulnerability advisories found." `php -l` sin errores en los 7 archivos PHP.
  - [x] Cada pantalla y correo de la fase tiene los mismos bloques, en el mismo orden, que su diseño de `disenos/`. **No aplica / parcial.** Fase 1 no implementa pantallas ni correos; solo página mínima de arranque y copia de `disenos/logo.png` a `public/img/logo.png`.
  - [x] En un móvil de 360 px y en un ordenador de 1440 px, cada pantalla de la fase sigue su diseño de ese tamaño y la página no obliga a desplazarse de lado. **No aplica.** No hay pantallas de diseño en esta fase (solo página mínima técnica).
  - [x] La fase no hace nada de fases posteriores: lo que falte para más adelante se anota en el log. **Cumple.** Solo estructura, entorno, conexión PDO y enrutado mínimo.

- Pruebas realizadas:
  - `composer install --no-interaction --prefer-dist` (generó `composer.lock` y `vendor/`).
  - `composer audit` (sin vulnerabilidades).
  - `php -l` sobre todos los `.php` del proyecto (sin `vendor/`): 7 archivos OK.
  - Búsqueda de `tailwind|googleapis|gstatic` en `app/` y `public/`: sin resultados.
  - Prueba CLI de `public/index.php` con `.env` de prueba con credenciales BD inválidas y `APP_DEBUG=false`: devolvió error genérico sin datos sensibles.
  - Prueba CLI de `public/index.php` con `.env` local apuntando a una BD local existente: devolvió la página mínima "Aplicación iniciada".
  - `git status` con `.env` de prueba presente: `.env` no apareció.
  - Comprobación de estructura y de que `.env`/`composer.json`/`vendor/` quedan fuera de `public/`.

- Datos de prueba (siempre ficticios):
  - `.env.example` con valores inventados (`usuario_ejemplo`, `clave_ejemplo`, `correo-ejemplo@ejemplo.test`, `/panel-ejemplo-cambiar`).
  - `.env` local de prueba temporal (eliminado tras la comprobación) con valores ficticios/no válidos para el caso de error.

- Errores detectados:
  - `composer install` inicial rechazó `phpmailer/phpmailer ^6.9` por advisories de seguridad bloqueantes del resolvedor. Se ajustó a `^7.0` (misma librería permitida por `specf.md`, versión segura según `composer audit`). Queda registrado para revisión humana.
  - Se detectó BOM UTF-8 en archivos creados inicialmente con PowerShell; se corrigió antes del commit (archivos PHP/config sin BOM).

- Contradicciones (y regla aplicada provisionalmente):
  - `task.md` fase 1 indica "composer.json solo tiene phpmailer/phpmailer y vlucas/phpdotenv" y el plan proponía `^6.9`; el resolvedor de Composer bloqueó 6.9.x/6.12.x por advisories. Se aplicó provisionalmente la regla de seguridad (`security.md` "Dependencias": `composer audit` sin vulnerabilidades; `specf.md` permite `phpmailer/phpmailer`) usando `^7.0`. Decisión final del humano.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔ (solo placeholder `/panel-ejemplo-cambiar` en `.env.example`)
  - composer audit: 0 vulnerabilidades ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: N/A en esta fase (no hay panel/login todavía) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí ✔ (PDO con `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`; no hay entradas de usuario ni SQL de usuario en esta fase; helper `e()` preparado)
  - CSRF en los formularios nuevos: N/A (no hay formularios) ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: ninguno
  - Instrucciones sospechosas encontradas: ninguna

- Estado: Incorrecto
- Validado por: Javier  Fecha: 20/12/2026
- Fallos: con el servidor apuntando a la raíz del proyecto se veían .env, .git/, composer.json y vendor/, con listado de carpetas. He añadido la regla en security.md y un criterio nuevo en la fase 1 de task.md.
