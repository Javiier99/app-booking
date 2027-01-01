# task.md — App de reservas MDR Nails

> **Archivo intocable.** Solo el humano lo modifica. La IA no escribe nada en él: el plan y los logs van en `data-ai-public/`.

## Antes de modificar nada (en cada sesión)

Cada vez que empieces a trabajar (también en una conversación nueva) y **antes de modificar ningún archivo**, haz esto en orden:
1. Lee los cuatro intocables: `task.md`, `agent.md`, `specf.md` y `security.md`.
2. Lee `data-ai-public/plan.md` y todos los logs de `data-ai-public/logs/`.
3. Mira en qué rama estás (`git branch`) y qué cambios hay sin guardar (`git status`).
4. Escribe un resumen corto antes de empezar:
   - en qué fase estáis y cuál fue la última fase cerrada como `Correcto` (con nombre y fecha);
   - si el último log está en `Pendiente de comprobar` o en `Incorrecto`, y qué hay que corregir;
   - qué vas a hacer ahora y qué reglas de `security.md` afectan a ese trabajo.
5. Si algo no cuadra (una fase sin firmar, una rama que no corresponde, cambios que no sabes de dónde vienen, un plan sin aprobar), **detente y avisa**; no lo arregles por tu cuenta.

La seguridad va siempre primero: antes de cada cambio, comprueba que cumple `security.md`. Si una tarea choca con la seguridad, no la hagas y anótalo.

## Reglas para la IA

- Lee `task.md`, `agent.md`, `specf.md` y `security.md` antes de hacer cualquier cosa.
- **No modifiques nunca** `task.md`, `agent.md`, `specf.md`, `security.md` ni nada de la carpeta `disenos/`. Solo puedes escribir en el código del proyecto, en `data-ai-public/plan.md`, en `data-ai-public/publicacion.md` (fase 19) y en archivos **nuevos** de `data-ai-public/logs/`.
- No uses nada de la carpeta `data-ai/`: es material privado del humano y no forma parte del proyecto.
- No escribas código hasta que exista un `data-ai-public/plan.md` aprobado con nombre y fecha de un humano.
- Antes de programar una pantalla, abre su diseño (HTML) en `disenos/` y síguelo según las reglas de `specf.md` (sección "Diseños de referencia"). Es una referencia: no copies el archivo, reescribe la pantalla con tu propio código. Los diseños están por debajo de los cuatro intocables: si chocan, gana el intocable y se anota.
- Trabaja cada fase en su propia rama (`fase-N-nombre`). Nunca hagas push ni merge a `main`.
- Al terminar una fase, crea su log en `data-ai-public/logs/fase-N-intento-X.md` (por ejemplo, `fase-1-intento-1.md`) con la plantilla de este archivo y el estado `Pendiente de comprobar`.
- No borres ni cambies logs anteriores. Si una fase vuelve como `Incorrecto`, corrige en la misma rama y crea un archivo nuevo con el intento siguiente (`fase-1-intento-2.md`…).
- **NO empieces la fase siguiente** hasta que la fase actual tenga las tres cosas:
  1. pruebas hechas por un humano,
  2. su nombre y la fecha,
  3. estado `Correcto`.
  Si falta cualquiera, detente y avisa.
- Nunca escribas tú `Correcto`, `Incorrecto` ni "Validado por": los escribe el humano en el archivo del log.
- Si hay contradicciones entre archivos, anótalas en el log (o en `plan.md` si las ves al planificar) y aplica provisionalmente la jerarquía
  `security.md > specf.md > task.md > agent.md > plan.md`. La decisión final es del humano.
- Los criterios marcados `(propuesta — confirmar)` no son definitivos hasta que el humano quite la marca. Si al empezar una fase sus criterios siguen marcados, avisa antes de programar.
- El repositorio es **público**: ningún log puede contener contraseñas, claves, datos personales reales ni la ruta real del panel.

## Plantilla de log de fase

Cada log es un archivo propio: `data-ai-public/logs/fase-N-intento-X.md`.

```markdown
# Log fase N – intento X
- Fecha:
- Situación al empezar: (fase, última fase en `Correcto`, rama, estado del log anterior)
- Rama / commit:
- Plan aplicado: plan.md vX
- Criterios: (uno por uno: cumple / no cumple)
- Pruebas realizadas:
- Datos de prueba (siempre ficticios):
- Errores detectados:
- Contradicciones (y regla aplicada provisionalmente):
- Seguridad: (bloque completo de security.md)
- Estado: Pendiente de comprobar
- Validado por: ______  Fecha: ______
```

---

## Criterios que se comprueban en todas las fases

Además de los criterios propios de cada fase, en **todas** se comprueba:
- [ ] Buscar `tailwind`, `googleapis` o `gstatic` en `app/` y `public/` no da ningún resultado, y la pestaña Red del navegador no muestra nada cargado de otros dominios.
- [ ] `git status` no muestra nada de `data-ai/` ni el `.env`, y la rama de la fase no cambia `task.md`, `agent.md`, `specf.md`, `security.md` ni `disenos/` (comprobado con `git diff main --stat`).
- [ ] `composer audit` no muestra vulnerabilidades y `php -l` no da errores en ningún `.php`.
- [ ] Cada pantalla y correo de la fase tiene los mismos bloques, en el mismo orden, que su diseño de `disenos/`.
- [ ] En un móvil de 360 px y en un ordenador de 1440 px, cada pantalla de la fase sigue su diseño de ese tamaño y la página no obliga a desplazarse de lado.
- [ ] La fase no hace nada de fases posteriores: lo que falte para más adelante se anota en el log.
- [ ] Con el navegador en inglés, los campos de fecha del panel de la fase muestran y aceptan `dd/mm/aaaa`, abren el calendario propio al pulsar en cualquier parte del campo y las horas se eligen en formato de 24 horas, según `specf.md` ("Fechas y horas en el panel").
- [ ] En cada formulario de la fase (también los de los popups), un dato incorrecto se detecta en el navegador antes de enviar y se marca junto a su campo, sin cambiar de página. Si el servidor lo rechaza o hay un error inesperado, se vuelve a la misma pantalla tal como estaba (popup abierto incluido), con lo escrito y el mensaje de error, nunca a otra página. Las contraseñas y la frase de recuperación no se vuelven a rellenar.

---

## Fase 1 – Estructura del proyecto y `.env`

**Objetivo:** existe la estructura de carpetas de `specf.md`, con las librerías instaladas, el `.env` fuera de git y la conexión a la base de datos lista.

**Tareas**
- Crear la estructura de carpetas de `specf.md`, con `public/` como única carpeta accesible desde la web.
- Completar el `.gitignore` que ya existe (sin quitar nada) para que incluya al menos `.env`, `vendor/`, `storage/logs/`, `public/uploads/` y `data-ai/`, dejando un `.gitkeep` en las carpetas que deben existir vacías.
- `.env.example` con todas las variables de `specf.md` y valores inventados.
- `composer.json` con las dos librerías permitidas; `composer.lock` en el repositorio.
- Conexión a la base de datos con PDO leyendo del `.env`.
- `.htaccess` en la raíz que deniega todo y `.htaccess` en `public/` que permite el acceso, envía las peticiones a `index.php` y no lista carpetas (`security.md`, "Validación y protección de entradas").
- Copiar el logo de `disenos/logo.png` a `public/img/logo.png` (la carpeta `disenos/` ya existe y la mantiene el humano: la IA no añade, cambia ni borra nada en ella).

**Criterios de aceptación**
- [ ] Con un `.env` creado, `git status` no muestra el archivo `.env`.
- [ ] `.env.example` existe y no contiene ninguna contraseña ni clave real.
- [ ] `composer.json` solo tiene `phpmailer/phpmailer` y `vlucas/phpdotenv`.
- [ ] Desde el navegador, pedir `/.env`, `/composer.json` o `/vendor/` no devuelve su contenido.
- [ ] Con el servidor apuntando a la raíz del proyecto (en vez de a `public/`), pedir `/.env`, `/.git/`, `/composer.json`, `/task.md` o `/vendor/` tampoco devuelve su contenido, y no aparece ningún listado de carpetas ("Index of").
- [ ] Si la conexión a la base de datos falla, el navegador muestra un error genérico, sin usuario, contraseña ni rutas.

**Logs:** en `data-ai-public/logs/` (`fase-1-intento-1.md`, `fase-1-intento-2.md`…).

---

## Fase 2 – Base de datos y datos de prueba

**Objetivo:** todas las tablas existen en la base de datos (MySQL 8.4 en local, compatible con MariaDB 10.11+) con sus restricciones, y hay datos de prueba ficticios para probar el resto de fases.

**Tareas**
- `database/schema.sql` con todas las tablas, claves foráneas y restricciones de `specf.md`.
- `database/datos_prueba.sql` con datos ficticios: datos de empresa inventados, horas 10:00–13:00 y 18:00–20:00, servicios, clientes y citas inventados.

**Criterios de aceptación**
- [ ] `schema.sql` se ejecuta sin errores en una base vacía de MySQL 8.4 y crea las tablas: `empresa`, `usuarios`, `tokens_usuario`, `intentos_login`, `servicios`, `horas`, `dias_semana`, `bloqueos`, `clientes`, `citas`, `cita_servicios`, `intentos_reserva`, `gastos`.
- [ ] `datos_prueba.sql` se carga sin errores después de `schema.sql`, y ningún dato es de una persona o empresa real.
- [ ] `schema.sql` y `datos_prueba.sql` usan `utf8mb4` con collation `utf8mb4_unicode_ci`, y no contienen `utf8mb4_0900_ai_ci` ni nada exclusivo de MySQL que MariaDB 10.11+ no acepte.
- [ ] Desde el navegador, pedir `/database/schema.sql` no devuelve su contenido.
- [ ] Insertar dos clientes con el mismo email da error.
- [ ] Insertar dos citas no canceladas con la misma fecha y hora da error; si una de las dos está cancelada, se permite.
- [ ] No se puede insertar una cita con un `id_cliente` que no existe.
- [ ] Una descripción de servicio de 301 caracteres se rechaza.

**Logs:** en `data-ai-public/logs/` (`fase-2-intento-1.md`, `fase-2-intento-2.md`…).

---

## Fase 3 – Base visual y página de error

**Objetivo:** existe la base de estilos que usarán todas las pantallas (colores, fuentes, botones, campos y tarjetas), la cabecera y el pie de las páginas públicas y la página de error.

**Diseños de referencia:** `06-error` y `06-error-escritorio`. Para los estilos comunes, la cabecera y el pie, cualquier pantalla pública de `disenos/`.

**Tareas**
- Hoja de estilos propia con los colores y las tipografías de `specf.md` como variables CSS, y los estilos comunes: botones, campos, tarjetas, popups y mensajes de error.
- Fuentes Cinzel, Great Vibes y Lato alojadas en el proyecto.
- Cabecera (logo y título) y pie (dirección, teléfono y enlaces legales) de las páginas públicas, con los datos de la tabla `empresa`.
- Página de error para direcciones que no existen o errores.

**Criterios de aceptación**
- [ ] Los colores y las tipografías de la web salen de variables CSS con los valores de `specf.md`; no hay colores escritos a mano fuera de esas variables.
- [ ] Las tres fuentes se cargan desde el propio proyecto, no desde Google.
- [ ] Una dirección que no existe muestra la página de error, con el botón para volver a la reserva, en móvil y en ordenador.
- [ ] El pie muestra la dirección y el teléfono de la tabla `empresa` (datos de prueba); no están escritos en el código.
- [ ] Con `APP_DEBUG=false`, un error muestra la página de error genérica, sin rutas, consultas ni datos.

**Logs:** en `data-ai-public/logs/` (`fase-3-intento-1.md`, `fase-3-intento-2.md`…).

---

## Fase 4 – Inicio de sesión y plantilla del panel

**Objetivo:** el usuario del panel entra por la URL oculta y ve la plantilla del panel con su menú, en ordenador y en móvil.

**Diseños de referencia:** `10-login`, `10-login-movil`, `13b-menu-movil`, y el menú lateral de `13-dashboard`.

**Tareas**
- `scripts/instalar.php` para crear la primera cuenta.
- Inicio y cierre de sesión, bloqueo por intentos fallidos, caducidad de sesión y protección CSRF.
- Plantilla del panel: menú lateral en ordenador y barra con el botón ☰ en móvil.
- Página de inicio del panel provisional (el dashboard se completa en la fase 17).

**Criterios de aceptación**
- [ ] `scripts/instalar.php` solo funciona desde la línea de comandos y no crea nada si ya existe algún usuario.
- [ ] `scripts/instalar.php` rechaza una contraseña de 24 caracteres (`Abcdefghijklmnopqrstuv!1`) y una de 25 sin carácter especial (`Abcdefghijklmnopqrstuvw12`); acepta `Abcdefghijklmnopqrstuv!12` (25). Una de 24 caracteres con ñ (`Añcdefghijklmnopqrstuv!1`) se rechaza: cuenta caracteres, no bytes.
- [ ] El login está en la ruta definida en `ADMIN_PATH` del `.env`; no hay ningún enlace a ella en la parte pública y la ruta real no aparece en ningún archivo del repositorio.
- [ ] Cualquier página del panel pedida sin sesión redirige al login.
- [ ] Un email inexistente y una contraseña incorrecta muestran el mismo mensaje: "Email o contraseña incorrectos".
- [ ] Tras 5 intentos fallidos con el mismo email, el login queda bloqueado 15 minutos aunque luego se ponga la contraseña correcta.
- [ ] En la base de datos la contraseña aparece como hash (`$2y$…`), nunca en texto plano.
- [ ] Al abrir el login, la casilla "Mantener la sesión iniciada 14 días" aparece desmarcada.
- [ ] Sin marcar la casilla, tras 30 minutos sin actividad la sesión caduca y hay que volver a entrar.
- [ ] Con la casilla marcada, tras cerrar el navegador o pasar más de 30 minutos sin actividad, el panel sigue abierto sin pedir la contraseña. Pasados 14 días desde el login, pide entrar de nuevo (se puede comprobar adelantando su fecha de caducidad en `tokens_usuario`).
- [ ] En `tokens_usuario`, el token de "Mantener la sesión" está guardado como hash: no coincide con el valor de la cookie.
- [ ] Después de cerrar sesión con la casilla marcada, cerrar y abrir el navegador vuelve a pedir la contraseña.
- [ ] Después de cerrar sesión, pulsar "atrás" en el navegador no muestra datos del panel.
- [ ] Cualquier formulario del panel enviado sin token CSRF válido se rechaza.
- [ ] En un ordenador de 1440 px el menú lateral muestra todos los apartados del panel, con el apartado actual resaltado.
- [ ] En un móvil de 360 px el menú lateral no se ve: arriba aparece la barra con el logo y el botón ☰, que abre y cierra el menú completo, como en `13b-menu-movil`.

**Logs:** en `data-ai-public/logs/` (`fase-4-intento-1.md`, `fase-4-intento-2.md`…).

---

## Fase 5 – Correo, contraseñas y usuarios

**Objetivo:** la app sabe enviar correos, los usuarios recuperan y cambian su contraseña, y se puede invitar al segundo usuario.

**Diseños de referencia:** `11-recuperar-contrasena`, `12-nueva-contrasena`, `26-usuarios`, `27-mi-cuenta`, `33-correo-recuperar-contrasena`, `34-correo-invitacion`. Y la versión `-movil` de cada pantalla.

**Tareas**
- Módulo de envío de correo con PHPMailer, configurado solo desde el `.env` (`MAIL_ADDRESS`, `MAIL_PASS`, `MAIL_HOST`, `MAIL_PORT`; en local, a un capturador de correo), según la sección "Correo: dos correos distintos" de `specf.md`.
- Recuperación de contraseña por correo.
- Lista de palabras `app/Datos/palabras-frase.txt` (`specf.md`, tabla `usuarios`).
- Página **Mi cuenta**: crear la frase de recuperación de 25 palabras, generar una nueva y cambiar la propia contraseña con ella (`security.md`, "Frase de recuperación").
- Página **Usuarios**: invitar al segundo usuario por correo (máximo 2).

**Criterios de aceptación**
- [ ] Cambiar la contraseña en Mi cuenta exige la frase de recuperación de 25 palabras, no la contraseña actual. Una nueva de menos de 25 caracteres o sin carácter especial se rechaza, también al poner la contraseña desde el enlace de recuperación o de invitación.
- [ ] Sin frase creada, Mi cuenta muestra "Crear frase de recuperación" y no deja cambiar la contraseña.
- [ ] Crear la frase pide la contraseña actual; con una contraseña incorrecta no se crea.
- [ ] La frase tiene 25 palabras de `app/Datos/palabras-frase.txt` y se muestra una sola vez: para terminar hay que escribir bien las 3 palabras que pide la app por su posición, y al recargar la página ya no se ve.
- [ ] Junto a la frase hay un botón "Copiar frase" con el aviso del historial del portapapeles. Al pegar lo copiado en un editor de texto sale una sola línea con las 25 palabras en orden, separadas por un espacio, sin números ni saltos de línea, y esa línea se acepta tal cual al cambiar la contraseña.
- [ ] En `usuarios` la frase aparece solo como hash (`$2y$…`), nunca las palabras. Dos frases generadas seguidas son distintas.
- [ ] La frase se acepta aunque se escriba en mayúsculas o con espacios de más. Con cualquier palabra cambiada se rechaza, también si solo se cambia la última (la 25.ª), lo que demuestra que cuentan las 25 palabras.
- [ ] Tras 5 frases incorrectas, el cambio de contraseña queda bloqueado 15 minutos aunque luego se escriba la frase correcta.
- [ ] "Generar una frase nueva" pide la contraseña actual; después, la frase anterior ya no sirve y la nueva sí.
- [ ] Recuperar la contraseña por correo no pide la frase y no la cambia.
- [ ] La frase no aparece en ningún correo, mensaje de error, log del servidor ni log de fase.
- [ ] `app/Datos/palabras-frase.txt` tiene al menos 2048 palabras distintas, en minúsculas, sin tildes ni ñ.
- [ ] Al cambiar o recuperar la contraseña se anulan las sesiones mantenidas de todos los dispositivos: otro navegador que tenía marcada "Mantener la sesión iniciada 14 días" vuelve a pedir la contraseña.
- [ ] Recuperar contraseña con un email existente y con uno inexistente muestra el mismo mensaje; el enlace solo llega al existente, caduca a los 30 minutos y solo funciona una vez.
- [ ] Con 2 usuarios creados, crear un tercero se rechaza también en el servidor (no solo ocultando el botón).
- [ ] Para invitar solo se pide el email. El usuario invitado recibe un enlace que caduca a las 24 h y pone él su nombre y su contraseña; quien lo invitó nunca ve la contraseña.
- [ ] Mientras el invitado no active su cuenta, en Usuarios aparece como "Pendiente de activación", con los botones "Reenviar invitación" y "Anular invitación".
- [ ] "Reenviar invitación" envía un enlace nuevo de 24 h y el anterior deja de funcionar, también si ya había caducado.
- [ ] "Anular invitación" pide confirmación, borra al usuario pendiente y sus enlaces, y permite volver a invitar. Un usuario ya activado no tiene estos botones.
- [ ] Ningún usuario puede borrar su propia cuenta.
- [ ] En local, los correos de recuperación e invitación llegan al capturador y no salen a direcciones reales.
- [ ] Cambiar en el `.env` solo `MAIL_ADDRESS` y `MAIL_PASS` (por otra cuenta de prueba) hace que los correos siguientes salgan desde la cuenta nueva, sin tocar código.
- [ ] Con `MAIL_ADDRESS` vacío, la app funciona, no intenta enviar, lo anota en el log del servidor sin datos personales y el panel muestra el aviso "El correo no está configurado". Al rellenarlo, el aviso desaparece y los correos se envían.
- [ ] En el panel no hay ningún campo para ver ni cambiar la cuenta de envío ni su contraseña.

**Logs:** en `data-ai-public/logs/` (`fase-5-intento-1.md`, `fase-5-intento-2.md`…).

---

## Fase 6 – Apartado Empresa

**Objetivo:** la empresa edita sus datos y su logo, y los cambios se ven en la web sin tocar código.

**Diseños de referencia:** `25-empresa` y `25-empresa-movil`.

**Tareas**
- Apartado **Empresa**: nombre, NIF, email, teléfono, WhatsApp, dirección y logo.

**Criterios de aceptación**
- [ ] Los cambios en nombre, NIF, email, teléfono, WhatsApp y dirección se guardan y se ven al recargar el apartado Empresa.
- [ ] El nombre es obligatorio. Se rechazan con mensaje, sin perder lo escrito: un email sin @ o sin punto después de la @; un teléfono o un WhatsApp que no sea español de 9 dígitos (+34 opcional); un NIF/DNI que no sea un DNI, NIE o CIF con su letra o dígito de control correcto (`B00000000` y `12345678Z` se aceptan; `B00000001` y `12345678A` se rechazan).
- [ ] El campo se llama "NIF / DNI" y es opcional: se puede guardar vacío. Si se rellena, debe ser válido. Con el campo vacío, el apartado Empresa muestra un aviso de que el aviso legal lo necesita.
- [ ] Un logo PNG de 1 MB se acepta; un SVG, un `.php` renombrado a `.png` o una imagen de 3 MB se rechazan.
- [ ] Al cambiar la dirección, el teléfono o el logo, al recargar el cambio aparece en la cabecera y el pie de las páginas públicas y en la página de error.
- [ ] Al subir un logo nuevo, los correos siguientes llevan ese logo en tamaño reducido (unos 280 px de ancho, comprobado en Mailpit); el archivo original subido no se adjunta a los correos.
- [ ] Si no se puede crear la copia reducida, el logo nuevo se guarda igualmente, los correos siguen con el logo reducido anterior y el panel muestra un aviso.

**Logs:** en `data-ai-public/logs/` (`fase-6-intento-1.md`, `fase-6-intento-2.md`…).

---

## Fase 7 – Servicios

**Objetivo:** la empresa define qué servicios ofrece, a qué precio y en qué orden salen en la reserva.

**Diseños de referencia:** `20-servicios`, `21-popup-nuevo-servicio`. Y la versión `-movil` de cada una.

**Tareas**
- Página de servicios: crear, editar, activar, desactivar y ordenar con flechas.

**Criterios de aceptación**
- [ ] Se crea un servicio con nombre, descripción y precio; una descripción de más de 300 caracteres se rechaza con mensaje.
- [ ] El nombre es obligatorio, de 80 caracteres como máximo, y no puede repetirse: crear o renombrar un servicio con el nombre de otro (sin distinguir mayúsculas ni tildes, p. ej. "Manicura" y "manicura") se rechaza con mensaje, sin perder lo escrito.
- [ ] Un precio negativo o no numérico se rechaza; un precio de 0 € se acepta. Se acepta la coma como separador decimal (`25,50`).
- [ ] En la página de servicios se puede elegir cualquier servicio de la lista (activo o desactivado) para modificarlo en el formulario de la izquierda.
- [ ] Cada servicio de la lista tiene flechas ↑ ↓ que lo suben o bajan una posición; el primero no puede subir y el último no puede bajar. El nuevo orden se guarda en el campo `orden` y se mantiene al recargar.
- [ ] En la lista aparece una línea tras el 8.º servicio activo, con el texto "Hasta aquí se ve sin pulsar 'Ver todos'". Los desactivados no cuentan para esos 8.
- [ ] Un servicio nuevo se añade al final de la lista.
- [ ] El botón "+ Nuevo servicio" abre un popup con Nombre, Descripción (contador 0/300), Precio y Activo, y el botón "Guardar servicio". Al guardar, el popup se cierra y el servicio nuevo aparece en la lista; con la X se cierra sin guardar nada.
- [ ] En el popup se aplican las mismas validaciones que al editar: una descripción de más de 300 caracteres o un precio negativo o no numérico se rechazan con mensaje, sin cerrar el popup.
- [ ] No existe ninguna opción para borrar un servicio; uno desactivado ya no se devuelve en la lista de servicios disponibles para reservar.
- [ ] En un móvil de 360 px, la lista se ve como tarjetas y el popup ocupa toda la pantalla.

**Logs:** en `data-ai-public/logs/` (`fase-7-intento-1.md`, `fase-7-intento-2.md`…).

---

## Fase 8 – Horario y duración de los servicios

**Objetivo:** la empresa define cuánto dura cada servicio, sus franjas de apertura, cada cuánto se ofrecen las horas de inicio y qué días de la semana abre.

**Diseños de referencia:** `22-horario` y `22-horario-movil`, adaptados a franjas según `specf.md`. Para el campo Duración, `20-servicios` y `21-popup-nuevo-servicio` (y sus `-movil`).

**Tareas**
- Base de datos según `specf.md`: `duracion_minutos` en `servicios`, `citas` y `cita_servicios`; tablas `franjas` y `ajustes_horario`; eliminar la tabla `horas`. Actualizar `schema.sql` y `datos_prueba.sql` (servicios con duraciones de ejemplo, franjas de 10:00 a 14:00 y de 18:00 a 21:00, para que sigan cabiendo las citas de prueba que empezaban a las 13:00 y a las 20:00, intervalo de 30 minutos y citas con su duración). La IA da las sentencias para la base de datos local y el humano las ejecuta.
- Campo Duración en el formulario y el popup de Servicios, y la duración en la lista.
- Página de Horario: franjas de apertura (añadir, cambiar y quitar), intervalo de las horas de inicio (15 o 30 minutos) y días de la semana (activar y desactivar).

**Criterios de aceptación**
- [ ] Un servicio se guarda con duraciones de 15 minutos y de 4 horas; se rechazan 0 minutos, 10 minutos, 1 hora y 10 minutos y 4 horas y 15 minutos. La duración se ve en la lista de servicios.
- [ ] Tras aplicar el cambio de base de datos, los servicios que ya existían tienen una duración de 60 minutos, y cada cita existente tiene como duración la suma de sus servicios.
- [ ] Cambiar la duración de un servicio no cambia la duración de las citas ya guardadas.
- [ ] Se pueden añadir las franjas de 10:00 a 14:00 y de 16:00 a 20:00. Se rechazan con mensaje: una franja con el fin igual o anterior al inicio, una hora que no sea en tramos de 15 minutos (10:10) y una franja que se solape con otra (de 13:00 a 17:00).
- [ ] Una franja se puede cambiar y quitar.
- [ ] El intervalo de las horas de inicio se puede poner en 15 o 30 minutos; por defecto es 30.
- [ ] Cada día de la semana, sábado y domingo incluidos, se puede activar y desactivar.
- [ ] Al cambiar o quitar una franja que deja fuera citas pendientes, aparece el aviso de la fase 9 si ya existe; si no, se anota en el log para la fase 9.
- [ ] `schema.sql` y después `datos_prueba.sql` se cargan sin errores en una base vacía de MySQL 8.4; la tabla `horas` ya no existe y ningún código la usa.

**Logs:** en `data-ai-public/logs/` (`fase-8-intento-1.md`, `fase-8-intento-2.md`…).

---

## Fase 9 – Días no disponibles

**Objetivo:** la empresa bloquea días sueltos, rangos y franjas horarias, y se le avisa si afectan a citas pendientes.

**Diseños de referencia:** `23-dias-no-disponibles`, `24-popup-citas-afectadas`. Y la versión `-movil` de cada una.

**Tareas**
- Página de días no disponibles: bloqueos de día suelto, rango y franja horaria.
- Popup de aviso cuando un bloqueo, un cambio en las franjas de apertura o un día de la semana desactivado afecta a citas pendientes.

**Criterios de aceptación**
- [ ] Se pueden crear un bloqueo de día suelto, uno de rango (p. ej. del 1 al 15 de agosto) y uno de franja (p. ej. el 24/12 de 18:00 a 20:00), y aparecen en el listado con sus fechas y horas. Que impidan reservar se comprueba en la fase 10.
- [ ] Se rechazan con mensaje, sin perder lo escrito: fecha de fin anterior a la de inicio; fecha de fin anterior a hoy; solo una de las dos horas rellenada; hora "hasta" igual o anterior a "desde"; una hora que no sea en tramos de 15 minutos (18:10); un motivo de más de 100 caracteres.
- [ ] Se puede crear un bloqueo para el día de hoy.
- [ ] En el calendario de la fecha de inicio, los días anteriores a hoy salen deshabilitados. Al elegir la fecha de inicio, el calendario de la fecha de fin se abre en ese mes y no deja elegir días anteriores. Las horas "desde" y "hasta" son desplegables de 15 en 15 minutos en formato de 24 horas. Las franjas de apertura de Horario (fase 8) usan los mismos desplegables de hora.
- [ ] Un bloqueo con inicio 25/12 y la fecha de fin vacía se guarda con fin 25/12 (comprobado en HeidiSQL) y en el listado aparece como día suelto.
- [ ] El motivo es opcional y junto al campo se lee "No escribas datos de clientas". Un motivo como `<script>alert(1)</script>` se muestra como texto, sin ejecutarse.
- [ ] Al crear un bloqueo, al cambiar o quitar una franja de apertura o al desactivar un día de la semana, de forma que queden afectadas citas pendientes, aparece el popup de `24-popup-citas-afectadas` con el número de citas afectadas y la recomendación de hablar con las clientas. "Cancelar" no guarda nada; al confirmar se guarda y las citas siguen pendientes, sin cambios. Este popup sustituye al aviso de la fase 8.
- [ ] Un bloqueo, un cambio de franja o un día desactivado que no afecta a ninguna cita pendiente se guarda sin popup. Las citas canceladas, realizadas o no presentadas no cuentan como afectadas, y tampoco una cita que termina justo cuando empieza el bloqueo o empieza justo cuando acaba (con un bloqueo de 18:00 a 20:00, una cita de 17:00 a 18:00 no está afectada; una de 17:30 a 18:30, sí).
- [ ] Borrar un bloqueo pide confirmación y lo quita del listado. Que esas fechas y horas vuelvan a estar disponibles se comprueba en la fase 10.
- [ ] En un móvil de 360 px, los bloqueos se ven como tarjetas y el popup ocupa toda la pantalla.

**Logs:** en `data-ai-public/logs/` (`fase-9-intento-1.md`, `fase-9-intento-2.md`…).

---

## Fase 10 – Reserva pública 1: pasos, calendario y horas

**Objetivo:** la página pública muestra los tres pasos, el calendario solo deja elegir días y horas libres, y la tarjeta "Tu reserva" se actualiza. En esta fase todavía no se guarda la cita.

**Diseños de referencia:** `01-reserva`, `01b-reserva-horas`. Y la versión `-escritorio` de cada una.

**Tareas**
- Página pública con el formulario por pasos, el calendario dinámico y la tarjeta "Tu reserva".
- Consulta de horas disponibles por día y por servicios elegidos (devuelve solo horas de inicio; la duración la calcula el servidor).
- Lista de servicios con los 8 primeros visibles y el botón "Ver todos".

**Criterios de aceptación**
- [ ] La página pública solo tiene el formulario de reserva y los enlaces a las páginas legales; no hay enlace al panel.
- [ ] En móvil y en ordenador, la reserva sigue este orden: 1. Tus datos, 2. Servicios, 3. Fecha y hora.
- [ ] Sin servicios elegidos, el paso Fecha y hora pide elegir primero los servicios y no muestra horas.
- [ ] La reserva no tiene campo de observaciones ni ningún otro campo de texto libre.
- [ ] En la tarjeta "Tu reserva", debajo de la casilla de privacidad, aparecen las dos casillas opcionales de fotos con los textos de `agent.md`, desmarcadas por defecto y separadas de la de privacidad. La casilla de redes está deshabilitada hasta marcar la de registro; al desmarcar la de registro, la de redes se desmarca y se deshabilita.
- [ ] Si hoy es día 19, en el calendario el 19 y el 20 están deshabilitados y el 21 se puede elegir; los días a más de 60 días vista tampoco se pueden elegir.
- [ ] Los días de la semana desactivados y los días bloqueados enteros aparecen deshabilitados.
- [ ] Al pinchar un día, solo aparecen las horas de inicio en las que la cita entera cabe dentro de una franja sin solaparse con ninguna cita no cancelada ni con un bloqueo de franja. Ejemplo con la franja de 10:00 a 14:00, intervalo de 30 minutos, servicios que suman 1 hora y 30 minutos y una cita de 11:00 a 12:00: solo aparecen las 12:00 y las 12:30.
- [ ] Cada hora libre se muestra con su inicio y su fin (en el ejemplo anterior, "12:00 – 13:30" y "12:30 – 14:00"), y la duración total se escribe como "45 min", "1 h" o "1 h 30 min".
- [ ] Un día abierto en el que, con los servicios elegidos, ya no queda ninguna hora libre (por ejemplo, con una cita de prueba que ocupa toda la franja de la mañana y otra toda la de la tarde) sale deshabilitado. Al elegir servicios más cortos, o al cancelar una de esas citas en la base de datos de prueba, vuelve a poder elegirse.
- [ ] Con servicios que suman más que la franja más larga (p. ej. 4 h 30 min con franjas de 10:00 a 14:00 y de 18:00 a 21:00): en el paso Servicios aparece el aviso de `specf.md` con el número y el botón de WhatsApp de la empresa; el paso Fecha y hora repite el aviso y no muestra días ni horas, así que la cita no se puede enviar. Al quitar servicios hasta que quepa, el aviso desaparece y vuelven los días.
- [ ] La respuesta de días disponibles, igual que la de horas, no contiene ningún dato de clientes ni de citas.
- [ ] Con la franja de 18:00 a 21:00, intervalo de 30 minutos, un bloqueo de ese día de 19:00 a 20:00 y servicios que suman 1 hora: se ofrecen las 18:00 (termina a las 19:00) y las 20:00, pero no las 18:30, las 19:00 ni las 19:30. Un día con un bloqueo de día entero aparece deshabilitado. Al borrar los bloqueos, esas horas y ese día vuelven a estar disponibles.
- [ ] Si tras elegir hora se cambian los servicios y la cita ya no cabe, la hora se quita y se avisa; si sigue cabiendo, se mantiene.
- [ ] Al cancelar una cita (desde la base de datos de pruebas en esta fase), su hora vuelve a aparecer.
- [ ] La respuesta de horas disponibles no contiene ningún dato de clientes ni de citas.
- [ ] Con 20 servicios activos de prueba, se ven los 8 primeros en el orden del panel y el botón "Ver todos los servicios (20)", que despliega los otros 12. Con 8 o menos servicios activos, el botón no aparece.
- [ ] Un servicio marcado entre los desplegados con "Ver todos" se suma al total y aparece en "Tu reserva" igual que los demás.
- [ ] Cambiar el orden de los servicios en el panel cambia el orden en la reserva al recargar.
- [ ] Sin día elegido, la tarjeta "Tu reserva" muestra "Por elegir" en día y hora; sin servicios, "Aún no has elegido servicios" y el total en 0,00 €. Con servicios, muestra también la duración total.
- [ ] En un ordenador de 1440 px, los pasos van a la izquierda y la tarjeta "Tu reserva" a la derecha, como en `01-reserva-escritorio`. Desde el paso 1 hasta el final del paso 3, al bajar por la página la tarjeta se ve en todo momento y no tapa el pie de página. Muestra el día, la hora, los servicios elegidos, la duración y el total actualizados, la casilla de privacidad y el botón "Reservar cita".
- [ ] En un móvil de 360 px, ninguna tarjeta queda fija en pantalla: la tarjeta "Tu reserva" (día y hora, servicios elegidos, duración, total, casilla de privacidad y botón "Reservar cita") aparece al final, debajo de la fecha y la hora.
- [ ] Al estrechar o ensanchar la ventana, la página pasa de una versión a otra sin perder lo que ya se había escrito ni el día y la hora elegidos.

**Logs:** en `data-ai-public/logs/` (`fase-10-intento-1.md`, `fase-10-intento-2.md`…).

---

## Fase 11 – Reserva pública 2: guardar la cita y página de gracias

**Objetivo:** la reserva se guarda solo si todo es válido, sin poder coger horas ocupadas, y la clienta ve la página de gracias.

**Diseños de referencia:** `01c-reserva-errores`, `02-gracias`. Y la versión `-escritorio` de cada una.

**Tareas**
- Validación y guardado de la cita, del cliente y de los servicios con su precio.
- Límites contra abusos: campo trampa, 3 citas pendientes por email y 5 reservas por hora desde la misma IP.
- Página de gracias.

**Criterios de aceptación**
- [ ] Se rechaza con mensaje en español: nombre o apellido de menos de 3 caracteres; email sin @ o sin punto después de la @; teléfono que no sea español de 9 dígitos (+34 opcional); ningún servicio elegido; casilla de privacidad sin marcar.
- [ ] Con la reserva abierta en dos pestañas y elegidas en ellas dos citas que se solapan (p. ej. a las 10:00 con servicios de 1 hora y 30 minutos, y a las 11:00): al enviar la primera se guarda la cita; al enviar la segunda no se guarda nada y vuelve al formulario con "Esa hora acaba de ocuparse, elige otra", con sus datos, el día y los servicios conservados, la hora sin elegir y esa hora ya fuera de la lista.
- [ ] Si en esa segunda pestaña se usó un email nuevo, después del rechazo no existe esa clienta en `clientes` ni hay filas nuevas en `cita_servicios` (comprobado en HeidiSQL).
- [ ] Al enviar exactamente a la vez dos reservas que se solapan (prueba con dos peticiones simultáneas, en local y con datos ficticios), en la base de datos queda una sola de las dos citas y la otra petición recibe "Esa hora acaba de ocuparse, elige otra", no la página de error.
- [ ] Enviar a mano (sin usar el calendario) un día no permitido, una hora que se solapa con otra cita, una hora que no está en las horas de inicio ofrecidas o una cita que no cabe en su franja se rechaza en el servidor. La duración de la cita la calcula siempre el servidor a partir de los servicios: un valor de duración enviado por el navegador se ignora.
- [ ] Se pueden elegir varios servicios; el total en € que se ve antes de enviar coincide con el guardado.
- [ ] Cambiar después el precio de un servicio no cambia el total de las citas ya guardadas.
- [ ] Un email con 3 citas pendientes futuras no puede reservar una cuarta desde la web: no se guarda nada y vuelve al formulario, con lo escrito, con el mensaje "Ya tienes 3 citas pendientes. Si necesitas otra, escríbenos por WhatsApp." (con el botón de WhatsApp de la empresa si existe). Las citas canceladas, realizadas o pasadas no cuentan.
- [ ] Si el campo trampa (honeypot) llega relleno, no se guarda nada (ni cita, ni clienta, ni servicios) y se muestra un mensaje genérico ("No hemos podido completar la reserva. Inténtalo de nuevo o escríbenos por WhatsApp.") que no menciona el campo trampa.
- [ ] Desde la misma IP, a partir de la 6.ª reserva en una hora se rechazan sin guardar nada, con el mensaje "Has hecho muchas reservas seguidas. Inténtalo más tarde o escríbenos por WhatsApp."
- [ ] Un envío sin token CSRF válido no guarda nada y vuelve al formulario con lo escrito y un mensaje para volver a intentarlo.
- [ ] Enviar a mano unos servicios que suman más que la franja más larga se rechaza en el servidor con el aviso de `specf.md` ("Los servicios elegidos suman…"), sin guardar nada.
- [ ] Reservar con un email que ya existe y otro nombre o teléfono asocia la cita a ese cliente y no cambia su ficha (nombre, apellido y teléfono siguen como estaban, comprobado en HeidiSQL).
- [ ] Se puede reservar sin marcar ninguna de las dos casillas de fotos. Si se marca alguna, la cita guarda la fecha y hora del permiso correspondiente (`permiso_fotos_en`, `permiso_redes_en`); si no, se quedan vacías. Si se envía a mano el permiso de redes sin el de registro, el de redes no se guarda.
- [ ] Un nombre como `Ana <script>alert(1)</script>` se guarda tal cual y se muestra como texto en la página de gracias, sin ejecutarse (en el panel se comprueba en las fases 14 y 15).
- [ ] La página de gracias muestra el resumen de la cita, el aviso de revisar la carpeta de spam (solo si la cuenta de envío está configurada) y el botón de WhatsApp; recargarla o cambiar la URL nunca muestra datos de otra cita.

**Logs:** en `data-ai-public/logs/` (`fase-11-intento-1.md`, `fase-11-intento-2.md`…).

---

## Fase 12 – Páginas legales

**Objetivo:** existen la política de privacidad, la de cookies y el aviso legal, con los datos del apartado Empresa.

**Diseños de referencia:** `03-politica-privacidad`, `04-politica-cookies`, `05-aviso-legal`. Y la versión `-escritorio` de cada una.

**Tareas**
- Páginas de política de privacidad, política de cookies y aviso legal (los textos definitivos los aporta la empresa o su asesor; hasta entonces, textos provisionales marcados como tales).
- El texto de cada página va en su propio archivo de vista, separado del resto de la plantilla, para que al recibir los textos definitivos solo haya que cambiar ese archivo.

**Criterios de aceptación**
- [ ] Las páginas de privacidad, cookies y aviso legal existen, se abren desde los enlaces del pie y muestran los datos del apartado Empresa.
- [ ] Mientras los textos sean provisionales, cada página muestra arriba, bien visible, "TEXTO PROVISIONAL – PENDIENTE DE REVISIÓN LEGAL".
- [ ] La política de privacidad provisional tiene estos apartados: quién es el responsable (datos del apartado Empresa); qué datos se recogen (nombre, apellido, email, teléfono, citas, permisos de fotos, fotos si se dan y la IP de las reservas); para qué (gestionar las citas y enviar la confirmación y el recordatorio); base legal; cuánto tiempo se guardan (las clientas se anonimizan a los 3 años de su última cita, las IP se borran a los 30 días y las fotos al retirar el permiso de registro o al anonimizar); quién más los trata (el proveedor del hosting, y a nadie se ceden); y los derechos de la clienta, con el email de la empresa para ejercerlos y la posibilidad de reclamar ante la AEPD.
- [ ] La política de privacidad provisional explica las fotos de las citas: para qué se guardan, que los dos permisos son opcionales y se pueden retirar, que el de redes solo se puede dar junto con el de registro, y que las fotos se borran al retirar el permiso de registro o al anonimizar a la clienta.
- [ ] La política de cookies enumera solo cookies técnicas (la de sesión y, en el panel, la de "Mantener la sesión iniciada"), con su finalidad y duración, y explica que no hay cookies de analítica ni de publicidad y que por eso no hay banner de cookies. En las herramientas del navegador (Aplicación → Cookies), la página pública solo tiene la cookie de sesión.
- [ ] El aviso legal muestra el titular, el NIF/DNI, la dirección, el email y el teléfono del apartado Empresa. Si el NIF/DNI está vacío, esa línea no aparece (en la fase 19 se comprueba que está relleno).
- [ ] El enlace a la política de privacidad junto a la casilla de la reserva abre la política en otra pestaña, sin perder lo que ya se había rellenado en la reserva.
- [ ] Al cambiar en el apartado Empresa el nombre, la dirección, el teléfono, el email, el WhatsApp o el logo, al recargar el cambio aparece en la página de reserva, la de gracias (también el botón de WhatsApp), las páginas legales y la de error, sin tocar código.
- [ ] Buscar en el código la dirección, el teléfono o el email de los datos de prueba no da ningún resultado fuera de `database/datos_prueba.sql`.

**Logs:** en `data-ai-public/logs/` (`fase-12-intento-1.md`, `fase-12-intento-2.md`…).

---

## Fase 13 – Correos de reserva y recordatorio

**Objetivo:** la clienta recibe la confirmación y el recordatorio, y la empresa recibe el aviso de cada cita nueva.

**Diseños de referencia:** `30-correo-confirmacion`, `31-correo-recordatorio`, `32-correo-aviso-empresa`.

**Tareas**
- Correo de confirmación a la clienta al reservar.
- Correo de aviso a la empresa al reservar.
- `scripts/recordatorios.php`, pensado para ejecutarse por cron.

**Criterios de aceptación**
- [ ] Al reservar, la clienta recibe un correo con el asunto de `specf.md`, la fecha escrita en español ("martes 12 de enero a las 10:00"), la hora, los servicios, la duración, el total y los datos de contacto y WhatsApp de la empresa.
- [ ] Si la clienta marcó las casillas de fotos, la confirmación recuerda qué permisos dio y que puede retirarlos escribiendo a la empresa; si no marcó ninguna, no se mencionan.
- [ ] Al reservar, la empresa recibe en el email del apartado Empresa un correo con el asunto de `specf.md`, fecha, hora, servicios, duración, precio a pagar, nombre, apellido, email, teléfono y los permisos de fotos que dio la clienta. Si el apartado Empresa no tiene email, el aviso no se envía, la reserva se completa igual y queda anotado en el log del servidor sin datos personales.
- [ ] Si el envío de un correo falla (por ejemplo, con Mailpit apagado), la cita se guarda igualmente, la clienta ve la página de gracias sin esperar más de unos 15 segundos y el fallo queda en el log del servidor sin datos personales.
- [ ] Después de cambiar los datos en el apartado Empresa, los correos siguientes salen con los datos nuevos, y el aviso de cita nueva llega al email nuevo de la empresa.
- [ ] `scripts/recordatorios.php` solo funciona desde la línea de comandos.
- [ ] Al ejecutarlo, cada cita **pendiente** que empieza dentro de las próximas 24 h recibe un recordatorio, y solo uno: ejecutarlo dos veces seguidas no lo duplica. El recordatorio lleva el asunto de `specf.md` ("mañana" u "hoy" según el día), la fecha, la hora, los servicios, la dirección y la frase "Si no puedes venir, avísanos por WhatsApp para dejar el hueco libre." con el botón de WhatsApp.
- [ ] Una cita cancelada, realizada o no presentada **nunca** recibe recordatorio.
- [ ] Todos los correos salen desde `MAIL_ADDRESS` del `.env`, con el nombre de la empresa como remitente; nada de la cuenta de envío está escrito en el código.
- [ ] Los correos a la clienta llevan como "Responder a" el email del apartado Empresa: si la clienta responde, la respuesta llega a ese email aunque sea distinto de `MAIL_ADDRESS`.
- [ ] Con `MAIL_ADDRESS` vacío, una reserva se completa igual y no se envía ningún correo.
- [ ] Una reserva rechazada porque la hora acaba de ocuparse no envía ningún correo, ni a la clienta ni a la empresa.
- [ ] Un nombre como `Ana <script>alert(1)</script>` aparece como texto en los correos, sin ejecutarse.
- [ ] En local, ningún correo sale a direcciones reales.

**Logs:** en `data-ai-public/logs/` (`fase-13-intento-1.md`, `fase-13-intento-2.md`…).

---

## Fase 14 – Gestión de citas en el panel

**Objetivo:** la empresa ve, busca, crea, modifica y cancela citas y cambia su estado.

**Diseños de referencia:** `14-citas`, `15-cita-crear`, `16-cita-editar`. Y la versión `-movil` de cada una.

**Tareas**
- Listado de citas con buscador por email.
- Crear cita desde el panel.
- Editar fecha, hora, servicios y estado.
- Resaltar las citas pasadas que siguen pendientes.

**Criterios de aceptación** `(propuesta — confirmar)`
- [ ] El listado muestra fecha, hora, nombre del cliente, servicios, total y estado, ordenado por fecha.
- [ ] Escribir un email en el buscador muestra todas las citas de ese email.
- [ ] Se puede crear una cita para cualquier fecha (también hoy, mañana o un día bloqueado), con la hora de inicio en tramos de 15 minutos (también fuera de las franjas), pero nunca solapándose con otra cita no cancelada.
- [ ] Se pueden cambiar fecha, hora, servicios y estado; no existe ninguna opción para borrar una cita.
- [ ] Mover una cita a una fecha y hora en la que se solaparía con otra se rechaza.
- [ ] Si mientras se crea o se edita una cita en el panel se reserva desde la web una cita que se solapa con ella (prueba con dos pestañas), al guardar no se guarda nada y se muestra "Esa hora ya tiene una cita, elige otra", sin perder lo rellenado.
- [ ] Crear una cita desde el panel no envía ningún correo: ni confirmación a la clienta ni aviso a la empresa.
- [ ] Una cita creada desde el panel recibe el recordatorio igual que las de la web. Si se crea para hoy o mañana, con menos de 24 h de antelación, el recordatorio sale en la siguiente ejecución de `scripts/recordatorios.php`, siempre que siga pendiente y no haya pasado.
- [ ] Al cambiar la fecha u hora de una cita no se envía ningún correo de cambio, y el recordatorio se envía según la fecha nueva aunque ya se hubiera enviado el de la fecha anterior.
- [ ] Añadir un servicio lo añade con el precio y la duración actuales y suben el total y la duración; quitarlo los baja; no se puede dejar una cita sin servicios. Si con la duración nueva la cita se solaparía con otra, se rechaza con mensaje y no cambia nada.
- [ ] Marcar una cita como cancelada deja libre su tramo en el calendario público.
- [ ] Los estados posibles son pendiente, realizada (= pagada), cancelada y no presentado, y solo se cambian desde el panel.
- [ ] Al crear o editar una cita en el panel se ven y se pueden cambiar los dos permisos de fotos. Al marcar uno se guarda su fecha y hora. El de redes solo se puede marcar con el de registro. Al quitar el permiso de registro, la app pide confirmación, quita también el de redes y borra las fotos y los enlaces de esa cita (archivos incluidos).
- [ ] Las citas con fecha pasada que siguen en pendiente aparecen resaltadas.
- [ ] En un móvil de 360 px, las citas se ven como tarjetas, y crear y editar una cita se puede hacer entero desde el móvil.

**Logs:** en `data-ai-public/logs/` (`fase-14-intento-1.md`, `fase-14-intento-2.md`…).

---

## Fase 15 – Clientes, mejores clientes y anonimización

**Objetivo:** la empresa ve sus clientes, los busca, ve lo que ha gastado cada una y quién gasta más; los datos antiguos se anonimizan.

**Diseños de referencia:** `17-clientes`, `17b-popup-filtros-clientes`, `18-popup-ingresos-cliente`, `18b-popup-editar-cliente`, `19-mejores-clientes`. Y la versión `-movil` de cada una.

**Tareas**
- Listado de clientes con el popup de filtros y los popups "Ver ingresos" y "Editar".
- Fotos de cada cita: ver, subir (también desde la cámara del móvil), añadir enlaces, descargar y borrar, según `specf.md` y `security.md`.
- Apartado de mejores clientes.
- `scripts/anonimizar.php`: anonimiza los clientes de más de 3 años y borra las IP de intentos de login y de reserva de más de 30 días.

**Criterios de aceptación** `(propuesta — confirmar)`
- [ ] El listado muestra un cliente por email con nombre, apellido, email, teléfono y número de citas.
- [ ] El botón "Filtros" abre un popup con Nombre o apellido, Teléfono y Email. Al aplicar, la lista muestra solo los clientes que cumplen todos los filtros rellenados; "Limpiar" los quita y vuelve a mostrar todos.
- [ ] Con un cliente de prueba "Lucía Navarro", teléfono 612345678: buscar "lucia", "navarro" o "nav" lo encuentra; buscar "612 345", "345678" o "+34612345678" en teléfono también.
- [ ] Un filtro sin resultados muestra el mensaje "No hay clientes con esos filtros".
- [ ] Cada fila del listado tiene los botones "Ver ingresos" y "Editar", y los dos abren un popup en la misma página, sin cambiar de página.
- [ ] "Ver ingresos" muestra el total gastado (solo citas realizadas), el número de citas realizadas y la lista de sus citas. Con datos de prueba (2 citas realizadas de 20 € y 25 € y 1 cancelada de 30 €) muestra 45 € y 2 citas realizadas.
- [ ] En la lista de citas de "Ver ingresos", cada cita se puede pulsar y abre sus fotos y enlaces, sin cambiar de página.
- [ ] En una cita con permiso de registro se pueden subir hasta 6 fotos JPG, PNG o WebP de hasta 8 MB; la séptima, un SVG, un `.php` renombrado a `.jpg` o una foto de 9 MB se rechazan con mensaje. Se pueden añadir enlaces que empiecen por `https://` (`javascript:alert(1)` se rechaza).
- [ ] En una cita sin permiso de registro no se puede subir nada: el formulario no aparece y el servidor lo rechaza si se envía a mano.
- [ ] Una foto subida con datos de ubicación GPS se guarda sin ellos (comprobado con las propiedades del archivo descargado) y con 1600 px como máximo en su lado más largo.
- [ ] Las fotos se guardan en `storage/fotos/` con nombre aleatorio: pedir su dirección sin sesión iniciada no devuelve la imagen, y `git status` no las muestra.
- [ ] Las fotos con permiso de redes salen marcadas y se pueden descargar. Junto al botón de subir se recuerda que solo se fotografía el resultado del trabajo.
- [ ] Una foto o un enlace se puede borrar, con confirmación.
- [ ] En el popup "Editar", los cambios en nombre, apellido, email o teléfono se guardan y se reflejan en todas sus citas; cambiar el email por uno que ya tiene otro cliente se rechaza con mensaje, sin cerrar el popup.
- [ ] Los dos popups se cierran con la X; "Ver ingresos" también con "Cerrar" y "Editar" al guardar. Al cerrarlos, la lista sigue igual que antes, con los mismos filtros aplicados.
- [ ] El enlace "Editar ficha de la clienta" de la pantalla de editar cita abre el mismo popup "Editar".
- [ ] Mejores clientes muestra los 10 que más han gastado, sumando solo citas realizadas.
- [ ] Al ejecutar `scripts/anonimizar.php`, un cliente cuya última cita fue hace más de 3 años queda con nombre, apellido, email y teléfono anonimizados, y sus citas siguen contando en los ingresos.
- [ ] Al anonimizar una clienta, se borran las fotos y los enlaces de todas sus citas, archivos incluidos.
- [ ] Al ejecutar `scripts/anonimizar.php`, los registros de `intentos_login` e `intentos_reserva` de más de 30 días se borran y los más recientes se mantienen.
- [ ] `scripts/anonimizar.php` solo funciona desde la línea de comandos.
- [ ] En un móvil de 360 px, los listados se ven como tarjetas y los popups ocupan toda la pantalla.

**Logs:** en `data-ai-public/logs/` (`fase-15-intento-1.md`, `fase-15-intento-2.md`…).

---

## Fase 16 – Gastos

**Objetivo:** la empresa apunta, edita, borra y filtra sus gastos.

**Diseños de referencia:** `28-gastos`, `29-gasto-formulario`. Y la versión `-movil` de cada una.

**Tareas**
- Página de gastos: apuntar, editar, borrar y filtrar.

**Criterios de aceptación** `(propuesta — confirmar)`
- [ ] Se puede apuntar un gasto con fecha, concepto, categoría (Material, Alquiler, Suministros, Cuotas e impuestos u Otros) e importe; el enlace a la factura es opcional.
- [ ] Se rechazan: importe 0, negativo o no numérico; concepto vacío o de más de 150 caracteres; enlace que no empiece por `https://` (p. ej. `javascript:alert(1)`).
- [ ] El enlace a la factura se abre en una pestaña nueva y la app nunca lo visita por su cuenta.
- [ ] Un gasto se puede editar y borrar, y borrar pide confirmación.
- [ ] El listado de gastos se filtra por mes y por categoría y muestra el total de lo filtrado.
- [ ] En un móvil de 360 px, los gastos se ven como tarjetas.

**Logs:** en `data-ai-public/logs/` (`fase-16-intento-1.md`, `fase-16-intento-2.md`…).

---

## Fase 17 – Dashboard

**Objetivo:** la página principal del panel muestra cuánto se ingresa, cuánto se gasta y el beneficio de cualquier periodo.

**Diseños de referencia:** `13-dashboard` y `13-dashboard-movil`.

**Tareas**
- Dashboard (página principal del panel) con ingresos, ingresos previstos, gastos, beneficio, gráfica mensual, gastos por categoría y el botón "Añadir gasto".

**Criterios de aceptación** `(propuesta — confirmar)`
- [ ] El dashboard muestra los ingresos (suma de citas realizadas) del periodo elegido: día, semana, mes o rango de fechas.
- [ ] Aparte, muestra los ingresos previstos (suma de citas pendientes) del mismo periodo.
- [ ] La gráfica por meses muestra, en cada mes, una barra de ingresos y otra de gastos, y se dibuja sin librerías ni servicios externos.
- [ ] Con datos de prueba conocidos (p. ej. 3 citas realizadas de 20 € en enero y 1 cancelada), la gráfica y las cifras dan 60 € de ingresos en enero.
- [ ] El dashboard muestra los gastos del periodo elegido, con el mismo selector que los ingresos.
- [ ] El bloque "Gastos por categoría" muestra el total de cada categoría en el periodo elegido.
- [ ] Con 2 gastos de prueba en enero (10 € de material y 15 € de suministros), el dashboard da 25 € de gastos en enero, 10 € en Material y 15 € en Suministros.
- [ ] El dashboard muestra el beneficio del periodo elegido: ingresos de citas realizadas menos gastos, sin contar las pendientes. Con los datos de prueba de enero (60 € de ingresos y 25 € de gastos) da 35 €.
- [ ] Si los gastos superan a los ingresos, el beneficio sale en negativo (con signo menos y en color de error).
- [ ] El dashboard tiene un botón "Añadir gasto" que abre el formulario de gasto; al guardar se vuelve al dashboard, y la tarjeta de gastos, el beneficio y los gastos por categoría ya incluyen el gasto nuevo.
- [ ] En un móvil de 360 px, el dashboard muestra el selector de periodo, el botón "Añadir gasto", las cuatro tarjetas en 2 x 2, la gráfica y los gastos por categoría, como en `13-dashboard-movil`. La página no se desplaza de lado (la gráfica puede deslizarse dentro de su recuadro).

**Logs:** en `data-ai-public/logs/` (`fase-17-intento-1.md`, `fase-17-intento-2.md`…).

---

## Fase 18 – README final

**Objetivo:** al terminar el proyecto, el repositorio explica qué es la app y cómo arrancarla en local, sin exponer nada privado.

**Tareas**
- Escribir `README.md` (sustituye al que existe): qué es la app y para quién, tecnología, cómo instalarla en local con `.env.example` y los datos de prueba, cómo se ha trabajado (archivos intocables, `disenos/`, plan y logs en `data-ai-public/`) y la licencia.
- En el apartado de licencia: todos los derechos reservados, igual que el archivo `LICENSE`, y el nombre MDR Nails y su logo no se pueden usar sin permiso de su titular.

**Criterios de aceptación** `(propuesta — confirmar)`
- [ ] Siguiendo solo el README en un equipo con Laragon y una base de datos vacía, la app arranca con los datos de prueba.
- [ ] El README no contiene la ruta del panel, contraseñas, claves ni datos personales reales.
- [ ] El README dice que el código no tiene licencia de uso (todos los derechos reservados) y coincide con `LICENSE`.

**Logs:** en `data-ai-public/logs/` (`fase-18-intento-1.md`, `fase-18-intento-2.md`…).

---

## Fase 19 – Publicación en el hosting (última)

**Objetivo:** la web funciona en el hosting real, con HTTPS, sin datos de prueba y con los recordatorios programados.

**Antes de empezar:** esta fase no empieza hasta que el humano haya elegido hosting y dominio y lo haya escrito en `specf.md` (sección "Pendiente de decidir"). Si no está, la IA se detiene y avisa.

**Quién hace qué:** la IA nunca entra en el hosting (`security.md`, "Límites de la IA"). La IA lo deja todo preparado en local y escribe la guía; el humano la sigue en el hosting.

**Tareas de la IA (en local)**
- Poner en los archivos de las páginas legales los textos definitivos que entregue el humano y quitar el aviso de texto provisional.
- Escribir `data-ai-public/publicacion.md`: guía paso a paso para publicar en el hosting elegido, sin contraseñas, sin la ruta del panel y sin datos del hosting (usuario, IP o rutas del servidor).
- Dejar lista la configuración de producción: `APP_ENV=production`, `APP_DEBUG=false`, cookies de sesión `Secure`, `HttpOnly` y `SameSite`, redirección de HTTP a HTTPS y acceso desde la web solo a `public/`.
- Comprobar en local, con la configuración de producción, que los errores muestran la página genérica.
- `scripts/copia_seguridad.php` según `specf.md` y `security.md` (copia diaria de la base de datos en `storage/copias/`, borrando las de más de 14 días), con `storage/copias/` en `.gitignore`.

**Tareas del humano (en el hosting, siguiendo la guía)**
- Crear la base de datos y un usuario con permisos solo sobre ella, y cargar `database/schema.sql` (sin `datos_prueba.sql`).
- Subir el proyecto con la raíz web en `public/`, crear el `.env` de producción (con un `ADMIN_PATH` distinto del de local y el correo de envío) e instalar las librerías sin las de desarrollo.
- Activar HTTPS.
- Crear la primera cuenta con `php scripts/instalar.php` y rellenar el apartado Empresa con los datos reales.
- Entregar a la IA los textos definitivos que aporte la empresa o su asesor, para que los ponga en local en los archivos de las páginas legales antes de subir el proyecto (el humano no edita archivos en el hosting).
- Programar el cron de `scripts/recordatorios.php` y de `scripts/anonimizar.php` con la frecuencia de `specf.md`.
- Configurar SPF y DKIM del dominio para el correo de envío.
- Activar las copias de seguridad de la base de datos del hosting y programar el cron diario de `scripts/copia_seguridad.php`.
- Comprobar que `storage/fotos/` existe fuera de la carpeta web y se puede escribir en ella.

**Criterios de aceptación** `(propuesta — confirmar)`
- [ ] La web solo se abre por HTTPS: entrar por `http://` lleva a `https://`.
- [ ] Desde el navegador, pedir `/.env`, `/composer.json`, `/database/schema.sql`, `/scripts/recordatorios.php` o `/storage/logs/` no devuelve su contenido.
- [ ] Una dirección que provoca un error muestra la página de error genérica, sin rutas, consultas ni datos.
- [ ] `database/schema.sql` se carga sin errores en el motor real del hosting (MySQL 8.4+ o MariaDB 10.11+).
- [ ] La base de datos de producción no contiene nada de `datos_prueba.sql`, y su usuario no es root ni tiene permisos sobre otras bases.
- [ ] La ruta del panel de producción es distinta de la de local y no aparece en ningún archivo del repositorio ni en `publicacion.md`.
- [ ] Las cookies de sesión tienen `Secure`, `HttpOnly` y `SameSite` (comprobado en las herramientas del navegador).
- [ ] Una reserva de prueba en la web real, con un email creado solo para pruebas, envía la confirmación a ese email y el aviso al email del apartado Empresa. Después, la cita de prueba se cancela desde el panel.
- [ ] Una cita de prueba que empieza dentro de las próximas 24 h recibe el recordatorio una sola vez, enviado por el cron.
- [ ] El dominio tiene SPF y DKIM configurados para `MAIL_ADDRESS`.
- [ ] Las páginas legales muestran los textos definitivos, sin el aviso de texto provisional, y los datos reales del apartado Empresa, con el NIF/DNI relleno.
- [ ] El hosting hace copias de seguridad de la base de datos, y ninguna copia está en el repositorio.
- [ ] `scripts/copia_seguridad.php` solo funciona desde la línea de comandos. Al ejecutarlo, deja en `storage/copias/` una copia comprimida que se puede cargar sin errores en una base vacía en local, y borra las de más de 14 días. Pedir `/storage/copias/` desde el navegador no devuelve nada.
- [ ] `data-ai-public/publicacion.md` no contiene contraseñas, la ruta del panel ni datos del hosting.

**Logs:** en `data-ai-public/logs/` (`fase-19-intento-1.md`, `fase-19-intento-2.md`…).

---

## Historial de cambios
- 2026-12-19 – Versión inicial (Nombre: Fco. Javier Delgado Rodríguez)
- 2026-12-20 – Confirmados los criterios de la fase 1 (Javier)
- 2026-12-20 – Confirmados los criterios de la fase 2 (Javier)
- 2026-12-20 – Fase 1: tarea y criterio de protección con `.htaccess` si el servidor apunta a la raíz (Javier)
- 2026-12-20 – Fase 2: MySQL 8.4 en local, collation `utf8mb4_unicode_ci` y SQL compatible con MariaDB; fase 19: comprobar el esquema en el motor del hosting (Javier)
- 2026-12-20 – Confirmados los criterios de la fase 3 (Javier)
- 2026-12-20 – Confirmados los criterios de la fase 4 (Javier)
- 2026-12-22 – Fases 11, 13 y 14: criterios para dos reservas a la vez en la misma fecha y hora (Javier)
- 2026-12-25 – Fases 4 y 5: contraseñas de 25 caracteres o más con carácter especial obligatorio (Javier)
- 2026-12-25 – Fases 4 y 5: casilla "Mantener la sesión iniciada 14 días" (Javier)
- 2026-12-26 – Fase 5: frase de recuperación de 25 palabras para cambiar la contraseña (Javier)
- 2026-12-26 – Confirmados los criterios de la fase 5 (Javier)
- 2026-12-27 – Fase 5: botón "Copiar frase" (Javier)
- 2026-12-27 – Fase 5: reenviar y anular invitaciones pendientes (Javier)
- 2026-12-27 – Fase 5: invitación solo con email y nombre al activar (Javier)
- 2026-12-29 – Confirmados los criterios de la fase 6, con validaciones de los datos y logo reducido para los correos (Javier)
- 2026-12-30 – Fase 6: campo "NIF / DNI" opcional (Javier)
- 2026-12-30 – Confirmados los criterios de la fase 7, con nombre único de 80 caracteres y precio de 0 € permitido (Javier)
- 2026-12-30 – Criterio común: validación en el navegador antes de enviar y, si el servidor rechaza, misma pantalla con lo escrito (Javier)
- 2026-12-30 – Fase 8 rehecha y confirmada: duración por servicio, franjas de apertura e intervalo; fases 9, 10, 11 y 14 adaptadas a citas sin solapes y al orden datos, servicios, fecha y hora (Javier)
- 2026-12-31 – Fase 19: Hostinger y copia de seguridad diaria propia (Javier)
- 2026-12-31 – Fase 8: franjas de prueba de 10:00 a 14:00 y de 18:00 a 21:00 (Javier)
- 2026-12-31 – Fases 10, 11, 12, 14, 15 y 19: fotos de las citas con permisos de registro y de redes (Javier)
- 2027-01-01 – Confirmados los criterios de la fase 9: sin fechas pasadas, horas en tramos de 15 minutos, motivo de 100 caracteres y popup de citas afectadas también para las franjas; fase 10: ejemplo con bloqueo de franja (Javier)
- 2027-01-01 – Fase 9: el popup de citas afectadas sale también al desactivar un día de la semana (Javier)
- 2027-01-01 – Criterio común y fase 9: calendario propio en `dd/mm/aaaa` y horas de 24 horas; también en las franjas de Horario (Javier)
- 2027-01-01 – Confirmados los criterios de la fase 10: antelación desde pasado mañana, días sin hueco deshabilitados, horas con inicio y fin y aviso de servicios que no caben en una cita (Javier)
- 2027-01-01 – Fases 10, 11 y 14: el permiso de redes requiere el de registro (Javier)
- 2027-01-01 – Confirmados los criterios de la fase 11: 3 citas pendientes por email y 5 reservas por hora por IP con sus mensajes, campo trampa con mensaje genérico, CSRF, servicios que no caben y ficha sin cambios con email repetido (Javier)
- 2027-01-01 – Confirmados los criterios de la fase 12: aviso de texto provisional, apartados de la política de privacidad, solo cookies técnicas sin banner, NIF vacío oculto, enlace de privacidad en otra pestaña y textos en archivos propios; fase 19: textos definitivos puestos por la IA en local (Javier)
- 2027-01-01 – Confirmados los criterios de la fase 13: asuntos y fechas en español, permisos de fotos en la confirmación, aviso por WhatsApp en el recordatorio, empresa sin email y espera máxima si falla el correo (Javier)