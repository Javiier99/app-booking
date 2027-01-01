# specf.md — Cómo se construye la app

> **Archivo intocable.** Tecnología, estructura, base de datos, diseño, guardarraíles y procesos.
> Las reglas de seguridad están solo en `security.md`.

## Tecnología

- **Backend:** PHP 8.2 o superior, **sin framework**.
- **Frontend:** HTML5, CSS y JavaScript **sin librerías ni frameworks**. El calendario y la gráfica del dashboard se hacen a mano.
- **Base de datos:** relacional, motor InnoDB, codificación `utf8mb4` con collation `utf8mb4_unicode_ci`, modo estricto (`STRICT_TRANS_TABLES`). En local se usa **MySQL 8.4** (Laragon). Todo el SQL debe funcionar **igual en MySQL 8.4 y en MariaDB 10.11 o superior**, porque el motor del hosting aún no está decidido: no se usa nada exclusivo de uno de los dos (por ejemplo, la collation `utf8mb4_0900_ai_ci`, que algunas versiones de MariaDB no reconocen).
- **Gestor de dependencias:** Composer.
- **Librerías permitidas (lista cerrada):**
  - `phpmailer/phpmailer`: envío de correos por SMTP.
  - `vlucas/phpdotenv`: lectura del `.env`.
- **Funciones nativas de PHP que se usan en lugar de librerías:** PDO (base de datos), `password_hash` / `password_verify` (contraseñas), `random_bytes` (tokens), `random_int` (palabras de la frase de recuperación), `finfo` (tipo real de los archivos subidos), extensión GD (crear una sola vez, al subir el logo, su copia reducida para los correos).
- **Entorno local:** Laragon (Windows) con MySQL 8.4, y HeidiSQL para ver y manejar la base de datos.
- **Producción:** Hostinger, plan Premium de hosting web (hosting compartido con SSH, cron, Git y copias de seguridad semanales). Lo que queda por confirmar con Hostinger está en "Pendiente de decidir".
- **Control de versiones:** Git + GitHub, repositorio **público**.
- **Idioma:** español. **Moneda:** euro, con formato `25,00 €`. **Fechas:** `dd/mm/aaaa`.
- **Zona horaria:** `Europe/Madrid` en todos los cálculos de fechas y horas.

## Estructura del proyecto

```
app-booking-sister/
├── task.md · agent.md · specf.md · security.md   ← intocables: solo los cambia el humano
├── disenos/              ← diseños de referencia: un HTML por pantalla y el logo (los pone el humano; la IA solo los mira)
├── data-ai-public/
│   ├── plan.md           ← lo escribe la IA y lo aprueba el humano
│   ├── publicacion.md    ← guía para publicar en el hosting (la escribe la IA en la fase 19)
│   └── logs/             ← un archivo por fase e intento: fase-N-intento-X.md
├── data-ai/              ← material privado del humano: no se sube y la IA no lo usa
├── LICENSE               ← todos los derechos reservados
├── README.md             ← se escribe en la fase 18
├── .env                  ← no se sube (secretos)
├── .env.example          ← se sube, con valores inventados
├── .gitignore
├── composer.json
├── composer.lock         ← se sube (versiones fijadas)
├── vendor/               ← no se sube
├── app/                  ← código PHP: controladores, modelos, vistas, correo
│   └── Datos/palabras-frase.txt ← lista propia de palabras para la frase de recuperación
├── config/               ← configuración que lee el .env
├── database/
│   ├── schema.sql        ← estructura, sin datos
│   └── datos_prueba.sql  ← solo datos ficticios
├── scripts/              ← solo por línea de comandos
│   ├── instalar.php      ← crea la primera cuenta del panel
│   ├── recordatorios.php ← recordatorio de 24 h (cron)
│   ├── anonimizar.php    ← RGPD: anonimiza clientes de más de 3 años y borra IPs de más de 30 días (cron diario)
│   └── copia_seguridad.php ← copia diaria de la base de datos (cron diario)
├── storage/logs/         ← logs del servidor, no se suben (no confundir con data-ai-public/logs/)
├── storage/copias/       ← copias de seguridad de la base de datos; no se suben y no son accesibles desde la web
├── storage/fotos/        ← fotos de las citas; no se suben y no son accesibles desde la web (se ven solo desde el panel)
└── public/               ← ÚNICA carpeta accesible desde la web
    ├── index.php
    ├── css/  js/  fonts/
    ├── img/logo.png      ← copia de disenos/logo.png; se usa hasta que la empresa suba otro
    └── uploads/          ← logo subido desde el panel, no se sube
```

## Variables de entorno (`.env`)

Solo los nombres; los valores reales nunca salen del `.env`.

`APP_ENV`, `APP_DEBUG`, `APP_URL`, `ADMIN_PATH`,
`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`,
`MAIL_ADDRESS`, `MAIL_PASS`, `MAIL_HOST`, `MAIL_PORT`.

## Correo: dos correos distintos

| Correo | Dónde está | Quién lo cambia | Para qué sirve |
|--------|------------|-----------------|----------------|
| **Correo de envío** | `.env` (`MAIL_ADDRESS`, con `MAIL_PASS`, `MAIL_HOST` y `MAIL_PORT`) | Quien gestiona el servidor, editando el `.env` | Es la cuenta desde la que la web envía **todos** los correos (remitente). No se ve en la web. |
| **Email de la empresa** | Tabla `empresa`, apartado Empresa del panel | La empresa, desde el panel | Se muestra en la web, en los correos y en las páginas legales. Recibe el aviso de nueva cita. Va como "Responder a" (`Reply-To`) en los correos a la clienta, así que sus respuestas llegan aquí. |

- Pueden ser el mismo correo o distintos; la app funciona igual.
- El nombre del remitente que ve la clienta es el nombre de la empresa de la tabla `empresa`.
- Cambiar de buzón en el mismo proveedor: `MAIL_ADDRESS` y `MAIL_PASS`. Cambiar de proveedor: también `MAIL_HOST` y `MAIL_PORT`. Nada más; sin tocar código.
- **Si `MAIL_ADDRESS` está vacío**, la web funciona igual: las citas se guardan, no se intenta enviar ningún correo, queda anotado en el log del servidor (sin datos personales) y el panel muestra el aviso "El correo no está configurado". En cuanto se rellena, los correos empiezan a salir.

## Base de datos

**Convención de nombres:** español, minúsculas y guiones bajos. Clave primaria `id_<tabla en singular>` (p. ej. `id_cita`), como en la tabla de horas de ejemplo. Claves foráneas con `ON DELETE RESTRICT` (en esta app no se borran citas, clientes ni servicios).

### `empresa` (una sola fila)
`id_empresa`, `nombre`, `nif` (NIF, NIE o DNI; opcional, vacío si no se rellena), `email`, `telefono`, `whatsapp`, `direccion`, `logo` (nombre del archivo), `actualizado_en`.

### `usuarios` (máximo 2)
`id_usuario`, `nombre`, `email` (único), `password_hash`, `frase_hash` (vacío hasta que se crea la frase), `frase_creada_en`, `frase_fallos`, `frase_bloqueo_hasta`, `activo`, `creado_en`, `actualizado_en`.
- `frase_fallos` cuenta las frases incorrectas seguidas al cambiar la contraseña; al llegar a 5 se rellena `frase_bloqueo_hasta` (15 minutos después) y el contador vuelve a 0. Un acierto también lo pone a 0.
- **Lista de palabras** (`app/Datos/palabras-frase.txt`): una palabra por línea, al menos 2048 palabras distintas, palabras comunes en español de 3 a 8 letras, en minúsculas, sin tildes, sin ñ y sin palabras malsonantes. La genera la IA y la revisa el humano. Es un archivo de datos del proyecto, no una librería.

### `tokens_usuario`
`id_token`, `id_usuario` (FK), `tipo` (`recuperacion` | `invitacion` | `recordar`), `token_hash`, `caduca_en`, `usado_en`.

### `intentos_login`
`id_intento_login`, `email`, `ip`, `exito`, `creado_en`.

### `servicios`
`id_servicio`, `nombre` VARCHAR(80) (único, sin distinguir mayúsculas ni tildes), `descripcion` VARCHAR(300), `precio` DECIMAL(8,2) (0 o más), `duracion_minutos` (de 15 a 240, en tramos de 15), `activo`, `orden` (posición en la lista: 1 es el primero), `creado_en`, `actualizado_en`.
- La reserva muestra los servicios activos ordenados por `orden`. Un servicio nuevo recibe el siguiente número tras el último. Las flechas del panel intercambian la posición con el de al lado.

### `franjas` (franjas de apertura)
`id_franja`, `hora_inicio` TIME, `hora_fin` TIME, `creado_en`.
- Son las mismas para todos los días abiertos (por ejemplo, de 10:00 a 14:00 y de 16:00 a 20:00).
- Horas en tramos de 15 minutos; `hora_fin` posterior a `hora_inicio`; dos franjas no se solapan entre sí.
- Sustituyen a la antigua tabla `horas` (lista de horas sueltas), que se elimina en la fase 8.

### `ajustes_horario` (una sola fila)
`id_ajuste_horario`, `intervalo_minutos` (15 | 30; por defecto 30), `actualizado_en`.
- Cada cuánto se ofrecen las horas de inicio en la reserva pública.

### `dias_semana`
`id_dia_semana` (1 = lunes … 7 = domingo), `nombre`, `activo`.

### `bloqueos`
`id_bloqueo`, `fecha_inicio`, `fecha_fin`, `hora_desde`, `hora_hasta`, `motivo` VARCHAR(100) (opcional), `creado_en`.
- No se crea un bloqueo cuya fecha de fin sea anterior a hoy (hoy sí se puede bloquear). La fecha de fin no puede ser anterior a la de inicio.
- Las dos horas se rellenan juntas o se dejan las dos vacías. Van en tramos de 15 minutos y `hora_hasta` es posterior a `hora_desde`.
- `motivo` es para uso interno (por ejemplo, "Vacaciones"); junto al campo se lee "No escribas datos de clientas".
- Si en el formulario la fecha de fin se deja vacía, el bloqueo es **solo del día de inicio**: se guarda `fecha_fin` igual a `fecha_inicio`. Nunca existe un bloqueo sin final.
- Sin `hora_desde` ni `hora_hasta` → bloquea el día entero (o el rango de días entero).
- Con horas → en cada día del rango, no se puede reservar ninguna cita que se solape, aunque sea en parte, con el tramo de `hora_desde` a `hora_hasta`. Ejemplo con un bloqueo de 18:00 a 20:00: una cita de 17:00 a 18:00 o una que empiece a las 20:00 se permiten; una de 17:30 a 18:30 o una de 19:00 a 20:30, no.

### `clientes`
`id_cliente`, `nombre`, `apellido`, `email` (único), `telefono`, `creado_en`, `actualizado_en`, `anonimizado_en`.

### `citas`
`id_cita`, `id_cliente` (FK), `fecha`, `hora` (hora de inicio), `duracion_minutos` (suma de la duración de sus servicios), `permiso_fotos_en` (fecha y hora en que la clienta dio permiso para el registro de fotos; vacío si no), `permiso_redes_en` (lo mismo para las redes sociales; solo puede tener valor si `permiso_fotos_en` lo tiene), `estado` (`pendiente` | `realizada` | `cancelada` | `no_presentado`), `origen` (`web` | `panel`), `recordatorio_enviado_en`, `creado_en`, `actualizado_en`.
- **Dos citas no canceladas nunca se solapan:** se solapan si una empieza antes de que termine la otra (inicio de A < fin de B y inicio de B < fin de A). Una cita termina el mismo día en que empieza.
- Se mantiene la restricción única de fecha y hora de inicio para citas no canceladas (columna generada `STORED` con índice `UNIQUE`), como protección extra. La protección contra solapes está en "Reglas de disponibilidad".
- Si cambian los servicios de la cita (panel), `duracion_minutos` se recalcula en la misma transacción.
- Al cambiar la fecha o la hora, `recordatorio_enviado_en` vuelve a `NULL`.

### `cita_servicios`
`id_cita_servicio`, `id_cita` (FK), `id_servicio` (FK), `precio` DECIMAL(8,2) (el precio del servicio en el momento de añadirlo a la cita), `duracion_minutos` (su duración en ese momento).
- El total de una cita es la suma de `precio` de sus filas. No se guarda en ningún otro sitio.
- `citas.duracion_minutos` es siempre la suma de `duracion_minutos` de sus filas. Cambiar la duración de un servicio no cambia las citas ya guardadas.

### `cita_fotos`
`id_cita_foto`, `id_cita` (FK), `tipo` (`foto` | `enlace`), `archivo` (nombre aleatorio del archivo, solo si es foto), `enlace` VARCHAR(500) (solo si es enlace), `creado_en`.
- Hasta 6 fotos por cita. Los enlaces cuentan aparte, hasta 6 por cita.
- Si se quita el permiso de registro de una cita, se borran sus filas y sus archivos. Al anonimizar una clienta, se borran las fotos y los enlaces de todas sus citas.

### `intentos_reserva`
`id_intento_reserva`, `ip`, `creado_en`.

### `gastos`
`id_gasto`, `fecha`, `concepto` VARCHAR(150), `categoria` (`material` | `alquiler` | `suministros` | `cuotas_impuestos` | `otros`), `importe` DECIMAL(8,2), `enlace_factura` VARCHAR(500) (opcional), `creado_en`, `actualizado_en`.
- Las categorías son fijas. En pantalla se muestran como Material, Alquiler, Suministros, Cuotas e impuestos y Otros.

## Reglas de disponibilidad (cómo decide el calendario)

La duración de la cita es la suma de la duración de los servicios elegidos. Las horas de inicio que se ofrecen son, en cada franja, la hora de inicio de la franja y las siguientes cada `intervalo_minutos`. Una hora de inicio está libre para la reserva pública **solo si se cumplen todas**:

1. La fecha está entre hoy + 2 días y hoy + 60 días (zona `Europe/Madrid`).
2. Ese día de la semana está activo en `dias_semana`.
3. La cita entera (de la hora de inicio a la de fin) cabe dentro de una misma franja.
4. Ningún bloqueo cubre ese día entero ni se solapa con la cita.
5. La cita no se solapa con ninguna cita no cancelada.

Sin servicios elegidos no se calculan horas. El servidor aplica estas reglas al devolver las horas libres **y otra vez** al guardar la cita, con la duración calculada en el servidor (nunca la que envíe el navegador).

**En el calendario público:**
- Un día sale deshabilitado si no cumple las reglas 1, 2 o 4 (día bloqueado entero) o si, con los servicios elegidos, no queda ninguna hora libre. Al cambiar los servicios, los días se vuelven a calcular. El servidor devuelve solo qué días tienen alguna hora libre, sin ningún dato de citas ni de clientas.
- Cada hora libre se muestra con su inicio y su fin, calculado con la duración total: por ejemplo, "12:00 – 13:30".
- La duración total se escribe en horas y minutos: "45 min", "1 h", "1 h 30 min".
- **Servicios que no caben en una cita:** si la duración total de los servicios elegidos es mayor que la franja de apertura más larga, no se puede reservar. En el paso Servicios, debajo de la lista, aparece el aviso: "Los servicios elegidos suman [duración] y no caben en una sola cita. Puedes reservarlos en dos citas distintas o escribirnos por WhatsApp al [WhatsApp de la empresa] y te buscamos hueco.", con el número y un botón de WhatsApp, los dos sacados del apartado Empresa. El paso Fecha y hora repite el aviso y no muestra días ni horas, así que la cita no se puede enviar. El aviso desaparece en cuanto se quitan servicios y la cita vuelve a caber. El servidor también rechaza esa cita al guardar (fase 11).
Las citas creadas o movidas desde el panel pueden ir a cualquier fecha y a cualquier hora de inicio en tramos de 15 minutos, también fuera de las franjas o en días bloqueados; solo tienen que cumplir la regla 5 y terminar el mismo día. Al añadir o quitar servicios en el panel también se comprueba la regla 5 con la duración nueva.

**Protección contra solapes al guardar:** cada vez que se crea una cita, se mueve o cambian sus servicios (web o panel), dentro de una transacción se bloquea primero la fila de `ajustes_horario` (`SELECT … FOR UPDATE`, que entienden MySQL 8.4 y MariaDB 10.11+); después se comprueba que no hay solape y se guarda. Así, dos guardados a la vez se hacen uno detrás de otro y nunca quedan dos citas solapadas.

**Dos reservas a la vez que se solapan:**
- La cita, la clienta (si es nueva) y sus servicios se guardan en **una sola transacción**: o se guarda todo o no se guarda nada.
- La garantía final es la protección contra solapes de arriba (y la restricción única para la misma hora de inicio): aunque dos peticiones lleguen a la vez, solo se guarda una. La app trata el rechazo como "hora ocupada", nunca como un error genérico.
- A la persona que llega tarde no se le guarda nada de ese intento (ni cita, ni clienta nueva, ni servicios) y no se le envía ningún correo. Vuelve al formulario con el mensaje "Esa hora acaba de ocuparse, elige otra", conserva sus datos, el día y los servicios elegidos, la hora queda sin elegir y la lista de horas de ese día se recarga ya sin la hora ocupada.
- El mensaje no da ningún dato de la otra cita.
- En el panel pasa lo mismo al crear o mover una cita: si la hora se acaba de ocupar, no se guarda nada y se muestra "Esa hora ya tiene una cita, elige otra", conservando lo que se había rellenado.

**Recordatorio:** lo recibe cada cita en estado `pendiente` cuya fecha y hora caen dentro de las próximas 24 h y que tiene `recordatorio_enviado_en` vacío, sea de origen `web` o `panel`. Una cita creada desde el panel con menos de 24 h de antelación lo recibe en la siguiente ejecución del script.

**Confirmación a la clienta y aviso a la empresa:** solo para las citas de origen `web`. Crear una cita desde el panel no envía ningún correo.

## Diseño

- **Estilo:** oscuro y elegante, a juego con el logo de MDR Nails.
- **Logo:** `public/img/logo.png` (PNG sin fondo aportado por la empresa). En producción se usa el que se suba desde el apartado Empresa.
- **Logo de los correos:** una copia reducida del logo (unos 280 px de ancho) que es la que va incrustada en los correos. Mientras la empresa no suba otro, es `public/img/logo-correo.png`. Al subir un logo nuevo desde el apartado Empresa, la app crea su copia reducida en ese momento, una sola vez, con GD; los correos nunca redimensionan nada al enviarse. Si no se puede crear, el logo nuevo se guarda igualmente, los correos siguen con la copia anterior y el panel avisa.
- **Colores:**
  - Fondo: `#0F0E0C` (el negro del logo)
  - Dorado principal: `#C3A573`
  - Dorado claro (resaltar, hover): `#D3B380`
  - Texto: `#F2EDE4`
  - Error: `#E5484D`
  - Correcto / activo (etiquetas de estado como "Activo"): `#4CAF7A` (verde)
  - Aviso / pendiente (etiquetas de estado como "Invitación pendiente"): `#D9A441` (ámbar)
  - Gastos en las gráficas: `#8C8377` (gris cálido) `(propuesta — confirmar)`
- **Tipografías** (archivos `.ttf` que aporta el humano en `public/fonts/`, con sus licencias OFL; se cargan con `@font-face` desde el propio proyecto, nunca desde Google): `Cinzel-Regular.ttf`, `Cinzel-Bold.ttf`, `Lato-Regular.ttf`, `Lato-Bold.ttf` y `GreatVibes-Regular.ttf`.
  - Títulos: Cinzel.
  - Detalles decorativos: Great Vibes (nunca en textos largos ni en formularios).
  - Texto y formularios: Lato, 16 px.
- **Responsive:** toda la web, parte pública y panel, funciona en móvil y en ordenador. Por debajo de 1024 px de ancho se usa la versión móvil y desde 1024 px la de ordenador. Se comprueba siempre en 360 px y en 1440 px, y la página nunca obliga a desplazarse de lado.
- **Panel en móvil:** el menú lateral se oculta; arriba queda una barra con el logo y un botón ☰ que abre y cierra el menú completo. Las tablas se muestran como tarjetas apiladas, una por fila, con sus datos y botones. Los popups ocupan toda la pantalla y se cierran igual que en ordenador. En servicios, la lista va arriba y el formulario del servicio elegido debajo.
- **Reserva (móvil y ordenador):** los pasos van en este orden: 1. Tus datos (cuatro campos separados: Nombre, Apellido, Email y Teléfono, aunque el diseño junte nombre y apellido en uno), 2. Servicios (en ordenador, dos por fila; en móvil, uno por fila. Cada servicio lleva casilla, nombre, descripción corta, duración y precio), 3. Fecha y hora (calendario y horas). Los diseños `01` tienen los servicios al final: se siguen sus bloques y su estilo con este orden (no es una contradicción que haya que anotar). Las dos casillas opcionales de fotos no están en los diseños: se añaden en la tarjeta "Tu reserva", debajo de la casilla de privacidad, con su estilo. Hasta elegir algún servicio, el paso de fecha y hora pide elegir primero los servicios. La tarjeta "Tu reserva" muestra el día y la hora ("Por elegir" si faltan), los servicios elegidos ("Aún no has elegido servicios" si no hay), la duración total, el total, la casilla de privacidad y el botón "Reservar cita".
- **Reserva en ordenador:** dos columnas. A la izquierda (unos dos tercios del ancho), los tres pasos uno debajo de otro, con el calendario y las horas lado a lado. A la derecha, la tarjeta "Tu reserva", fija al bajar (sticky, con un margen arriba) durante los tres pasos, que se para antes del pie de página sin taparlo. El resto de páginas públicas van centradas, con un ancho cómodo de lectura.
- **Reserva en móvil:** una sola columna, sin nada fijo en pantalla. La tarjeta "Tu reserva" va al final, debajo de la fecha y la hora.
- Contraste mínimo de 4,5:1 para el texto.
- **Contenido de los correos:** las fechas se escriben en español y completas ("martes 12 de enero a las 10:00"), sin depender de la configuración del servidor.
  - **Asuntos:** confirmación a la clienta: "Tu cita en [nombre de la empresa]: [día de la semana] [día] de [mes] a las [hora]"; recordatorio: "Te esperamos mañana a las [hora] en [nombre de la empresa]" (o "hoy" si la cita es el mismo día); aviso a la empresa: "Nueva cita: [nombre] [apellido], [día de la semana] [día] de [mes] a las [hora]".
  - **Confirmación:** si la clienta marcó casillas de fotos, incluye: "Has aceptado el registro de fotos de tus uñas" (y, si marcó la segunda, "y que puedan aparecer en las redes sociales de [nombre de la empresa], sin tu nombre"), seguido de "Puedes retirarlo cuando quieras escribiéndonos." Si no marcó ninguna, no se menciona.
  - **Recordatorio:** incluye "Si no puedes venir, avísanos por WhatsApp para dejar el hueco libre.", con el botón de WhatsApp de la empresa (si no hay WhatsApp, la frase dice "avísanos" y da el teléfono o el email de la empresa).
  - El botón de WhatsApp es un enlace `https://wa.me/…`; los correos no cargan imágenes ni nada de fuera (el logo va incrustado).
- **Fechas y horas en el panel:** se ven y se escriben siempre como `dd/mm/aaaa` y en formato de 24 horas, aunque el navegador esté en otro idioma. Por eso el panel no usa los campos de fecha y hora del navegador (`type="date"` y `type="time"`):
  - **Campo de fecha:** un campo de texto `dd/mm/aaaa` con un calendario propio (HTML, CSS y JavaScript propios, en un archivo de `public/js/`, reutilizable en todos los formularios del panel). Al pulsar en cualquier parte del campo, o al entrar con el teclado y pulsar Enter, se abre el calendario debajo: mes y año en español, semanas de lunes a domingo (L M X J V S D), flechas para cambiar de mes y el día de hoy marcado. Al pinchar un día se rellena el campo y el calendario se cierra; Esc o un clic fuera lo cierran sin cambiar nada. También se puede escribir la fecha a mano. Con el estilo del calendario de la reserva (`01-reserva`).
  - **Días que no se pueden elegir** salen deshabilitados en el calendario, según cada formulario (por ejemplo, en los bloqueos, los días anteriores a hoy). En los pares "desde / hasta" (bloqueos, rango del dashboard, filtros), al elegir la primera fecha, el calendario de la segunda se abre en ese mes y no deja elegir días anteriores a ella.
  - **Campo de hora:** un desplegable con las horas en tramos de 15 minutos y en formato de 24 horas (de 00:00 a 23:45), con una opción vacía cuando la hora es opcional.
  - El formulario envía la fecha tal como se ve (`dd/mm/aaaa`) y la hora como `HH:MM`. El servidor comprueba siempre que la fecha existe y la guarda como `AAAA-MM-DD`; una fecha mal escrita (`31/02/2027`, `2027-03-05`) se rechaza con mensaje junto a su campo. Si el JavaScript no carga, el campo se puede rellenar a mano igualmente.
  - En móvil (360 px) el calendario cabe en el ancho de la pantalla sin desplazarse de lado, y cada día se puede pulsar con el dedo.
  - En listados, tarjetas y popups del panel, las fechas también se muestran como `dd/mm/aaaa`.
- **Correos:** el mismo estilo oscuro que la web: fondo `#0F0E0C`, textos claros, títulos y botones dorados, con el **logo arriba** y el nombre de la empresa. Los diseños de correo de `disenos/` (`30` a `34`) tienen fondo claro: de ellos se siguen los bloques, el orden y los textos, pero los colores son los de la web (no es una contradicción que haya que anotar). El logo va incrustado en el propio correo (no se carga desde otra web) y lleva texto alternativo con el nombre de la empresa, para que el correo se entienda aunque el programa de correo oculte las imágenes. Como algunos programas cambian los fondos oscuros, el texto debe seguir leyéndose bien; se comprueba en Gmail y Outlook en la fase 19.

## Diseños de referencia (HTML)

- Las pantallas y los correos se construyen siguiendo los diseños de la carpeta `disenos/` (en la raíz del repositorio): **un archivo HTML por pantalla**, exportado de Stitch (salvo los que la tabla indica que preparó el humano), con el nombre exacto de la tabla de abajo. El logo es la única imagen (`logo.png`).
- `disenos/` es **la referencia de diseño del proyecto**: la IA mira ahí cada vez que construye o cambia una pantalla o un correo, y no se inventa diseños fuera de ella.
- Antes de programar una pantalla, la IA abre su HTML y sigue su estructura (bloques, orden y componentes), sus textos fijos, sus colores, tamaños y espaciados y su estilo.
- **Los HTML son referencia, no código del proyecto.** La IA no copia ningún archivo tal cual: reescribe cada pantalla con HTML, CSS y JavaScript propios, siguiendo este archivo, `security.md` y el plan aprobado. En concreto:
  - No usa Tailwind ni ningún otro framework de CSS: traduce lo que ve a CSS propio con los colores y tipografías de este archivo.
  - No carga nada de otros dominios (scripts, hojas de estilo, fuentes de Google, iconos o imágenes): las fuentes van alojadas en el proyecto y los iconos son SVG propios.
  - No ejecuta ni copia los scripts que traigan los HTML.
- Los HTML los crea y los cambia solo el humano. La IA no añade, modifica, borra ni genera nada en `disenos/`.
- Los diseños son referencia visual y **no añaden funcionalidades**: si uno muestra algo que no está en `agent.md` (por ejemplo, un botón de pago), no se construye y se anota en el log.
- Si un diseño contradice a un archivo intocable (colores, campos, textos o datos que no deben verse), gana el intocable y se anota como contradicción.
- Los textos de ejemplo de los diseños (nombres, precios, fechas) son de relleno: los reales salen de la base de datos.
- **Imágenes de ejemplo:** de cada exportación de Stitch solo se sube el HTML. La carpeta `images/` y el `screen.png` que trae no se suben, así que es normal que algunos diseños muestren imágenes rotas o recuadros vacíos. En `18c-popup-fotos-cita` y su `-movil`, las fotos de uñas son de ejemplo y no están en el repositorio (si el HTML trae alguna incrustada, tampoco se usa). La IA no las pide, no las busca, no las descarga ni pone fotos de ejemplo en el proyecto: dibuja cada miniatura como un recuadro con el tamaño y el redondeo del diseño, y en la app ese recuadro muestra la foto real de la cita, que sale de `storage/fotos/` a través del panel. Para probar, la IA usa imágenes que genere ella misma con GD (por ejemplo, un cuadrado de un color) y las borra al terminar; nunca fotos reales ni descargadas.
- Si falta el diseño de una pantalla, la IA lo avisa y no diseña esa pantalla por su cuenta hasta que el humano lo añada o le diga que siga el estilo general de este archivo.
- Cada pantalla tiene dos diseños: el principal (la parte pública en móvil y el panel en ordenador) y su versión para el otro tamaño, con el sufijo `-escritorio` en la parte pública y `-movil` en el panel (por ejemplo, `01-reserva-escritorio.html` o `13-dashboard-movil.html`). Los dos se siguen igual.
- Nombres de archivo sin tildes ni ñ.

| Archivo | Pantalla | Fase |
|---------|----------|------|
| **Marca** | | |
| `logo.png` | Logo de MDR Nails sin fondo. Se copia a `public/img/logo.png` y se usa hasta que la empresa suba otro desde el panel | 1 |
| **Parte pública (móvil)** | | |
| `01-reserva.html` | Reserva por pasos (datos, fecha y hora, servicios con "Ver todos") y la tarjeta "Tu reserva" al final, sin día elegido | 10 |
| `01b-reserva-horas.html` | Reserva con un día elegido y sus horas disponibles | 10 |
| `01c-reserva-errores.html` | Reserva con los mensajes de error de validación | 11 |
| `02-gracias.html` | Página de gracias | 11 |
| `03-politica-privacidad.html` | Política de privacidad | 12 |
| `04-politica-cookies.html` | Política de cookies | 12 |
| `05-aviso-legal.html` | Aviso legal | 12 |
| `06-error.html` | Página no encontrada o error genérico | 3 |
| **Parte pública (ordenador)** | | |
| `01-reserva-escritorio.html` | Reserva: pasos a la izquierda (datos, fecha y hora, servicios) y tarjeta fija "Tu reserva" a la derecha, sin día elegido | 10 |
| `01b-reserva-horas-escritorio.html` | Reserva con un día elegido y sus horas | 10 |
| `01c-reserva-errores-escritorio.html` | Reserva con los mensajes de error | 11 |
| `02-gracias-escritorio.html` | Página de gracias | 11 |
| `03-politica-privacidad-escritorio.html` | Política de privacidad | 12 |
| `04-politica-cookies-escritorio.html` | Política de cookies | 12 |
| `05-aviso-legal-escritorio.html` | Aviso legal | 12 |
| `06-error-escritorio.html` | Página de error | 3 |
| **Panel (escritorio)** | | |
| `10-login.html` | Inicio de sesión | 4 |
| `11-recuperar-contrasena.html` | Pedir el enlace de recuperación | 5 |
| `12-nueva-contrasena.html` | Poner contraseña nueva (recuperación e invitación). En la invitación se añade antes el campo Nombre, con el estilo de esta pantalla | 5 |
| `13-dashboard.html` | Página principal: botón "Añadir gasto", ingresos, previstos, gastos, beneficio, gráfica mensual y gastos por categoría | 17 |
| `14-citas.html` | Listado de citas con buscador por email | 14 |
| `15-cita-crear.html` | Crear cita | 14 |
| `16-cita-editar.html` | Editar cita: fecha, hora, servicios y estado | 14 |
| `17-clientes.html` | Listado de clientes con el botón "Filtros" y, en cada fila, los botones "Ver ingresos" y "Editar" | 15 |
| `17b-popup-filtros-clientes.html` | Popup de filtros: nombre o apellido, teléfono y email | 15 |
| `18-popup-ingresos-cliente.html` | Popup "Ver ingresos" sobre 17-clientes: total gastado, citas realizadas y lista de sus citas | 15 |
| `18b-popup-editar-cliente.html` | Popup "Editar" sobre 17-clientes: ficha del cliente y "Guardar cambios" | 15 |
| `18c-popup-fotos-cita.html` | Popup "Fotos de la cita" sobre 17-clientes (se abre al pinchar una cita en 18-popup-ingresos-cliente): permisos de la clienta, galería, subir fotos, aviso de salud y enlaces | 15 |
| `19-mejores-clientes.html` | Los 10 clientes que más han gastado | 15 |
| `20-servicios.html` | Servicios: formulario del servicio elegido a la izquierda (40 %) y lista a la derecha (60 %) con el botón "+ Nuevo servicio", flechas ↑ ↓ para ordenar y la línea de los 8 visibles. El campo Duración no está en el diseño: se añade con su estilo (fase 8) | 7 |
| `21-popup-nuevo-servicio.html` | Popup que abre "+ Nuevo servicio": mismos datos del servicio y botón "Guardar servicio" | 7 |
| `22-horario.html` | Horario. El diseño muestra una lista de horas: se adapta, con su estilo, a franjas de apertura (añadir, cambiar y quitar) e intervalo de las horas de inicio (15 o 30 minutos), más los días de la semana. Textos fijos del intervalo: título "¿Cada cuánto pueden empezar las citas?"; opciones "Cada 30 minutos" y "Cada 15 minutos"; ayuda "Son las horas que verán las clientas al reservar en la web. Por ejemplo, con la franja de 10:00 a 14:00: cada 30 minutos verán 10:00, 10:30, 11:00…; cada 15 minutos verán 10:00, 10:15, 10:30… Solo salen las horas en las que la cita cabe entera. No afecta a las citas que crees desde el panel." | 8 |
| `23-dias-no-disponibles.html` | Crear bloqueos y listado de bloqueos | 9 |
| `24-popup-citas-afectadas.html` | Aviso al bloquear con citas pendientes | 9 |
| `25-empresa.html` | Datos de la empresa y logo | 6 |
| `26-usuarios.html` | Usuarios e invitación (solo con el email). Se añaden, con el estilo de esta pantalla, los botones "Reenviar invitación" y "Anular invitación" en los usuarios pendientes | 5 |
| `27-mi-cuenta.html` | Cambiar la propia contraseña. El diseño no tiene la frase de recuperación: se añade (crear frase, generar una nueva y pedirla al cambiar la contraseña) con el estilo de esta pantalla | 5 |
| `28-gastos.html` | Listado de gastos con filtros por mes y categoría y total | 16 |
| `29-gasto-formulario.html` | Apuntar o editar un gasto | 16 |
| **Panel (móvil)** | | |
| `10-login-movil.html` | Inicio de sesión | 4 |
| `11-recuperar-contrasena-movil.html` | Pedir el enlace de recuperación | 5 |
| `12-nueva-contrasena-movil.html` | Poner contraseña nueva, con el campo Nombre en la invitación igual que en ordenador | 5 |
| `13-dashboard-movil.html` | Dashboard: tarjetas en 2 x 2, gráfica deslizable y gastos por categoría | 17 |
| `13b-menu-movil.html` | Menú abierto con el botón ☰ | 4 |
| `14-citas-movil.html` | Citas como tarjetas | 14 |
| `15-cita-crear-movil.html` | Crear cita | 14 |
| `16-cita-editar-movil.html` | Editar cita | 14 |
| `17-clientes-movil.html` | Clientes como tarjetas, con "Filtros", "Ver ingresos" y "Editar" | 15 |
| `17b-popup-filtros-clientes-movil.html` | Filtros a pantalla completa | 15 |
| `18-popup-ingresos-cliente-movil.html` | Ingresos de la clienta a pantalla completa | 15 |
| `18b-popup-editar-cliente-movil.html` | Editar clienta a pantalla completa | 15 |
| `18c-popup-fotos-cita-movil.html` | Fotos de la cita a pantalla completa, galería en 2 columnas | 15 |
| `19-mejores-clientes-movil.html` | Mejores clientes como tarjetas | 15 |
| `20-servicios-movil.html` | Lista de servicios con flechas ↑ ↓ y la línea de los 8 visibles, y formulario debajo | 7 |
| `21-popup-nuevo-servicio-movil.html` | Nuevo servicio a pantalla completa | 7 |
| `22-horario-movil.html` | Horario adaptado igual que en ordenador: franjas, intervalo y días de la semana, uno debajo del otro | 8 |
| `23-dias-no-disponibles-movil.html` | Bloqueos: formulario y tarjetas | 9 |
| `24-popup-citas-afectadas-movil.html` | Aviso de citas afectadas a pantalla completa | 9 |
| `25-empresa-movil.html` | Datos de la empresa y logo | 6 |
| `26-usuarios-movil.html` | Usuarios como tarjetas e invitación, con los botones de las invitaciones pendientes igual que en ordenador | 5 |
| `27-mi-cuenta-movil.html` | Cambiar la propia contraseña, con la frase de recuperación añadida igual que en ordenador | 5 |
| `28-gastos-movil.html` | Gastos como tarjetas, con filtros y total | 16 |
| `29-gasto-formulario-movil.html` | Apuntar o editar un gasto | 16 |
| **Correos** | | |
| `30-correo-confirmacion.html` | Confirmación a la clienta | 13 |
| `31-correo-recordatorio.html` | Recordatorio de 24 h | 13 |
| `32-correo-aviso-empresa.html` | Aviso de cita nueva a la empresa | 13 |
| `33-correo-recuperar-contrasena.html` | Enlace de recuperación de contraseña | 5 |
| `34-correo-invitacion.html` | Invitación al panel | 5 |
| **Componentes del panel** | | |
| `35-calendario-panel.html` | Calendario propio de los campos de fecha y desplegable de horas de 24 h (apartado "Fechas y horas en el panel"). Lo preparó el humano, no viene de Stitch; vale para ordenador y móvil y se usa en todos los formularios del panel con fechas u horas | 9 |

## Guardarraíles

### Del proceso de desarrollo (para la IA)
- No añadir dependencias fuera de la lista cerrada sin aprobación.
- No cambiar de tecnología (framework, librería JS u otra base de datos) sin aprobación.
- No borrar archivos existentes sin avisar.
- No cargar nada desde dominios externos (CDN, fuentes de Google, analítica, captcha, mapas).
- (Las reglas de seguridad están en `security.md`.)

### De la app
- Dos citas no canceladas nunca se solapan.
- Una cita dura la suma de la duración de sus servicios y tiene siempre al menos un servicio.
- Duración de cada servicio: de 15 minutos a 4 horas, en tramos de 15 minutos.
- Reserva pública: desde hoy + 2 días hasta hoy + 60 días.
- Máximo 2 usuarios del panel.
- Los servicios no se borran (se desactivan) y las citas no se borran (se cancelan).
- Servicios en la reserva: se ven los 8 primeros activos según `orden`; el resto, tras el botón "Ver todos los servicios (N)", que solo aparece si hay más de 8 activos. Los desactivados no cuentan.
- Gastos: categorías fijas; se apuntan a mano (no hay gastos automáticos); concepto obligatorio de hasta 150 caracteres; importe mayor que 0; enlace a la factura opcional. Los gastos sí se pueden borrar, con confirmación.
- Descripción de servicio: máximo 300 caracteres.
- Ni la reserva ni las citas tienen campo de observaciones ni de texto libre (para no recoger datos de salud). No se añade ninguno sin cambiar antes `security.md`.
- **Formularios (todos, públicos y del panel):** se validan primero en el navegador, con JavaScript propio en `public/js/`, antes de enviar: si algo falla, no se envía y el error sale junto a su campo. El servidor vuelve a validarlo todo siempre (`security.md`). Si el servidor rechaza los datos o hay un error inesperado, se vuelve a la misma pantalla tal como estaba (con el popup abierto si lo había), con lo escrito y el mensaje, nunca a otra página. Las contraseñas y la frase de recuperación no se vuelven a rellenar. Los importes se escriben en un campo de texto con teclado numérico en el móvil (`inputmode="decimal"`) para admitir la coma.
- **Fotos de las citas:** solo JPG, PNG o WebP de hasta 8 MB, hasta 6 por cita. Al subirlas, la app las vuelve a guardar con GD a un máximo de 1600 px por el lado más largo, lo que quita sus datos ocultos (EXIF: ubicación GPS, modelo del móvil, fecha). No se aceptan HEIC (el navegador del iPhone las convierte a JPG al subirlas). En el móvil, el campo permite elegir la cámara. Diseño: `18c-popup-fotos-cita` y `18c-popup-fotos-cita-movil`. Los datos del diseño son de ejemplo: la etiqueta "Apta para redes" de las miniaturas solo se muestra si la cita tiene permiso de redes, y el bloque de permisos muestra el estado real de la cita ("No" con etiqueta gris cuando no hay permiso). Si no hay permiso de registro, no se pueden subir fotos.
- Formulario público: nombre y apellido de 3 caracteres o más; email con @ y un punto después de la @; teléfono español de 9 dígitos con +34 opcional; al menos un servicio; casilla de privacidad marcada.
- Filtros de clientes: nombre o apellido, teléfono y email; se pueden combinar (la lista muestra los clientes que cumplen todos los filtros rellenados). Coincidencia parcial y sin distinguir mayúsculas ni tildes; en el teléfono se ignoran los espacios y el prefijo +34.
- Los datos de la empresa (nombre, NIF, email, teléfono, WhatsApp, dirección y logo) **nunca se escriben a mano** en el código, las plantillas, los correos ni los textos legales: siempre se leen de la tabla `empresa`. Si se cambian en el apartado Empresa, cambian en toda la web y en los correos siguientes sin tocar código.
- Los textos legales que aporte la empresa no llevan sus datos escritos dentro: el bloque de datos del titular se rellena desde la tabla `empresa`.
- Los precios ya guardados en una cita no cambian si cambia el precio del servicio.
- El recordatorio solo se envía a citas pendientes y solo una vez.

## Procesos de ejecución

- **Instalar dependencias:** `composer install`
- **Configurar:** copiar `.env.example` a `.env` y rellenarlo.
- **Base de datos local:** ejecutar `database/schema.sql` en HeidiSQL sobre una base vacía; después, `database/datos_prueba.sql` (solo datos ficticios).
- **Primera cuenta del panel:** `php scripts/instalar.php`
- **Arrancar en local:** Laragon, con la raíz web apuntando a `public/`.
- **Correo en local:** los correos van a un capturador local, nunca a direcciones reales. La IA propone cuál en el plan (por ejemplo, Mailpit o el que trae Laragon) y el humano lo aprueba al aprobar el plan. Es una herramienta del equipo, no una librería del proyecto.
- **Recordatorios:** `php scripts/recordatorios.php`. En producción, por cron **cada hora** (lo que menos recursos consume): el recordatorio llega entre 24 h y 23 h antes de la cita.
- **Anonimización y limpieza:** `php scripts/anonimizar.php`. Anonimiza los clientes de más de 3 años y borra los registros de `intentos_login` e `intentos_reserva` de más de 30 días. En producción, por cron una vez al día.
- **Copia de seguridad diaria:** `php scripts/copia_seguridad.php`. Hace una copia completa de la base de datos con PDO (sin depender de `mysqldump` ni de `exec`), comprimida, en `storage/copias/`, y borra las de más de 14 días. En producción, por cron una vez al día, de madrugada. Complementa a las copias semanales de Hostinger, que no son diarias en el plan Premium. Una vez al mes, el humano descarga la copia más reciente a su ordenador, fuera del proyecto, junto con la carpeta `storage/fotos/` (las fotos no entran en la copia de la base de datos).
- **Antes de cerrar cada fase (obligatorio):**
  1. Pruebas manuales de todos los criterios de la fase.
  2. `composer audit` sin vulnerabilidades.
  3. `php -l` sin errores en todos los `.php`.
  4. Pestaña Red del navegador: no se carga nada de dominios externos.
- **Despliegue:** fase 19 de `task.md` (la última). Los pasos concretos para el hosting elegido los escribe la IA en `data-ai-public/publicacion.md`; los ejecuta el humano.

## Pendiente de decidir
- **Hosting elegido:** Hostinger, plan Premium. Confirmado en su tabla de planes: SSH, cron ilimitados, Git, varias versiones de PHP y 10 bases de datos de 3 GB. Sin copias diarias (por eso existe `scripts/copia_seguridad.php`).
- **Por confirmar con Hostinger antes de la fase 19:** la versión de la base de datos (debe ser MySQL 8.4+ o MariaDB 10.11+; si es menor, se decide antes de publicar), que la extensión GD de PHP está activa, que Composer funciona por SSH, que los cron pueden ejecutar `php ruta/al/script.php` y que la raíz web del dominio puede ser `public/` (o que `public_html` puede ser un enlace a `public/`).
- El plan permite 3 sitios web en la misma cuenta. La app tiene su propia base de datos y su propio usuario, sin permisos sobre las bases de los otros sitios.
- **Dominio:** `mdrnails.es`, registrado en Loading (loading.es); el hosting es Hostinger. Se apunta a Hostinger antes de publicar: cambiando solo su registro A (y `www`) si el dominio ya tiene correo u otros servicios, o cambiando sus servidores DNS a los de Hostinger si no los tiene. Pendiente: saber si el dominio ya tiene correo. El dominio gratis del plan no hace falta (si se reclama, solo es gratis el primer año).
- La fase 19 (publicación) no empieza hasta que lo anterior esté confirmado y el dominio decidido y escrito aquí.
- Dominio y cuenta de correo para el SMTP de producción (no impiden empezar: con `MAIL_ADDRESS` vacío la web funciona sin enviar correos).

## Historial de cambios
- 2026-12-19 – Versión inicial (Nombre: Fco. Javier Delgado Rodríguez)
- 2026-12-20 – Tipografías en `.ttf` aportadas por el humano en `public/fonts/` (Javier)
- 2026-12-20 – Base de datos: MySQL 8.4 en local y SQL compatible con MariaDB 10.11+; collation `utf8mb4_unicode_ci` (Javier)
- 2026-12-20 – Confirmados el color del texto, el color de error, Lato a 16 px y el corte a 1024 px (Javier)
- 2026-12-22 – Qué pasa cuando dos personas reservan la misma fecha y hora a la vez (Javier)
- 2026-12-25 – `tokens_usuario`: tipo `recordar` para "Mantener la sesión iniciada 14 días" (Javier)
- 2026-12-26 – Confirmado el diseño de los correos: fondo claro con cabecera negra y logo (Javier)
- 2026-12-26 – Frase de recuperación: columnas nuevas en `usuarios`, lista de palabras y pantalla Mi cuenta (Javier)
- 2026-12-27 – Correos con el estilo oscuro de la web y el logo arriba, en lugar de fondo claro (Javier)
- 2026-12-27 – Colores de estado verde y ámbar; invitación solo con email y nombre al activar (Javier)
- 2026-12-29 – Logo de los correos: copia reducida creada al subir el logo (GD) (Javier)
- 2026-12-30 – `empresa.nif` opcional: NIF, NIE o DNI (Javier)
- 2026-12-30 – `servicios`: nombre único de 80 caracteres y precio de 0 € o más (Javier)
- 2026-12-30 – Formularios: validación en el navegador y, si el servidor rechaza, misma pantalla con lo escrito (Javier)
- 2026-12-30 – Duración por servicio, franjas de apertura con intervalo, citas sin solapes y reserva en el orden datos, servicios, fecha y hora (Javier)
- 2026-12-31 – Hosting: Hostinger Premium; copia de seguridad diaria propia con `scripts/copia_seguridad.php` (Javier)
- 2026-12-31 – Dominio: `mdrnails.es`, registrado en Loading; hosting en Hostinger (Javier)
- 2026-12-31 – Fotos de las citas (`cita_fotos`, `storage/fotos/`) y permisos de fotos en `citas` (Javier)
- 2026-12-31 – Diseños `18c-popup-fotos-cita` y `18c-popup-fotos-cita-movil` en la tabla de diseños; de Stitch solo se sube el HTML, sin `images/` ni `screen.png` (Javier)
- 2027-01-01 – Horario: textos fijos del intervalo de las horas de inicio, más claros y con ejemplo (Javier)
- 2027-01-01 – Bloqueos: sin fechas pasadas, horas en tramos de 15 minutos y motivo de 100 caracteres como máximo (Javier)
- 2027-01-01 – Fechas y horas del panel: calendario propio en `dd/mm/aaaa` y horas en desplegable de 24 horas en tramos de 15 minutos (Javier)
- 2027-01-01 – Diseño `35-calendario-panel` en la tabla de diseños (Javier)
- 2027-01-01 – Calendario público: días sin horas libres deshabilitados, horas con inicio y fin, formato de la duración y aviso cuando los servicios no caben en una cita (Javier)
- 2027-01-01 – `citas.permiso_redes_en` solo con permiso de registro; reserva con Nombre y Apellido en campos separados y servicios uno por fila (Javier)
- 2027-01-01 – Reserva: servicios de dos en dos en ordenador y de uno en uno en móvil (Javier)
- 2027-01-01 – Correos: asuntos, fechas en español, permisos de fotos en la confirmación, aviso por WhatsApp en el recordatorio y cron de recordatorios cada hora (Javier)