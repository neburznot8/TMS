# TMS — Business Workflows

Derived from a read-only review of `agentes`, `operadores`, `movimientos`, and `facturas` modules (forms + `api.php` handlers) and the DB schema. No application code was modified to produce this document.

---

## 1. Agent Workflow

**Module:** `modulos/agentes/` · **Table:** `agentes`

An agent is the billing counterparty for a movement — the broker/customer who gets invoiced. It must exist before a movement can reference it.

### Lifecycle

```
┌─────────────┐     ┌──────────────────────┐     ┌───────────────┐
│  Create      │ --> │  Active (activo=1)   │ --> │  Soft delete   │
│  agentes.tipo│     │  used by movimientos │     │  (activo=0,    │
│  + datos     │     │  and facturas        │     │  deleted_at)   │
└─────────────┘     └──────────────────────┘     └───────────────┘
```

### `tipo` — billing classification (chosen at creation, editable)

| `tipo` | Meaning | Downstream effect |
|---|---|---|
| `individual` | Bill per movement | Suggests `modo_factura = individual_por_movimiento` later |
| `grupal` | Consolidate several movements into one invoice | Suggests a single consolidated invoice |
| `factoria` | Agent factors its own invoice (factoraje) | Suggests `tipo_factura = factoraje` + an uploaded invoice file |

> Note: `tipo` on the agent is only a **UI default** — the actual invoice type is re-selected (and can differ) when the invoice is created. Nothing in the database enforces that an agent's invoices match its `tipo`.

### Example

```
POST agentes/form.php
  tipo            = "grupal"
  nombre          = "Logística del Norte SA"
  mc              = "MC-123456"
  contacto_nombre = "Juan Pérez"
  contacto_email  = "juan@logisticanorte.com"
→ INSERT INTO agentes (...) → agentes.id = 14
```

`agentes.id = 14` is now selectable as `agente_id` when creating a movement, and later as the billed party on a `factura`.

---

## 2. Operator Workflow

**Module:** `modulos/operadores/` · **Tables:** `operadores`, `operadores_archivos`

An operator is the driver assigned to a movement. Compliance data (license, CDL, expiration) is tracked alongside an optional document set.

### Lifecycle

```
┌───────────────┐     ┌────────────────────────┐     ┌───────────────────┐
│ Create driver  │ --> │ Attach documents        │ --> │ Used on           │
│ (licencia,     │     │ (licencia/medico/foto)  │     │ movimientos.      │
│  cdl, etc.)    │     │ -> operadores_archivos  │     │ operador_id       │
└───────────────┘     └────────────────────────┘     └───────────────────┘
        │                                                      │
        ▼                                                      ▼
  licencia_vence tracked                          soft-deleted (activo=0)
  for compliance/expiry                           if driver leaves —
                                                    historic movements keep
                                                    the FK (ON DELETE SET NULL
                                                    only applies to hard delete)
```

### Example

```
POST operadores/form.php
  nombre          = "Carlos Mendoza"
  telefono        = "555-0102"
  licencia_num    = "TXDL-998877"
  licencia_estado = "TX"
  licencia_vence  = "2026-09-30"
  cdl             = 1
  endorsements    = "Hazmat, Tanker"
→ INSERT INTO operadores (...) → operadores.id = 9

POST operadores/archivos.php
  operador_id = 9
  tipo        = "licencia"
  archivo     = licencia_carlos.pdf
→ INSERT INTO operadores_archivos (...) -> saved to uploads/operadores/9/
```

`operadores.id = 9` is now selectable as `operador_id` on a movement.

---

## 3. Movement Workflow

**Module:** `modulos/movimientos/` · **Table:** `movimientos`

The operational core. A movement is a single trip/load that ties together an agent, a unit, an operator, and optionally a warehouse.

### Lifecycle — two independent state tracks

```
OPERATIONAL STATUS                          BILLING STATE
─────────────────────                       ──────────────────────
  asignado                                    facturado = 0
     │  (driver dispatched)                       │
     ▼                                             │  (movement selected
  en_proceso                                       │   into an invoice —
     │  (in transit)                               │   see Invoice Workflow)
     ▼                                             ▼
  finalizado  ───────────────────────────►   facturado = 1
     │
     ▼ (or, at any point)
  cancelado
```

These two tracks are **independent**: a movement can be `finalizado` and still `facturado=0` (delivered, not yet billed), or even get cancelled after being billed (the schema doesn't block that combination — worth a business-rule check if it matters).

### Required links

```
movimientos
 ├─ agente_id    → agentes      (who is billed)
 ├─ unidad_id    → unidades     (which truck)
 ├─ operador_id  → operadores   (which driver)
 └─ bodega_id    → bodegas      (optional, which warehouse)
```

### Example

```
POST movimientos/form.php
  agente_id     = 14   (Logística del Norte SA)
  unidad_id     = 7    (truck #7)
  operador_id   = 9    (Carlos Mendoza)
  bodega_id     = 3    (Bodega Laredo)
  fecha         = 2026-06-10
  origen        = "Laredo, TX"
  destino       = "Monterrey, NL"
  num_caja      = "CAJA-4521"
  servicio      = "Cross-dock"
  pago_operador = 350.00
  status        = "asignado"
→ INSERT INTO movimientos (...) → movimientos.id = 231, facturado = 0 (default)

-- driver picks up the load
PATCH (cambio_status) movimientos.id=231 → status = "en_proceso"

-- load delivered
PATCH (cambio_status) movimientos.id=231 → status = "finalizado"
-- still facturado = 0 at this point — it now appears in
-- "movimientos_disponibles" for invoicing
```

---

## 4. Invoice Workflow

**Module:** `modulos/facturas/` · **Tables:** `facturas`, `facturas_movimientos`

Converts one or more billable movements into an invoice against an agent. This is the most branching workflow in the system — the path taken depends on `modo_factura` / `tipo_factura`.

### Eligibility gate

A movement is only offered to an invoice if:

```
movimientos.activo = 1  AND  movimientos.facturado = 0
```

(`facturas/api.php` → `movimientos_disponibles` / `movimientoDisponible()`)

### Decision flow

```
                    ┌─────────────────────────────┐
                    │ Select agente_id              │
                    │ Load movimientos_disponibles  │
                    │ (activo=1, facturado=0)       │
                    └───────────────┬───────────────┘
                                    │
                    Select movements + billing mode
                                    │
        ┌───────────────────────────┼───────────────────────────┐
        ▼                            ▼                            ▼
 individual_por_movimiento       grupal                     factoraje
        │                            │                            │
        ▼                            ▼                            ▼
 ONE invoice PER movement      ONE invoice for ALL          ONE invoice, tagged
 (loop: N movements →          selected movements           'factoraje', agent's
  N invoices, each needs       (single total monto)         own file attached
  its own monto)                                            (archivo_factoraje)
        │                            │                            │
        └─────────────┬──────────────┴──────────────┬─────────────┘
                       ▼                              ▼
              INSERT INTO facturas            INSERT INTO facturas_movimientos
              (folio auto: FAC-00001,          (factura_id, movimiento_id)
               FAC-00002, ...)                 for every linked movement
                       │                              │
                       └──────────────┬───────────────┘
                                       ▼
                          UPDATE movimientos
                          SET facturado = 1
                          (movement now locked out of
                           future invoice selection)
                                       │
                                       ▼
                          registrarBitacora('crear', ...)
                          (audit log, before=null/after=snapshot)
```

All of this for a *new* invoice runs inside a single DB transaction (`mysqli_begin_transaction` / `commit` / `rollback`) — if any movement turns out unavailable or any insert fails, nothing is committed.

### Invoice status lifecycle (post-creation)

```
borrador → asignada → en_proceso → pagada
              │
              └────────────► cancelada
```

Moving to `pagada` auto-stamps `fecha_pago = CURDATE()`.

### Delete / restore — the "give back" mechanism

```
DELETE factura
   │
   ├─ facturas.activo = 0, deleted_at = NOW(), deleted_by = <user>
   ├─ facturas_movimientos.activo = 0  (for that invoice's links)
   └─ movimientos.facturado = 0        (movements become available again)

RESTORE factura
   │
   ├─ re-check: is any of its movements now linked to a DIFFERENT
   │            active invoice? → if yes, BLOCK restore
   ├─ facturas_movimientos.activo = 1
   ├─ movimientos.facturado = 1
   └─ facturas.activo = 1, deleted_at = NULL, deleted_by = NULL
```

### Worked Example A — Individual billing

Agent 14 (`tipo='grupal'` set at creation, but operator picks individual mode here anyway — allowed):

```
Selected movimientos: [231, 232]
modo_factura = individual_por_movimiento
montos_movimiento = { 231: 480.00, 232: 510.00 }

→ INSERT facturas (folio='FAC-00041', tipo_factura='individual', monto=480.00, agente_id=14)
  INSERT facturas_movimientos (factura_id=41, movimiento_id=231)
  UPDATE movimientos SET facturado=1 WHERE id=231

→ INSERT facturas (folio='FAC-00042', tipo_factura='individual', monto=510.00, agente_id=14)
  INSERT facturas_movimientos (factura_id=42, movimiento_id=232)
  UPDATE movimientos SET facturado=1 WHERE id=232

Result: 2 separate invoices, FAC-00041 and FAC-00042.
```

### Worked Example B — Grupal (consolidated) billing

```
Selected movimientos: [233, 234, 235]   (same agent, different dates)
modo_factura = grupal
monto = 1850.00   (single total entered manually)

→ INSERT facturas (folio='FAC-00043', tipo_factura='grupal', monto=1850.00, agente_id=14)
  INSERT facturas_movimientos (factura_id=43, movimiento_id=233)
  INSERT facturas_movimientos (factura_id=43, movimiento_id=234)
  INSERT facturas_movimientos (factura_id=43, movimiento_id=235)
  UPDATE movimientos SET facturado=1 WHERE id IN (233,234,235)

Result: 1 invoice, FAC-00043, covering 3 movements.
v_facturas_detalle would show:
  rutas = "Laredo, TX → Monterrey, NL | Reynosa, TX → Saltillo, CO | ..."
  num_movimientos = 3
```

### Worked Example C — Factoraje

```
Selected movimientos: [236]
tipo_factura = factoraje
monto = 720.00
archivo_factoraje = "agente14_invoice_0099.pdf"   (agent's own invoice, uploaded)

→ INSERT facturas (folio='FAC-00044', tipo_factura='factoraje', monto=720.00,
                    agente_id=14, archivo_factoraje='agente14_invoice_0099.pdf')
  INSERT facturas_movimientos (factura_id=44, movimiento_id=236)
  UPDATE movimientos SET facturado=1 WHERE id=236

Result: TMS tracks the agent's self-issued invoice against the linked movement,
without generating its own billing document for that movement.
```

---

## End-to-End Flow (all four workflows combined)

```
 [Agent Workflow]        [Operator Workflow]
   agentes.id=14           operadores.id=9
        │                       │
        └───────────┬───────────┘
                     ▼
           [Movement Workflow]
       movimientos.id=231..236
       (status: asignado → en_proceso → finalizado)
       (facturado: 0 ──────────────────┐
                                        │
                     ▼                  │ becomes 1 once invoiced
           [Invoice Workflow]           │
       movimientos_disponibles ◄────────┘
       (facturado=0, activo=1)
                     │
        individual / grupal / factoraje
                     ▼
        facturas + facturas_movimientos
                     │
       borrador → asignada → en_proceso → pagada
                     │
            (delete frees movements;
             restore re-claims them if still free)
```
