-- INETEC: esquema de base de datos (MySQL 5.7+ / MariaDB 10.3+)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS sedes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  direccion VARCHAR(255) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cursos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  duracion_meses SMALLINT UNSIGNED NOT NULL DEFAULT 12,
  matricula_base DECIMAL(12,2) NOT NULL DEFAULT 0,
  mensualidad_base DECIMAL(12,2) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permisos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  clave VARCHAR(60) NOT NULL UNIQUE,
  descripcion VARCHAR(255) NOT NULL,
  grupo VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rol_permisos (
  rol_id INT UNSIGNED NOT NULL,
  permiso_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (rol_id, permiso_id),
  FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permiso_id) REFERENCES permisos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  usuario VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(150) NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol_id INT UNSIGNED NOT NULL,
  sede_id INT UNSIGNED NULL COMMENT 'NULL = todas las sedes',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rol_id) REFERENCES roles(id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS estudiantes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  cedula VARCHAR(30) NOT NULL UNIQUE,
  fecha_nacimiento DATE NULL,
  email VARCHAR(150) NULL,
  telefono1 VARCHAR(30) NULL,
  telefono2 VARCHAR(30) NULL,
  provincia VARCHAR(60) NULL,
  canton VARCHAR(80) NULL,
  distrito VARCHAR(80) NULL,
  direccion VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY idx_nombre (nombre),
  FOREIGN KEY (created_by) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS matriculas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT UNSIGNED NOT NULL,
  curso_id INT UNSIGNED NOT NULL,
  sede_id INT UNSIGNED NOT NULL,
  modalidad ENUM('presencial','virtual') NOT NULL DEFAULT 'presencial',
  fecha_matricula DATE NOT NULL,
  monto_matricula DECIMAL(12,2) NOT NULL DEFAULT 0,
  descuento_matricula DECIMAL(12,2) NOT NULL DEFAULT 0,
  mensualidad DECIMAL(12,2) NOT NULL DEFAULT 0,
  descuento_mensualidad DECIMAL(12,2) NOT NULL DEFAULT 0,
  cantidad_cuotas SMALLINT UNSIGNED NOT NULL DEFAULT 12,
  primer_vencimiento DATE NOT NULL,
  estado ENUM('activa','finalizada','retirada') NOT NULL DEFAULT 'activa',
  observaciones TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id),
  FOREIGN KEY (curso_id) REFERENCES cursos(id),
  FOREIGN KEY (sede_id) REFERENCES sedes(id),
  FOREIGN KEY (created_by) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cuotas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  matricula_id INT UNSIGNED NOT NULL,
  numero SMALLINT UNSIGNED NOT NULL COMMENT '0 = matrícula',
  concepto VARCHAR(80) NOT NULL,
  fecha_vencimiento DATE NOT NULL,
  monto DECIMAL(12,2) NOT NULL,
  pagado DECIMAL(12,2) NOT NULL DEFAULT 0,
  estado ENUM('pendiente','pagada','anulada') NOT NULL DEFAULT 'pendiente',
  pagada_en DATETIME NULL,
  KEY idx_estado_venc (estado, fecha_vencimiento),
  UNIQUE KEY uq_matricula_numero (matricula_id, numero),
  FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cuota_id INT UNSIGNED NOT NULL,
  monto DECIMAL(12,2) NOT NULL COMMENT 'abono al principal de la cuota',
  interes DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'interés moratorio cobrado',
  fecha_pago DATE NOT NULL,
  metodo VARCHAR(40) NOT NULL,
  referencia VARCHAR(120) NULL,
  comprobante_archivo VARCHAR(255) NULL,
  comprobante_nombre VARCHAR(255) NULL,
  observaciones VARCHAR(255) NULL,
  registrado_por INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  anulado TINYINT(1) NOT NULL DEFAULT 0,
  anulado_por INT UNSIGNED NULL,
  anulado_en DATETIME NULL,
  motivo_anulacion VARCHAR(255) NULL,
  KEY idx_fecha (fecha_pago),
  FOREIGN KEY (cuota_id) REFERENCES cuotas(id),
  FOREIGN KEY (registrado_por) REFERENCES usuarios(id) ON DELETE SET NULL,
  FOREIGN KEY (anulado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gestiones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT UNSIGNED NOT NULL,
  matricula_id INT UNSIGNED NULL,
  area ENUM('matricula','cobro') NOT NULL,
  canal VARCHAR(40) NOT NULL,
  resultado VARCHAR(60) NULL,
  nota TEXT NOT NULL,
  usuario_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_est (estudiante_id, created_at),
  KEY idx_fecha (created_at),
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id),
  FOREIGN KEY (matricula_id) REFERENCES matriculas(id) ON DELETE SET NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS correos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT UNSIGNED NULL,
  cuota_id INT UNSIGNED NULL,
  tipo VARCHAR(40) NOT NULL,
  destinatario VARCHAR(150) NOT NULL,
  asunto VARCHAR(255) NOT NULL,
  estado ENUM('enviado','error') NOT NULL,
  error VARCHAR(500) NULL,
  usuario_id INT UNSIGNED NULL COMMENT 'NULL = automático (cron)',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_est_tipo (estudiante_id, tipo, created_at),
  KEY idx_cuota (cuota_id, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NULL,
  usuario_nombre VARCHAR(120) NULL,
  accion VARCHAR(60) NOT NULL,
  entidad VARCHAR(40) NOT NULL,
  entidad_id INT UNSIGNED NULL,
  descripcion VARCHAR(500) NOT NULL,
  cambios JSON NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_fecha (created_at),
  KEY idx_entidad (entidad, entidad_id),
  KEY idx_usuario (usuario_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS configuracion (
  clave VARCHAR(60) PRIMARY KEY,
  valor TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Permisos
INSERT IGNORE INTO permisos (clave, descripcion, grupo) VALUES
('dashboard.ver','Ver panel general con totales','Panel'),
('estudiantes.ver','Ver estudiantes y sus fichas','Matrícula'),
('matricula.crear','Matricular estudiantes','Matrícula'),
('matricula.editar','Editar estudiantes y matrículas','Matrícula'),
('gestiones.crear','Anotar gestiones','Matrícula'),
('cobros.ver','Ver gestiones de cobro y morosidad','Cobros'),
('pagos.registrar','Registrar pagos y subir comprobantes','Cobros'),
('pagos.anular','Anular pagos','Cobros'),
('correos.enviar','Enviar correos de cobro','Cobros'),
('reportes.exportar','Ver y exportar reportes a Excel','Reportes'),
('auditoria.ver','Ver bitácora de auditoría (quién hizo qué)','Administración'),
('usuarios.admin','Administrar usuarios','Administración'),
('roles.admin','Administrar roles y permisos','Administración'),
('catalogos.admin','Administrar sedes y cursos','Administración'),
('config.admin','Cambiar configuración (interés, correo)','Administración');

INSERT IGNORE INTO roles (id, nombre, descripcion) VALUES
(1,'Administrador','Acceso total'),
(2,'Matrícula','Matricula estudiantes y anota gestiones'),
(3,'Cobros','Gestiona cobros, registra pagos y envía recordatorios');

INSERT IGNORE INTO rol_permisos (rol_id, permiso_id) SELECT 1, id FROM permisos;
INSERT IGNORE INTO rol_permisos (rol_id, permiso_id) SELECT 2, id FROM permisos WHERE clave IN
 ('estudiantes.ver','matricula.crear','matricula.editar','gestiones.crear');
INSERT IGNORE INTO rol_permisos (rol_id, permiso_id) SELECT 3, id FROM permisos WHERE clave IN
 ('estudiantes.ver','gestiones.crear','cobros.ver','pagos.registrar','correos.enviar');

INSERT IGNORE INTO configuracion (clave, valor) VALUES
('institucion_nombre','INETEC'),
('moneda','₡'),
('mora_tasa_mensual','2'),
('mora_dias_gracia','3'),
('recordatorio_dias_antes','3'),
('recordatorio_auto_mora','1'),
('recordatorio_mora_cada_dias','7'),
('correo_remitente',''),
('correo_remitente_nombre','INETEC'),
('smtp_host',''),
('smtp_puerto','465'),
('smtp_seguridad','ssl'),
('smtp_usuario',''),
('smtp_clave',''),
('plantilla_recordatorio_asunto','Recordatorio de pago - {institucion}'),
('plantilla_recordatorio_cuerpo','Hola {nombre},\n\nLe recordamos que su {concepto} del curso {curso} por {monto} vence el {vencimiento}.\n\nSi ya realizó el pago, por favor envíenos el comprobante.\n\nSaludos,\n{institucion}'),
('plantilla_cobro_asunto','Aviso de pago pendiente - {institucion}'),
('plantilla_cobro_cuerpo','Hola {nombre},\n\nSegún nuestros registros tiene {cuotas} cuota(s) pendiente(s) con {dias} día(s) de atraso.\n\nSaldo pendiente: {saldo}\nInterés moratorio: {interes}\nTotal a pagar: {total}\n\nSi ya realizó el pago, por favor envíenos el comprobante para aplicarlo.\n\nSaludos,\n{institucion}');

INSERT IGNORE INTO sedes (id, nombre) VALUES (1, 'Sede Central');
INSERT IGNORE INTO configuracion (clave, valor) VALUES ('comprobante_obligatorio','1'), ('correo_copia_admin','');
