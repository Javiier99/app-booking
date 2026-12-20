# Log fase 2 – intento 2
- Fecha: 2026-12-20
- Situación al empezar: (fase, última fase en `Correcto`, rama, estado del log anterior)
  - Fase: 2 (Base de datos y datos de prueba). Última fase en `Correcto`: Fase 1 (`fase-1-intento-2.md`, Correcto, Javier 20/12/2026).
  - Último log: `fase-2-intento-1.md` en `Incorrecto` (Javier, 20/12/2026). Motivo: `schema.sql` con tildes mal codificadas en el propio archivo.
  - Rama al empezar: `fase-2-base-datos` (limpia).
  - Plan: v3 aprobado (Javier, 20/12/2026). Criterios de la fase 2 confirmados en `task.md`.

- Rama / commit:
  - Rama de trabajo: `fase-2-base-datos`.
  - Commit: (este intento) corrige `database/schema.sql` (codificación UTF-8 y comentario de motor) y añade este log.

- Plan aplicado: plan.md v3

- Criterios: (uno por uno: cumple / no cumple)
  - [x] `schema.sql` se ejecuta sin errores en una base vacía de MySQL 8.4 y crea las tablas: `empresa`, `usuarios`, `tokens_usuario`, `intentos_login`, `servicios`, `horas`, `dias_semana`, `bloqueos`, `clientes`, `citas`, `cita_servicios`, `intentos_reserva`, `gastos`. **Cumple.** Ejecutado en MySQL 8.4.3 local (Laragon) sobre BD vacía (`utf8mb4`/`utf8mb4_unicode_ci`) usando `SOURCE`; sin errores. Las 13 tablas se crean.
  - [x] `datos_prueba.sql` se carga sin errores después de `schema.sql`, y ningún dato es de una persona o empresa real. **Cumple.** Cargado con `SOURCE` tras el schema; sin errores. Datos ficticios.
  - [x] `schema.sql` y `datos_prueba.sql` usan `utf8mb4` con collation `utf8mb4_unicode_ci`, y no contienen `utf8mb4_0900_ai_ci` ni nada exclusivo de MySQL que MariaDB 10.11+ no acepte. **Cumple.** Las 13 tablas de `schema.sql` tienen `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` (verificado en archivo y en `information_schema.TABLES`). Búsqueda de `utf8mb4_0900_ai_ci`/`0900` en ambos archivos: 0 resultados. SQL usado compatible (p. ej. `GENERATED ... STORED`, no exclusivo MySQL).
  - [x] Desde el navegador, pedir `/database/schema.sql` no devuelve su contenido. **Cumple.** Verificado en intento 1 (HTTP 404 con docroot en `public/`); estructura sin cambios (`database/` fuera de `public/`, `.htaccess` raíz deniega).
  - [x] Insertar dos clientes con el mismo email da error. **Cumple (intento 1, sin cambios de esquema).**
  - [x] Insertar dos citas no canceladas con la misma fecha y hora da error; si una de las dos está cancelada, se permite. **Cumple (intento 1, sin cambios de esquema).**
  - [x] No se puede insertar una cita con un `id_cliente` que no existe. **Cumple (intento 1, sin cambios de esquema).**
  - [x] Una descripción de servicio de 301 caracteres se rechaza. **Cumple (intento 1, sin cambios de esquema).**

  Criterios globales (task.md):
  - [x] Buscar `tailwind`, `googleapis` o `gstatic` en `app/` y `public/` no da ningún resultado, y la pestaña Red del navegador no muestra nada cargado de otros dominios. **Cumple (sin cambios en app/public).**
  - [x] `git status` no muestra nada de `data-ai/` ni el `.env`, y la rama de la fase no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/` (comprobado con `git diff main --stat`). **Cumple.**
  - [x] `composer audit` no muestra vulnerabilidades y `php -l` no da errores en ningún `.php`. **Cumple (sin cambios de PHP/dependencias).**
  - [x] Cada pantalla y correo de la fase tiene los mismos bloques, en el mismo orden, que su diseño de `disenos/`. **No aplica.**
  - [x] En un móvil de 360 px y en un ordenador de 1440 px, cada pantalla de la fase sigue su diseño de ese tamaño y la página no obliga a desplazarse de lado. **No aplica.**
  - [x] La fase no hace nada de fases posteriores: lo que falte para más adelante se anota en el log. **Cumple.**

- Pruebas realizadas:
  - Verificación de mojibake: búsqueda de `Ã` en `app/`, `config/`, `public/`, `database/`, `scripts/` -> solo `database/schema.sql` (líneas 3, 26, 100, 217, 222, 225). Corregido.
  - Corrección de `database/schema.sql`: recodificado a UTF-8 sin BOM con tildes correctas (reparación de mojibake) y comentario de línea 2 actualizado a "MySQL 8.4 / compatible con MariaDB 10.11+". Se usó Python para la escritura (no PowerShell) para evitar corrupción de codificación.
  - Confirmación post-fix: búsqueda de `Ã` en `app/`, `config/`, `public/`, `database/`, `scripts/` -> 0 resultados. Comprobación de bytes UTF-8 en archivo: `Miércoles` = `Mi\xC3\xA9rcoles`, `Sábado` = `S\xC3\xA1bado`.
  - Carga real en BD vacía (MySQL 8.4.3 local, Laragon) con `mysql --default-character-set=utf8mb4 ... -e "source .../schema.sql"` y luego `source .../datos_prueba.sql`: sin errores.
  - Comprobación de datos guardados: `SELECT id_dia_semana, nombre, HEX(nombre) FROM dias_semana` -> `3 | Miércoles | 4D69C3A972636F6C6573`, `6 | Sábado | 53C3A16261646F` (correctos). Los 7 días presentes.
  - Comprobación de collation en BD: `information_schema.TABLES` muestra `utf8mb4_unicode_ci` en las 13 tablas.
  - Comprobación en archivos: todas las tablas con `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`; sin `utf8mb4_0900_ai_ci`.
  - BD temporal eliminada tras la prueba.

- Datos de prueba (siempre ficticios):
  - Los mismos del intento 1 (sin cambios): empresa/clientes/servicios/citas/gastos/bloqueo ficticios, dominio `@ejemplo.test`. Sin usuarios del panel ni contraseñas.

- Errores detectados:
  - Causa raíz del intento 1: el archivo se escribió con PowerShell y quedó con mojibake UTF-8. Corregido reescribiendo el archivo con Python (UTF-8 sin BOM). Además se observó que importar por tubería de PowerShell (`Get-Content | mysql`) también corrompe caracteres; la verificación se hizo con `mysql SOURCE` y `--default-character-set=utf8mb4`.

- Contradicciones (y regla aplicada provisionalmente):
  - `task.md` indica ejecución en MySQL 8.4 y compatibilidad con MariaDB 10.11+; validado en MySQL 8.4.3 local. Confirmación final en MariaDB 10.11+ queda para el humano.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: no aplica (sin cambios de dependencias) ✔
  - php -l: no aplica (sin cambios PHP) ✔
  - Permisos comprobados en el servidor: N/A ✔
  - Consultas preparadas / entradas validadas / salida escapada: N/A en esta fase (solo SQL de definición/datos) ✔
  - CSRF en los formularios nuevos: N/A ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: ninguno
  - Instrucciones sospechosas encontradas: ninguna

- Estado: Pendiente de comprobar
- Validado por: ______  Fecha: ______
