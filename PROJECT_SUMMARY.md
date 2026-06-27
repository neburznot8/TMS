# TMS — Transport Management System

Summary generated from a read-only review of the codebase (PHP + MySQL, no framework — procedural PHP with `mysqli`).

## 1. Project Purpose

TMS is a web-based back-office system for a trucking/freight transport company to manage:

- Fleet (trucks/units) and drivers (operators)
- Freight movements (loads/trips) from origin to destination
- Billing agents and the invoices generated against them
- Warehouses, company profile/compliance data, and internal users/permissions

It is a Spanish-language admin portal (`/TMS`) intended for office staff/admins. A separate, not-included-here mobile portal (`/tms-movil/`) is referenced in the login flow as the intended app for users with the `operador` role — the web portal explicitly blocks `operador` logins and redirects them to the mobile app.

## 2. Main Modules

| Module (`clave`) | Path | Purpose |
|---|---|---|
| `dashboard` | `dashboard.php` | KPI overview: pending/paid invoices, today's movements, movements in progress, recent movements list |
| `movimientos` | `modulos/movimientos/` | Core operational module — create/track freight movements (trips) |
| `facturas` | `modulos/facturas/` | Invoicing — individual, grouped, or factored (factoraje) invoices billed against agents |
| `unidades` | `modulos/unidades/` | Fleet/truck catalog + file attachments (insurance, title, photos, maintenance docs) |
| `operadores` | `modulos/operadores/` | Driver catalog (license, CDL, endorsements) + file attachments |
| `agentes` | `modulos/agentes/` | Billing agents/brokers catalog (individual / grupal / factoria types) |
| `bodegas` | `modulos/bodegas/` | Warehouse catalog |
| `compania` | `modulos/compania/` | Company profile (DOT/MC numbers, EIN, address) + compliance file attachments |
| `usuarios` | `modulos/usuarios/` | User management (admin-only) |
| `permisos` | `modulos/permisos/` | Role/permission management (admin-only) |
| `bitacora` | `modulos/bitacora/` | Audit log viewer (admin-only) |
| `perfil` | `modulos/perfil/` | Current user's own profile |
| `reportes` | `modulos/reportes/` | Reports |

Shared infrastructure:
- `includes/layout.php` / `layout_end.php` — common page chrome (sidebar nav driven by permissions, topbar, modals)
- `includes/api_base.php` — shared API helper base
- `includes/bitacora.php` — audit-log writer (`registrarBitacora()`)
- `includes/403.php` — access-denied page
- `config/db.php` — DB connection + session/permission helpers (`verificarSesion`, `cargarPermisos`, `verificarPermiso`, `puedo`)
- `auth/logout.php` — session teardown

## 3. Folder Structure

```
TMS/
├── assets/            CSS, JS, logo
├── auth/              logout.php
├── config/            db.php (connection + auth/permission helpers)
├── includes/          shared layout, 403 page, audit-log writer, API base
├── modulos/           one folder per module (each typically has index.php,
│                       api.php, form.php, delete.php)
├── uploads/           user-uploaded files, organized per entity:
│                       compania/, movimientos/<id>/, operadores/<id>/, unidades/<id>/
├── dashboard.php       post-login landing page
├── index.php           login page
├── reset_emergencia.php  one-off emergency admin password reset script (see Security note)
└── database*.sql       schema + migrations (see below)
```

Note: there are also a few stray top-level entries literally named `{config,auth,assets...}` and similar — these appear to be leftover artifacts from a brace-expansion shell command that didn't expand (e.g., `mkdir {a,b,c}` run in a shell without brace-expansion support), not real application folders.

## 4. Database Files

| File | Purpose |
|---|---|
| `database.sql` | Full fresh-install schema: `usuarios`, `unidades` (+`unidades_archivos`), `operadores` (+`operadores_archivos`), `agentes`, `bodegas`, `compania` (+`compania_archivos`), `movimientos`, `facturas`, `facturas_movimientos` pivot, and `v_facturas_detalle` view. Already includes the v2/v5 invoicing changes. |
| `database_migration_v2.sql` | Adds multi-type invoicing (`tipo_factura`: individual/grupal/factoraje) and the `facturas_movimientos` pivot table, replacing a single `movimiento_id` FK on `facturas`. |
| `database_migration_v3_permisos.sql` | Adds the role/permission system: `roles`, `modulos`, `rol_permisos` (per-role, per-module ver/crear/editar/eliminar bits), `usuario_roles`, and `v_usuario_permisos` view. Seeds Administrador (full access) and Operador (limited) roles. |
| `database_migration_v4_bitacora.sql` | Adds the `bitacora` audit-log table (tracks crear/editar/eliminar/restaurar/login/logout/file actions with before/after JSON snapshots), plus `deleted_at`/`deleted_by` soft-delete columns on the main entity tables, and the `v_bitacora` view. |
| `database_migration_v5_facturas_movimientos.sql` | Corrective migration fixing the unique key on `facturas_movimientos` (factura_id+movimiento_id instead of movimiento_id+activo) and re-adding FKs if missing. |

## 5. User Roles Identified

Two layers of role logic coexist:

1. **Legacy/base role** — `usuarios.rol` ENUM: `admin` | `operador`.
   - `admin` always gets full access to every active module (hardcoded bypass in `cargarPermisos()`/`puedo()`/`verificarPermiso()`).
   - `operador` is **blocked entirely from the web login** (`index.php` rejects it and points to the `/tms-movil/` app instead).
2. **Granular role/permission system** (post v3 migration) — `roles` + `modulos` + `rol_permisos` + `usuario_roles`:
   - **Administrador** — ver/crear/editar/eliminar = 1 on all modules.
   - **Operador** (granular role, distinct from the legacy enum value) — `ver` only on dashboard, facturas, unidades, operadores, agentes, bodegas; `ver+crear+editar` on movimientos and perfil; no access to usuarios/permisos/bitacora/compania.
   - A user can hold multiple roles; permissions are the max (OR) across all assigned roles per module/action.

Sidebar navigation and page access are both gated by `puedo()`/`verificarPermiso()` per module — `usuarios`, `permisos`, and `bitacora` are additionally hard-restricted in the layout to `usuario_rol === 'admin'`.

## 6. Business Workflows Identified

- **Movement (Movimiento) lifecycle**: a movement is created (assigned an agent, unit/truck, operator/driver, warehouse, origin/destino, fecha, num_caja, servicio, pago_operador) and progresses through status `asignado → en_proceso → finalizado` (or `cancelado`). A `facturado` flag marks whether it has been billed.
- **Invoicing (Factura) lifecycle**: invoices move through `borrador → asignada → en_proceso → pagada` (or `cancelada`). Three billing models, distinguished by agent/invoice `tipo`:
  - **individual** — one invoice per movement.
  - **grupal** — one invoice consolidates multiple movements via the `facturas_movimientos` pivot table.
  - **factoraje** — the agent issues and uploads their own invoice file (`archivo_factoraje`); the system just tracks it against the linked movements.
- **Fleet & driver compliance tracking**: units and operators carry attached documents (insurance, title, license, medical, photos) with typed categories, supporting expiration tracking (e.g., `licencia_vence` on operators).
- **Soft delete & audit trail**: most entities use `activo`/`deleted_at`/`deleted_by` soft deletes rather than hard deletes, and the `bitacora` table logs create/edit/delete/restore/login/logout/file/status-change events with before/after JSON for traceability.
- **Login flow**: only `admin`-tagged users may authenticate on the web portal; `operador`-tagged users are redirected to a separate mobile app, and last-login + a bitácora entry are recorded on successful sign-in.

## Security Notes (observed, not modified)

- `config/db.php` and `reset_emergencia.php` both contain hardcoded plaintext DB credentials directly in source.
- `reset_emergencia.php` is a self-contained emergency password-reset script left in the web root — per its own comments it's meant to be deleted immediately after use, since anyone with HTTP access to it can reset the admin password.
- Several SQL queries (e.g., the login query in `index.php`) build SQL via string interpolation of `clean()`-escaped input rather than parameterized queries — functional but worth noting if hardening is ever in scope.
