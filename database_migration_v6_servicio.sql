-- Migration v6: movimientos.servicio VARCHAR
-- servicio stores a service type description (e.g. "Cross-dock", "LTL", "FTL"),
-- not a dollar amount. Changing from DECIMAL(10,2) to VARCHAR(100).
-- Existing numeric values (e.g. 0.00) are converted to their string representation.

ALTER TABLE movimientos MODIFY COLUMN servicio VARCHAR(100) NOT NULL DEFAULT '';
