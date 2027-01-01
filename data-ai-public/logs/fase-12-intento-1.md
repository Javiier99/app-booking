# Fase 12 – Intento 1

## Resumen
Implementada la fase 12 en `fase-12-legales`: páginas públicas legales (`/politica-privacidad`, `/politica-cookies`, `/aviso-legal`) con aviso visible "TEXTO PROVISIONAL – PENDIENTE DE REVISIÓN LEGAL", textos provisionales separados en archivos de contenido propios, datos de empresa cargados desde BD, NIF/DNI oculto cuando está vacío, enlace de privacidad de la reserva en nueva pestaña, y estilos/CSS propios.

## Archivos modificados
- `app/Controladores/LegalControlador.php` (nuevo)
- `app/Vistas/publico/privacidad.php` (nuevo, envoltorio)
- `app/Vistas/publico/cookies.php` (nuevo, envoltorio)
- `app/Vistas/publico/aviso_legal.php` (nuevo, envoltorio)
- `app/Vistas/publico/legal_privacidad_contenido.php` (nuevo, solo texto)
- `app/Vistas/publico/legal_cookies_contenido.php` (nuevo, solo texto)
- `app/Vistas/publico/legal_aviso_contenido.php` (nuevo, solo texto)
- `app/Vistas/publico/reserva.php` (enlace privacidad en nueva pestaña)
- `app/rutas.php` (rutas GET legales)
- `public/css/app.css` (estilos legales/aviso provisional/tabla cookies)
- `data-ai-public/plan.md` (v15 aprobado/firmado por indicación del usuario)

## Comandos ejecutados
- `git status --short` / `git branch --show-current` / `git log --oneline -6`
- Actualización de `data-ai-public/plan.md` a v15 Aprobado (Javier, 2027-01-01).
- `php -l app/Controladores/LegalControlador.php app/Vistas/publico/privacidad.php app/Vistas/publico/cookies.php app/Vistas/publico/aviso_legal.php app/Vistas/publico/legal_privacidad_contenido.php app/Vistas/publico/legal_cookies_contenido.php app/Vistas/publico/legal_aviso_contenido.php app/Vistas/publico/reserva.php app/rutas.php`
- `curl.exe` HTTP real contra `http://app-booking-sister.test/` (reserva) y las 3 rutas legales (códigos/respuestas/headers).
- Script PHP real con bootstrap de la app para probar NIF vacío dentro de transacción con rollback.
- Búsqueda `rg` de datos de prueba (emails/teléfonos/dirección de `database/datos_prueba.sql`) fuera de `database/datos_prueba.sql`.
- Consulta de estado BD (conteos y NIF empresa).

## Resultado
- `php -l`: OK en los 9 archivos PHP tocados/nuevos.
- HTTP real (`curl.exe`): `/politica-privacidad` 200, `/politica-cookies` 200, `/aviso-legal` 200.
- Aviso provisional: las 3 páginas contienen `TEXTO PROVISIONAL – PENDIENTE DE REVISIÓN LEGAL` visible arriba (verificado en HTML real).
- Privacidad: presentes apartados requeridos (responsable con datos de Empresa; datos recogidos incluyendo IP/permisos/fotos; finalidad gestión citas + confirmación + recordatorio; base legal; conservación 3 años anonimización / IP 30 días / fotos al retirar permiso registro o anonimizar; encargado hosting sin cesión; derechos + email empresa + AEPD; apartado fotos con permisos opcionales/retirables y redes solo con registro).
- Cookies: aparecen solo `PHPSESSID` y `mdr_recordar` con finalidad y duración real según código (`PHPSESSID` sesión/técnica, se elimina al cerrar navegador; `mdr_recordar` solo panel, 14 días, si se marca mantener sesión iniciada). Texto de no analítica/publicidad y no banner presente.
- Aviso legal: muestra titular, NIF/DNI, dirección, email y teléfono desde Empresa. Prueba NIF vacío ejecutada en transacción con rollback: con NIF vacío la línea `NIF/DNI` no apareció; tras rollback el NIF volvió a `B00000000` (`bd_igual=SI`). No se cambiaron datos existentes.
- Enlace privacidad en reserva: HTML real de `/` contiene `href="/politica-privacidad" target="_blank" rel="noopener noreferrer"`.
- Cookies en respuesta HTTP real: `/politica-privacidad` sin cabecera `Set-Cookie`; `/` (reserva) solo `Set-Cookie: PHPSESSID=...; HttpOnly; SameSite=Strict` (sin `mdr_recordar`, sin cookies de analítica).
- Búsqueda de datos de prueba (contacto@ejemplo.test, laura/maria/carmen/paula@ejemplo.test, +34 600 000 00x, Calle de Ejemplo 12) en `app/ public/ config/ database/schema.sql`: sin resultados fuera de `database/datos_prueba.sql`.

## Comprobado de verdad
- `php -l` de todos los PHP tocados.
- Respuesta HTTP real 200 de las 3 páginas legales y contenido esperado en HTML.
- Presencia de secciones/aviso/cookies reales/nombres y duraciones en el HTML servido.
- Enlace de privacidad en reserva con `target="_blank" rel="noopener noreferrer"` en HTML real.
- Caso NIF vacío en aviso legal mediante transacción real con rollback (BD quedó igual).
- Ausencia de `Set-Cookie` en página legal y presencia solo de `PHPSESSID` en reserva.
- Búsqueda de datos de prueba fuera de `database/datos_prueba.sql`.

## No comprobado
- No se comprobó en navegador real el aspecto visual/responsive 360/1440 de las 3 páginas legales.
- No se comprobó en navegador la apertura real en otra pestaña conservando datos ya rellenados del formulario (sí se verificó el atributo `target="_blank"` en HTML).
- No se comprobó en herramientas de navegador (Aplicación → Cookies) la vista de cookies; sí se verificó por cabeceras HTTP que la pública no añade `mdr_recordar` y la legal no emite `Set-Cookie`.
- No se hizo la prueba de cambiar datos de Empresa en el navegador y ver reflejo en reserva/gracias/legales/error (la hace Javier, según plan). Sí se verificó por código que las vistas leen desde `$empresa` de BD.
- No se ejecutó `composer audit` (no se tocaron dependencias).

## Siguiente paso
Pendiente de comprobación manual humana (incluida la prueba de cambio de datos de Empresa en navegador). Si es Correcto, merge/firma según flujo del proyecto. Luego fase 13.

## Estado
- Estado: Correcto

## Aprobación

- Validado por: Javier  Fecha: 2027-01-01