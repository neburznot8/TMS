-- ================================================================
--  TMS — Migración v7: Tablas exclusivas del portal móvil
--  Base de datos: TMS
--  Fecha: 2026-06-27
--
--  Estas tablas pueden ya existir en producción (se crearon
--  manualmente). IF NOT EXISTS hace que sea seguro re-ejecutar.
-- ================================================================

USE TMS;

-- ---------------------------------------------------------------
--  TABLA: movimientos_intercambios
--  Fotos y PDFs subidos por el operador desde tms-movil.
--  Cada registro es un archivo vinculado a un movimiento.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movimientos_intercambios (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    movimiento_id   INT UNSIGNED    NOT NULL,
    usuario_id      INT UNSIGNED,
    usuario_nombre  VARCHAR(100),
    tipo            ENUM('foto','pdf') NOT NULL DEFAULT 'foto',
    nombre_orig     VARCHAR(255),
    nombre_archivo  VARCHAR(255),
    ruta            VARCHAR(500),
    notas           TEXT,
    activo          TINYINT(1)      NOT NULL DEFAULT 1,
    deleted_at      DATETIME,
    deleted_by      INT UNSIGNED,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_intercambio_movimiento
        FOREIGN KEY (movimiento_id) REFERENCES movimientos(id) ON DELETE RESTRICT,
    INDEX idx_movimiento_id (movimiento_id),
    INDEX idx_activo        (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
--  TABLA: gastos_operador
--  Gastos de campo registrados por el operador (diesel,
--  reparaciones, casetas, etc.). Comprobante opcional.
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS gastos_operador (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    operador_id     INT UNSIGNED    NOT NULL,
    usuario_id      INT UNSIGNED,
    fecha           DATE            NOT NULL,
    semana_inicio   DATE,
    semana_fin      DATE,
    tipo_gasto      VARCHAR(50)     NOT NULL,
    monto           DECIMAL(10,2)   NOT NULL,
    descripcion     TEXT,
    comprobante     VARCHAR(500),
    activo          TINYINT(1)      NOT NULL DEFAULT 1,
    deleted_at      DATETIME,
    deleted_by      INT UNSIGNED,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_gasto_operador
        FOREIGN KEY (operador_id) REFERENCES operadores(id) ON DELETE RESTRICT,
    INDEX idx_operador_id   (operador_id),
    INDEX idx_fecha         (fecha),
    INDEX idx_semana        (semana_inicio, semana_fin),
    INDEX idx_activo        (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
--  VERIFICACIÓN — Ejecutar para confirmar que se crearon
-- ---------------------------------------------------------------
SELECT TABLE_NAME, ENGINE, TABLE_ROWS, CREATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'TMS'
  AND TABLE_NAME IN ('movimientos_intercambios', 'gastos_operador');
