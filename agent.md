# agent.md — Qué hace la app

> **Archivo intocable.** Describe qué hace la app, no cómo se construye (eso está en `specf.md`).

## Qué es la app

App web de reservas de citas para **MDR Nails** (Mar Delgado Rodríguez), un salón de uñas.
Cualquier persona puede reservar una cita desde una página pública sin registrarse, y la empresa gestiona citas, clientes, servicios, horarios e ingresos desde un panel privado.
Tanto la página de reserva como el panel se pueden usar en el móvil y en el ordenador.

## Quién la usa

- **Visitantes / clientas:** cualquier persona. Reservan desde la página pública. No tienen cuenta.
- **Usuarios del panel:** como máximo 2 (la empresa y el desarrollador), los dos con todos los permisos.

## Funcionalidades

### 2026-12-19 — Versión inicial

#### Página pública de reserva
- Es la única página pública de la app (más las páginas legales). Contiene un formulario de reserva por pasos, en este orden:
  1. **Tus datos:** nombre, apellido, email y teléfono.
  2. **Fecha y hora:** calendario y horas disponibles.
  3. **Servicios:** uno o varios.
  La reserva se cierra en la tarjeta **"Tu reserva"**, con el día y la hora, los servicios elegidos, el total, una casilla obligatoria para aceptar la política de privacidad y el botón "Reservar cita".
- **Servicios visibles:** se muestran los 8 primeros servicios activos en el orden que decide la empresa. Si hay más de 8, debajo aparece el botón "Ver todos los servicios (N)", que despliega el resto. Con 8 o menos, el botón no aparece.
- **En ordenador:** los pasos van a la izquierda, y a la derecha la tarjeta "Tu reserva" acompaña a la clienta mientras baja por los tres pasos.
- **En móvil:** la tarjeta "Tu reserva" no se queda fija; va al final, debajo de los servicios.
- **Calendario dinámico:** al pinchar un día aparecen solo las horas disponibles. No se pueden elegir días u horas que ya tienen cita, que están bloqueados o que la empresa no tiene abiertos.
- **Antelación:** no se puede reservar ni para hoy ni para mañana. Se puede reservar desde pasado mañana hasta 60 días vista.
  Ejemplo: si hoy es día 19, la primera fecha posible es el 21.
- Una cita ocupa **una hora** del horario aunque lleve varios servicios. Nunca puede haber dos citas en la misma fecha y hora.
- Si dos personas intentan reservar la misma fecha y hora a la vez, solo una lo consigue. A la otra se le avisa de que esa hora acaba de ocuparse y puede elegir otra sin volver a escribir sus datos.
- El formulario muestra el total en € de los servicios elegidos antes de enviar.
- Si alguien reserva con un email que ya existe, la cita se asocia a ese cliente y su ficha no cambia aunque el nombre o el teléfono escritos sean distintos (pueden ser erratas).
- **Página de gracias:** confirma que la cita está reservada, avisa de que llegará un correo con los datos y de que revise la carpeta de spam (este aviso no sale si la cuenta de envío no está configurada), y ofrece un botón de WhatsApp para hablar con la empresa (por ejemplo, para cancelar).
- **Páginas legales:** política de privacidad, política de cookies y aviso legal, con los datos sacados del apartado Empresa.
- **Página de error:** para direcciones que no existen o errores, con un botón para volver a la reserva.

#### Panel privado
- **Acceso:** solo por una URL que no aparece en la web. Inicio y cierre de sesión, cambio de la propia contraseña y recuperación de contraseña por correo.
- En el login, la casilla "Mantener la sesión iniciada 14 días" permite no volver a escribir la contraseña en ese dispositivo durante 14 días.
- **Mi cuenta:** cada usuario crea una vez su **frase de recuperación de 25 palabras** (la elige la app al azar y se muestra una sola vez, para apuntarla en papel). Para cambiar la contraseña desde Mi cuenta se pide esa frase. Si se pierde, se recupera la contraseña por correo y se genera una frase nueva.
- **Usuarios:** página para invitar al segundo usuario (máximo 2). Para invitar solo hace falta su email. El invitado recibe un enlace por correo y pone él su nombre y su contraseña. Mientras no active su cuenta, aparece como "Pendiente de activación" y se puede reenviar la invitación (el enlace anterior deja de valer) o anularla (se libera la plaza para invitar a otra persona). Nadie puede borrar su propia cuenta. La primera cuenta se crea con un script de instalación.
- **Empresa:** editar nombre, NIF o DNI (opcional), email, teléfono, WhatsApp, dirección y logo. Todo lo que muestran la web, los correos y las páginas legales sale de aquí. El email de este apartado es el que se ve en la web, recibe el aviso de nueva cita y las respuestas de las clientas a los correos.
- **Dashboard (página principal del panel):**
  - Ingresos del periodo elegido (día, semana, mes o rango): suma de las citas realizadas.
  - Ingresos previstos del mismo periodo: suma de las citas pendientes.
  - Gastos del mismo periodo.
  - Beneficio del mismo periodo: ingresos de las citas realizadas menos los gastos (las citas pendientes no cuentan).
  - Gráfica por meses con los ingresos y los gastos de cada mes.
  - Gastos del periodo por categoría.
  - Botón "Añadir gasto" que abre el formulario de gasto; al guardar, se vuelve al dashboard con las cifras ya actualizadas.
- **Citas:**
  - Listado con fecha, hora, cliente, servicios, total y estado, con un buscador por email para ver todas las citas de ese email.
  - Crear citas desde el panel para cualquier día (también hoy, mañana o un día bloqueado), nunca en una hora que ya tiene cita.
  - Editar fecha, hora, servicios y estado.
  - Las citas no se borran: se cancelan. Una cita cancelada deja su hora libre.
  - Al añadir un servicio a una cita, entra con el precio actual y el total sube; al quitarlo, el total baja. Una cita tiene siempre al menos un servicio.
  - Estados: **pendiente**, **realizada** (significa que ya está pagada), **cancelada** y **no presentado**. Solo los cambia la empresa.
  - Las citas pasadas que siguen pendientes aparecen resaltadas para que la empresa las marque.
- **Clientes:** listado de clientes diferentes (un cliente por email). Cada cliente tiene dos botones que abren un popup en la misma página, sin cambiar de página:
  - **"Ver ingresos":** lo que ha gastado (total de sus citas realizadas y número de citas realizadas) y la lista de sus citas con fecha, servicios, total y estado. Se cierra con la X o con "Cerrar".
  - **"Editar":** su ficha (nombre, apellido, email y teléfono) con el botón "Guardar cambios". Se cierra con la X o al guardar.
  Desde una cita, el enlace "Editar ficha de la clienta" abre ese mismo popup de edición. Un botón "Filtros" abre un popup para buscar por nombre o apellido, por teléfono y por email, por ejemplo para saber quién está llamando o para encontrar el teléfono de una clienta a partir de su nombre.
- **Mejores clientes:** los 10 que más han gastado, sumando solo citas realizadas y agrupando por email.
- **Gastos:** la empresa apunta a mano cada gasto con fecha, concepto, categoría (Material, Alquiler, Suministros, Cuotas e impuestos u Otros), importe con IVA incluido y, si quiere, un enlace a la factura guardada en otro sitio (por ejemplo, Google Drive). Los gastos que se repiten cada mes se apuntan a mano cada vez. Un gasto se puede editar y borrar (borrar pide confirmación). El listado se filtra por mes y por categoría y muestra el total.
- **Servicios:** una página con el formulario del servicio elegido y la lista de servicios para elegir cuál modificar. El botón "+ Nuevo servicio" abre un popup con los mismos datos (nombre, descripción, precio y activo) y el botón "Guardar servicio"; al guardar, el popup se cierra y el servicio aparece en la lista. El popup se puede cerrar sin guardar. De cada servicio se editan nombre, descripción (máximo 300 caracteres), precio y si está activo. En la lista, cada servicio tiene flechas ↑ ↓ para cambiar su posición: la reserva muestra los servicios en ese orden, y una línea en la lista marca hasta dónde llegan los 8 que se ven sin pulsar "Ver todos". Un servicio nuevo se añade al final. No se borran: se desactivan y dejan de salir en la reserva. El precio queda guardado en cada cita al reservar, así que cambiar un precio no cambia las citas ya hechas ni los ingresos pasados.
- **Horario:**
  - Una lista de horas (por ejemplo 10:00, 11:00, 12:00, 13:00, 18:00, 19:00, 20:00), iguales para todos los días, que la empresa activa o desactiva.
  - Cada día de la semana se puede activar o desactivar (los fines de semana son opcionales).
- **Días no disponibles:** bloquear días sueltos, rangos (vacaciones) y franjas horarias (medios días). Si se deja vacía la fecha de fin, se bloquea solo el día de inicio.
- **Avisos al bloquear:** si un bloqueo, o una hora que se desactiva, afecta a citas pendientes, un popup avisa y recomienda hablar con las clientas, pero deja hacerlo. Esas citas siguen en pie hasta que la empresa las mueva o las cancele.

#### Correos
- **A la clienta, al reservar:** confirmación con los datos de la cita.
- **A la clienta, recordatorio:** cuando faltan menos de 24 h para la cita, solo si sigue pendiente. Una cita cancelada nunca recibe el recordatorio.
- **A la empresa, al reservar:** aviso con día, hora, servicios, precio a pagar y datos de la clienta. Llega al email del apartado Empresa.
- **Cuenta de envío:** todos los correos salen de una cuenta de correo que se configura en el servidor (`.env`), no desde el panel. Puede ser la misma que el email de la empresa o distinta. Si la clienta responde a un correo, su respuesta llega al email del apartado Empresa.
- **Sin cuenta de envío configurada:** la web sigue funcionando y guardando citas, no envía correos y el panel muestra el aviso "El correo no está configurado".
- **Citas creadas desde el panel:** no envían ningún correo al crearse (ni confirmación a la clienta ni aviso a la empresa). Sí reciben el recordatorio, como cualquier cita pendiente. Si la empresa crea una cita para hoy o mañana, el recordatorio sale enseguida, y es correcto: la cita es decisión de la empresa.

#### Protección de datos
- Los clientes cuya última cita fue hace más de 3 años se anonimizan.
- La reserva no tiene campo de observaciones ni de texto libre, para no recoger datos de salud (por ejemplo, alergias). Lo que la clienta quiera contar lo habla con la empresa.

## Lo que la app no hace (por ahora)
- No hay pago online: se paga en el salón.
- La clienta no cancela desde la web: lo hace por WhatsApp hablando con la empresa.
- No se envían correos por cambio de fecha u hora ni por cancelación.
- Las clientas no tienen cuenta ni registro.
- Los servicios no tienen duración propia: cada cita ocupa una hora del horario.
- No se usa ningún servicio de terceros (analítica, mapas, redes sociales, CDN, captcha).
- No se guardan archivos de facturas: solo un enlace a donde estén.
- No se crean gastos repetidos automáticamente ni se lleva la contabilidad o los impuestos.

## Historial de cambios
- 2026-12-19 – Versión inicial (Nombre: Fco. Javier Delgado Rodríguez)
- 2026-12-22 – Qué pasa cuando dos personas reservan la misma fecha y hora a la vez (Javier)
- 2026-12-25 – Casilla "Mantener la sesión iniciada 14 días" en el login (Javier)
- 2026-12-26 – Frase de recuperación de 25 palabras en Mi cuenta (Javier)
- 2026-12-27 – Reenviar o anular una invitación pendiente (Javier)
- 2026-12-27 – La invitación solo pide el email; el invitado pone su nombre al activar la cuenta (Javier)
- 2026-12-30 – NIF o DNI opcional en el apartado Empresa (Javier)