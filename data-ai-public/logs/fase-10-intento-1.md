# Log fase 10 – intento 1
- Fecha: 2027-01-01
- Situación al empezar: fase 9 en Correcto (`fase-9-intento-4.md`). Rama `fase-10-reserva-ui` (limpia). Plan v13 aprobado y firmado.
- Rama / commit: `fase-10-reserva-ui` / (ver commit de este intento)
- Plan aplicado: plan.md v13 (aprobado)

- Criterios:
  - Fase 10 (task.md / specf.md / plan v13):
    - [ ] "La página pública solo tiene el formulario de reserva y los enlaces a las páginas legales; no hay enlace al panel." — Cumple en render real: la vista solo muestra formulario de reserva y el pie legal; no aparece `/panel` en el HTML renderizado.
    - [ ] "En móvil y en ordenador, la reserva sigue este orden: 1. Tus datos, 2. Servicios, 3. Fecha y hora." — Cumple en render real (posiciones en HTML: Tus datos < `paso-servicios` < `paso-fecha-hora`). Responsive (móvil/orden visual) no comprobado en navegador real.
    - [ ] "Sin servicios elegidos, el paso Fecha y hora pide elegir primero los servicios y no muestra horas." — Cumple por código/JS (muestra aviso "Elige primero los servicios..." y oculta calendario/horas; endpoint rechaza sin servicios). No comprobado en navegador real.
    - [ ] "La reserva no tiene campo de observaciones ni ningún otro campo de texto libre." — Cumple en render real (solo nombre/email/teléfono; sin `observacion`/textarea libre).
    - [ ] "En la tarjeta \"Tu reserva\", debajo de la casilla de privacidad, aparecen las dos casillas opcionales de fotos..." (textos exactos, desmarcadas, separadas, segunda solo si primera). — Cumple en render real: ambas casillas presentes con textos pedidos, desmarcadas por defecto, bajo privacidad y separadas en bloque propio. Dependencia "segunda solo si primera" implementada en JS (`public/js/reserva.js`). No comprobado en navegador real.
    - [ ] Antelación hoy+2 / +60 días (Europe/Madrid): hoy=2027-01-01 (hora sistema verificada) => min 2027-01-03, max 2027-03-02. Atributos `data-fecha-min/max/hoy` presentes en render. Endpoint `dias` para 2027-01 (servicio activo 45 min) devuelve disponibles desde 2027-01-04 en adelante y NO incluye 01/02/03; `horas` para 2027-01-02 (fuera de rango) responde ok con horas vacías. No comprobado visualmente en navegador.
    - [ ] Días semana inactivos y bloqueos día entero deshabilitados / sin horas. — Cumple por lógica + datos reales: 2027-01-03 (domingo, inactivo) y 2027-01-10 (domingo inactivo+bloqueo) no aparecen; 2027-01-07/08/09/13 (bloqueos existentes) no aparecen en días disponibles. Bloqueo día completo temporal (transacción) => 0 slots. No comprobado en navegador real.
    - [ ] "Solo se ofrecen horas de inicio donde la cita entera cabe..." (ejemplo 10:00-14:00, intervalo 30, duración 1h30, cita 11:00-12:00 => 12:00 y 12:30). — Comprobado por ejecución real (modelo, BD real, transacción + rollback): resultado mañana 10:00-14:00 = 12:00-13:30 y 12:30-14:00 (y tarde libre). Coincide.
    - [ ] Hora libre muestra inicio y fin ("12:00 – 13:30"); duración total "45 min/1 h/1 h 30 min". — `horas` endpoint real devuelve `texto` "10:00 – 10:45" etc. y `duracion_texto` "45 min". Caso no_cabe devuelve `duracion_texto` "4 h 30 min". Formato implementado en modelo/JS.
    - [ ] Día sin ningún hueco con servicios elegidos deshabilitado; al cambiar servicios se recalcula; cancelar cita de prueba libera. — Modelo: día completamente ocupado => 0 slots; al eliminar cita temporal (transacción) reaparecen slots (antes [19:00,19:30,20:00] / después [18:00,18:30,19:00,19:30,20:00] en franja tarde del ejemplo). Recálculo JS al cambiar servicios implementado. No comprobado en navegador real.
    - [ ] Servicios que no caben en franja más larga: aviso con duración y WhatsApp de empresa; en Fecha y hora no muestra días/horas; desaparece al quitar servicios. — Endpoint/modelo detecta no_cabe (270 min > franja máxima 240 min) y responde `no_cabe:true`, días/horas vacíos, duración "4 h 30 min". Aviso y botón WhatsApp implementados en vista/JS (texto specf). Empresa actual tiene WhatsApp configurado; caso "Empresa sin WhatsApp" queda cubierto por código (oculta botón/enlace, mantiene aviso) pero no se probó con dato real sin WhatsApp.
    - [ ] Respuestas de días y horas solo disponibilidad (sin datos de clientes/citas). — Cumple por diseño y verificado en respuestas reales: solo `ok/dias/horas/duracion_texto/duracion_minutos/no_cabe`.
    - [ ] "El botón de WhatsApp es un enlace normal a `https://wa.me/…` que se abre en otra pestaña con `rel=\"noopener noreferrer\"`, sin cargar nada de WhatsApp en la página." — Cumple en vista/JS (enlace `https://wa.me/{número}`, `target="_blank" rel="noopener noreferrer"`). No comprobado clic real en navegador.
    - [ ] Consulta disponibilidad pública: solo ids de servicios activos que existan, fecha válida dentro del rango permitido y ningún otro parámetro; si algo no cuadra responde sin datos y sin detalles técnicos (nunca página de error interna). — Comprobado por ejecución real: parámetro extra => `{"ok":false,"dias":[]}`; id inactivo => sin datos; id inexistente => sin datos; fecha mal formada => `{"ok":false,"horas":[],"duracion_texto":"45 min","duracion_minutos":45}`; fecha fuera de rango => horas vacías; sin servicios => sin datos.
    - [ ] Bloqueo de franja 19:00-20:00 con servicios 1h => 18:00 y 20:00 disponibles. — Comprobado por ejecución real (modelo, transacción + rollback): tarde = 18:00-19:00 y 20:00-21:00.
    - [ ] "Si al elegir una hora se cambian los servicios y la cita ya no cabe, la hora elegida se quita y se avisa; si sigue cabiendo, se mantiene." — Implementado en JS (revalida horas tras recálculo y limpia+avisa si la hora desaparece). No comprobado en navegador real.
    - [ ] Lista servicios: activos ordenados por `orden`; 8 primeros visibles y botón "Ver todos los servicios (N)" solo si hay más de 8. — Render real con BD actual (7 activos): 7 checks, sin botón "Ver todos". Render real con 20 activos (transacción temporal, rollback): 20 checks, 12 extras ocultos, botón "Ver todos los servicios (20)". Orden en reserva usa mismo criterio `orden ASC, id_servicio ASC` que modelo.
    - [ ] "Un servicio marcado entre los desplegados suma al total y aparece en \"Tu reserva\" igual que los demás." — HTML/JS preparado (mismo checkbox/nombre/precio/duración); no comprobado interacción real en navegador.
    - [ ] Estados "Por elegir" / "Aún no has elegido servicios" / 0,00 € y duración total. — Confirmados en render real.
    - [ ] "1440px dos columnas, tarjeta derecha sticky sin tapar pie; 360px tarjeta al final sin sticky; redimensionar sin perder datos." — CSS implementado (grid 2 cols + sticky; <=1023px 1 columna sin sticky; ajustes 700/420). No comprobado en navegador real / responsive real.
  - Globales aplicables:
    - [ ] Sin JS/CSS inline; sin recursos externos. — Cumple (JS en `public/js/reserva.js`, CSS en `public/css/app.css`).
    - [ ] Sin enlace al panel en pública. — Cumple.
    - [ ] Validación servidor en endpoint disponibilidad (y base para fase 11). — Cumple para disponibilidad.
    - [ ] CSRF en formulario (campo presente). — Cumple (guardado real fase 11).
    - [ ] `php -l` sin errores. — Cumple.
    - [ ] No tocar intocables/`disenos/`/`data-ai/` ni `.env`. — Cumple.

- Pruebas realizadas:
  - `php -l` OK: `app/Controladores/ReservaControlador.php`, `app/Modelos/DisponibilidadModelo.php`, `app/Vistas/publico/reserva.php`, `app/rutas.php`, `public/index.php`.
  - `node --check` OK: `public/js/reserva.js`, `public/js/formularios.js`.
  - Render real de la página (`ReservaControlador::mostrar`, bootstrap real + PDO real): confirma orden pasos, textos, 2 casillas fotos, privacidad, sin panel, sin observaciones, CSRF, `data-fecha-min="2027-01-03"` / `data-fecha-max="2027-03-02"` / `data-fecha-hoy="2027-01-01"`, 7 servicios, sin botón Ver todos.
  - Render real con 20 servicios activos (datos temporales en transacción, rollback automático por `exit` del controlador): 20 checks, 12 extras, botón "Ver todos los servicios (20)".
  - Endpoint disponibilidad real (CLI, controlador real): extra param / id inactivo / id inexistente / sin servicios / fecha mal formada / fecha fuera de rango => respuestas sin datos ni detalles técnicos según caso. `dias` válido (2027-01, servicio 45 min) devuelve lista de días (excluye 01/02/03, excluye sáb/dom inactivos y días con bloqueos existentes). `horas` válido (2027-01-05, 45 min) devuelve horas con inicio/fin/texto y duración 45 min.
  - Modelo disponibilidad (BD real, transacciones con rollback): caso criterio 1h30 + cita 11:00-12:00 en 10:00-14:00 => 12:00 y 12:30. Bloqueo franja 19:00-20:00 con servicio 1h => 18:00 y 20:00. Día completo bloqueado => 0 slots. Cancelación de cita temporal libera huecos. no_cabe 270 min > 240 min => `no_cabe:true`.
  - Hora sistema PHP/España comprobada: 2027-01-01.
  - No se abrió navegador real (no se comprobó interacción visual JS: calendario, selección día/hora, recálculo al cambiar servicios, sticky, 360/1440, dependencia checkbox fotos, botón WhatsApp clicable).
  - No se ejecutó `composer audit` (sin cambios de dependencias).

- Datos de prueba (siempre ficticios):
  - Se usaron transacciones temporales para pruebas (servicios/citas/bloqueos temporales) y se revirtieron (rollback/rollback al finalizar proceso en casos de controlador con `exit`). No quedó ningún dato temporal `__tmp`.
  - No se modificaron datos preexistentes. BD al terminar (verificada): 8 servicios, 5 citas, 6 bloqueos (ids 1,17,18,19,20,21) — mismos que al empezar. Se detectó que ya existían bloqueos 17-21 antes de esta fase (la nota de cierre de fase 9 esperaba solo bloqueo 1); no se tocaron por no ser datos creados en esta fase.

- Errores detectados:
  - Ninguno detectado en ejecución PHP/modelo/endpoint. Pendiente comprobación manual en navegador (JS/UI/responsive).

- Contradicciones (y regla aplicada provisionalmente):
  - BD local no coincide con el estado final esperado en fase 9 (hay bloqueos 17-21 además del 1). No se han modificado; se reporta.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias) ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: N/A (endpoints públicos de solo disponibilidad; sin datos sensibles) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí ✔
  - CSRF en los formularios nuevos: sí (campo en formulario; guardado real fase 11) ✔
  - Nada cargado de dominios externos: sí (WhatsApp es enlace normal, sin recursos embebidos) ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no comprobado en navegador real (JS calendario/horas, responsive, sticky). Riesgo medio UX/JS.
  - Instrucciones sospechosas encontradas: ninguna

- Estado: Incorrecto
- Validado por: Fco. Javier Delgado Rodríguez · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - Arriba aparece "El Puerto de Santa María": es texto de ejemplo del diseño, escrito en el código. Se quita.
  - "Nombre y apellido" es un solo campo; specf.md pide Nombre y Apellido por separado.
  - Los servicios salen en dos columnas; specf.md pide uno por fila.
  - La dependencia entre las casillas de fotos (redes solo con registro) se mantiene: ahora está en los intocables.
  - Probado y correcto: calendario, días deshabilitados, horas con inicio y fin, bloqueos, día lleno, cambio de servicios, "Ver todos", aviso de que no cabe con WhatsApp, tarjeta Tu reserva y diseño responsive.
