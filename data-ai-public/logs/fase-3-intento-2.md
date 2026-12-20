# Fase 3 - Intento 2

## Resumen
- Corrección del intento 1 (marcado Incorrecto por Javier): cuando la base de datos caía, `public/index.php` devolvía un HTML plano sin estilos/fuentes/logo.
- Se cambió el `catch` de conexión a BD en `public/index.php` para renderizar la misma vista de error con diseño (`app/Vistas/publico/error.php` + `public/css/app.css` + logo local `/img/logo.png`), sin consultar BD.
- En el fallback sin BD no se cargan datos de empresa desde BD ni se escriben dirección/teléfono por defecto: se pasa un array de empresa con campos de contacto vacíos (`direccion`, `telefono`, `email`, `whatsapp`, `nif`) y solo `logo.png` como recurso local. El pie ya oculta dirección/teléfono cuando están vacíos.
- Se mantiene mensaje genérico sin detalles técnicos.

## Criterios de aceptación de la fase
- [x] La página de error se ve con el diseño (CSS, fuentes locales y logo) aunque la BD no responda. Evidencia: simulación CLI de `public/index.php` con `DB_NAME` inexistente y `APP_DEBUG=false` devolvió HTML con `<link rel="stylesheet" href="/css/app.css">`, `<img src="/img/logo.png" ...>`, título "Ha ocurrido un error", botón "Volver a la reserva" y la misma estructura de plantilla.
- [x] Sin BD, el pie sale sin dirección ni teléfono; no se escriben valores por defecto. Evidencia: en la misma simulación el bloque `<div class="pie-publico__datos">` quedó sin `<p>` de dirección/teléfono.
- [x] No se muestran rutas, consultas, SQLSTATE ni datos de conexión. Evidencia: la salida de la simulación no contiene `SQLSTATE`, `PDO`, `Stack trace`, ruta de Windows ni el nombre de BD incorrecto.
- [x] 404 con BD correcta sigue mostrando página de error con diseño y pie con datos de `empresa`. Evidencia previa del intento 1 y código sin cambios en esa ruta: `PaginasControlador::noEncontrada()` carga empresa desde BD y renderiza `error.php`.
- [ ] Comprobación visual real en navegador en 360 px y 1440 px (BD caída y 404 con BD ok): pendiente de validación humana.

## Criterios globales
- [x] No hay `tailwind`, `googleapis` ni `gstatic` en `app/` ni `public/` (sin cambios en CSS/fuentes).
- [x] `git status` no muestra `data-ai/` ni `.env`; no se modifican `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/`.
- [x] `php -l` sin errores en PHP propios.

## Archivos creados/modificados
- `public/index.php` (modificado): fallback de conexión BD renderiza la vista de error con diseño y empresa vacía (sin contacto), sin exponer detalles técnicos.
- `data-ai-public/logs/fase-3-intento-2.md` (nuevo): este log.

## Incidencias y resolución
- Causa del Incorrecto: el catch de conexión BD en `public/index.php` devolvía HTML mínimo inline sin CSS/logo.
- Resolución: reutilizar la plantilla/vista de error ya existente con datos de empresa vacíos cuando no hay BD.

## Pendiente / siguiente fase
- Fase 4 sigue pendiente y sus criterios en `task.md` continúan marcados `(propuesta — confirmar)`; no iniciar hasta validación humana de fase 3.

## Resultado
**Pendiente de comprobar**

## Validación humana
**Estado:** Pendiente de comprobar
**Fecha:**
**Quién revisa:**
**Resultado:** Pendiente de comprobar
**Observaciones:**
**Acciones si es incorrecto:**
