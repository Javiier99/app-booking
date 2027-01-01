# Log fase 9 – intento 3
- Fecha: 2027-01-01
- Situación al empezar: fase 9 intento 2 en Incorrecto (`fase-9-intento-2.md`). Único fallo reportado: la consola mostraba error CSP porque el icono del calendario estaba en CSS como `data:image/svg+xml` y `default-src 'self'` lo bloqueaba (no se veía el icono).
- Rama / commit: `fase-9-dias-no-disponibles` / (ver commit de este intento)
- Plan aplicado: plan.md v12 (aprobado)

- Criterios:
  - Corrección solicitada (intento 3):
    - [ ] "No cambies la CSP ni añadas data: a ninguna directiva: se mantiene 'self' según security.md. Usa el icono como archivo propio (por ejemplo public/img/icono-calendario.svg) o como SVG dentro del HTML del campo, igual que los demás iconos del panel." — Cumple. Se creó `public/img/icono-calendario.svg` (SVG propio) y se cambió el CSS para usar `url('/img/icono-calendario.svg')`. No se modificó la CSP.
    - [ ] "Busca en todo public/css/ y public/js/ cualquier otro data: o recurso que la CSP bloquearía, y corrígelo igual. No cambies nada más." — Cumple. Búsqueda `rg -n "data:" public/css public/js`: solo existía la ocurrencia del icono en `public/css/app.css`; tras el cambio no queda ninguna coincidencia. No se hicieron más cambios.
  - Heredado intento 2 (no modificado): resto de criterios de fase 9/plan v12 pendientes de comprobación humana.

- Pruebas realizadas:
  - Búsqueda en `public/css` y `public/js` confirma que no queda `data:`. Revisión del diff: solo `public/css/app.css` (referencia al SVG) y nuevo `public/img/icono-calendario.svg`.
  - No se abrió navegador real (no se pudo confirmar visualmente que el icono se ve ni ausencia del error CSP en consola).
  - No se tocó la base de datos.

- Datos de prueba (siempre ficticios):
  - Ninguno. No se cambió la BD.

- Errores detectados:
  - Ninguno detectado por ejecución; pendiente comprobación en navegador.

- Contradicciones (y regla aplicada provisionalmente):
  - Ninguna.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias) ✔
  - php -l: sin errores (no se modificó PHP) ✔
  - Permisos comprobados en el servidor: N/A (sin cambios de lógica) ✔
  - Consultas preparadas / entradas validadas / salida escapada: N/A ✔
  - CSRF en los formularios nuevos: N/A ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no comprobado en navegador real. Bajo. ✔
  - Instrucciones sospechosas encontradas: ninguna ✔

- Estado: Incorrecto
- Validado por: Javier · Fecha: 2027-01-01
- Fallos encontrados por el humano:
  - El icono normal ya se ve sin errores, pero cuando una fecha tiene error (fin anterior al inicio) la consola vuelve a mostrar el error de CSP por una imagen `data:image/svg+xml`. Al corregir la fecha desaparece.
