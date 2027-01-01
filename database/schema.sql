-- schema.sql
-- Base de datos MDR Nails (MySQL 8.4 / compatible con MariaDB 10.11+)
-- Convención: español, minúsculas, guiones bajos. PK: id_<tabla_singular>.

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

-- --------------------------------------------------------
-- Tabla: empresa (una sola fila)
-- --------------------------------------------------------
CREATE TABLE empresa (
    id_empresa      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre          VARCHAR(100) NOT NULL,
    nif             VARCHAR(20)  NOT NULL,
    email           VARCHAR(150) NOT NULL,
    telefono        VARCHAR(30)  NOT NULL,
    whatsapp        VARCHAR(30)  NOT NULL,
    direccion       VARCHAR(255) NOT NULL,
    logo            VARCHAR(255) NOT NULL,
    actualizado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_empresa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: usuarios (máximo 2, controlado por la aplicación)
-- --------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre              VARCHAR(100) NOT NULL,
    email               VARCHAR(150) NOT NULL,
    password_hash       VARCHAR(255) NOT NULL,
    frase_hash          VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    frase_creada_en     DATETIME     NULL DEFAULT NULL,
    frase_fallos        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    frase_bloqueo_hasta DATETIME     NULL DEFAULT NULL,
    activo              TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario),
    UNIQUE KEY uk_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: tokens_usuario
-- --------------------------------------------------------
CREATE TABLE tokens_usuario (
    id_token    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario  INT UNSIGNED NOT NULL,
    tipo        ENUM('recuperacion','invitacion','recordar') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    token_hash  CHAR(64)     NOT NULL,
    caduca_en   DATETIME     NOT NULL,
    usado_en    DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (id_token),
    KEY idx_tokens_usuario_usuario (id_usuario),
    KEY idx_tokens_usuario_hash (token_hash),
    CONSTRAINT fk_tokens_usuario_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: intentos_login
-- --------------------------------------------------------
CREATE TABLE intentos_login (
    id_intento_login INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email            VARCHAR(150) NOT NULL,
    ip               VARCHAR(45)  NOT NULL,
    exito            TINYINT(1)   NOT NULL DEFAULT 0,
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_intento_login),
    KEY idx_intentos_login_email_creado (email, creado_en),
    KEY idx_intentos_login_ip_creado (ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: servicios
-- --------------------------------------------------------
CREATE TABLE servicios (
    id_servicio        INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    nombre             VARCHAR(80)    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    descripcion        VARCHAR(300)   NOT NULL,
    precio             DECIMAL(8,2)   NOT NULL,
    duracion_minutos   SMALLINT UNSIGNED NOT NULL,
    activo             TINYINT(1)     NOT NULL DEFAULT 1,
    orden              INT UNSIGNED   NOT NULL,
    creado_en          DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_servicio),
    UNIQUE KEY uk_servicios_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: franjas (franjas de apertura)
-- --------------------------------------------------------
CREATE TABLE franjas (
    id_franja    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    hora_inicio  TIME         NOT NULL,
    hora_fin     TIME         NOT NULL,
    creado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_franja),
    KEY idx_franjas_inicio_fin (hora_inicio, hora_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: ajustes_horario (una sola fila)
-- --------------------------------------------------------
CREATE TABLE ajustes_horario (
    id_ajuste_horario  TINYINT UNSIGNED NOT NULL,
    intervalo_minutos  TINYINT UNSIGNED NOT NULL DEFAULT 30,
    actualizado_en     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_ajuste_horario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: dias_semana (catálogo fijo: 1=lunes ... 7=domingo)
-- --------------------------------------------------------
CREATE TABLE dias_semana (
    id_dia_semana TINYINT UNSIGNED NOT NULL,
    nombre        VARCHAR(20)      NOT NULL,
    activo        TINYINT(1)       NOT NULL DEFAULT 0,
    PRIMARY KEY (id_dia_semana)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: bloqueos
-- --------------------------------------------------------
CREATE TABLE bloqueos (
    id_bloqueo   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fecha_inicio DATE         NOT NULL,
    fecha_fin    DATE         NOT NULL,
    hora_desde   TIME         NULL DEFAULT NULL,
    hora_hasta   TIME         NULL DEFAULT NULL,
    motivo       VARCHAR(200) NULL DEFAULT NULL,
    creado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_bloqueo),
    KEY idx_bloqueos_fechas (fecha_inicio, fecha_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: clientes
-- --------------------------------------------------------
CREATE TABLE clientes (
    id_cliente     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(100) NOT NULL,
    apellido       VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    telefono       VARCHAR(30)  NOT NULL,
    creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    anonimizado_en DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (id_cliente),
    UNIQUE KEY uk_clientes_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: citas
-- --------------------------------------------------------
CREATE TABLE citas (
    id_cita                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_cliente              INT UNSIGNED NOT NULL,
    fecha                   DATE         NOT NULL,
    hora                    TIME         NOT NULL,
    duracion_minutos        SMALLINT UNSIGNED NOT NULL,
    estado                  ENUM('pendiente', 'realizada', 'cancelada', 'no_presentado') NOT NULL DEFAULT 'pendiente',
    origen                  ENUM('web', 'panel') NOT NULL,
    recordatorio_enviado_en DATETIME     NULL DEFAULT NULL,
    permiso_fotos_en        DATETIME     NULL DEFAULT NULL,
    permiso_redes_en        DATETIME     NULL DEFAULT NULL,
    creado_en               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    slot_ocupado            VARCHAR(30)  GENERATED ALWAYS AS (
                                CASE WHEN estado <> 'cancelada'
                                     THEN CONCAT(fecha, ' ', hora)
                                     ELSE NULL
                                END
                            ) STORED,
    PRIMARY KEY (id_cita),
    UNIQUE KEY uk_citas_slot_ocupado (slot_ocupado),
    KEY idx_citas_fecha_hora (fecha, hora),
    KEY idx_citas_cliente (id_cliente),
    KEY idx_citas_estado_fecha (estado, fecha),
    CONSTRAINT fk_citas_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes (id_cliente)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: cita_servicios
-- --------------------------------------------------------
CREATE TABLE cita_servicios (
    id_cita_servicio  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_cita           INT UNSIGNED  NOT NULL,
    id_servicio       INT UNSIGNED  NOT NULL,
    precio            DECIMAL(8,2)  NOT NULL,
    duracion_minutos  SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (id_cita_servicio),
    KEY idx_cita_servicios_cita (id_cita),
    KEY idx_cita_servicios_servicio (id_servicio),
    CONSTRAINT fk_cita_servicios_cita
        FOREIGN KEY (id_cita) REFERENCES citas (id_cita)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cita_servicios_servicio
        FOREIGN KEY (id_servicio) REFERENCES servicios (id_servicio)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: intentos_reserva
-- --------------------------------------------------------
CREATE TABLE intentos_reserva (
    id_intento_reserva INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip                 VARCHAR(45)  NOT NULL,
    creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_intento_reserva),
    KEY idx_intentos_reserva_ip_creado (ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabla: gastos
-- --------------------------------------------------------
CREATE TABLE gastos (
    id_gasto       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    fecha          DATE          NOT NULL,
    concepto       VARCHAR(150)  NOT NULL,
    categoria      ENUM('material', 'alquiler', 'suministros', 'cuotas_impuestos', 'otros') NOT NULL,
    importe        DECIMAL(8,2)  NOT NULL,
    enlace_factura VARCHAR(500)  NULL DEFAULT NULL,
    creado_en      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_gasto),
    KEY idx_gastos_fecha (fecha),
    KEY idx_gastos_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Catálogo fijo: días de la semana (1=lunes ... 7=domingo)
-- --------------------------------------------------------
INSERT INTO dias_semana (id_dia_semana, nombre, activo) VALUES
    (1, 'Lunes', 1),
    (2, 'Martes', 1),
    (3, 'Miércoles', 1),
    (4, 'Jueves', 1),
    (5, 'Viernes', 1),
    (6, 'Sábado', 0),
    (7, 'Domingo', 0);
