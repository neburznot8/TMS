-- ============================================================
--  TMS - Migración: Soporte para 3 tipos de facturación
--  Ejecutar en phpMyAdmin DESPUÉS del database.sql inicial
--  Si es instalación nueva, el database.sql ya incluye esto
-- ============================================================

USE TMS;

-- ─── 1. Agregar tipo de factura a la tabla facturas ─────────
ALTER TABLE facturas
    ADD COLUMN tipo_factura ENUM('individual','grupal','factoraje')
        NOT NULL DEFAULT 'individual'
        AFTER agente_id,
    ADD COLUMN archivo_factoraje VARCHAR(500) NULL
        AFTER notas;

-- Quitar la FK simple de movimiento (la reemplaza la tabla pivote)
ALTER TABLE facturas
    DROP FOREIGN KEY facturas_ibfk_2;

ALTER TABLE facturas
    DROP COLUMN movimiento_id;

-- ─── 2. Tabla pivote facturas ↔ movimientos (para grupal) ───
CREATE TABLE IF NOT EXISTS facturas_movimientos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    factura_id      INT NOT NULL,
    movimiento_id   INT NOT NULL,
    activo          TINYINT(1)  DEFAULT 1,
    created_at      TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_fac_mov (factura_id, movimiento_id),
    FOREIGN KEY (factura_id)    REFERENCES facturas(id)    ON DELETE CASCADE,
    FOREIGN KEY (movimiento_id) REFERENCES movimientos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 3. Vista útil: facturas con sus movimientos ────────────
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
    f.activo,
    a.id        AS agente_id,
    a.nombre    AS agente_nombre,
    a.tipo      AS agente_tipo,
    GROUP_CONCAT(
        CONCAT(m.origen,' → ',m.destino)
        ORDER BY m.fecha
        SEPARATOR ' | '
    )           AS rutas,
    COUNT(fm.movimiento_id) AS num_movimientos
FROM facturas f
LEFT JOIN agentes a            ON f.agente_id = a.id
LEFT JOIN facturas_movimientos fm ON f.id = fm.factura_id AND fm.activo = 1
LEFT JOIN movimientos m        ON fm.movimiento_id = m.id
WHERE f.activo = 1
GROUP BY f.id;
