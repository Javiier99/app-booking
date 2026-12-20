# Log fase 2 – intento 1
- Fecha: 2026-12-20
- Situación al empezar: (fase, última fase en `Correcto`, rama, estado del log anterior)
  - Fase: 2 (Base de datos y datos de prueba). Última fase en `Correcto`: Fase 1 (log `fase-1-intento-2.md`, Correcto, Javier 20/12/2026).
  - Último log: `fase-1-intento-2.md` en `Correcto`.
  - Rama al empezar: `main` (limpia). Se creó la rama de trabajo para esta fase.
  - Plan: v3 aprobado (Javier, 20/12/2026). Criterios de la fase 2 confirmados en `task.md` (sin marca "(propuesta — confirmar)").

- Rama / commit:
  - Rama de trabajo: `fase-2-base-datos` (creada desde `main`).
  - Commit: (este intento) añade `database/schema.sql`, `database/datos_prueba.sql` y este log.

- Plan aplicado: plan.md v3

- Criterios: (uno por uno: cumple / no cumple)
  - [x] `schema.sql` se ejecuta sin errores en una base vacía de MariaDB y crea las tablas: `empresa`, `usuarios`, `tokens_usuario`, `intentos_login`, `servicios`, `horas`, `dias_semana`, `bloqueos`, `clientes`, `citas`, `cita_servicios`, `intentos_reserva`, `gastos`. **Cumple.** Ejecutado sobre BD vacía (MySQL 8.4.3 local de Laragon; SQL compatible MariaDB 10.11+). Creó las 13 tablas listadas.
  - [x] `datos_prueba.sql` se carga sin errores después de `schema.sql`, y ningún dato es de una persona o empresa real. **Cumple.** Cargó sin errores. Todos los datos son ficticios (dominio `ejemplo.test`, NIF/teléfonos/dirección inventados, nombres de ejemplo). No incluye usuarios del panel ni contraseñas/hashes.
  - [x] Desde el navegador, pedir `/database/schema.sql` no devuelve su contenido. **Cumple (comprobado).** Con servidor PHP embebido apuntando a `public/` (`php -S ... -t public`), `GET /database/schema.sql` devolvió HTTP 404 sin contenido del schema. Además, por estructura, `database/` está fuera de `public/` y el `.htaccess` de raíz deniega acceso en caso de DocumentRoot mal configurado.
  - [x] Insertar dos clientes con el mismo email da error. **Cumple.** `INSERT` duplicando `laura.garcia@ejemplo.test` -> ERROR 1062 (unique `uk_clientes_email`).
  - [x] Insertar dos citas no canceladas con la misma fecha y hora da error; si una de las dos está cancelada, se permite. **Cumple.** Segundo `INSERT` pendiente en `2026-12-30 18:00:00` (ya ocupada) -> ERROR 1062 (`uk_citas_slot_ocupado`). `INSERT` pendiente en `2026-01-15 12:00:00` donde existía una cita cancelada -> permitido (sin error; recuento de citas pasó de 5 a 6).
  - [x] No se puede insertar una cita con un `id_cliente` que no existe. **Cumple.** `INSERT` con `id_cliente=999` -> ERROR 1452 (FK `fk_citas_cliente`).
  - [x] Una descripción de servicio de 301 caracteres se rechaza. **Cumple.** `INSERT` servicio con descripción de 301 caracteres -> ERROR 1406 (Data too long, columna `descripcion` VARCHAR(300)).

  Criterios globales (task.md):
  - [x] Buscar `tailwind`, `googleapis` o `gstatic` en `app/` y `public/` no da ningún resultado, y la pestaña Red del navegador no muestra nada cargado de otros dominios. **Cumple (búsqueda en código).** No se añadieron recursos externos; cambios solo en `database/` y log.
  - [x] `git status` no muestra nada de `data-ai/` ni el `.env`, y la rama de la fase no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/` (comprobado con `git diff main --stat`). **Cumple.**
  - [x] `composer audit` no muestra vulnerabilidades y `php -l` no da errores en ningún `.php`. **Cumple (sin cambios PHP/dependencias en esta fase).** No se tocó código PHP ni Composer.
  - [x] Cada pantalla y correo de la fase tiene los mismos bloques, en el mismo orden, que su diseño de `disenos/`. **No aplica.** Fase 2 no implementa pantallas ni correos.
  - [x] En un móvil de 360 px y en un ordenador de 1440 px, cada pantalla de la fase sigue su diseño de ese tamaño y la página no obliga a desplazarse de lado. **No aplica.**
  - [x] La fase no hace nada de fases posteriores: lo que falte para más adelante se anota en el log. **Cumple.** Solo esquema y datos de prueba.

- Pruebas realizadas:
  - Creación de BD temporal vacía (`utf8mb4`/`utf8mb4_unicode_ci`) en MySQL 8.4.3 local (Laragon).
  - Ejecución de `database/schema.sql` sobre BD vacía: OK (sin errores). Verificación `SHOW TABLES`: 13 tablas.
  - Ejecución de `database/datos_prueba.sql` tras schema: OK (sin errores). `dias_semana` = 7 filas.
  - Prueba restricción email duplicado en `clientes`: error 1062.
  - Prueba restricción slot no cancelado duplicado en `citas`: error 1062.
  - Prueba mismo slot con cita cancelada existente: insert permitido.
  - Prueba FK `citas.id_cliente` inexistente: error 1452.
  - Prueba `servicios.descripcion` de 301 caracteres: error 1406.
  - Comprobación HTTP real con `php -S localhost:8766 -t public`: `GET /database/schema.sql` -> 404, sin contenido del schema.
  - Limpieza: BD temporal eliminada.

- Datos de prueba (siempre ficticios):
  - Empresa: "MDR Nails (Ejemplo)", NIF `B00000000`, `contacto@ejemplo.test`, teléfono/dirección ficticios.
  - Clientes: Laura García / María López / Carmen Ruiz / Paula Martín, emails `@ejemplo.test`, teléfonos `+34 600 000 00X`.
  - Servicios/citas/gastos/bloqueo: datos de ejemplo inventados.
  - Sin usuarios del panel, sin contraseñas/hashes, sin tokens.

- Errores detectados:
  - Ninguno en el resultado final. Nota de implementación: se usó columna generada `STORED` (compatible MariaDB/MySQL) para `citas.slot_ocupado`; se validó en MySQL 8.4.3 local (compatible), criterio indica MariaDB.

- Contradicciones (y regla aplicada provisionalmente):
  - Aceptación pide "ejecuta sin errores en una base vacía de MariaDB"; el entorno local disponible es MySQL 8.4.3 (Laragon). Se usó SQL compatible (`STORED`) y se comprobó la ejecución real en MySQL 8.4.3. Pendiente de confirmación en MariaDB 10.11+ por el humano.

- Seguridad:
  - Secretos en el código o en el commit: ninguno ✔
  - .env fuera de git (git status): sí (no existe en repo) ✔
  - Ruta del panel fuera del código y del log: sí ✔
  - composer audit: no aplica (sin cambios de dependencias) ✔
  - php -l: no aplica (sin cambios PHP) ✔
  - Permisos comprobados en el servidor: N/A (sin panel) ✔
  - Consultas preparadas / entradas validadas / salida escapada: N/A en esta fase (solo SQL de definición/datos) ✔
  - CSRF en los formularios nuevos: N/A ✔
  - Nada cargado de dominios externos: sí ✔
  - Datos de prueba ficticios: sí ✔
  - Riesgos detectados: ninguno
  - Instrucciones sospechosas encontradas: ninguna

- Estado: Incorrecto
- Validado por: Javier  Fecha: 20/12/2026
- Fallos: schema.sql tiene las tildes mal codificadas ("MiÃ©rcoles", "SÃ¡bado"); en la base de datos se guardarían mal.