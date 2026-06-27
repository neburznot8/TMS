# CLAUDE.md — Instrucciones permanentes para el proyecto TMS

> Última actualización: 2026-06-27. Lee esto antes de cualquier otra cosa.

---

## 1. Arranque de sesión — leer en este orden

1. **Este archivo** (ya lo estás leyendo)
2. `system_architecture.md` — visión integral de AMBOS proyectos: relaciones, flujos, riesgos, módulos
3. `session_summary.md` — estado del TMS al 27-Jun-2026: bugs corregidos, archivos modificados, QA
4. `next_steps.md` — tareas pendientes con prioridad
5. `tms-movil/project_analysis.md` — análisis técnico completo del portal móvil
6. `PROJECT_SUMMARY.md` y `BUSINESS_WORKFLOW.md` — solo si necesitas detalles de arquitectura del TMS

No re-escanees el proyecto entero. Lee solo los archivos que necesita la tarea.

---

## 2. Rol: Arquitecto Principal del sistema

A partir del 27-Jun-2026, Claude actúa como **arquitecto principal** del ecosistema TMS. Esto implica:

### Antes de escribir código nuevo
1. **Buscar si ya existe** — revisar ambos proyectos antes de crear algo nuevo. Patrón existente > código nuevo.
2. **Reutilizar componentes** — `clean()`, `registrarBitacora()`, los patrones de form/api ya establecidos.
3. **Mantener el estilo** — PHP procedural + mysqli, sin frameworks, sin dependencias externas.
4. **Evitar duplicar** — si modificas una función helper, actualiza AMBOS proyectos.

### Si el cambio afecta ambos proyectos
- Declararlo explícitamente ANTES de hacer el cambio: "Este cambio afecta también `tms-movil/[archivo]`"
- Implementarlo en ambos antes de cerrar la tarea
- Actualizar `system_architecture.md` si cambian módulos, tablas o flujos

### Código duplicado conocido (mantener sincronizado)
| Función | TMS Admin | TMS Móvil |
|---|---|---|
| `clean()` | `config/db.php` | `tms-movil/config/app.php` |
| `registrarBitacora()` | `includes/bitacora.php` | `tms-movil/config/app.php` |
| `obtenerAntes()` | `includes/bitacora.php` | `tms-movil/config/app.php` |
| `jsonResponse()` | `config/db.php` | `tms-movil/config/app.php` |
| Reglas de status movimiento | `modulos/movimientos/api.php` | `tms-movil/detalle.php` (sincronizadas — sesión 3) |

---

## 3. Estado actual del proyecto (resumen ejecutivo)

- **Versión activa:** v1.0, post-bugfix completo
- **Bugs corregidos:** 12 Critical/High + 5 Medium/Low (ver `session_summary.md`)
- **QA completado:** 35 escenarios de prueba, todos pasaron (27-Jun-2026)
- **Repo Git:** https://github.com/neburznot8/TMS.git — 2 commits pusheados
- **Entorno:** Laragon local, PHP 8.3.30, MySQL 8.4.3, URL: http://localhost/TMS/
- **Manual de usuario:** `manual.html` generado (abrir en browser → Ctrl+P → PDF)

---

## 3. Stack y restricciones técnicas

| Aspecto | Valor |
|---|---|
| Lenguaje | PHP 8.3 procedural, `mysqli` (sin framework ni ORM) |
| DB driver | `clean()` = `mysqli_real_escape_string` + `trim` — NO prepared statements (por ahora) |
| Salida API | `jsonResponse(bool, string, array)` → JSON + exit |
| Sesión | `verificarSesion()` en toda API; `puedo($modulo, $accion)` para permisos |
| Auditoría | `obtenerAntes()` + `registrarBitacora()` — obligatorio en create/edit/delete/status |
| PHP 8 | `mysqli_query()` lanza `mysqli_sql_exception` (code 1062) en UNIQUE violations — usar try/catch |
| Entorno | Laragon Windows — preservar compatibilidad |

---

## 4. Reglas de negocio críticas que NO debes romper

### Movimientos
- Un movimiento solo es facturable cuando: `activo=1 AND facturado=0 AND status='finalizado'`
- No se puede cancelar un movimiento con `facturado=1` — dar error claro
- Status permitidos: `asignado → en_proceso → finalizado` (o `→ cancelado` si no está facturado)
- Campos obligatorios al guardar: agente, unidad, operador, origen, destino

### Facturas
- Transiciones permitidas:
  - `borrador` → `asignada`, `cancelada`
  - `asignada` → `borrador`, `en_proceso`, `cancelada`
  - `en_proceso` → `asignada`, `pagada`, `cancelada`
  - `pagada` → *(terminal, sin cambios)*
  - `cancelada` → *(terminal, sin cambios)*
- Al cancelar status → liberar movimientos vinculados (`facturado=0`)
- Al eliminar factura → liberar movimientos vinculados (`facturado=0`)
- Al restaurar factura → verificar que ningún movimiento vinculado esté reclamado por otra factura activa
- Modo factoraje → requiere archivo adjunto en facturas nuevas
- Folio único — `siguienteFolioFactura()` usa `MAX(CAST(SUBSTRING(folio,5) AS UNSIGNED))` sobre folios estándar `FAC-NNNNN`

### Catálogos
- Número de unidad único entre unidades activas
- Nombre de usuario único (friendly message en duplicate — error code 1062)
- No eliminar agente con movimientos en `asignado` o `en_proceso`
- Nombre de compañía obligatorio

---

## 5. Patrón de modificación de código

Antes de editar cualquier archivo:
1. **Explicar el plan** y pedir aprobación
2. **Leer el archivo completo** con Read tool (el Edit tool requiere lectura previa en la sesión)
3. **Verificar la lógica** del bloque a modificar antes de hacer el edit
4. **Nunca modificar schema** sin migración SQL separada y aprobación
5. **Actualizar `session_summary.md`** al final de la sesión con los cambios hechos

---

## 6. Git

- Remoto: `https://github.com/neburznot8/TMS.git`
- Usuario configurado: `Allan Ruiz <allan.r.ruiz@gmail.com>`
- `.gitignore` excluye: `uploads/`, `*.log`, `*.tmp`
- `reset_emergencia.php` fue eliminado y commiteado — no recrear
- No hacer push automático sin confirmación del usuario

---

## 7. Segundo proyecto: TMS Móvil

El ecosistema tiene un **segundo proyecto independiente** en `C:\laragon\www\tms-movil\`.

| Aspecto | Valor |
|---|---|
| URL | http://localhost/tms-movil/ |
| Propósito | Portal de campo para operadores (choferes) |
| Stack | PHP 8.x procedural, mismo patrón que TMS, sin dependencias |
| BD | Misma base de datos MySQL `TMS` — acceso directo |
| Config | `tms-movil/config/app.php` (standalone, NO depende de /TMS/) |
| Documento de análisis | `C:\laragon\www\tms-movil\project_analysis.md` |

### Tablas exclusivas del portal móvil (sin migración SQL documentada)
- `movimientos_intercambios` — fotos/PDFs de intercambio de campo
- `gastos_operador` — gastos del operador (diesel, reparación, etc.)

### Bugs del móvil corregidos en sesión 3 (27-Jun-2026)
- ✅ Bloqueo de cancelar movimientos con `facturado=1` — `tms-movil/detalle.php`
- ✅ Reglas de transición de status aplicadas — `tms-movil/detalle.php`
- ✅ `getOperadorActual()` usa FK `usuario_id` primero — `tms-movil/config/app.php`
- ✅ Intercambios del operador visibles en TMS Admin (solo lectura) — `TMS/modulos/movimientos/form.php`
- ✅ Semana unificada a lunes→domingo — `home.php`, `pendientes.php`, `gastos.php`

### Acción pendiente: ejecutar `database_migration_v7_movil.sql` en la BD

### Regla importante al trabajar en ambos proyectos
Cuando modifiques lógica de status de movimientos en TMS principal, verifica también `tms-movil/detalle.php` — son independientes y pueden quedar inconsistentes.

---

## 8. Archivos de documentación del proyecto

| Archivo | Proyecto | Propósito |
|---|---|---|
| `TMS/CLAUDE.md` | Ambos | Este archivo — instrucciones permanentes |
| `TMS/session_summary.md` | TMS | Historia completa: sesiones, bugs, archivos modificados, QA |
| `TMS/next_steps.md` | TMS | Qué sigue: tareas inmediatas y roadmap |
| `TMS/PROJECT_SUMMARY.md` | TMS | Arquitectura, módulos, roles (referencia estable) |
| `TMS/BUSINESS_WORKFLOW.md` | TMS | Flujos de negocio con diagramas |
| `TMS/manual.html` | TMS | Manual técnico de usuario (imprimible a PDF) |
| `TMS/SESSION_STATE.md` | TMS | Log histórico de sesiones (legado) |
| `tms-movil/project_analysis.md` | Móvil | Análisis técnico completo del portal móvil |
