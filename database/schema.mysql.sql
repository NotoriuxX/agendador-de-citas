CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(190) NOT NULL UNIQUE,
    clave_hash VARCHAR(255) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    rol VARCHAR(20) NOT NULL DEFAULT 'profesional',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ajustes (
    usuario_id INT NOT NULL,
    clave VARCHAR(64) NOT NULL,
    valor TEXT NOT NULL,
    PRIMARY KEY (usuario_id, clave),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NOT NULL,
    duracion_min INT NOT NULL,
    precio INT NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    orden INT NOT NULL DEFAULT 0,
    CHECK (duracion_min BETWEEN 5 AND 600),
    CHECK (precio >= 0),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS horario_semanal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    dia_semana TINYINT NOT NULL,
    hora_inicio CHAR(5) NOT NULL,
    hora_fin CHAR(5) NOT NULL,
    CHECK (dia_semana BETWEEN 1 AND 7),
    CHECK (hora_inicio < hora_fin),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dias_bloqueados (
    usuario_id INT NOT NULL,
    fecha CHAR(10) NOT NULL,
    motivo VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (usuario_id, fecha),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    correo VARCHAR(190) NOT NULL,
    telefono VARCHAR(30) NOT NULL DEFAULT '',
    token CHAR(32) NOT NULL UNIQUE,
    datos_extra TEXT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cliente (usuario_id, correo),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    codigo CHAR(16) NOT NULL UNIQUE,
    servicio_id INT NOT NULL,
    cliente_id INT NOT NULL,
    nombre VARCHAR(150) NOT NULL DEFAULT '',
    comentario TEXT NOT NULL,
    respuestas TEXT NULL,
    precio INT NULL,
    descuento TEXT NULL,
    inicio CHAR(19) NOT NULL,
    fin CHAR(19) NOT NULL,
    estado VARCHAR(12) NOT NULL DEFAULT 'confirmada',
    asistencia VARCHAR(12) NOT NULL DEFAULT 'pendiente',
    recordatorio_enviado TINYINT(1) NOT NULL DEFAULT 0,
    reprogramaciones INT NOT NULL DEFAULT 0,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_reservas_inicio (usuario_id, inicio, estado),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (servicio_id) REFERENCES servicios(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS campos_reserva (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    etiqueta VARCHAR(150) NOT NULL,
    tipo VARCHAR(20) NOT NULL,
    opciones TEXT NOT NULL,
    ayuda VARCHAR(255) NOT NULL DEFAULT '',
    obligatorio TINYINT(1) NOT NULL DEFAULT 0,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    orden INT NOT NULL DEFAULT 0,
    INDEX idx_campos_usuario (usuario_id, orden),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tarjetas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    cliente_id INT NOT NULL UNIQUE,
    codigo CHAR(16) NOT NULL UNIQUE,
    sellos INT NOT NULL DEFAULT 0,
    canjes INT NOT NULL DEFAULT 0,
    creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (cliente_id) REFERENCES clientes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS intentos_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    momento INT NOT NULL,
    INDEX idx_intentos (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
;

CREATE TABLE IF NOT EXISTS descuentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    tipo VARCHAR(12) NOT NULL DEFAULT 'porcentaje',
    valor INT NOT NULL,
    codigo VARCHAR(40) NOT NULL DEFAULT '',
    servicio_id INT NULL,
    solo_primera TINYINT(1) NOT NULL DEFAULT 0,
    desde CHAR(10) NOT NULL DEFAULT '',
    hasta CHAR(10) NOT NULL DEFAULT '',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    INDEX idx_descuentos_usuario (usuario_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS solicitudes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tipo VARCHAR(30) NOT NULL,
    mensaje TEXT NOT NULL,
    estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4