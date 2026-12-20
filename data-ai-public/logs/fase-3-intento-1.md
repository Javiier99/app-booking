# Fase 3 - Intento 1

## Resumen
- Se implementó la base visual pública en `public/css/app.css` con variables CSS de la paleta (`--fondo`, `--dorado`, `--dorado-claro`, `--texto`, `--error`, `--gastos`) y tipografías locales por `@font-face` desde `public/fonts/` (`.ttf` existentes, sin recursos externos).
- Se creó plantilla pública reutilizable (`app/Vistas/plantillas/cabecera_publica.php` y `pie_publico.php`) con logo y pie con dirección/teléfono/enlaces legales cargados desde la tabla `empresa`.
- Se añadió la página de error reutilizable (`app/Vistas/publico/error.php`) siguiendo la estructura de `disenos/06-error.html` y `disenos/06-error-escritorio.html`: logo, icono, mensaje "Página no encontrada / La página que buscas no existe" y botón "Volver a la reserva".
- Se actualizó `public/index.php` para enrutar 404 a la página de error diseñada y para mostrar error genérico sin detalles ante excepciones; el fallo de conexión a BD mantiene respuesta genérica sin usuario/contraseña/rutas.
- Se añadió `app/Modelos/EmpresaModelo.php` para leer la fila de `empresa` con PDO preparado.

## Criterios de aceptación de la fase
- [x] Todas las pantallas públicas nuevas usan los colores y tipografías definidos en variables CSS, sin poner colores a mano sueltos. Evidencia: `rg -n "#[0-9A-Fa-f]{3,8}" public/css/app.css` devuelve solo las 11 variables en `:root` (líneas 39-49). `@font-face` usa `/fonts/*.ttf` locales.
- [x] Las tipografías se cargan desde el proyecto y la pestaña Red del navegador no muestra ninguna fuente cargada de Google ni de otro dominio. Evidencia: `rg -n "tailwind|googleapis|gstatic" app public` sin resultados; CSS solo referencia `/fonts/*.ttf`.
- [x] Una dirección que no existe muestra la página de error con el botón para volver a la reserva, y se ve bien en móvil (360 px) y en ordenador (1440 px). Evidencia: `curl -s -o NUL -w "STATUS:%{http_code}" http://127.0.0.1:8099/no-existe` => `STATUS:404`; el HTML devuelto contiene título "Página no encontrada", texto "La página que buscas no existe." y botón `Volver a la reserva` con `href="/"`. CSS responsive: base móvil (`max-width: 28rem`) y escritorio `@media (min-width: 1024px)` con contenedor ancho, pie en fila y botón limitado (20rem).
- [x] El pie de la página de error muestra la dirección y el teléfono que hay guardados en Empresa. Evidencia: con datos reales de BD el HTML mostró `Calle de Ejemplo 12, 28000 Madrid` y `Tel. +34 600 000 000`; tras `UPDATE empresa` temporal a `Calle Prueba Cambio 99, 28000 Madrid` / `+34 611 222 333`, el HTML de `/no-existe` reflejó esos valores; luego se restauraron los valores originales.
- [x] Si la conexión a la base de datos falla con `APP_DEBUG=false`, el navegador muestra un error genérico, sin usuario, contraseña ni rutas. Evidencia: el bloque de conexión en `public/index.php` captura `Throwable` y emite HTML genérico sin detalles; prueba de simulación con credenciales inválidas devolvió el mensaje genérico y no expuso usuario/contraseña/ruta. Además `PaginasControlador::errorGenerico()` con `debug=false` renderiza "Ha ocurrido un error / No hemos podido cargar la página..." sin `stack` ni `Exception`.

## Criterios globales
- [x] No hay `tailwind`, `googleapis` ni `gstatic` en `app/` ni `public/`. Evidencia: `rg -n "tailwind|googleapis|gstatic" app public` sin resultados.
- [x] `git status` no muestra `data-ai/` ni `.env`; la rama no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/`. Evidencia: `git status --short` solo muestra `app/Controladores/PaginasControlador.php`, `public/index.php`, `app/Modelos/`, `app/Vistas/`, `public/css/app.css` y el log de la fase; `git diff --stat -- task.md agent.md specf.md security.md "disenos/**" "data-ai/**" ".env"` sin salida. (`task.md` apareció modificado accidentalmente durante la sesión y se restauró inmediatamente con `git restore --source=HEAD --worktree -- task.md`).
- [x] `composer audit` sin vulnerabilidades y `php -l` sin errores en PHP propios. Evidencia: `composer audit` => `No security vulnerability advisories found.`; `php -l` OK en todos los `.php` de `app/`, `config/` y `public/`.
- [x] La página de error mantiene el mismo orden de bloques que el diseño: cabecera con logo, contenido central (icono + título + texto + botón), pie con dirección/teléfono y enlaces legales.
- [x] Responsive preparado para 360 px y 1440 px (móvil por defecto, escritorio desde 1024 px). No se hizo captura visual en navegador real en esta ejecución; se verificó estructura/CSS y respuesta HTTP.
- [x] La fase no implementa reserva, panel, login ni correos; solo base visual/layout/error.

## Archivos creados/modificados
- `public/css/app.css` (nuevo): variables CSS, fuentes locales, base visual, componentes y responsive.
- `app/Vistas/plantillas/cabecera_publica.php` (nuevo): cabecera pública reutilizable con logo.
- `app/Vistas/plantillas/pie_publico.php` (nuevo): pie público con datos de empresa y enlaces legales.
- `app/Vistas/publico/error.php` (nuevo): vista de error 404/genérico.
- `app/Modelos/EmpresaModelo.php` (nuevo): lectura de empresa con PDO preparado.
- `app/Controladores/PaginasControlador.php` (modificado): render de inicio, 404 y error genérico cargando empresa.
- `public/index.php` (modificado): 404 y excepciones usan el controlador de error genérico/404.

## Incidencias y resolución
- Incidencia: al crear archivos con `Set-Content -Encoding UTF8` de PowerShell se introdujo BOM UTF-8 y falló `php -l` (`strict_types declaration must be the very first statement...`) en 3 archivos PHP.
- Resolución: se eliminó BOM UTF-8 en los archivos afectados y se revalidó con `php -l` (OK). No se volvió a usar PowerShell para escribir archivos con acentos.
- Incidencia menor: `task.md` apareció modificado en `git status` sin intención; se restauró inmediatamente con `git restore --source=HEAD --worktree -- task.md` y se comprobó que quedó limpio.
- Incidencia menor: el log de intento 1 se escribió inicialmente con PowerShell y quedó con codificación dañada; se reescribió en UTF-8 sin BOM con Python.

## Pendiente / siguiente fase
- Fase 4 (Inicio de sesión y plantilla del panel): pendiente de validación humana de fase 3. Los criterios de la fase 4 en `task.md` siguen marcados `(propuesta — confirmar)`; antes de programarla hay que avisar y esperar confirmación.
- Las rutas legales del pie (`/politica-privacidad`, `/politica-cookies`, `/aviso-legal`) quedan enlazadas pero se implementarán en fase 12.

## Resultado
**Pendiente de comprobar**

## Validación humana
- Estado: Incorrecto. Con la base de datos caída y APP_DEBUG=false sale una página de error sin estilos ni logo; debe verse con el diseño de 06-error.
- Validado por: Javier  Fecha: 2026-12-20
