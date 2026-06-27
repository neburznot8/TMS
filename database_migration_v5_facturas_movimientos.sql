-- ============================================================
--  TMS - Migración v5: Corrección tabla facturas_movimientos
--  
--  SITUACIÓN: Si ejecutaste el CREATE TABLE con 
--  UNIQUE KEY uq_movimiento_activo (movimiento_id, activo)
--  esta migración lo corrige para que quede consistente.
--
--  Ejecutar SOLO si ya tienes la tabla creada.
--  Si vas a instalar desde cero, usa database.sql directamente.
-- ============================================================

USE TMS;

-- Paso 1: Eliminar la llave única incorrecta si existe
ALTER TABLE facturas_movimientos 
    DROP INDEX IF EXISTS uq_movimiento_activo;

-- Paso 2: Agregar la llave única correcta si no existe
-- (factura_id + movimiento_id = una factura no puede tener el mismo movimiento dos veces)
ALTER TABLE facturas_movimientos 
    ADD UNIQUE KEY IF NOT EXISTS uq_fac_mov (factura_id, movimiento_id);

-- Paso 3: Agregar FKs si no existen (puede fallar si ya existen, es normal)
ALTER TABLE facturas_movimientos 
    ADD CONSTRAINT IF NOT EXISTS fk_fm_factura 
    FOREIGN KEY (factura_id) REFERENCES facturas(id) ON DELETE CASCADE;

ALTER TABLE facturas_movimientos 
    ADD CONSTRAINT IF NOT EXISTS fk_fm_movimiento 
    FOREIGN KEY (movimiento_id) REFERENCES movimientos(id) ON DELETE CASCADE;

-- Verificación: muestra la estructura final
SHOW CREATE TABLE facturas_movimientos;
