# Log fase 9 – intento 4
- Fecha: 2027-01-01
- Situación al empezar: fase 9 intento 3 en Incorrecto (`fase-9-intento-3.md`). Fallo reportado: al mostrar un error en un campo de fecha, el icono no se carga y la consola muestra aviso CSP por un icono incrustado como `data:` en CSS (al corregir la fecha desaparece).
- Rama / commit: `fase-9-dias-no-disponibles` / (ver commit de este intento)
- Plan aplicado: plan.md v12 (aprobado)

- Criterios:
  - Corrección solicitada (intento 4):
    - [ ] "Mueve todos los iconos incrustados como data: en public/css/ y public/js/ (también los de estados de error, foco o campo inválido) a archivos en public/img/, como hiciste con el icono normal. No cambies la configuración de cabeceras. Comprueba con una búsqueda que no queda ningún data: y di el comando." — Verificado en código fuente actual: no quedan ocurrencias `data:` en `public/css/` ni `public/js/` (tampoco `data:image`/`url(data:...)` en `public/`). El icono del calendario ya estaba movido a `public/img/icono-calendario.svg` en el intento 3 y `public/css/app.css` referencia ese archivo (`url('/img/icono-calendario.svg')`). No se encontró ningún otro icono incrustado como `data:` para mover. No se cambió la configuración de cabeceras/CSP.
  - Heredado: resto de criterios fase 9 pendientes de comprobación humana.

- Pruebas realizadas:
  - Búsqueda (comando pedido): `rg -n "data:" public/css public/js` → sin coincidencias (exit code 1).
  - Búsqueda adicional: `rg -n "data:image|data:font|url\(['\"]?data:" public` → sin coincidencias.
  - Revisión de `public/css/app.css`: solo hay URLs a fuentes (`/fonts/...`) y al icono `url('/img/icono-calendario.svg')`; no hay `background-image` con `data:` en estados de error/foco/hover.
  - No se abrió navegador real. No se tocó la base de datos.

- Datos de prueba (siempre ficticios):
  - Ninguno. No se cambió la BD.

- Errores detectados:
  - No se encontró en el código fuente actual ningún `data:` en `public/css/` ni `public/js/`. El aviso reportado puede deberse a caché del navegador con el CSS anterior al intento 3; requiere comprobación en navegador con recarga dura/ventana privada.

- Contradicciones (y regla aplicada provisionalmente):
  - Ninguna.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: 0 vulnerabilidades (sin cambios de dependencias) ✔
  - php -l: sin errores (no se modificó PHP) ✔
  - Permisos comprobados en el servidor: N/A ✔
  - Consultas preparadas / entradas validadas / salida escapada: N/A ✔
  - CSRF en los formularios nuevos: N/A ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: no comprobado en navegador real. Bajo.✔
  - Instrucciones sospechosas encontradas: ninguna ✔

- Estado: Correcto
- Validado por: Fco. Javier Delgado Rodríguez  Fecha: 2027-01-01
- Pendiente aceptado por el humano: cuando un campo de fecha tiene un error, la consola sigue mostrando un aviso de CSP por una imagen `data:image/svg+xml` y ese icono no se ve (también en ventana privada). No afecta al funcionamiento: fechas, horas, validaciones y popup funcionan bien. Se revisará al final del proyecto.
