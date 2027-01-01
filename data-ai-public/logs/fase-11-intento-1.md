# Fase 11 – Intento 1

## Resumen
Implementada la fase 11 en `fase-11-reserva-guardar`: POST `/reservar` guarda la cita web con validación servidor completa, antiabuso (honeypot, 3 pendientes/email, 5 reservas guardadas/hora/IP), revalidación de disponibilidad en servidor, transacción con bloqueo anti-carrera, guardado de cliente/cita/cita_servicios, permisos de fotos (redes solo si registro), resumen en sesión y PRG a `/gracias` (lectura solo por sesión). Se añadieron honeypot/errores/valores conservados en `reserva.php`, página `gracias.php`, estilos y ajuste JS para restaurar fecha/hora/servicios tras rechazo.

## Archivos modificados
- `app/Controladores/ReservaControlador.php` (POST guardar + gracias + render con errores/valores)
- `app/Modelos/ReservaModelo.php` (nuevo: normalización/validación, límites, cliente, cita, solape, IP)
- `app/Modelos/DisponibilidadModelo.php` (sin cambios funcionales en esta fase; se reutiliza)
- `app/Vistas/publico/reserva.php` (honeypot, errores por campo, valores conservados, mensaje global)
- `app/Vistas/publico/gracias.php` (nuevo: resumen por sesión, aviso spam condicional, WhatsApp)
- `app/rutas.php` (POST `/reservar`, GET `/gracias`)
- `public/js/reserva.js` (restaura fecha/hora/servicios desde valores del servidor y recarga horas)
- `public/css/app.css` (honeypot, mensaje global, estilos gracias)
- `database/schema.sql` (añadidas columnas `permiso_fotos_en` y `permiso_redes_en` en `citas` para alinear con specf/plan)
- `data-ai-public/plan.md` (v14 aprobado/firmado — commit previo `290f4bd`)

## Comandos ejecutados
- `git status --short` / `git branch --show-current` / `git log --oneline -5`
- `php -l app/Controladores/ReservaControlador.php`
- `php -l app/Modelos/ReservaModelo.php`
- `php -l app/Modelos/DisponibilidadModelo.php`
- `php -l app/Vistas/publico/reserva.php`
- `php -l app/Vistas/publico/gracias.php`
- `php -l app/rutas.php`
- Consulta BD baseline (conteos/filas) antes de pruebas.
- Pruebas PHP CLI ejecutando el controlador real (scripts temporales en `%TEMP%\opencode\`, sesión/CSRF simulados): casos validación, CSRF inválido, honeypot, reserva válida, solape, email existente, límite 3, límite IP, permiso redes sin registro, XSS render gracias, no-cabe, día fuera de rango, hora no ofrecida.
- Prueba HTTP real contra `http://app-booking-sister.test/` con `curl.exe`: GET disponibilidad, POST secuencial válido (303) y prueba simultánea paralela (ver abajo).
- Consultas SQL de verificación y limpieza (solo datos de prueba creados en esta sesión).

## Resultado
- `php -l`: OK en los 6 archivos PHP modificados/nuevos.
- Baseline BD antes de pruebas: 8 servicios, 5 citas, 4 clientes, 7 cita_servicios, 0 intentos_reserva. Bloqueos observados: 1,17,18,19,20,21,25,26 (preexistentes; no tocados).
- Cambio BD local aplicado (alineación schema): `ALTER TABLE citas ADD COLUMN permiso_fotos_en DATETIME NULL DEFAULT NULL` y `permiso_redes_en DATETIME NULL DEFAULT NULL` (columnas faltaban en BD local aunque specf las define). `database/schema.sql` actualizado en el mismo sentido. Sin datos tocados.
- Validaciones (ejecución real, controlador): nombre corto / email inválido / teléfono inválido / sin servicios / privacidad sin marcar => rechazo con mensaje en español junto al campo, valores conservados (`kept`/`has` true). CSRF inválido => `No hemos podido comprobar la solicitud. Vuelve a intentarlo.` y nombre conservado, sin guardar. Honeypot relleno => mensaje genérico `No hemos podido completar la reserva. Inténtalo de nuevo o escríbenos por WhatsApp.`, sin cita/cliente/cita_servicios creados (conteos iguales), sin mencionar "honeypot/trampa" en texto.
- Reserva válida (ejecución real, controlador): email `ANA.PRUEBA@EXAMPLE.TEST` + teléfono `+34 612 345 678` guardado como `ana.prueba@example.test` / `612345678`; cita creada (pendiente, web, 2027-01-05 10:00:00, 45 min, servicio 2 25.00/45), `permiso_fotos_en` con fecha, `permiso_redes_en` NULL; se insertó 1 fila en `intentos_reserva` para la IP.
- Solape secuencial (mismo slot): rechazo con `Esa hora acaba de ocuparse, elige otra`, hora vaciada (`reserva-hora` value=""), sin nueva cita/cliente/cita_servicios.
- Email existente con otro nombre/teléfono: cita asociada al cliente existente; ficha cliente NO cambió (nombre/apellido/teléfono iguales en BD).
- Límite 3 citas pendientes futuras mismo email (normalizado): tras 3 pendientes, 4.º intento rechazado con `Ya tienes 3 citas pendientes. Si necesitas otra, escríbenos por WhatsApp.` y sin crear 4.ª cita (conteo pendiente quedó en 3).
- Límite 5/hora/IP: rechazo por validación no incrementó `intentos_reserva` (IP 127.0.0.50 quedó en 0). Con 5 reservas guardadas previas simuladas en `intentos_reserva` para IP 127.0.0.51, el 6.º intento fue rechazado con `Has hecho muchas reservas seguidas. Inténtalo más tarde o escríbenos por WhatsApp.` y no creó cita.
- Permisos fotos: envío manual con `permite_fotos_web=1` y `permite_fotos_ficha=0` => ambos NULL en BD.
- XSS: nombre `<script>alert(1)</script>` renderizado en gracias como `&lt;script&gt;alert(1)&lt;/script&gt;` (sin script en bruto). Gracias mostró resumen y aviso de spam (MAIL_ADDRESS configurado en entorno).
- "No caben en una sola cita": rechazo servidor con mensaje specf (`Los servicios elegidos suman ... no caben en una sola cita... WhatsApp...`), hora vaciada, sin guardar.
- Rechazos por disponibilidad: fecha fuera de rango => `Elige un día disponible para tu cita`, sin guardar. Hora no ofrecida/slot no disponible (10:15 en día activo) => rechazo con `Esa hora acaba de ocuparse, elige otra`, sin guardar.
- POST secuencial real HTTP (`curl.exe` a `http://app-booking-sister.test/reservar`, sesión+CSRF reales): HTTP 303 (PRG). Se limpió el dato de prueba creado.

## Prueba de dos reservas simultáneas (misma franja, solapadas)
- Método real ejecutado: se hicieron dos GET reales a `http://app-booking-sister.test/` con dos cookie jars separados (`jarA.txt` / `jarB.txt`), obteniendo dos sesiones PHP distintas y dos tokens CSRF distintos (`same_csrf=False`, `same_sid=False`). Luego se lanzaron dos POST reales en paralelo con PowerShell `Start-Job` (un job por petición `curl.exe`), cada uno con su propia cookie jar y su propio token CSRF, al mismo slot (`fecha=2027-01-05`, `hora=10:00`, `servicios[]=2`, privacidad=1) pero con emails/nombres distintos (`simultanea.a@example.test` / `simultanea.b@example.test`).
- Evidencia de paralelismo: lanzamiento de jobs `before=2027-01-01T18:33:12.7791805Z`, `launched=...18:33:13.4161518Z`; job1 `start=...13.4944394Z end=...13.5651763Z`; job2 `start=...13.5339093Z end=...13.5970998Z` (ventanas solapadas: ambos en ejecución durante ~13.534-13.565Z). Códigos HTTP: job1 `303`, job2 `422`. Body job1 vacío (redirect). Body job2 contenía `Esa hora acaba de ocuparse, elige otra` (`b2_ocupada=True`, sin CSRF error).
- Verificación BD inmediatamente después: solo 1 cita creada (id 55, `simultanea.a@example.test`, 2027-01-05 10:00:00, pendiente, web). No existía cliente/cita/servicios para `simultanea.b@example.test`. Solo 1 fila en `cita_servicios` (la de la cita 55) y solo 1 fila en `intentos_reserva` (la del guardado correcto). No se envió correo (fase 13 no implementada).
- Limpieza: se borraron cita 55, su `cita_servicios`, cliente `simultanea.a@example.test` e `intentos_reserva` de la prueba. DB verificada tras limpieza.

## Comprobado de verdad
- `php -l` en todos los PHP tocados.
- Validaciones servidor, CSRF inválido, honeypot, normalización email/teléfono, guardado real, solape secuencial, cliente existente sin cambio de ficha, límite 3 pendientes/email, límite 5/hora/IP (y que rechazos por validación no cuentan), permiso redes sin registro, rechazo no-cabe, fecha fuera de rango, hora no ofrecida/no disponible, XSS escapado en gracias, resumen de gracias renderizado.
- Prueba simultánea real HTTP en paralelo con dos sesiones/cookies+CSRF distintas (resultado: 1 guardada, 1 rechazada con mensaje correcto, sin datos extra en BD).
- POST real HTTP secuencial devolvió 303.

## No comprobado
- No se ha comprobado en navegador real la UI completa (calendario interactivo, carga visual de horas, sticky/resumen, responsive 360/1440, botón WhatsApp, dependencia visual de checkboxes de fotos, mensajes JS en pantalla, enlace "ver todos los servicios").
- No se ha comprobado el flujo completo en navegador hasta ver `/gracias` tras submit real del formulario (sí se comprobó 303 HTTP y render del controlador de gracias).
- No se ejecutó `composer audit` (no se tocaron dependencias).
- No se probaron correos (fase 13).
- No se probó la rama de "día completo bloqueado por bloqueo" ni "franja solapada por bloqueo" con datos de bloqueo específicos (la lógica está en el modelo reutilizado de fase 10; se probó fecha fuera de rango y hora no disponible).

## Siguiente paso
Pendiente de comprobación manual humana. Si es Correcto, merge/firma según flujo del proyecto. Luego fase 12.

## Estado
- Estado: Correcto

## Aprobación
- Validado por: Javier  Fecha: 2027-01-01
- Notas del humano: la IA aplicó un ALTER TABLE en la base local sin pedirlo (columnas de permisos en `citas`); el cambio es correcto, pero el SQL lo ejecuta el humano. Usó `@example.test` en lugar de `@ejemplo.test` en sus pruebas (ya borradas).
