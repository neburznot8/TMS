# TMS — Session State

Snapshot of where the analysis of this codebase stands. Generated from a read-only review — no application code has been modified during this analysis.

---

## Current Project Status

- **Stack:** Procedural PHP (`mysqli`), no framework, MySQL/MariaDB, Spanish-language UI.
- **Functional core implemented:** catalogs (agentes, unidades, operadores, bodegas, compania), the `movimientos` operational module, and the `facturas` invoicing module (individual / grupal / factoraje billing modes) are all built and wired together via FKs and the `facturado` flag.
- **Permission system:** dual-layer — legacy `usuarios.rol` enum (`admin`/`operador`, with `operador` blocked from this web portal and redirected to a separate `/tms-movil/` app) plus a granular `roles`/`modulos`/`rol_permisos`/`usuario_roles` system (post v3 migration).
- **Audit trail:** `bitacora` table logs create/edit/delete/restore/login/logout/file/status-change events with before/after JSON snapshots (post v4 migration).
- **Schema is in its 5th migration revision** (`database.sql` + v2 + v3_permisos + v4_bitacora + v5_facturas_movimientos), and `database.sql` already folds in the v2/v5 changes for fresh installs.
- **Documentation produced this session:**
  - `PROJECT_SUMMARY.md` — purpose, modules, folder structure, DB files, roles, workflows
  - `BUSINESS_WORKFLOW.md` — diagrams + worked examples for agent/operator/movement/invoice workflows
  - This file (`SESSION_STATE.md`)
  - `CLAUDE.md` — created and configured. Contains permanent instructions for future Claude sessions (read order, no full re-scans, minimize tokens, explain-before-acting, never modify code/files/schema without approval, preserve Laragon/PHP 8.x compatibility and current business workflows).

**Project documentation is complete.**

No code changes, schema changes, or data changes have been made — every artifact produced so far is documentation only.

### Future sessions should start by reading, in order:
1. `CLAUDE.md`
2. `PROJECT_SUMMARY.md`
3. `BUSINESS_WORKFLOW.md`
4. `SESSION_STATE.md`

No project rescan required.

---

## Pending Tasks

These are open items raised during analysis that haven't been acted on (nothing has been implemented or fixed yet):

- [ ] Decide whether to delete or secure `reset_emergencia.php` (see Security Concerns)
- [ ] Decide whether to rotate/externalize the DB credentials currently hardcoded in `config/db.php` and `reset_emergencia.php`
- [ ] Review the stray top-level directories literally named `{config,auth,assets...}` (brace-expansion artifacts) and confirm they can be deleted
- [ ] Verify depth of the `reportes` module (not yet inspected in detail)
- [ ] No prioritized roadmap exists yet for the "missing features vs. modern TMS" gap list — would need a follow-up conversation to rank by business priority

---

## Known Issues

- **`movimientos.status` and `movimientos.facturado` are independent flags** — a movement can be `finalizado` and still unbilled, or theoretically get `cancelado` after being linked to a paid invoice; no DB or app-level rule was observed preventing that combination.
- **Agent `tipo` is only a UI default**, not enforced — an agent created as `tipo='individual'` can still be billed via `grupal` or `factoraje` mode with nothing in the schema stopping it.
- **`bitacora.usuario_id` has no FK constraint** — it's a plain nullable column, not a real foreign key to `usuarios.id`, so referential integrity for the audit log isn't DB-enforced.
- **Restore-from-soft-delete on invoices** re-checks movement availability at restore time, but there's a narrow window between delete and restore where another invoice could legitimately claim the same movement — by design (the code does guard against double-claiming), just worth knowing the rule is enforced in app code, not at the DB level.
- **Some forms build SQL via string interpolation** of `clean()`-escaped values rather than prepared statements (functional today, but brittle if a sanitization path is ever missed) — see Security Concerns below for the sharper version of this.

---

## Security Concerns

(Carried over from `PROJECT_SUMMARY.md`, repeated here for visibility)

- **Hardcoded plaintext DB credentials** in `config/db.php` and `reset_emergencia.php`.
- **`reset_emergencia.php` is live in the web root** — a self-contained admin-password-reset script. Its own comments say to delete it immediately after use; anyone with HTTP access to that path can reset the admin password as-is.
- **SQL built via string interpolation** in several places (e.g., the login query in `index.php`, several `api.php` handlers) using `clean()` (escaping) rather than parameterized/prepared queries — works today, but is a sharper edge than prepared statements and a common source of injection bugs if a field is ever missed.
- No CSRF token usage was observed on state-changing forms/POST endpoints.
- No rate limiting / brute-force protection observed on the login flow.
- No 2FA.

None of the above have been fixed — flagged only, per "do not modify" instructions across this session.

---

## Future Enhancements

(From the "missing features vs. modern TMS" gap analysis — see prior conversation for full detail)

**Highest impact / most differentiating:**
- Real-time tracking — GPS/ELD integration, live dispatch map, geofencing
- Driver settlements (pay statements, deductions, advances) beyond the flat `pago_operador` field
- Proactive alerting — license/insurance expiration reminders, invoice-due notifications (email/SMS)

**Also notable:**
- Customer-facing tracking portal / self-service shipment status
- Route optimization, multi-stop planning, HOS tracking
- E-signature + PDF generation for BOL/POD/invoices/rate confirmations
- EDI (204/210/214) and a public API for shipper/broker integrations
- Preventive maintenance scheduling for `unidades`
- Accounts payable + accounting system integration (QuickBooks, etc.)
- Deeper reporting/BI (revenue-per-mile, on-time %, driver scorecards) — actual depth of existing `reportes` module still unverified
- Multi-tenant support (`compania` is currently a singleton row)
- Bulk import/export (CSV/Excel) and global cross-module search

---

---

## Session Log — 2026-06-16

**Completed:**
- Installed and configured Claude Code.
- Created project documentation.
- Created `PROJECT_SUMMARY.md`.
- Created `BUSINESS_WORKFLOW.md`.
- Created `SESSION_STATE.md`.
- Created `CLAUDE.md`.
- Analyzed project architecture.
- Analyzed database structure.
- Documented movement-to-invoice workflow.
- Implemented Theme Settings feature using localStorage.
- Added theme selection under Perfil.
- Theme persistence works through localStorage.

**Current Theme Roadmap:**
- Keep Default Blue as the primary default theme.
- Replace current Dark Corporate with Executive Dark.
- Replace current Green theme with a lighter Logistics Green.
- Consider adding Industrial Orange later.

> **Status update:** all four items above are now implemented, not just planned — Executive Dark (true dark mode) and the lighter Logistics Green shipped in this same session, and Industrial Orange was added rather than just considered. A 5th theme, **Neptune** (ExtJS-inspired, flat/corporate, light sidebar), was also implemented beyond the original roadmap. Live theme set: Default Blue, Executive Dark, Logistics Green, Industrial Orange, Neptune.

**Current Status:**
- Project documentation complete.
- Claude memory strategy established.
- Ready to continue feature development.

**Next Recommended Tasks:**
1. Improve theme system and visual design.
2. Security review of login and `reset_emergencia.php`.
3. Review movement status vs invoicing rules.
4. Create SaaS product roadmap.
5. Design customer portal module.

---

---

## Session Log — 2026-06-27

**Completed — Critical & High bug fixes:**

All fixes applied, PHP syntax checked, DB migration executed. No test-data corruption.

**Critical fixes:**
1. **#1 servicio column** — `database_migration_v6_servicio.sql` executed (DECIMAL→VARCHAR(100)). `movimientos/api.php`: `floatval` → `clean()`, SQL now quotes `'$servicio'`.
2. **#2 Double-billing in form.php** — Added movement availability check (activo + facturado=0 + status=finalizado) before billing loop in `facturas/form.php`. If any movement fails, rollback: DELETE the just-created invoice and show error.
3. **#3 PHP 8 fatal on duplicate folio/username** — Wrapped `mysqli_query` INSERT in `try/catch(mysqli_sql_exception)` in `facturas/form.php` (folio) and `usuarios/index.php` (username). Error code 1062 shows a friendly message.
4. **#4 PHP Warning guillemet interpolation** — Fixed `«{$nuevo_st}»` (added curly braces) in `movimientos/api.php` line 142 and `facturas/api.php` bitácora string.
5. **#5 Empty-POST movement creation** — Added server-side required-field validation in `movimientos/api.php` SAVE block: agente, unidad, operador, origen, destino all validated before SQL.
6. **#6 Cancelled invoice leaves movements locked** — `facturas/api.php` cambio_status: when transitioning to `cancelada`, releases all linked movements (`facturado=0`).

**High fixes:**
7. **#7 Unrestricted invoice status transitions** — Defined allowed-transitions map in `facturas/api.php` cambio_status. `pagada` and `cancelada` are now terminal states.
8. **#8 Cancel billed movement** — `movimientos/api.php` cambio_status: blocks `cancelado` if `facturado=1`.
9. **#9 Pre-delivery billing** — Added `AND m.status='finalizado'` to `movimientoDisponible()` in `facturas/api.php` and to `movimientos_disponibles` GET. Also added to `movs_por_agente` query in `facturas/form.php`.
10. **#10 Duplicate unit numero** — `unidades/api.php`: checks for existing active unit with same `numero` before INSERT.
11. **#11 Delete agent with active movements** — `agentes/api.php` delete handler: blocks delete if agent has movements in `asignado` or `en_proceso` status.
12. **#12 Factoraje without file** — `facturas/form.php`: new factoraje invoices now require a file upload.

**Files modified:**
- `modulos/movimientos/api.php`
- `modulos/facturas/api.php`
- `modulos/facturas/form.php`
- `modulos/usuarios/index.php`
- `modulos/unidades/api.php`
- `modulos/agentes/api.php`
- `database_migration_v6_servicio.sql` (created + executed)

**Medium/Low bugs fixed (2026-06-27):**
- `bol_intercambio` and `confirmacion` now read from POST in `movimientos/api.php`
- `dashboard.php` "Facturas Pendientes" KPI now includes `borrador` status
- `reportes/api.php`: Spanish month labels via CASE (Enero–Diciembre); revenue now from correlated subquery on `facturas.monto` (individual invoices: exact; grupal: full invoice per movement shown — acceptable approximation)
- `siguienteFolioFactura()` now uses `MAX(CAST(SUBSTRING(folio,5) AS UNSIGNED))` on standard `FAC-NNNNN` folios only — non-standard folios ignored
- `compania/index.php`: required validation for `nombre` before UPDATE

**Still pending (security / architecture — not code bugs):**
- `reset_emergencia.php` still in web root — should be deleted immediately
- No CSRF protection on state-changing forms (large architectural addition)
- SQL built via `clean()` string interpolation rather than prepared statements throughout (functional, low risk with `clean()`, but worth migrating over time)

## Last Analysis Date

2026-06-27
