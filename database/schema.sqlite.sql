CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    correo TEXT NOT NULL UNIQUE,
    clave_hash TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    activo INTEGER NOT NULL DEFAULT 1,
    rol TEXT NOT NULL DEFAULT 'profesional',
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS ajustes (
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    clave TEXT NOT NULL,
    valor TEXT NOT NULL,
    PRIMARY KEY (usuario_id, clave)
);

CREATE TABLE IF NOT EXISTS servicios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    nombre TEXT NOT NULL,
    descripcion TEXT NOT NULL DEFAULT '',
    duracion_min INTEGER NOT NULL CHECK (duracion_min BETWEEN 5 AND 600),
    precio INTEGER NOT NULL DEFAULT 0 CHECK (precio >= 0),
    activo INTEGER NOT NULL DEFAULT 1,
    orden INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS horario_semanal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    dia_semana INTEGER NOT NULL CHECK (dia_semana BETWEEN 1 AND 7),
    hora_inicio TEXT NOT NULL,
    hora_fin TEXT NOT NULL,
    CHECK (hora_inicio < hora_fin)
);

CREATE TABLE IF NOT EXISTS dias_bloqueados (
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    fecha TEXT NOT NULL,
    motivo TEXT NOT NULL DEFAULT '',
    PRIMARY KEY (usuario_id, fecha)
);

CREATE TABLE IF NOT EXISTS clientes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    nombre TEXT NOT NULL,
    correo TEXT NOT NULL,
    telefono TEXT NOT NULL DEFAULT '',
    token TEXT NOT NULL UNIQUE,
    datos_extra TEXT,
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (usuario_id, correo)
);

CREATE TABLE IF NOT EXISTS reservas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    codigo TEXT NOT NULL UNIQUE,
    servicio_id INTEGER NOT NULL REFERENCES servicios(id),
    cliente_id INTEGER NOT NULL REFERENCES clientes(id),
    nombre TEXT NOT NULL DEFAULT '',
    comentario TEXT NOT NULL DEFAULT '',
    respuestas TEXT,
    precio INTEGER,
    descuento TEXT,
    inicio TEXT NOT NULL,
    fin TEXT NOT NULL,
    estado TEXT NOT NULL DEFAULT 'confirmada' CHECK (estado IN ('confirmada', 'cancelada')),
    asistencia TEXT NOT NULL DEFAULT 'pendiente' CHECK (asistencia IN ('pendiente', 'asistio', 'no_asistio')),
    recordatorio_enviado INTEGER NOT NULL DEFAULT 0,
    reprogramaciones INTEGER NOT NULL DEFAULT 0,
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_reservas_inicio ON reservas (usuario_id, inicio, estado);

CREATE TABLE IF NOT EXISTS campos_reserva (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    etiqueta TEXT NOT NULL,
    tipo TEXT NOT NULL,
    opciones TEXT NOT NULL DEFAULT '',
    ayuda TEXT NOT NULL DEFAULT '',
    obligatorio INTEGER NOT NULL DEFAULT 0,
    activo INTEGER NOT NULL DEFAULT 1,
    orden INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS tarjetas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    cliente_id INTEGER NOT NULL UNIQUE REFERENCES clientes(id),
    codigo TEXT NOT NULL UNIQUE,
    sellos INTEGER NOT NULL DEFAULT 0,
    canjes INTEGER NOT NULL DEFAULT 0,
    creada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS intentos_login (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip TEXT NOT NULL,
    momento INTEGER NOT NULL
)
;

CREATE TABLE IF NOT EXISTS descuentos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    nombre TEXT NOT NULL,
    tipo TEXT NOT NULL DEFAULT 'porcentaje' CHECK (tipo IN ('porcentaje', 'monto')),
    valor INTEGER NOT NULL CHECK (valor > 0),
    codigo TEXT NOT NULL DEFAULT '',
    servicio_id INTEGER,
    solo_primera INTEGER NOT NULL DEFAULT 0,
    desde TEXT NOT NULL DEFAULT '',
    hasta TEXT NOT NULL DEFAULT '',
    activo INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS solicitudes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    tipo TEXT NOT NULL,
    mensaje TEXT NOT NULL,
    estado TEXT NOT NULL DEFAULT 'pendiente' CHECK (estado IN ('pendiente', 'atendida')),
    creado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
)