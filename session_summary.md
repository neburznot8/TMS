# TMS — Session Summary

Estado completo del proyecto al **27 de junio de 2026**. Este archivo reemplaza como fuente de verdad a `SESSION_STATE.md` para nuevas sesiones.

---

## Estado actual en una línea

> El TMS está en producción local (Laragon), con 12 bugs críticos/altos + 5 medios/bajos corregidos, 35 escenarios QA aprobados, manual de usuario generado y código pusheado a GitHub.

---

## Historial de sesiones

### Sesión 1 — 2026-06-16 (Análisis + Temas)

**Qué se hizo:**
- Análisis completo del codebase (lectura sin modificaciones)
- Generación de `PROJECT_SUMMARY.md`, `BUSINESS_WORKFLOW.md`, `SESSION_STATE.md`, `CLAUDE.md`
- Implementación del sistema de temas visuales (localStorage, 5 temas):
  - Default Blue
  - Executive Dark (true dark mode)
  - Logistics Green
  - Industrial Orange
  - Neptune (flat/corporate)
- El selector de tema se integró en el módulo Perfil

**Archivos modificados en sesión 1:**
- `assets/css/` — variables CSS por tema
- `modulos/perfil/index.php` — selector de tema
- Archivos de layout para aplicar clase de tema

---

### Sesión 2 — 2026-06-27 (Bugfix completo + Git + Manual)

#### Bugs corregidos

##### Critical

| # | Bug | Archivo(s) modificado(s) | Cambio clave |
|---|-----|--------------------------|--------------|
| 1 | `servicio` almacenaba DECIMAL en columna VARCHAR mal tipada | `modulos/movimientos/api.php` + `database_migration_v6_servicio.sql` | `ALTER TABLE movimientos MODIFY COLUMN servicio VARCHAR(100)`. En api.php: `floatval` → `clean()`, SQL ahora cita `'$servicio'` |
| 2 | Doble facturación posible vía form.php | `modulos/facturas/form.php` | Verificar disponibilidad (activo + facturado=0 + status=finalizado) antes del loop de billing. Si falla → DELETE la factura recién creada |
| 3 | PHP 8 lanzaba fatal en folio/usuario duplicado | `modulos/facturas/form.php`, `modulos/usuarios/index.php` | Wrapped INSERT en `try/catch(mysqli_sql_exception)`. Error code 1062 → mensaje amigable |
| 4 | PHP Warning en interpolación de guillemets `«{$var}»` | `modulos/movimientos/api.php:142`, `modulos/facturas/api.php` | Agregadas llaves: `«{$nuevo_st}»` |
| 5 | Movimiento vacío se podía crear (POST sin campos) | `modulos/movimientos/api.php` | Validación server-side: agente, unidad, operador, origen, destino obligatorios antes de INSERT/UPDATE |
| 6 | Cancelar factura dejaba movimientos bloqueados (facturado=1) | `modulos/facturas/api.php` | Al cambiar status a `cancelada`: SELECT movimientos vinculados → UPDATE facturado=0 para cada uno |

##### High

| # | Bug | Archivo(s) modificado(s) | Cambio clave |
|---|-----|--------------------------|--------------|
| 7 | Cualquier transición de status de factura era permitida | `modulos/facturas/api.php` | Mapa de transiciones permitidas; `pagada` y `cancelada` son terminales |
| 8 | Se podía cancelar un movimiento ya facturado | `modulos/movimientos/api.php` | Si `$nuevo_st === 'cancelado'` y `facturado=1` → jsonResponse false |
| 9 | Se podía facturar un movimiento no-finalizado | `modulos/facturas/api.php`, `modulos/facturas/form.php` | `movimientoDisponible()`: agrega `status='finalizado'`. `movimientos_disponibles` GET: `AND m.status='finalizado'`. `movs_por_agente` en form.php: igual |
| 10 | Número de unidad duplicado permitido | `modulos/unidades/api.php` | Check de unidad activa con mismo número antes de INSERT |
| 11 | Se podía eliminar agente con movimientos activos | `modulos/agentes/api.php` | Bloqueo si hay movimientos en `asignado` o `en_proceso` |
| 12 | Factoraje no requería archivo adjunto | `modulos/facturas/form.php` | Validación: `tipo_factura='factoraje'` + `!$edit` + `empty($archivo_factoraje)` → error |

##### Medium/Low

| Bug | Archivo(s) modificado(s) | Cambio clave |
|-----|--------------------------|--------------|
| BOL y confirmación no se leían del POST | `modulos/movimientos/api.php` | `$bol = clean($conn,$_POST['bol_intercambio'] ?? '')` etc. |
| KPI "Facturas Pendientes" no incluía borrador | `dashboard.php` | `AND status IN('borrador','asignada','en_proceso')` |
| Meses en reportes en inglés | `modulos/reportes/api.php` | CASE WHEN MONTH(m.fecha) con nombres en español |
| `siguienteFolioFactura()` rompía con folios no-estándar | `modulos/facturas/api.php` | Función reescrita con `MAX(CAST(SUBSTRING(folio,5) AS UNSIGNED))` sobre `FAC-[0-9]+` |
| Nombre de compañía no era obligatorio | `modulos/compania/index.php` | Validación `$nombre_nuevo` antes del UPDATE |
| Ingresos en reporte usaban `servicio` (viejo campo) | `modulos/reportes/api.php` | Subconsulta correlacionada a `facturas.monto` por movimiento |

---

#### QA Round 2 (2026-06-27) — 35 escenarios, todos aprobados

Probado vía curl con sesión cookie (`/tmp/tms_cookies.txt`):

| Área | Escenarios | Resultado |
|------|-----------|-----------|
| Validación campos obligatorios en movimiento | 3 | ✅ |
| Ciclo de vida completo de movimiento | 4 | ✅ |
| Bloqueo de facturar movimiento no-finalizado | 2 | ✅ |
| Facturación individual y grupal | 4 | ✅ |
| Bloqueo de doble facturación | 2 | ✅ |
| Transiciones de status de factura (incluyendo bloqueos) | 6 | ✅ |
| Cancelar factura libera movimientos | 2 | ✅ |
| Cancelar movimiento facturado bloqueado | 2 | ✅ |
| Unidad duplicada bloqueada | 1 | ✅ |
| Usuario duplicado → mensaje amigable | 1 | ✅ |
| Eliminar agente con movimientos activos bloqueado | 1 | ✅ |
| Reportes con meses en español y revenue correcto | 3 | ✅ |
| servicio almacenado como texto (Cross-dock, LTL, FTL) | 2 | ✅ |
| CRUD de catálogos (unidades, operadores, bodegas) | 2 | ✅ |

---

#### Otras acciones en sesión 2

- **`reset_emergencia.php` eliminado** y commiteado (era riesgo de seguridad crítico)
- **Repo Git inicializado** en `C:\laragon\www\TMS`
- **`.gitignore` creado:** excluye `uploads/`, `*.log`, `*.tmp`
- **2 commits** pusheados a `https://github.com/neburznot8/TMS.git`
- **`manual.html` creado** — manual técnico de usuario completo, 10 secciones, printable a PDF

---

---

### Sesión 3 — 2026-06-27 (Portal Móvil — correcciones de arquitectura)

#### Contexto
Se integró `tms-movil` al contexto como segundo proyecto del ecosistema.
Se analizó completamente y se generaron `project_analysis.md` y `system_architecture.md`.
Se aplicaron las correcciones aprobadas por el usuario.

#### Correcciones aplicadas en tms-movil

| # | Cambio | Archivo | Criticidad |
|---|--------|---------|-----------|
| 1 | Reglas de transición de status + bloqueo por `facturado=1` | `tms-movil/detalle.php` | Crítico |
| 2 | Botones de status deshabilitados visualmente para transiciones no permitidas | `tms-movil/detalle.php` | Alto |
| 3 | `getOperadorActual()` usa FK `usuario_id` primero, LIKE como fallback | `tms-movil/config/app.php` | Alto |
| 4 | Semana corregida a lunes→domingo en display | `tms-movil/home.php` | Medio |
| 5 | Semana corregida a lunes→domingo en display | `tms-movil/pendientes.php` | Medio |
| 6 | Semana corregida a lunes→domingo en display y en guardado | `tms-movil/gastos.php` | Medio |
| 7 | Validación de tamaño de archivo (10 MB máximo) en comprobante | `tms-movil/gastos.php` | Bajo |

#### Correcciones aplicadas en TMS Admin

| # | Cambio | Archivo | Criticidad |
|---|--------|---------|-----------|
| 8 | Sección "Fotos de Campo" en detalle de movimiento (solo lectura, grid de fotos/PDFs) | `TMS/modulos/movimientos/form.php` | Alto |

#### Archivos nuevos creados

| Archivo | Propósito |
|---------|-----------|
| `TMS/database_migration_v7_movil.sql` | CREATE TABLE IF NOT EXISTS para `movimientos_intercambios` y `gastos_operador` |
| `tms-movil/.gitignore` | Excluye uploads/, *.log, *.tmp, *.php-old, .env |
| `tms-movil/project_analysis.md` | Análisis técnico completo del portal móvil |
| `TMS/system_architecture.md` | Arquitectura integral de ambos proyectos |
| `TMS/CLAUDE.md` | Actualizado con rol de arquitecto y contexto del móvil |

**Restricciones del usuario confirmadas en esta sesión:**
- "no quiero nada que se borre" → solo soft delete (activo=0) en todo el código
- "todo con bitacora" → todas las operaciones de cambio de estado se loguean
- "está bien que se manejen separados" → dos proyectos independientes, sin librería compartida
- "está bien que solo se comuniquen con la base de datos" → integración solo via MySQL

---

## Archivos modificados (acumulado total de las tres sesiones)

```
TMS/modulos/movimientos/api.php          — bugfixes 1,4,5,8 + BOL/confirmacion
TMS/modulos/facturas/api.php             — bugfixes 4,6,7,9 + siguienteFolioFactura
TMS/modulos/facturas/form.php            — bugfixes 2,3,9,12
TMS/modulos/usuarios/index.php           — bugfix 3 (duplicate username)
TMS/modulos/unidades/api.php             — bugfix 10 (duplicate numero)
TMS/modulos/agentes/api.php              — bugfix 11 (delete con movimientos activos)
TMS/modulos/reportes/api.php             — meses español + revenue correcto
TMS/modulos/compania/index.php           — nombre obligatorio
TMS/modulos/movimientos/form.php         — sección Fotos de Campo (sesión 3)
TMS/dashboard.php                        — KPI borrador facturas
TMS/assets/css/                          — temas visuales (sesión 1)
TMS/modulos/perfil/index.php             — selector de tema (sesión 1)
TMS/database_migration_v6_servicio.sql   — nuevo (ALTER TABLE ejecutado en BD)
TMS/database_migration_v7_movil.sql      — nuevo (pendiente ejecutar en BD)
TMS/.gitignore                           — nuevo
TMS/manual.html                          — nuevo (manual de usuario)
TMS/CLAUDE.md                            — actualizado
TMS/session_summary.md                   — este archivo
TMS/next_steps.md                        — roadmap
TMS/system_architecture.md              — nuevo (sesión 3)
tms-movil/detalle.php                    — reglas transición + botones disabled (sesión 3)
tms-movil/home.php                       — semana lun→dom (sesión 3)
tms-movil/pendientes.php                 — semana lun→dom (sesión 3)
tms-movil/gastos.php                     — semana lun→dom + validación 10MB (sesión 3)
tms-movil/config/app.php                 — getOperadorActual con FK usuario_id (sesión 3)
tms-movil/.gitignore                     — nuevo (sesión 3)
tms-movil/project_analysis.md           — nuevo (sesión 3)
```

---

## Estado de la base de datos

- **Migraciones ejecutadas:** v1 (schema base) → v2 → v3_permisos → v4_bitacora → v5_facturas_movimientos → **v6_servicio** (la más reciente)
- **`movimientos.servicio`:** ahora VARCHAR(100), ya no DECIMAL
- **Datos de prueba activos:** movimientos #40-43 con servicio como texto ("Cross-dock", "FTL", "LTL")
- **Dato legacy:** movimientos #18 y #19 tienen `servicio='0.00'` (conversión del viejo DECIMAL default — no es un bug, es dato histórico)

---

## Estado Git al 27-Jun-2026

```
Remote:   https://github.com/neburznot8/TMS.git
Branch:   main (o master — verificar con git branch)
Commits:  2 pusheados (bugfixes + delete reset_emergencia)
Config:   user.email = allan.r.ruiz@gmail.com
          user.name  = Allan Ruiz
```

---

## Problemas conocidos que NO fueron corregidos (intencionalmente)

Estos no son bugs del código — son deudas técnicas o features ausentes:

| Problema | Criticidad | Descripción |
|---------|-----------|-------------|
| Sin CSRF tokens | Media | Formularios POST no tienen protección CSRF. Requiere cambio arquitectónico grande. |
| SQL via interpolación | Baja | `clean()` funciona, pero prepared statements serían más seguros. Refactor grande. |
| Credenciales en `config/db.php` | Media | Hardcoded en el repo. En producción real deberían ser variables de entorno. |
| Sin rate limiting en login | Baja | No hay protección contra fuerza bruta. |
| Sin alertas de vencimiento | Feature | Licencias de operadores y pólizas vencen silenciosamente. |
| `bitacora.usuario_id` sin FK | Info | Es solo un int, no FK real a `usuarios.id`. Integridad solo a nivel app. |

---

## Entregables del proyecto

| Entregable | Ubicación | Estado |
|-----------|-----------|--------|
| Código fuente corregido | Todo el repo | ✅ |
| Schema + migraciones | `database*.sql` | ✅ v6 ejecutada |
| Manual técnico de usuario | `manual.html` | ✅ |
| Documentación interna Claude | `CLAUDE.md`, `session_summary.md`, `next_steps.md`, `PROJECT_SUMMARY.md`, `BUSINESS_WORKFLOW.md` | ✅ |
| Repo GitHub | https://github.com/neburznot8/TMS.git | ✅ 2 commits |
