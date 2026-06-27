# Arquitectura del Sistema TMS — Visión Integral

**Autor:** Claude (Arquitecto Principal del sistema)
**Fecha:** 27 de junio de 2026
**Versión:** 1.0
**Proyectos cubiertos:** `/TMS/` (portal administrativo) + `/tms-movil/` (portal de campo)

---

## 1. Visión general del sistema

El ecosistema TMS está compuesto por **dos aplicaciones web PHP independientes** que comparten una única base de datos MySQL. No existe capa de API entre ellas: la integración es por **base de datos compartida directa**.

```
┌─────────────────────────────────────────────────────────────────────┐
│                      ECOSISTEMA TMS                                  │
│                                                                      │
│  ┌──────────────────────────┐    ┌─────────────────────────────┐    │
│  │   TMS Admin Portal       │    │   TMS Móvil                 │    │
│  │   /TMS/                  │    │   /tms-movil/               │    │
│  │                          │    │                             │    │
│  │  Usuarios: admin         │    │  Usuarios: operador (campo) │    │
│  │  Pantallas: 13 módulos   │    │  Pantallas: 9 páginas       │    │
│  │  Función: despacho,      │    │  Función: registro viajes,  │    │
│  │  facturación, reportes,  │    │  cambio de status, fotos,   │    │
│  │  administración          │    │  gastos de ruta             │    │
│  │                          │    │                             │    │
│  │  config/db.php           │    │  config/app.php             │    │
│  └────────────┬─────────────┘    └───────────────┬─────────────┘    │
│               │  (mysqli directo)                  │  (mysqli directo)│
│               └──────────────┬─────────────────────┘                │
│                              │                                       │
│               ┌──────────────▼─────────────────────┐               │
│               │        MySQL — Base "TMS"            │               │
│               │                                      │               │
│               │  Tablas compartidas (16):            │               │
│               │  usuarios, agentes, unidades,        │               │
│               │  operadores, bodegas, compania,      │               │
│               │  movimientos, facturas,              │               │
│               │  facturas_movimientos, bitacora,     │               │
│               │  roles, modulos, rol_permisos,       │               │
│               │  usuario_roles, unidades_archivos,   │               │
│               │  operadores_archivos,                │               │
│               │  compania_archivos                   │               │
│               │                                      │               │
│               │  Tablas exclusivas móvil (2):        │               │
│               │  movimientos_intercambios            │               │
│               │  gastos_operador                     │               │
│               └──────────────────────────────────────┘               │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 2. Relación entre los dos proyectos

### 2.1 Qué comparten

| Elemento | TMS Admin | TMS Móvil | Notas |
|---|---|---|---|
| Base de datos | `TMS` (MySQL 8.4) | `TMS` (MySQL 8.4) | Mismo servidor, mismo nombre |
| Credenciales DB | `config/db.php` | `config/app.php` | **Duplicadas en texto plano** |
| Tabla `usuarios` | Read + Write | Read | Mismo login, mismas contraseñas |
| Tabla `movimientos` | CRUD completo | CRUD (sin pago/servicio) | Escritura concurrente sin lock |
| Tabla `bitacora` | Write (`modulo='*'`) | Write (`modulo='movil'`) | Ambas logean, distinto prefijo |
| Funciones PHP | `clean()`, `jsonResponse()`, `registrarBitacora()`, `obtenerAntes()` | Idem | **Código duplicado en ambos repos** |
| Patrones | PHP procedural + mysqli | Idem | Coherente, pero sin librería compartida |

### 2.2 Qué NO comparten (fricción de integración)

| Elemento | TMS Admin | TMS Móvil | Impacto |
|---|---|---|---|
| Archivos de intercambio | `movimientos.bol_intercambio` (varchar) | `movimientos_intercambios` (tabla) | Admin no ve fotos de campo |
| Gastos de operador | No existe UI | `gastos_operador` (tabla) | Admin no puede ver ni aprobar gastos |
| Reglas de status | Grafo de transiciones enforceado | Sin restricciones | Inconsistencia de datos posible |
| Bloqueo por `facturado` | Sí — cancelar billed movement bloqueado | No — el operador puede cancelarlo | Bug crítico activo |
| Validación de campos | Agente+Unidad+Operador obligatorios | Solo Origen+Destino | Movimientos incompletos en BD |
| Config de sesión | `verificarSesion()` | `verificarOperador()` | Implementaciones distintas del mismo concepto |
| Sistema de permisos | Granular (roles + módulos) | Simplificado (hardcoded) | El móvil ignora el sistema de roles |

---

## 3. Flujo completo: del operador a la oficina

### 3.1 Flujo nominal (sin fricción)

```
OPERADOR EN CAMPO (tms-movil)              DESPACHADOR EN OFICINA (TMS Admin)
─────────────────────────────              ──────────────────────────────────

1. Login en tms-movil/                     
   → sesión en tabla usuarios              

2. Crea movimiento (nuevo.php)             
   INSERT movimientos                      
   status='asignado', facturado=0          
   pago_operador=0, servicio='0'           
                                            3. Ve movimiento en módulo
                                               movimientos/index.php
                                               Completa: pago_operador, servicio
                                               UPDATE movimientos

4. Ve movimiento actualizado en
   pendientes.php (misma fila DB)

5. Cambia status → en_proceso             
   UPDATE movimientos.status='en_proceso'  
                                            6. Monitorea en dashboard
                                               "Movimientos en proceso" KPI

7. Entrega la carga
   Cambia status → finalizado             
   UPDATE movimientos.status='finalizado'  
   finalizado=1                            

8. Sube fotos de intercambio              
   (intercambio.php)                       
   INSERT movimientos_intercambios         
                                            ⚠️ ADMIN NO VE ESTAS FOTOS
                                            (tabla no tiene UI en TMS)

9. Registra gastos del viaje              
   (gastos.php)                            
   INSERT gastos_operador                  
                                            ⚠️ ADMIN NO VE ESTOS GASTOS
                                            (tabla no tiene UI en TMS)

                                           10. Crea factura (facturas/form.php)
                                               Solo disponible si status=finalizado
                                               INSERT facturas
                                               INSERT facturas_movimientos
                                               UPDATE movimientos.facturado=1

                                           11. Avanza factura:
                                               borrador→asignada→en_proceso→pagada

                                           12. Genera reporte
                                               reportes/api.php
```

### 3.2 Puntos de desconexión en el flujo

```
CAMPO                              BD COMPARTIDA                 OFICINA
─────                              ─────────────                 ───────

Fotos intercambio ──────────►  movimientos_intercambios  ──────► ❌ Sin UI
                                                                  Admin ciego

Gastos operador ────────────►  gastos_operador           ──────► ❌ Sin UI
                                                                  No se aprueban

Cancelar movimiento ────────►  UPDATE status='cancelado' ──────► ✅ Admin lo ve
  (aunque facturado=1)                                            Pero factura queda
                                                                  inconsistente

Status libre en móvil ──────►  UPDATE status='cualquiera' ────► ✅ Admin lo ve
                                                                  Pero lógica rota
```

---

## 4. APIs y comunicación

### 4.1 APIs internas (solo TMS Admin)

El portal administrativo expone endpoints internos (`api.php` por módulo):

| Endpoint | Método | Función | Consumidor |
|---|---|---|---|
| `movimientos/api.php?action=listar` | GET | Lista movimientos con filtros | JS del index.php |
| `movimientos/api.php?action=save` | POST | Crear/editar movimiento | Form JS |
| `movimientos/api.php?action=cambio_status` | POST | Cambiar status | Botones inline |
| `movimientos/api.php?action=eliminar` | POST | Soft delete | Botón eliminar |
| `movimientos/api.php?action=restaurar` | POST | Restaurar | Botón restaurar |
| `facturas/api.php?action=movimientos_disponibles` | GET | Movimientos elegibles para facturar | Form facturas |
| `facturas/api.php?action=cambio_status` | POST | Cambiar status factura | Botones |
| `reportes/api.php?action=movimientos` | GET | Reporte movimientos | Módulo reportes |
| `reportes/api.php?action=ganancias` | GET | Reporte ganancias | Módulo reportes |
| `reportes/api.php?action=facturas` | GET | Reporte facturas | Módulo reportes |

### 4.2 APIs del portal móvil

El portal móvil **no tiene endpoints de API**. Todas las pantallas son PHP server-side full-page. No hay AJAX interno en el móvil, excepto la subida de intercambios (`intercambio.php`) que usa `fetch()` para subir el blob comprimido.

### 4.3 Integración entre portales

**No existe ninguna llamada HTTP entre `/TMS/` y `/tms-movil/`.**

La "integración" es por base de datos compartida. El móvil puede ver datos del TMS porque lee las mismas tablas. No hay webhooks, no hay eventos, no hay mensajería.

```
TMS Admin  ──── HTTP ────►  ❌ No existe
tms-movil  ──── HTTP ────►  ❌ No existe

TMS Admin  ──── MySQL ──►  ✅ Misma BD
tms-movil  ──── MySQL ──►  ✅ Misma BD
```

---

## 5. Base de datos — esquema completo del sistema

### 5.1 Tabla maestra de tablas

| Tabla | Escriben | Leen | Propósito |
|---|---|---|---|
| `usuarios` | TMS (admin) | ambos | Cuentas de acceso |
| `agentes` | TMS (admin) | ambos | Clientes/brokers de carga |
| `unidades` | TMS (admin) | ambos | Flota de vehículos |
| `operadores` | TMS (admin) | ambos | Choferes |
| `bodegas` | TMS (admin) | ambos | Almacenes/forwarders |
| `compania` | TMS (admin) | TMS | Perfil empresa |
| `compania_archivos` | TMS (admin) | TMS | Docs corporativos |
| `movimientos` | **ambos** | **ambos** | ⭐ Tabla de integración principal |
| `facturas` | TMS (admin) | TMS | Facturas emitidas |
| `facturas_movimientos` | TMS (admin) | TMS | Pivot factura↔movimiento |
| `bitacora` | **ambos** | TMS (admin) | Auditoría unificada |
| `roles` | TMS (admin) | TMS | Roles de permisos |
| `modulos` | TMS (admin) | TMS | Catálogo de módulos |
| `rol_permisos` | TMS (admin) | TMS | Permisos por rol |
| `usuario_roles` | TMS (admin) | TMS | Asignación usuario↔rol |
| `unidades_archivos` | TMS (admin) | TMS | Docs de unidades |
| `operadores_archivos` | TMS (admin) | TMS | Docs de operadores |
| `movimientos_intercambios` | **tms-movil** | tms-movil | ⚠️ Fotos de campo — sin script SQL |
| `gastos_operador` | **tms-movil** | tms-movil | ⚠️ Gastos de ruta — sin script SQL |

### 5.2 Entidad central: `movimientos`

Es la única tabla que **ambos proyectos escriben concurrentemente**. Es el punto de integración de todo el sistema.

```
movimientos
├── id, fecha, origen, destino, num_caja
├── agente_id    → agentes.id       (quién paga)
├── unidad_id    → unidades.id      (qué camión)
├── operador_id  → operadores.id    (qué chofer)
├── bodega_id    → bodegas.id       (bodega origen, opcional)
├── servicio     VARCHAR(100)       ← lo completa admin (móvil lo deja en '0')
├── pago_operador DECIMAL           ← lo completa admin (móvil lo deja en 0)
├── referencia, comentario          ← ambos pueden editar
│
├── status       ENUM(asignado, en_proceso, finalizado, cancelado)
│               ← TMS enforcea grafo de transiciones
│               ← Móvil permite cualquier transición (BUG M-C1)
│
├── facturado    TINYINT(0|1)
│               ← TMS bloquea cancelar si facturado=1
│               ← Móvil no verifica facturado al cancelar (BUG M-C2)
│
├── finalizado   TINYINT(0|1)       ← se setea =1 cuando status=finalizado
├── bol_intercambio VARCHAR          ← campo legado, ya no se usa en móvil
├── confirmacion    VARCHAR          ← campo legado, ya no se usa en móvil
│
└── activo, deleted_at, deleted_by  ← soft delete
```

### 5.3 Migraciones ejecutadas (histórico)

| Migración | Cubierta por script | Estado |
|---|---|---|
| Schema base | `database.sql` (incluye v2 y v5) | ✅ |
| v2 — Facturación multi-tipo | `database_migration_v2.sql` | ✅ |
| v3 — Sistema de permisos | `database_migration_v3_permisos.sql` | ✅ |
| v4 — Bitácora | `database_migration_v4_bitacora.sql` | ✅ |
| v5 — Fix pivot facturas | `database_migration_v5_facturas_movimientos.sql` | ✅ |
| v6 — servicio VARCHAR | `database_migration_v6_servicio.sql` | ✅ |
| **v7 — Tablas móvil** | **❌ No existe** | **⚠️ Pendiente crear** |

---

## 6. Módulos existentes

### 6.1 TMS Admin Portal — módulos activos

| Módulo | Ruta | Estado | Completitud |
|---|---|---|---|
| Dashboard | `dashboard.php` | ✅ Funcional | Completo |
| Movimientos | `modulos/movimientos/` | ✅ Funcional | Completo |
| Facturas | `modulos/facturas/` | ✅ Funcional | Completo |
| Agentes | `modulos/agentes/` | ✅ Funcional | Completo |
| Unidades | `modulos/unidades/` | ✅ Funcional | Completo |
| Operadores | `modulos/operadores/` | ✅ Funcional | Completo |
| Bodegas | `modulos/bodegas/` | ✅ Funcional | Completo |
| Compañía | `modulos/compania/` | ✅ Funcional | Completo |
| Usuarios | `modulos/usuarios/` | ✅ Funcional | Completo |
| Permisos | `modulos/permisos/` | ✅ Funcional | Completo |
| Bitácora | `modulos/bitacora/` | ✅ Funcional | Solo lectura (correcto) |
| Perfil | `modulos/perfil/` | ✅ Funcional | Básico |
| Reportes | `modulos/reportes/` | ✅ Funcional | 3 reportes: movimientos, ganancias, facturas |

### 6.2 TMS Móvil — pantallas activas

| Pantalla | Archivo | Estado | Completitud |
|---|---|---|---|
| Login | `index.php` | ✅ Funcional | Completo |
| Dashboard | `home.php` | ✅ Funcional | Completo |
| Mis Movimientos | `pendientes.php` | ✅ Funcional | Falta paginación |
| Crear Movimiento | `nuevo.php` | ✅ Funcional | Faltan validaciones |
| Editar Movimiento | `editar.php` | ✅ Funcional | Correcto |
| Detalle + Status | `detalle.php` | ✅ Funcional | Sin reglas de transición |
| Intercambios (Fotos) | `intercambio.php` | ✅ Funcional | Sin puente a TMS |
| Gastos | `gastos.php` | ✅ Funcional | Solo semana actual |
| Calendario | `calendario.php` | ✅ Funcional | Completo |

---

## 7. Módulos faltantes

### 7.1 Ausentes en TMS Admin (afectan integración)

| Módulo | Impacto | Descripción |
|---|---|---|
| **Intercambios de campo** | Alto | Administrador no puede ver fotos/PDFs subidos por el operador desde el móvil. La tabla `movimientos_intercambios` existe pero no tiene UI en TMS. Debería verse en el detalle del movimiento. |
| **Gastos de operadores** | Alto | Los gastos registrados en móvil (`gastos_operador`) son invisibles para administración. No hay flujo de aprobación ni reporte de gastos. |
| **Alertas de vencimiento** | Medio | Sin módulo de alertas para licencias de operadores (`licencia_vence`) ni pólizas de unidades próximas a vencer. El campo existe; la alerta no. |
| **Liquidaciones de operadores** | Medio | No existe módulo de liquidación semanal por operador (pago_operador acumulado vs. gastos_operador). Sería el puente financiero entre movimientos y gastos. |
| **Notificaciones internas** | Medio | Sin sistema de notificaciones: el operador no sabe que le asignaron un movimiento; el admin no sabe que el operador subió fotos o registró gastos. |

### 7.2 Ausentes en TMS Móvil

| Pantalla | Impacto | Descripción |
|---|---|---|
| **Historial de gastos** | Bajo | `gastos.php` solo muestra la semana actual. No hay navegación de semanas anteriores (el calendario.php sí tiene navegación de semanas para movimientos). |
| **Perfil del operador** | Bajo | No hay pantalla para ver los datos propios (licencia, CDL, vencimientos). |
| **Búsqueda de movimientos** | Bajo | Solo filtros por status. Sin búsqueda por folio, caja, origen o destino. |

### 7.3 Ausentes en ambos proyectos (arquitectura del sistema)

| Componente | Impacto | Descripción |
|---|---|---|
| **Script SQL v7** | Crítico | `movimientos_intercambios` y `gastos_operador` existen en producción sin migración documentada. |
| **Librería compartida de helpers** | Medio | `clean()`, `registrarBitacora()`, `obtenerAntes()`, `jsonResponse()` están duplicados en los dos repos. Cualquier cambio debe hacerse dos veces. |
| **Enlace FK usuario↔operador** | Medio | `getOperadorActual()` del móvil usa `LIKE '%nombre%'` para encontrar el operador. Debería existir `operadores.usuario_id` o `usuarios.operador_id`. |
| **CSRF protection** | Medio | Ninguno de los dos portales protege formularios POST con tokens CSRF. |
| **Variables de entorno** | Bajo | Credenciales DB hardcoded en dos archivos distintos. |
| **PWA manifest** | Bajo | TMS Móvil tiene `apple-mobile-web-app-capable` pero no `manifest.json` ni service worker. |

---

## 8. Código duplicado entre proyectos

Esta sección es crítica para el rol de arquitecto: **antes de modificar cualquier función, verificar si está duplicada**.

| Función/Patrón | TMS Admin | TMS Móvil | Riesgo de divergencia |
|---|---|---|---|
| `clean($conn, $v)` | `config/db.php:~5` | `config/app.php:39` | Si se añade sanitización extra, hay que hacerlo en ambos |
| `jsonResponse(...)` | `config/db.php` | `config/app.php:44` | Misma firma, mismo comportamiento |
| `registrarBitacora(...)` | `includes/bitacora.php` | `config/app.php:102` | Firmas idénticas — versión móvil incluye `ip` y `user_agent` extra |
| `obtenerAntes(...)` | `includes/bitacora.php` | `config/app.php:141` | Idénticas |
| Patrón soft-delete | Todos los módulos | `detalle.php`, `gastos.php`, `intercambio.php` | Consistente |
| Semana domingo→sábado | — | `home.php:10-12` | ⚠️ `calendario.php` usa lunes→domingo — DIVERGENCIA YA PRESENTE |
| `password_verify()` | `index.php` | `index.php` | OK — coherente |

### Diferencia detectada en `registrarBitacora`

TMS Admin (en `includes/bitacora.php`) escribe `modulo` diferente a cómo lo hace el móvil. El móvil siempre pasa `'movil'` como primer argumento, lo que agrupa todas las acciones móviles en un solo módulo. El TMS usa el nombre del módulo específico (`'movimientos'`, `'facturas'`, etc.). **Esto es intencional** y permite filtrar en bitácora por origen.

---

## 9. Riesgos técnicos

### 9.1 Riesgos críticos

| ID | Riesgo | Probabilidad | Impacto | Descripción |
|---|---|---|---|---|
| R01 | Inconsistencia de estado por cancelación desde móvil | Alta | Crítico | El operador cancela un movimiento ya facturado. La factura en TMS queda en estado inconsistente (apunta a un movimiento cancelado). No hay alerta ni bloqueo. |
| R02 | Corrupción de estado por transiciones libres en móvil | Media | Alto | El operador cambia `finalizado→asignado`. El movimiento se "desfactura" en lógica de negocio pero `facturado` sigue en 1. El TMS no lo ofrecerá para refacturar. |
| R03 | Pérdida de datos en fresh install | Alta | Crítico | Sin migración v7, `movimientos_intercambios` y `gastos_operador` no existen. El app móvil falla silenciosamente en cualquier instalación nueva. |
| R04 | Credenciales duplicadas sin sincronizar | Media | Alto | Si se cambia la contraseña de MySQL, hay que actualizar `config/db.php` Y `config/app.php`. Una omisión tumba uno de los portales. |
| R05 | `getOperadorActual()` devuelve null silencioso | Alta | Alto | Si el nombre del usuario no coincide con el operador, el móvil muestra todo vacío. El operador piensa que no tiene movimientos asignados. Sin mensaje de error. |

### 9.2 Riesgos altos

| ID | Riesgo | Descripción |
|---|---|---|
| R06 | Sin CSRF en ningún portal | Ambas apps son vulnerables a ataques CSRF en cualquier acción destructiva (cambiar status, eliminar, etc.). Bajo riesgo en red local; alto si se expone a Internet. |
| R07 | SQL por interpolación con clean() | `clean()` mitiga la mayoría de los ataques, pero prepared statements son el estándar. Un path donde se omita `clean()` por error introduce inyección SQL. |
| R08 | Escritura concurrente sin transacciones | `movimientos` es escrita por ambos portales sin locking. Si admin edita y operador cambia status simultáneamente, el último en escribir gana sin advertencia. |
| R09 | Archivos `.php-old` accesibles | `detalle.php-old` y `pendientes.php-old` en tms-movil son accesibles por HTTP. Código viejo puede tener vulnerabilidades ya corregidas. |
| R10 | Limit 100 sin paginación en pendientes.php | Un operador con más de 100 movimientos históricos no puede verlos todos. Pierde acceso a fotos y gastos de viajes antiguos. |

### 9.3 Riesgos de deuda técnica

| ID | Riesgo | Descripción |
|---|---|---|
| R11 | Código helper duplicado | Si se corrige un bug en `registrarBitacora()` del TMS pero no en el móvil, la auditoría queda inconsistente entre portales. |
| R12 | Sin sistema de testing | Ningún test automatizado. Los bugs se detectan manualmente. El QA realizado fue manual con curl. |
| R13 | Sin .gitignore en tms-movil | El repositorio del móvil podría incluir uploads, logs o credenciales accidentalmente. |
| R14 | Semanas inconsistentes home vs calendario | `home.php` cuenta viajes de dom→sáb; `calendario.php` muestra lun→dom. El operador ve números distintos dependiendo de la pantalla. |

---

## 10. Recomendaciones de mejora

Las recomendaciones están ordenadas por **valor / esfuerzo** y agrupadas en fases.

### Fase 1 — Correcciones urgentes (sin nuevas funcionalidades)

Estas correcciones eliminan riesgos activos sin añadir complejidad.

#### 1.1 Crear migration v7 para tablas móviles
**Archivos a crear:** `TMS/database_migration_v7_movil.sql`
**Esfuerzo:** 30 min. **Impacto:** elimina R03.

```sql
CREATE TABLE IF NOT EXISTS movimientos_intercambios (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    movimiento_id   INT NOT NULL,
    usuario_id      INT,
    usuario_nombre  VARCHAR(150),
    tipo            ENUM('foto','pdf') DEFAULT 'foto',
    nombre_orig     VARCHAR(255),
    nombre_archivo  VARCHAR(255),
    ruta            VARCHAR(500),
    notas           TEXT,
    activo          TINYINT DEFAULT 1,
    deleted_at      DATETIME DEFAULT NULL,
    deleted_by      INT DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_movimiento (movimiento_id),
    INDEX idx_activo (activo)
);

CREATE TABLE IF NOT EXISTS gastos_operador (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    operador_id     INT NOT NULL,
    usuario_id      INT,
    fecha           DATE NOT NULL,
    semana_inicio   DATE,
    semana_fin      DATE,
    tipo_gasto      VARCHAR(50),
    monto           DECIMAL(10,2) NOT NULL,
    descripcion     TEXT,
    comprobante     VARCHAR(500),
    activo          TINYINT DEFAULT 1,
    deleted_at      DATETIME DEFAULT NULL,
    deleted_by      INT DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_operador (operador_id),
    INDEX idx_fecha (fecha)
);
```

#### 1.2 Aplicar reglas de transición de status en móvil
**Archivo a modificar:** `tms-movil/detalle.php`
**Esfuerzo:** 1 hora. **Impacto:** elimina R01 y R02.

Copiar el mismo mapa de transiciones del `TMS/modulos/movimientos/api.php` y agregar verificación de `facturado`.

#### 1.3 Eliminar archivos .php-old
**Archivos a eliminar:** `tms-movil/detalle.php-old`, `tms-movil/pendientes.php-old`
**Esfuerzo:** 5 min. **Impacto:** elimina R09.

#### 1.4 Agregar .gitignore a tms-movil
**Archivo a crear:** `tms-movil/.gitignore`
**Esfuerzo:** 5 min. **Impacto:** elimina R13.

```gitignore
uploads/
*.log
*.tmp
*.php-old
```

#### 1.5 Corregir inconsistencia de semana en home.php
**Archivo a modificar:** `tms-movil/home.php`
**Esfuerzo:** 20 min. **Impacto:** elimina R14.
Cambiar a `lunes→domingo` para consistencia con `calendario.php`.

### Fase 2 — Puentes de integración (alta visibilidad)

Conectan los dos portales sin cambios de arquitectura.

#### 2.1 Ver intercambios de campo en TMS Admin
**Módulo:** Ampliar detalle de movimiento en TMS
**Archivos:** `TMS/modulos/movimientos/` — agregar sección "Fotos de Campo"
**Query:** `SELECT * FROM movimientos_intercambios WHERE movimiento_id=? AND activo=1`
**Esfuerzo:** 3-4 horas.

#### 2.2 Ver gastos de operador en TMS Admin
**Módulo:** Nuevo módulo `modulos/gastos/` o integrar en el módulo `operadores`
**Esfuerzo:** 6-8 horas.
Incluir: listado por operador/semana, totales, aprobar/rechazar gasto.

#### 2.3 Vincular FK usuario↔operador
**Acción:** Agregar `operadores.usuario_id INT NULL` + UPDATE de registros existentes
**Impacto en móvil:** `getOperadorActual()` deja de usar LIKE y usa la FK directa
**Esfuerzo:** 2 horas (migración + código). **Elimina:** R05.

### Fase 3 — Arquitectura compartida (reduce deuda técnica)

#### 3.1 Librería de helpers compartida
**Propuesta:** Crear `shared/helpers.php` con las funciones comunes y hacer que ambos `config/*.php` lo incluyan via `require_once`.

```
tms-ecosystem/          ← directorio raíz
├── shared/
│   ├── helpers.php     ← clean(), jsonResponse(), registrarBitacora(), obtenerAntes()
│   └── db_connect.php  ← configuración de conexión (con variables de entorno)
├── TMS/
│   └── config/db.php   ← require_once '../../shared/helpers.php'
└── tms-movil/
    └── config/app.php  ← require_once '../../shared/helpers.php'
```

**Esfuerzo:** 4-6 horas (refactor sin cambio de comportamiento).
**Elimina:** R04, R11 (una sola fuente de verdad para helpers).

#### 3.2 Variables de entorno para credenciales
**Propuesta:** Crear `.env` en cada proyecto (excluido de Git) leído con `$_ENV` o una función `env()` simple.

```php
// shared/env.php
function env($key, $default = null) {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}
// Uso:
$conn = mysqli_connect(env('DB_HOST','localhost'), env('DB_USER'), env('DB_PASS'), env('DB_NAME','TMS'));
```

**Esfuerzo:** 2 horas. **Elimina:** R04.

### Fase 4 — Funcionalidades nuevas (roadmap)

| Feature | Valor de negocio | Esfuerzo | Prioridad |
|---|---|---|---|
| Alertas de vencimiento de licencias (en dashboard TMS) | Alto | Bajo (query + banner) | Alta |
| Liquidación semanal de operadores (TMS) | Alto | Medio (nuevo módulo) | Alta |
| Notificaciones push al operador (nuevo movimiento asignado) | Alto | Alto (Web Push) | Media |
| Exportar reportes a CSV | Medio | Bajo (1-2 horas) | Media |
| Historial de gastos navegable en móvil | Bajo | Bajo (copiar patrón calendario) | Baja |
| PWA manifest + service worker | Bajo | Bajo | Baja |
| PDF de facturas generado por sistema | Alto | Alto (librería PDF) | Media |
| Búsqueda global en TMS | Medio | Medio | Baja |
| Perfil del operador en móvil | Bajo | Bajo | Baja |

---

## 11. Posibles refactorizaciones

### 11.1 Refactorización: unificación de helpers (alta prioridad)

**Problema:** Las funciones `clean()`, `registrarBitacora()`, `obtenerAntes()`, `jsonResponse()` están copiadas y pegadas entre `TMS/config/db.php` y `tms-movil/config/app.php`. Un bug corregido en una no se propaga a la otra.

**Solución:** Extraer a archivo compartido. No requiere cambio de arquitectura, solo mover código.

**Impacto:** Afecta ambos proyectos. Requiere ajuste de paths en ambos `config/*.php`. Cero cambio de comportamiento.

### 11.2 Refactorización: getOperadorActual() con FK directa

**Problema:** La función de vinculación usuario↔operador usa LIKE frágil.

**Solución mínima:**
```sql
-- Migración v8
ALTER TABLE operadores ADD COLUMN usuario_id INT NULL DEFAULT NULL;
ALTER TABLE operadores ADD INDEX idx_usuario_id (usuario_id);
-- UPDATE manual o con script para vincular registros existentes
```

```php
// config/app.php — getOperadorActual() nuevo
function getOperadorActual($conn) {
    $uid = intval($_SESSION['usuario_id'] ?? 0);
    $nombre = $_SESSION['usuario_nombre'] ?? '';
    $rol    = $_SESSION['usuario_rol']    ?? 'operador';

    $op = null;
    if ($uid) {
        $op = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id, nombre, telefono FROM operadores
             WHERE usuario_id = $uid AND activo = 1 LIMIT 1"));
    }
    // Fallback al LIKE solo si la FK no está configurada
    if (!$op && $nombre) {
        $primero = clean($conn, strtok($nombre, ' '));
        $op = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id, nombre, telefono FROM operadores
             WHERE activo = 1 AND nombre LIKE '%$primero%' LIMIT 1"));
    }
    return [
        'usuario_id'  => $uid,
        'nombre'      => $nombre,
        'rol'         => $rol,
        'operador_id' => $op['id']     ?? null,
        'op_nombre'   => $op['nombre'] ?? $nombre,
    ];
}
```

### 11.3 Refactorización: reglas de transición como constante compartida

**Problema:** Las reglas de transición de status de movimiento están definidas (y enforceadas) en `TMS/modulos/movimientos/api.php` pero no en `tms-movil/detalle.php`. Son la misma lógica.

**Solución:** Definir las reglas en el archivo shared (o duplicar con intención) y referenciarlas desde ambos puntos.

```php
// shared/helpers.php — agregar
const MOVIMIENTO_TRANSICIONES = [
    'asignado'   => ['en_proceso', 'cancelado'],
    'en_proceso' => ['asignado', 'finalizado', 'cancelado'],
    'finalizado' => [],
    'cancelado'  => [],
];
```

### 11.4 Refactorización: puente de archivos (intercambios)

**Problema:** Los archivos de campo (fotos de intercambio) están en una tabla que el TMS ignora, y los archivos del TMS (bol_intercambio, confirmacion) son paths en strings que el móvil ignora.

**Solución a largo plazo:** Unificar en `movimientos_intercambios` como tabla de documentos del movimiento. Deprecar los campos `bol_intercambio` y `confirmacion` como paths y migrar su contenido a la tabla.

**Solución a corto plazo:** Mostrar `movimientos_intercambios` en el detalle del movimiento en TMS (lectura solamente). Esfuerzo: 2-3 horas.

---

## 12. Checklist del arquitecto

Antes de cualquier cambio de código, verificar:

```
□ ¿El cambio afecta lógica de movimientos?
  → Revisar TMS/modulos/movimientos/api.php Y tms-movil/detalle.php
  → Ambos deben mantenerse coherentes en reglas de status y facturado

□ ¿El cambio modifica funciones helper (clean, registrarBitacora, etc.)?
  → Actualizar AMBOS config/db.php y config/app.php
  → Mientras no exista librería compartida, son dos fuentes separadas

□ ¿El cambio agrega una tabla nueva?
  → Crear migration SQL en TMS/database_migration_v{N}.sql
  → Documentar en session_summary.md

□ ¿El cambio modifica la tabla movimientos?
  → Ambos proyectos escriben esta tabla — verificar impacto en ambos
  → Si se agrega columna, verificar que nuevo.php en móvil no la sobreescriba

□ ¿El cambio afecta la bitácora?
  → Verificar que el módulo que se registra sea correcto
  → TMS: nombre del módulo específico. Móvil: 'movil'

□ ¿El cambio toca archivos físicos (uploads)?
  → TMS guarda en /TMS/uploads/
  → Móvil guarda en /tms-movil/uploads/
  → Son directorios separados — un portal no puede ver archivos del otro
```

---

## 13. Resumen ejecutivo para toma de decisiones

### Lo que funciona bien
- Stack técnico coherente en ambos proyectos (PHP procedural, mismos patrones)
- Bitácora unificada — trazabilidad completa de operaciones en ambos portales
- Flujo core (crear movimiento → facturar) funciona end-to-end
- UI del móvil es genuinamente mobile-first con compresión de imágenes en cliente

### Lo que hay que resolver para ser un sistema robusto
1. **Script SQL v7** — indispensable para reproducibilidad (30 min de esfuerzo)
2. **Reglas de status en móvil** — previene corrupción de datos activa (1 hora)
3. **Puente intercambios** — el valor principal del móvil (fotos de campo) no llega a la oficina (4 horas)
4. **FK usuario↔operador** — elimina el mayor punto de fallo silencioso (2 horas)

### Lo que puede esperar
- CSRF protection (arquitectural, requiere tiempo)
- Librería compartida (refactor seguro pero no urgente)
- PWA, notificaciones push (features valiosos pero no críticos)

### Deuda técnica acumulada estimada

| Categoría | Horas estimadas para resolver |
|---|---|
| Correcciones urgentes (Fase 1) | ~4 horas |
| Puentes de integración (Fase 2) | ~15 horas |
| Arquitectura compartida (Fase 3) | ~10 horas |
| Features nuevos (Fase 4) | ~40 horas |
| **Total deuda acumulada** | **~69 horas** |

---

*Este documento debe actualizarse cada vez que se añadan módulos, tablas, o cambien flujos importantes en cualquiera de los dos proyectos.*
