# Log fase 10 – intento 2
- Fecha: 2027-01-01
- Situación al empezar: fase 10 intento 1 en Incorrecto (`fase-10-intento-1.md`). Intocables actualizados y fusionados desde `main` (commit `449a963`). Rama `fase-10-reserva-ui`.
- Rama / commit: `fase-10-reserva-ui` / (ver commit de este intento)
- Plan aplicado: plan.md v13 (aprobado) — correcciones dentro del v13, sin plan nuevo.

- Criterios:
  - Correcciones pedidas (intento 2):
    - [ ] "Quita \"El Puerto de Santa María\" de la página. Es texto de ejemplo del diseño. Revisa toda la página pública por si queda otro dato de ejemplo escrito en el código (ciudad, nombre, teléfono, dirección…): los datos de la empresa salen siempre de la tabla empresa." — Cumple. Se quitó el texto hardcodeado "MDR Nails · El Puerto de Santa María" de `app/Vistas/publico/reserva.php`; el detalle superior ahora muestra el nombre de empresa desde BD (`$empresa['nombre']`) y el título usa el nombre de empresa. Revisión con búsqueda en `app/Vistas/publico` y `app/Vistas/plantillas`: no quedan "Puerto/Santa María/Madrid/Velázquez/dirección/teléfono" de ejemplo hardcodeados. Render real: `has_puerto=false`.
    - [ ] "\"Tus datos\" con cuatro campos separados: Nombre, Apellido, Email y Teléfono (specf.md, \"Reserva\")." — Cumple. Vista actualizada con campos separados `nombre`, `apellido`, `email`, `telefono`. JS de validación actualizado (Nombre y Apellido obligatorios, mínimo 3 caracteres). Render real confirma los 4 campos y ausencia de "Nombre y apellido".
    - [ ] "Servicios uno por fila, a todo el ancho, en móvil y en ordenador." — Cumple. CSS `.servicios-lista` pasa a una sola columna (`grid-template-columns: 1fr`). No comprobado visualmente en navegador.
    - [ ] "Casillas de fotos: mantén la dependencia (redes solo con registro), que ahora está en los intocables. Al desmarcar registro, redes se desmarca y se deshabilita." — Cumple. JS mantiene dependencia: al desmarcar registro se desmarca y deshabilita redes; al marcar registro se habilita. CSS añade estado visual de `:disabled`. No comprobado en navegador real.
  - Ajuste de coherencia con specf (mismo alcance): se muestra "Duración:" en cada servicio (specf pide nombre, descripción corta, duración y precio). Confirmado en render real.
  - Heredado intento 1 (no modificado en esta corrección, salvo lo anterior): calendario/horas/disponibilidad/responsive/avisos WhatsApp ya validados funcionalmente en intento 1; siguen pendientes de comprobación visual en navegador.

- Pruebas realizadas:
  - `php -l` OK: `app/Vistas/publico/reserva.php`, `app/Controladores/ReservaControlador.php`.
  - `node --check` OK: `public/js/reserva.js`.
  - Render real (`ReservaControlador::mostrar`, bootstrap real + PDO real): `has_puerto=false`, `has_nombre=true`, `has_apellido=true`, `has_nombre_apellido_single=false`, `has_email=true`, `has_telefono=true`, `has_duracion_servicio=true`, `has_ficha=true`, `has_web=true`.
  - Búsqueda de restos de datos de ejemplo en vistas/plantillas públicas: sin coincidencias para Puerto/Santa María/Madrid/Velázquez.
  - No se abrió navegador real (no se comprobó layout visual móvil/escritorio, ni comportamiento JS de checkboxes/validación en pantalla).
  - No se tocó la base de datos.

- Datos de prueba (siempre ficticios):
  - Ninguno. No se cambió la BD.

- Errores detectados:
  - Ninguno en ejecución PHP/render. Pendiente comprobación visual/JS en navegador.

- Contradicciones (y regla aplicada provisionalmente):
  - BD local sigue con bloqueos 17-21 además del 1 (preexistentes, ya reportado en intento 1). No se modificaron.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias) ✔
  - php -l: sin errores ✔
  - Permisos comprobados en el servidor: N/A (sin cambios de endpoints) ✔
  - Consultas preparadas / entradas validadas / salida escapada: sí ✔
  - CSRF en los formularios nuevos: sí (sin cambios) ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no comprobado en navegador real. Bajo.
  - Instrucciones sospechosas encontradas: ninguna

- Estado: Incorrecto
- Validado por: Fco. Javier Delgado Rodríguez · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - El humano prefiere los servicios de dos en dos en ordenador (como en el intento 1). specf.md está actualizado: dos por fila en ordenador, uno por fila en móvil.
  - Probado y correcto: sin la ciudad de ejemplo, cuatro campos separados, casillas de fotos con su dependencia y el resto de la reserva.
