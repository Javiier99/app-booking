-- datos_prueba.sql
-- Datos ficticios para desarrollo/local. NO usar en producción.
-- No incluye usuarios del panel ni contraseñas: la primera cuenta se crea con scripts/instalar.php.

SET NAMES utf8mb4;

-- --------------------------------------------------------
-- Empresa (ficticia)
-- --------------------------------------------------------
INSERT INTO empresa (id_empresa, nombre, nif, email, telefono, whatsapp, direccion, logo)
VALUES (
    1,
    'MDR Nails (Ejemplo)',
    'B00000000',
    'contacto@ejemplo.test',
    '+34 600 000 000',
    '+34600000000',
    'Calle de Ejemplo 12, 28000 Madrid',
    'logo.png'
);

-- --------------------------------------------------------
-- Horas (10:00-13:00 y 18:00-20:00)
-- --------------------------------------------------------
INSERT INTO horas (id_hora, hora, activo) VALUES
    (1, '10:00:00', 1),
    (2, '11:00:00', 1),
    (3, '12:00:00', 1),
    (4, '13:00:00', 1),
    (5, '18:00:00', 1),
    (6, '19:00:00', 1),
    (7, '20:00:00', 1);

-- --------------------------------------------------------
-- Servicios (ficticios)
-- --------------------------------------------------------
INSERT INTO servicios (id_servicio, nombre, descripcion, precio, activo, orden) VALUES
    (1, 'Manicura básica', 'Limado, cuidado de cutícula y esmaltado tradicional.', 15.00, 1, 1),
    (2, 'Manicura semipermanente', 'Esmaltado semipermanente con acabado brillante.', 25.00, 1, 2),
    (3, 'Uñas gel', 'Construcción de uñas en gel con forma a elegir.', 35.00, 1, 3),
    (4, 'Retirada de esmalte', 'Retirada suave de esmalte semipermanente o gel.', 10.00, 1, 4),
    (5, 'Servicio inactivo de prueba', 'Servicio desactivado para pruebas de visibilidad.', 20.00, 0, 5);

-- --------------------------------------------------------
-- Clientes (ficticios)
-- --------------------------------------------------------
INSERT INTO clientes (id_cliente, nombre, apellido, email, telefono, creado_en, anonimizado_en) VALUES
    (1, 'Laura', 'García', 'laura.garcia@ejemplo.test', '+34 600 000 001', '2026-01-10 09:00:00', NULL),
    (2, 'María', 'López', 'maria.lopez@ejemplo.test', '+34 600 000 002', '2026-01-11 10:30:00', NULL),
    (3, 'Carmen', 'Ruiz', 'carmen.ruiz@ejemplo.test', '+34 600 000 003', '2026-01-12 12:00:00', NULL),
    (4, 'Paula', 'Martín', 'paula.martin@ejemplo.test', '+34 600 000 004', '2026-01-13 16:45:00', NULL);

-- --------------------------------------------------------
-- Citas (ficticias: pasada realizada, pasada no presentado, pendiente futura, cancelada)
-- --------------------------------------------------------
INSERT INTO citas (id_cita, id_cliente, fecha, hora, estado, origen, recordatorio_enviado_en, creado_en) VALUES
    (1, 1, '2026-01-15', '10:00:00', 'realizada',     'web',   '2026-01-14 10:00:00', '2026-01-10 09:15:00'),
    (2, 2, '2026-01-15', '11:00:00', 'no_presentado', 'panel', NULL,                  '2026-01-11 11:00:00'),
    (3, 3, '2026-01-15', '12:00:00', 'cancelada',     'web',   NULL,                  '2026-01-12 12:30:00'),
    (4, 4, '2026-12-30', '18:00:00', 'pendiente',     'web',   NULL,                  '2026-12-20 10:00:00'),
    (5, 1, '2026-12-30', '19:00:00', 'pendiente',     'panel', NULL,                  '2026-12-20 10:05:00');

-- --------------------------------------------------------
-- Servicios de cada cita (precio en el momento de añadirlo)
-- --------------------------------------------------------
INSERT INTO cita_servicios (id_cita_servicio, id_cita, id_servicio, precio) VALUES
    (1, 1, 2, 25.00),
    (2, 1, 4, 10.00),
    (3, 2, 1, 15.00),
    (4, 3, 3, 35.00),
    (5, 4, 2, 25.00),
    (6, 5, 1, 15.00),
    (7, 5, 4, 10.00);

-- --------------------------------------------------------
-- Gastos (ficticios)
-- --------------------------------------------------------
INSERT INTO gastos (id_gasto, fecha, concepto, categoria, importe, enlace_factura) VALUES
    (1, '2026-01-05', 'Compra de esmaltes de ejemplo', 'material', 45.50, NULL),
    (2, '2026-01-10', 'Alquiler local de ejemplo', 'alquiler', 350.00, 'https://ejemplo.test/factura-alquiler-enero.pdf');

-- --------------------------------------------------------
-- Bloqueo de ejemplo (ficticio)
-- --------------------------------------------------------
INSERT INTO bloqueos (id_bloqueo, fecha_inicio, fecha_fin, hora_desde, hora_hasta, motivo) VALUES
    (1, '2026-12-24', '2026-12-24', NULL, NULL, 'Festivo de ejemplo');