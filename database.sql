-- ============================================================
--  TMS - Transport Management System  v2
--  Script completo — ejecutar en phpMyAdmin (instalación nueva)
-- ============================================================

CREATE DATABASE IF NOT EXISTS TMS CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE TMS;

-- ─── USUARIOS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS usuarios (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(150)  NOT NULL,
    usuario      VARCHAR(80)   NOT NULL UNIQUE,
    password     VARCHAR(255)  NOT NULL,
    rol          ENUM('admin','operador') DEFAULT 'operador',
    activo       TINYINT(1)    DEFAULT 1,
    ultimo_login DATETIME      NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO usuarios (nombre, usuario, password, rol)
VALUES ('Administrador', 'admin',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE id=id;

-- ─── UNIDADES ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS unidades (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    numero   VARCHAR(60)  NOT NULL,
    marca    VARCHAR(100),
    modelo   VARCHAR(100),
    anio     YEAR,
    placas   VARCHAR(40),
    vin      VARCHAR(60),
    color    VARCHAR(60),
    status   ENUM('activa','mantenimiento','inactiva') DEFAULT 'activa',
    notas    TEXT,
    activo   TINYINT(1)   DEFAULT 1,
    created_at TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP  DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS unidades_archivos (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    unidad_id      INT NOT NULL,
    tipo           ENUM('aseguranza','titulo','foto','mantenimiento','otro') DEFAULT 'otro',
    nombre_orig    VARCHAR(255),
    nombre_archivo VARCHAR(255),
    ruta           VARCHAR(500),
    activo         TINYINT(1) DEFAULT 1,
    created_at     TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unidad_id) REFERENCES unidades(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── OPERADORES ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS operadores (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(200) NOT NULL,
    telefono        VARCHAR(40),
    email           VARCHAR(200),
    direccion       TEXT,
    ciudad          VARCHAR(100),
    estado          VARCHAR(80),
    licencia_num    VARCHAR(100),
    licencia_estado VARCHAR(80),
    licencia_vence  DATE,
    cdl             TINYINT(1)   DEFAULT 0,
    endorsements    VARCHAR(200),
    foto_ruta       VARCHAR(500),
    notas           TEXT,
    activo          TINYINT(1)   DEFAULT 1,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS operadores_archivos (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    operador_id    INT NOT NULL,
    tipo           ENUM('licencia','medico','foto','otro') DEFAULT 'otro',
    nombre_orig    VARCHAR(255),
    nombre_archivo VARCHAR(255),
    ruta           VARCHAR(500),
    activo         TINYINT(1) DEFAULT 1,
    created_at     TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (operador_id) REFERENCES operadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── AGENTES ──────────────────────────────────────────────
--  individual = factura por cada movimiento
--  grupal     = factura consolidada de varios movimientos
--  factoria   = el agente emite su propia factura (factoraje)
CREATE TABLE IF NOT EXISTS agentes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    tipo            ENUM('individual','grupal','factoria') NOT NULL DEFAULT 'individual',
    nombre          VARCHAR(200) NOT NULL,
    direccion       TEXT,
    ciudad          VARCHAR(100),
    estado          VARCHAR(80),
    cp              VARCHAR(20),
    telefono        VARCHAR(40),
    email           VARCHAR(200),
    mc              VARCHAR(80),
    rfc             VARCHAR(40),
    ein             VARCHAR(40),
    contacto_nombre VARCHAR(200),
    contacto_email  VARCHAR(200),
    contacto_tel    VARCHAR(40),
    notas           TEXT,
    activo          TINYINT(1)   DEFAULT 1,
    created_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── BODEGAS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bodegas (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(200) NOT NULL,
    direccion  TEXT,
    ciudad     VARCHAR(100),
    estado     VARCHAR(80),
    cp         VARCHAR(20),
    telefono   VARCHAR(40),
    notas      TEXT,
    activo     TINYINT(1)   DEFAULT 1,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── COMPANIA ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS compania (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(200),
    direccion  TEXT,
    ciudad     VARCHAR(100),
    estado     VARCHAR(80),
    cp         VARCHAR(20),
    telefono   VARCHAR(40),
    email      VARCHAR(200),
    tx_dot     VARCHAR(80),
    us_dot     VARCHAR(80),
    mc         VARCHAR(80),
    ein        VARCHAR(40),
    activo     TINYINT(1)   DEFAULT 1,
    updated_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS compania_archivos (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    compania_id    INT NOT NULL,
    tipo           ENUM('aseguranza','permiso','otro') DEFAULT 'otro',
    nombre_orig    VARCHAR(255),
    nombre_archivo VARCHAR(255),
    ruta           VARCHAR(500),
    activo         TINYINT(1) DEFAULT 1,
    created_at     TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (compania_id) REFERENCES compania(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO compania (nombre) VALUES ('Mi Empresa de Transporte')
ON DUPLICATE KEY UPDATE id=id;

-- ─── MOVIMIENTOS ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS movimientos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    agente_id       INT,
    unidad_id       INT,
    operador_id     INT,
    bodega_id       INT,
    fecha           DATE,
    num_caja        VARCHAR(80),
    origen          VARCHAR(200),
    destino         VARCHAR(200),
    referencia      VARCHAR(150),
    comentario      TEXT,
    pago_operador   DECIMAL(10,2) DEFAULT 0.00,
    servicio        VARCHAR(200),
    bol_intercambio VARCHAR(150),
    confirmacion    VARCHAR(150),
    status          ENUM('asignado','en_proceso','finalizado','cancelado') DEFAULT 'asignado',
    finalizado      TINYINT(1)    DEFAULT 0,
    facturado       TINYINT(1)    DEFAULT 0,
    activo          TINYINT(1)    DEFAULT 1,
    created_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agente_id)   REFERENCES agentes(id)    ON DELETE SET NULL,
    FOREIGN KEY (unidad_id)   REFERENCES unidades(id)   ON DELETE SET NULL,
    FOREIGN KEY (operador_id) REFERENCES operadores(id) ON DELETE SET NULL,
    FOREIGN KEY (bodega_id)   REFERENCES bodegas(id)    ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─── FACTURAS ─────────────────────────────────────────────
--  tipo_factura refleja la lógica del agente:
--    individual → 1 factura : 1 movimiento
--    grupal     → 1 factura : N movimientos (via tabla pivote)
--    factoraje  → el agente sube su propia factura (archivo adjunto)
CREATE TABLE IF NOT EXISTS facturas (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    folio             VARCHAR(60)   UNIQUE,
    agente_id         INT,
    tipo_factura      ENUM('individual','grupal','factoraje') NOT NULL DEFAULT 'individual',
    monto             DECIMAL(10,2) DEFAULT 0.00,
    status            ENUM('borrador','asignada','en_proceso','pagada','cancelada') DEFAULT 'borrador',
    fecha_emision     DATE,
    fecha_vence       DATE,
    fecha_pago        DATE,
    notas             TEXT,
    archivo_factoraje VARCHAR(500)  NULL,
    activo            TINYINT(1)    DEFAULT 1,
    created_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agente_id) REFERENCES agentes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─── FACTURAS ↔ MOVIMIENTOS (tabla pivote) ────────────────
--  individual: 1 registro    grupal: N registros    factoraje: N registros
CREATE TABLE IF NOT EXISTS facturas_movimientos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    factura_id    INT NOT NULL,
    movimiento_id INT NOT NULL,
    activo        TINYINT(1) DEFAULT 1,
    created_at    TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fac_mov (factura_id, movimiento_id),
    FOREIGN KEY (factura_id)    REFERENCES facturas(id)    ON DELETE CASCADE,
    FOREIGN KEY (movimiento_id) REFERENCES movimientos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── VISTA: facturas con detalle completo ─────────────────
CREATE OR REPLACE VIEW v_facturas_detalle AS
SELECT
    f.id,
    f.folio,
    f.tipo_factura,
    f.status,
    f.monto,
    f.fecha_emision,
    f.fecha_vence,
    f.fecha_pago,
    f.archivo_factoraje,
    f.activo,
    a.id     AS agente_id,
    a.nombre AS agente_nombre,
    a.tipo   AS agente_tipo,
    GROUP_CONCAT(
        CONCAT(m.origen,' → ',m.destino)
        ORDER BY m.fecha SEPARATOR ' | '
    ) AS rutas,
    COUNT(fm.movimiento_id) AS num_movimientos
FROM facturas f
LEFT JOIN agentes a               ON f.agente_id = a.id
LEFT JOIN facturas_movimientos fm ON f.id = fm.factura_id AND fm.activo = 1
LEFT JOIN movimientos m           ON fm.movimiento_id = m.id
WHERE f.activo = 1
GROUP BY f.id;
