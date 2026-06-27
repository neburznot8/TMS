-- ============================================================
--  TMS - Migración v4: Bitácora de auditoría + recuperación
--  Ejecutar en phpMyAdmin
-- ============================================================

USE TMS;

-- ─── 1. Tabla de bitácora general ────────────────────────────
--  Registra TODA acción importante del sistema
--  json_antes / json_despues guardan el registro completo
--  para poder ver exactamente qué cambió campo por campo
CREATE TABLE IF NOT EXISTS bitacora (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT          NULL,
    usuario_nombre VARCHAR(150) NULL,
    modulo        VARCHAR(80)  NOT NULL,
    accion        ENUM('crear','editar','eliminar','restaurar','ver','login','logout','subir_archivo','eliminar_archivo','cambio_status') NOT NULL,
    tabla         VARCHAR(80)  NULL,
    registro_id   INT          NULL,
    descripcion   TEXT         NULL,
    json_antes    LONGTEXT     NULL,
    json_despues  LONGTEXT     NULL,
    ip            VARCHAR(45)  NULL,
    user_agent    VARCHAR(500) NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_modulo     (modulo),
    INDEX idx_tabla_id   (tabla, registro_id),
    INDEX idx_usuario    (usuario_id),
    INDEX idx_accion     (accion),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- ─── 2. Columna deleted_at en tablas principales ─────────────
--  Para baja lógica con timestamp y usuario que eliminó
ALTER TABLE unidades          ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE unidades          ADD COLUMN IF NOT EXISTS deleted_by INT NULL;
ALTER TABLE unidades_archivos ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE unidades_archivos ADD COLUMN IF NOT EXISTS deleted_by INT NULL;

ALTER TABLE operadores          ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE operadores          ADD COLUMN IF NOT EXISTS deleted_by INT NULL;
ALTER TABLE operadores_archivos ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE operadores_archivos ADD COLUMN IF NOT EXISTS deleted_by INT NULL;

ALTER TABLE agentes ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE agentes ADD COLUMN IF NOT EXISTS deleted_by INT NULL;

ALTER TABLE bodegas ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE bodegas ADD COLUMN IF NOT EXISTS deleted_by INT NULL;

ALTER TABLE movimientos ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE movimientos ADD COLUMN IF NOT EXISTS deleted_by INT NULL;

ALTER TABLE facturas ADD COLUMN IF NOT EXISTS deleted_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE facturas ADD COLUMN IF NOT EXISTS deleted_by INT NULL;

-- ─── 3. Vista de bitácora enriquecida ─────────────────────────
CREATE OR REPLACE VIEW v_bitacora AS
SELECT
    b.id,
    b.created_at,
    b.usuario_nombre,
    b.modulo,
    b.accion,
    b.tabla,
    b.registro_id,
    b.descripcion,
    b.json_antes,
    b.json_despues,
    b.ip,
    CASE b.accion
        WHEN 'crear'           THEN 'success'
        WHEN 'editar'          THEN 'warning'
        WHEN 'eliminar'        THEN 'danger'
        WHEN 'restaurar'       THEN 'info'
        WHEN 'cambio_status'   THEN 'warning'
        WHEN 'subir_archivo'   THEN 'info'
        WHEN 'eliminar_archivo'THEN 'danger'
        WHEN 'login'           THEN 'success'
        WHEN 'logout'          THEN 'secondary'
        ELSE 'secondary'
    END AS accion_color
FROM bitacora b
ORDER BY b.created_at DESC;
