# TMS — Next Steps

Última actualización: **2026-06-27**. Leer junto a `session_summary.md`.

---

## Dónde quedamos exactamente

Al cerrar la sesión del 27-Jun-2026:

- ✅ Todos los bugs corregidos (12 critical/high + 5 medium/low)
- ✅ QA completo — 35 escenarios, todos aprobados
- ✅ Manual de usuario (`manual.html`) generado
- ✅ Código pusheado a GitHub (2 commits)
- ✅ `reset_emergencia.php` eliminado

**No había ninguna tarea incompleta ni código a medias.** El estado del repo es limpio y funcional.

---

## Tareas de arquitectura — Sesión 3 (27-Jun-2026)

### ✅ COMPLETADAS

| Tarea | Archivo | Notas |
|-------|---------|-------|
| ✅ Migración SQL v7 (tablas móvil) | `TMS/database_migration_v7_movil.sql` | **PENDIENTE EJECUTAR EN BD** |
| ✅ Reglas de transición de status | `tms-movil/detalle.php` | También bloquea cancelar si facturado=1 |
| ✅ Botones de status deshabilitados | `tms-movil/detalle.php` | Visual feedback de transiciones no válidas |
| ✅ Fotos de campo en TMS Admin | `TMS/modulos/movimientos/form.php` | Grid de fotos/PDFs, solo lectura |
| ✅ FK usuario_id en getOperadorActual | `tms-movil/config/app.php` | FK primero, LIKE como fallback |
| ✅ Semana lun→dom en home.php | `tms-movil/home.php` | Consistente con calendario.php |
| ✅ Semana lun→dom en pendientes.php | `tms-movil/pendientes.php` | Consistente con calendario.php |
| ✅ Semana lun→dom + 10MB en gastos | `tms-movil/gastos.php` | Display + guardado + validación tamaño |
| ✅ .gitignore en tms-movil | `tms-movil/.gitignore` | Excluye uploads/, *.log, *.php-old |

### ⚠️ ACCIÓN PENDIENTE — Ejecutar migración SQL v7

La migración fue creada pero **NO ejecutada** en la BD. Ejecutar antes de hacer pruebas de intercambios/gastos:

```sql
-- Desde phpMyAdmin o terminal MySQL:
SOURCE C:/laragon/www/TMS/database_migration_v7_movil.sql;
-- O copiar/pegar el contenido directamente en phpMyAdmin
```

Si las tablas ya existen en producción, el `IF NOT EXISTS` lo hace seguro.

### 📝 Pendiente menor — Archivos .php-old en tms-movil
`detalle.php-old` y `pendientes.php-old` son accesibles por HTTP pero no representan riesgo funcional.
El usuario indicó "no quiero nada que se borre" — dejarlos como están por ahora.

---

## Tareas inmediatas al retomar (ordenadas por impacto)

### 1. Verificar el entorno local (5 min)
Antes de cualquier cambio, confirmar que todo arranca:
```
http://localhost/TMS/         → debe cargar el login
http://localhost/TMS/manual.html  → debe cargar el manual
```
Si algo falla, verificar que Laragon esté corriendo (Apache + MySQL).

### 2. Sincronizar con el repo remoto (2 min)
```bash
git status
git pull origin main
```
Si hubo cambios en GitHub desde el último push, hacer pull primero.

### 3. Revisar qué nueva deuda técnica se acumuló
Si pasaron 6 meses, es probable que:
- Hayan aparecido nuevos bugs reportados por el usuario
- Las licencias de operadores en la BD hayan vencido (campo `licencia_vence`)
- El usuario quiera nuevas funcionalidades

---

## Roadmap de seguridad (por prioridad)

### Prioridad 1 — Mover credenciales fuera del código
**Problema:** `config/db.php` tiene usuario/contraseña hardcoded en el repo.
**Solución propuesta:**
```php
// config/db.php — leer de variables de entorno
$host = $_ENV['DB_HOST'] ?? 'localhost';
$db   = $_ENV['DB_NAME'] ?? 'tms';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';
```
Crear un `.env` (excluido de Git en `.gitignore`) o usar la configuración de Apache/Laragon.

### Prioridad 2 — CSRF protection
**Problema:** Todos los formularios POST pueden ser disparados desde otro origen.
**Solución propuesta (mínima):**
1. Generar token en sesión al cargar cada form: `$_SESSION['csrf'] = bin2hex(random_bytes(32))`
2. Incluir token como campo hidden
3. Verificar en el handler POST: `if ($_POST['csrf'] !== $_SESSION['csrf']) die('CSRF')`

### Prioridad 3 — Rate limiting en login
**Problema:** No hay protección contra fuerza bruta.
**Solución mínima:** Tabla `login_intentos` con IP + timestamp. Bloquear después de 5 intentos fallidos en 10 minutos.

### Prioridad 4 (largo plazo) — Prepared statements
Migrar las consultas más expuestas (login, búsquedas) de `clean()` + interpolación a `mysqli_prepare()`. No urgente dado que `clean()` funciona, pero es mejor práctica.

---

## Roadmap de funcionalidades (por impacto de negocio)

### Alta prioridad

#### A. Alertas de vencimiento de licencias y seguros
- **Qué:** Notificación cuando `operadores.licencia_vence` o pólizas de unidades estén por vencer (< 30 días)
- **Dónde mostrar:** Dashboard o banner en el header
- **Query sugerida:**
```sql
SELECT nombre, licencia_vence
FROM operadores
WHERE activo=1 AND licencia_vence IS NOT NULL
  AND licencia_vence BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
ORDER BY licencia_vence ASC
```

#### B. Exportar reportes a CSV/Excel
- **Qué:** Botón "Exportar CSV" en los tres reportes existentes
- **Dónde:** `modulos/reportes/` — agregar `action=export_csv` en api.php
- **Cómo:** `header('Content-Type: text/csv')` + `fputcsv()` — no requiere librería externa

#### C. PDF de facturas generado por el sistema
- **Qué:** Generar un PDF oficial de cada factura (con logo, datos de compañía, movimientos incluidos)
- **Librería sugerida:** TCPDF o Dompdf (vía Composer o incluida manualmente)
- **Impacto:** Alta — actualmente no existe documento formal de factura

### Media prioridad

#### D. Dashboard mejorado
- Gráfica de ingresos por mes (últimos 6 meses)
- Top 5 agentes por facturación
- Mapa de calor: días con más movimientos
- Sugerencia: usar Chart.js (CDN, sin instalación) + endpoint JSON del reporte de ganancias

#### E. Búsqueda global
- Un campo de búsqueda en el topbar que busque en movimientos, facturas, agentes, operadores y unidades simultáneamente
- Implementar como endpoint `?action=buscar&q=...` que haga SELECT con LIKE en los campos principales

#### F. Estado de documentos en dashboard
- Indicador visual si alguna unidad o operador tiene documentos vencidos o faltantes
- Requiere definir qué documentos son "obligatorios" (actualmente todos son opcionales)

### Baja prioridad / largo plazo

#### G. Liquidaciones de operadores
- Actualmente solo hay `pago_operador` (monto plano por movimiento)
- Futuro: anticipos, deducciones, estado de cuenta mensual por operador

#### H. Portal de seguimiento para clientes
- URL pública `/track/<token>` donde el cliente puede ver el status de sus movimientos sin login
- Requiere agregar campo `token_seguimiento` a movimientos

#### I. Integración con QuickBooks / contabilidad
- Exportar facturas en formato compatible
- Requiere investigar API de QuickBooks o formato de importación

#### J. Multi-empresa (multi-tenant)
- Actualmente `compania` es un registro único
- Separar datos por empresa permitiría SaaS

---

## Bugs menores conocidos (no urgentes)

| Bug | Descripción | Archivo probable |
|-----|-------------|-----------------|
| Unidades #13 y #14 con número duplicado `202` | Datos pre-fix que no se pueden prevenir retroactivamente. Solo afecta visualmente en la lista de unidades. | — (dato en BD, no código) |
| Movimientos #18 y #19 con `servicio='0.00'` | Conversión del viejo campo DECIMAL. Dato histórico, no afecta funcionamiento. | — |
| `agentes.tipo` no se valida en facturas | El tipo del agente es solo UI. Una factura de agente tipo `individual` puede crearse como `grupal`. Intencionalmente permisivo pero podría confundir. | `modulos/facturas/form.php` |

---

## Cómo hacer un nuevo commit

```bash
# Desde C:\laragon\www\TMS
git add modulos/archivo_modificado.php otro_archivo.php
git status   # verificar que solo se agregan los archivos correctos
git commit -m "Descripción del cambio"
git push origin main
```

Recordar: NO usar `git add .` sin revisar primero — puede incluir archivos de configuración sensibles.

---

## Comandos útiles para pruebas rápidas de API

```bash
# Login y guardar cookie
curl -s -c /tmp/tms_cookies.txt -X POST http://localhost/TMS/index.php \
  -d "usuario=admin&password=TU_PASSWORD" -L -o /dev/null

# Listar movimientos disponibles para facturar (deben ser status=finalizado)
curl -s -b /tmp/tms_cookies.txt \
  "http://localhost/TMS/modulos/facturas/api.php?action=movimientos_disponibles&agente_id=1"

# Cambiar status de movimiento
curl -s -b /tmp/tms_cookies.txt -X POST \
  http://localhost/TMS/modulos/movimientos/api.php \
  -d "action=cambio_status&id=40&status=finalizado"

# Reporte de ganancias del mes actual
curl -s -b /tmp/tms_cookies.txt \
  "http://localhost/TMS/modulos/reportes/api.php?action=ganancias&grupo=mes&fi=$(date +%Y-%m-01)&ff=$(date +%Y-%m-%d)"
```

---

## Preguntas abiertas para el usuario

Estas decisiones quedaron pendientes — preguntar al usuario antes de implementar:

1. **¿Quiere generar PDFs de facturas?** Si sí, ¿con qué formato/logo/datos?
2. **¿Hay un proceso definido para liquidaciones de operadores?** ¿Anticipos, deducciones?
3. **¿El sistema se va a exponer a Internet o sigue siendo solo local (Laragon)?** Si va a producción, la seguridad se vuelve urgente.
4. **¿Quiere alertas por email cuando una licencia esté por vencer?** Si sí, se necesita configuración SMTP.
5. **¿Hay más módulos planificados que no están en el código actual?**
