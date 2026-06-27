-- ============================================================
--  TMS - Migración: Sistema de permisos por módulo
--  Ejecutar en phpMyAdmin DESPUÉS del database.sql
-- ============================================================

USE TMS;

-- ─── 1. Tabla de roles ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS roles (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80)  NOT NULL UNIQUE,
    descripcion VARCHAR(255),
    activo      TINYINT(1)   DEFAULT 1,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Roles base del sistema
INSERT INTO roles (nombre, descripcion) VALUES
    ('Administrador', 'Acceso total al sistema'),
    ('Operador',      'Acceso operativo básico')
ON DUPLICATE KEY UPDATE id=id;

-- ─── 2. Tabla de módulos registrados ──────────────────────────
CREATE TABLE IF NOT EXISTS modulos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    clave       VARCHAR(50)  NOT NULL UNIQUE,
    nombre      VARCHAR(100) NOT NULL,
    icono       VARCHAR(200),
    ruta        VARCHAR(200),
    orden       INT          DEFAULT 0,
    activo      TINYINT(1)   DEFAULT 1
) ENGINE=InnoDB;

-- Módulos del sistema TMS
INSERT INTO modulos (clave, nombre, ruta, orden) VALUES
    ('dashboard',    'Dashboard',       '/TMS/dashboard.php',                        1),
    ('movimientos',  'Movimientos',     '/TMS/modulos/movimientos/index.php',        2),
    ('facturas',     'Facturas',        '/TMS/modulos/facturas/index.php',           3),
    ('unidades',     'Unidades',        '/TMS/modulos/unidades/index.php',           4),
    ('operadores',   'Operadores',      '/TMS/modulos/operadores/index.php',         5),
    ('agentes',      'Agentes',         '/TMS/modulos/agentes/index.php',            6),
    ('bodegas',      'Bodegas',         '/TMS/modulos/bodegas/index.php',            7),
    ('compania',     'Mi Compañía',     '/TMS/modulos/compania/index.php',           8),
    ('usuarios',     'Usuarios',        '/TMS/modulos/usuarios/index.php',           9),
    ('perfil',       'Mi Perfil',       '/TMS/modulos/perfil/index.php',            10)
ON DUPLICATE KEY UPDATE id=id;

-- ─── 3. Tabla pivote: permisos por rol + módulo ───────────────
--  Cada combinación rol+módulo tiene 4 bits de acceso independientes
CREATE TABLE IF NOT EXISTS rol_permisos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    rol_id      INT         NOT NULL,
    modulo_id   INT         NOT NULL,
    puede_ver      TINYINT(1) DEFAULT 0,
    puede_crear    TINYINT(1) DEFAULT 0,
    puede_editar   TINYINT(1) DEFAULT 0,
    puede_eliminar TINYINT(1) DEFAULT 0,
    UNIQUE KEY uq_rol_mod (rol_id, modulo_id),
    FOREIGN KEY (rol_id)    REFERENCES roles(id)   ON DELETE CASCADE,
    FOREIGN KEY (modulo_id) REFERENCES modulos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── 4. Permisos por defecto ──────────────────────────────────

-- Administrador: acceso total a todo
INSERT INTO rol_permisos (rol_id, modulo_id, puede_ver, puede_crear, puede_editar, puede_eliminar)
SELECT
    (SELECT id FROM roles WHERE nombre='Administrador'),
    m.id, 1, 1, 1, 1
FROM modulos m
ON DUPLICATE KEY UPDATE puede_ver=1, puede_crear=1, puede_editar=1, puede_eliminar=1;

-- Operador: puede ver y crear movimientos, ver catálogos, sin acceso a usuarios ni compañía
INSERT INTO rol_permisos (rol_id, modulo_id, puede_ver, puede_crear, puede_editar, puede_eliminar)
VALUES
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='dashboard'),   1, 0, 0, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='movimientos'), 1, 1, 1, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='facturas'),    1, 0, 0, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='unidades'),    1, 0, 0, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='operadores'),  1, 0, 0, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='agentes'),     1, 0, 0, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='bodegas'),     1, 0, 0, 0),
    ((SELECT id FROM roles WHERE nombre='Operador'), (SELECT id FROM modulos WHERE clave='perfil'),      1, 1, 1, 0)
ON DUPLICATE KEY UPDATE puede_ver=VALUES(puede_ver), puede_crear=VALUES(puede_crear),
    puede_editar=VALUES(puede_editar), puede_eliminar=VALUES(puede_eliminar);

-- ─── 5. Tabla pivote: roles asignados a cada usuario ─────────
CREATE TABLE IF NOT EXISTS usuario_roles (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    rol_id     INT NOT NULL,
    UNIQUE KEY uq_usr_rol (usuario_id, rol_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (rol_id)     REFERENCES roles(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- Asignar rol admin al usuario admin existente
INSERT IGNORE INTO usuario_roles (usuario_id, rol_id)
SELECT u.id, r.id FROM usuarios u, roles r
WHERE u.usuario='admin' AND r.nombre='Administrador';

-- ─── 6. Vista útil: permisos efectivos por usuario ────────────
CREATE OR REPLACE VIEW v_usuario_permisos AS
SELECT
    u.id        AS usuario_id,
    u.nombre    AS usuario_nombre,
    u.rol       AS usuario_rol_legacy,
    r.nombre    AS rol_nombre,
    m.clave     AS modulo_clave,
    m.nombre    AS modulo_nombre,
    m.ruta      AS modulo_ruta,
    m.orden     AS modulo_orden,
    rp.puede_ver,
    rp.puede_crear,
    rp.puede_editar,
    rp.puede_eliminar
FROM usuarios u
JOIN usuario_roles ur  ON ur.usuario_id = u.id
JOIN roles r           ON r.id = ur.rol_id AND r.activo = 1
JOIN rol_permisos rp   ON rp.rol_id = r.id
JOIN modulos m         ON m.id = rp.modulo_id AND m.activo = 1
WHERE u.activo = 1
ORDER BY u.id, m.orden;
