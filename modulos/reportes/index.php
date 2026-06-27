<?php
// /TMS/modulos/reportes/index.php
$pageTitle    = 'Reportes';
$activeModule = 'reportes';
require_once __DIR__ . '/../../includes/layout.php';
verificarPermiso('reportes');

// ── Catálogos para filtros ───────────────────────────────────
$agentes    = mysqli_query($conn, "SELECT id, nombre FROM agentes   WHERE activo=1 ORDER BY nombre");
$operadores = mysqli_query($conn, "SELECT id, nombre FROM operadores WHERE activo=1 ORDER BY nombre");
$unidades   = mysqli_query($conn, "SELECT id, numero FROM unidades  WHERE activo=1 ORDER BY numero");

$tab = $_GET['tab'] ?? 'movimientos';
?>

<div class="page-header">
    <div>
        <div class="page-title">Reportes</div>
        <div class="page-subtitle">Consulta y exporta información del sistema</div>
    </div>
</div>

<!-- Tabs -->
<div class="tabs-wrap" style="margin-bottom:20px;">
    <div class="tabs">
        <button class="tab-btn <?= $tab==='movimientos'?'active':'' ?>"
                onclick="switchTab('movimientos')">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
            </svg>
            Movimientos
        </button>
        <button class="tab-btn <?= $tab==='ganancias'?'active':'' ?>"
                onclick="switchTab('ganancias')">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="12" y1="1" x2="12" y2="23"/>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
            Ganancias
        </button>
        <button class="tab-btn <?= $tab==='facturas'?'active':'' ?>"
                onclick="switchTab('facturas')">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            Facturas por Cliente
        </button>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════
     TAB 1 — MOVIMIENTOS POR FECHA
════════════════════════════════════════════════════════════ -->
<div id="tab-movimientos" class="tab-panel <?= $tab==='movimientos'?'':'d-none' ?>">
    <div class="card" style="margin-bottom:16px;">
        <div class="card-header"><span class="card-title">Filtros</span></div>
        <div class="card-body" style="padding:16px;">
            <div class="form-row" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
                <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                    <label>Fecha inicio</label>
                    <input type="date" id="mov_fecha_ini" value="<?= date('Y-m-01') ?>">
                </div>
                <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                    <label>Fecha fin</label>
                    <input type="date" id="mov_fecha_fin" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                    <label>Status</label>
                    <select id="mov_status">
                        <option value="">Todos</option>
                        <option value="asignado">Asignado</option>
                        <option value="en_proceso">En Proceso</option>
                        <option value="finalizado">Finalizado</option>
                        <option value="cancelado">Cancelado</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                    <label>Operador</label>
                    <select id="mov_operador">
                        <option value="">Todos</option>
                        <?php while ($r = mysqli_fetch_assoc($operadores)): ?>
                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                    <label>Unidad</label>
                    <select id="mov_unidad">
                        <option value="">Todas</option>
                        <?php while ($r = mysqli_fetch_assoc($unidades)): ?>
                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['numero']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button class="btn btn-accent" onclick="cargarMovimientos()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        Buscar
                    </button>
                    <button class="btn btn-outline" onclick="exportarCSV('movimientos')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        CSV
                    </button>
                    <button class="btn btn-outline" onclick="window.print()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 6 2 18 2 18 9"/>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <rect x="6" y="14" width="12" height="8"/>
                        </svg>
                        Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Totales rápidos -->
    <div id="mov_totales" class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:16px;display:none;"></div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Resultados</span>
            <span id="mov_count" style="font-size:13px;color:var(--text-muted);"></span>
        </div>
        <div id="mov_loading" style="padding:40px;text-align:center;color:var(--text-muted);display:none;">
            Cargando...
        </div>
        <div class="table-wrapper" id="mov_table_wrap">
            <table id="mov_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Origen → Destino</th>
                        <th class="hide-mobile">Agente</th>
                        <th class="hide-mobile">Operador</th>
                        <th class="hide-mobile">Unidad</th>
                        <th>Status</th>
                        <th style="text-align:right;">Servicio</th>
                        <th style="text-align:right;" class="hide-mobile">Pago Op.</th>
                    </tr>
                </thead>
                <tbody id="mov_tbody">
                    <tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:30px;">
                        Selecciona un rango de fechas y haz clic en Buscar.
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>


<!-- ═══════════════════════════════════════════════════════════
     TAB 2 — GANANCIAS
════════════════════════════════════════════════════════════ -->
<div id="tab-ganancias" class="tab-panel <?= $tab==='ganancias'?'':'d-none' ?>">
    <div class="card" style="margin-bottom:16px;">
        <div class="card-header"><span class="card-title">Filtros</span></div>
        <div class="card-body" style="padding:16px;">
            <div class="form-row" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
                <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                    <label>Fecha inicio</label>
                    <input type="date" id="gan_fecha_ini" value="<?= date('Y-m-01') ?>">
                </div>
                <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                    <label>Fecha fin</label>
                    <input type="date" id="gan_fecha_fin" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                    <label>Agrupar por</label>
                    <select id="gan_grupo">
                        <option value="dia">Día</option>
                        <option value="semana">Semana</option>
                        <option value="mes" selected>Mes</option>
                        <option value="agente">Agente</option>
                        <option value="operador">Operador</option>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button class="btn btn-accent" onclick="cargarGanancias()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        Calcular
                    </button>
                    <button class="btn btn-outline" onclick="exportarCSV('ganancias')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        CSV
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- KPIs ganancias -->
    <div id="gan_kpis" class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:16px;display:none;"></div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Desglose</span>
        </div>
        <div class="table-wrapper">
            <table id="gan_table">
                <thead>
                    <tr>
                        <th id="gan_col_grupo">Período</th>
                        <th style="text-align:right;">Movimientos</th>
                        <th style="text-align:right;">Ingreso (Servicio)</th>
                        <th style="text-align:right;">Gasto (Pago Op.)</th>
                        <th style="text-align:right;">Ganancia Neta</th>
                        <th style="text-align:right;">Margen %</th>
                    </tr>
                </thead>
                <tbody id="gan_tbody">
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">
                        Selecciona un rango y haz clic en Calcular.
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>


<!-- ═══════════════════════════════════════════════════════════
     TAB 3 — FACTURAS POR CLIENTE
════════════════════════════════════════════════════════════ -->
<div id="tab-facturas" class="tab-panel <?= $tab==='facturas'?'':'d-none' ?>">
    <div class="card" style="margin-bottom:16px;">
        <div class="card-header"><span class="card-title">Filtros</span></div>
        <div class="card-body" style="padding:16px;">
            <div class="form-row" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
                <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                    <label>Fecha inicio</label>
                    <input type="date" id="fac_fecha_ini" value="<?= date('Y-m-01') ?>">
                </div>
                <div class="form-group" style="flex:1;min-width:140px;margin:0;">
                    <label>Fecha fin</label>
                    <input type="date" id="fac_fecha_fin" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="form-group" style="flex:1;min-width:180px;margin:0;">
                    <label>Cliente (Agente)</label>
                    <select id="fac_agente">
                        <option value="">Todos</option>
                        <?php
                        $agentes2 = mysqli_query($conn, "SELECT id, nombre FROM agentes WHERE activo=1 ORDER BY nombre");
                        while ($r = mysqli_fetch_assoc($agentes2)):
                        ?>
                        <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['nombre']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                    <label>Status factura</label>
                    <select id="fac_status">
                        <option value="">Todos</option>
                        <option value="borrador">Borrador</option>
                        <option value="asignada">Asignada</option>
                        <option value="en_proceso">En Proceso</option>
                        <option value="pagada">Pagada</option>
                        <option value="cancelada">Cancelada</option>
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button class="btn btn-accent" onclick="cargarFacturas()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        Buscar
                    </button>
                    <button class="btn btn-outline" onclick="exportarCSV('facturas')">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        CSV
                    </button>
                    <button class="btn btn-outline" onclick="window.print()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 6 2 18 2 18 9"/>
                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                            <rect x="6" y="14" width="12" height="8"/>
                        </svg>
                        Imprimir
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- KPIs facturas -->
    <div id="fac_kpis" class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:16px;display:none;"></div>

    <div class="card">
        <div class="card-header">
            <span class="card-title">Facturas</span>
            <span id="fac_count" style="font-size:13px;color:var(--text-muted);"></span>
        </div>
        <div class="table-wrapper">
            <table id="fac_table">
                <thead>
                    <tr>
                        <th>Folio</th>
                        <th>Fecha Emisión</th>
                        <th>Cliente</th>
                        <th class="hide-mobile">Tipo</th>
                        <th class="hide-mobile">Movimientos</th>
                        <th style="text-align:right;">Monto</th>
                        <th>Status</th>
                        <th class="hide-mobile">Fecha Pago</th>
                    </tr>
                </thead>
                <tbody id="fac_tbody">
                    <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px;">
                        Selecciona un rango de fechas y haz clic en Buscar.
                    </td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>


<style>
/* ── Tabs ── */
.tabs-wrap { border-bottom: 2px solid var(--border); }
.tabs { display:flex; gap:4px; }
.tab-btn {
    display:flex; align-items:center; gap:6px;
    padding:9px 16px; border:none; background:none;
    font-family:var(--font); font-size:13px; font-weight:500;
    color:var(--text-muted); cursor:pointer; border-bottom:2px solid transparent;
    margin-bottom:-2px; transition:color .15s;
}
.tab-btn:hover { color:var(--navy); }
.tab-btn.active { color:var(--accent-dark); border-bottom-color:var(--accent-dark); }
.d-none { display:none !important; }

/* ── Print ── */
@media print {
    .sidebar, .topbar, .btn, .tabs-wrap, .card-header .btn,
    .form-group, .card-body { display:none !important; }
    .tab-panel:not(.d-none) { display:block !important; }
    .card { box-shadow:none; border:1px solid #ccc; }
}
</style>

<script>
// ─── Tab switching ────────────────────────────────────────────
function switchTab(name) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('d-none'));
    document.querySelector(`[onclick="switchTab('${name}')"]`).classList.add('active');
    document.getElementById('tab-' + name).classList.remove('d-none');
}

// ─── Badges ──────────────────────────────────────────────────
const STATUS_BADGE = {
    asignado:'badge-asignado', en_proceso:'badge-proceso',
    finalizado:'badge-finalizado', cancelado:'badge-cancelado',
    borrador:'badge-secondary', asignada:'badge-asignado',
    pagada:'badge-finalizado', cancelada:'badge-cancelado'
};
const STATUS_LABEL = {
    asignado:'Asignado', en_proceso:'En Proceso', finalizado:'Finalizado',
    cancelado:'Cancelado', borrador:'Borrador', asignada:'Asignada',
    pagada:'Pagada', cancelada:'Cancelada'
};
function badge(s) {
    return `<span class="badge ${STATUS_BADGE[s]||'badge-secondary'}">${STATUS_LABEL[s]||s}</span>`;
}
function fmt(n) {
    return '$' + parseFloat(n||0).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
}

// ─── TAB 1: MOVIMIENTOS ───────────────────────────────────────
let _movData = [];
function cargarMovimientos() {
    const fi = document.getElementById('mov_fecha_ini').value;
    const ff = document.getElementById('mov_fecha_fin').value;
    const st = document.getElementById('mov_status').value;
    const op = document.getElementById('mov_operador').value;
    const un = document.getElementById('mov_unidad').value;

    document.getElementById('mov_loading').style.display = 'block';
    document.getElementById('mov_table_wrap').style.display = 'none';
    document.getElementById('mov_totales').style.display = 'none';

    fetch(`/TMS/modulos/reportes/api.php?action=movimientos&fi=${fi}&ff=${ff}&status=${st}&operador_id=${op}&unidad_id=${un}`)
        .then(r => r.json())
        .then(d => {
            document.getElementById('mov_loading').style.display = 'none';
            document.getElementById('mov_table_wrap').style.display = '';
            if (!d.success) { showToast(d.message || 'Error', 'danger'); return; }
            _movData = d.rows || [];
            renderMovimientos(_movData);
            renderMovTotales(d.totales);
        })
        .catch(() => {
            document.getElementById('mov_loading').style.display = 'none';
            showToast('Error de conexión', 'danger');
        });
}

function renderMovimientos(rows) {
    const tb = document.getElementById('mov_tbody');
    document.getElementById('mov_count').textContent = rows.length + ' resultado(s)';
    if (!rows.length) {
        tb.innerHTML = `<tr><td colspan="9" style="text-align:center;color:var(--text-muted);padding:30px;">Sin resultados para los filtros seleccionados.</td></tr>`;
        return;
    }
    tb.innerHTML = rows.map(r => `
        <tr>
            <td style="color:var(--text-muted);font-size:12px;">#${r.id}</td>
            <td>${r.fecha}</td>
            <td>
                <strong style="font-size:13px;">${esc(r.origen)}</strong>
                <span style="color:var(--text-muted);"> → </span>
                <strong style="font-size:13px;">${esc(r.destino)}</strong>
                ${r.num_caja ? `<br><span style="font-size:11px;color:var(--text-muted);">Caja: ${esc(r.num_caja)}</span>` : ''}
            </td>
            <td class="hide-mobile">${esc(r.agente_nombre||'—')}</td>
            <td class="hide-mobile">${esc(r.op_nombre||'—')}</td>
            <td class="hide-mobile">${esc(r.unidad_num||'—')}</td>
            <td>${badge(r.status)}</td>
            <td style="text-align:right;font-weight:600;">${fmt(r.servicio)}</td>
            <td style="text-align:right;color:var(--text-muted);" class="hide-mobile">${fmt(r.pago_operador)}</td>
        </tr>
    `).join('');
}

function renderMovTotales(t) {
    if (!t) return;
    const el = document.getElementById('mov_totales');
    el.style.display = '';
    el.innerHTML = `
        <div class="stat-card">
            <div class="stat-label">Total movimientos</div>
            <div class="stat-value">${t.total}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Finalizados</div>
            <div class="stat-value" style="color:var(--success)">${t.finalizados}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Ingreso Total</div>
            <div class="stat-value" style="font-size:20px;">${fmt(t.ingreso)}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Gasto Operadores</div>
            <div class="stat-value" style="font-size:20px;color:var(--warning)">${fmt(t.gastos)}</div>
        </div>
    `;
}

// ─── TAB 2: GANANCIAS ─────────────────────────────────────────
let _ganData = [];
function cargarGanancias() {
    const fi    = document.getElementById('gan_fecha_ini').value;
    const ff    = document.getElementById('gan_fecha_fin').value;
    const grupo = document.getElementById('gan_grupo').value;

    const labels = {dia:'Día',semana:'Semana',mes:'Mes',agente:'Agente',operador:'Operador'};
    document.getElementById('gan_col_grupo').textContent = labels[grupo] || grupo;

    fetch(`/TMS/modulos/reportes/api.php?action=ganancias&fi=${fi}&ff=${ff}&grupo=${grupo}`)
        .then(r => r.json())
        .then(d => {
            if (!d.success) { showToast(d.message || 'Error', 'danger'); return; }
            _ganData = d.rows || [];
            renderGanancias(_ganData, d.totales);
        });
}

function renderGanancias(rows, totales) {
    const tb = document.getElementById('gan_tbody');
    if (!rows.length) {
        tb.innerHTML = `<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px;">Sin datos para ese período.</td></tr>`;
        document.getElementById('gan_kpis').style.display = 'none';
        return;
    }

    tb.innerHTML = rows.map(r => {
        const neta   = parseFloat(r.ingreso||0) - parseFloat(r.gastos||0);
        const margen = r.ingreso > 0 ? ((neta / r.ingreso) * 100).toFixed(1) : '0.0';
        const color  = neta >= 0 ? 'var(--success)' : 'var(--danger)';
        return `
        <tr>
            <td><strong>${esc(r.grupo_label)}</strong></td>
            <td style="text-align:right;">${r.movimientos}</td>
            <td style="text-align:right;font-weight:600;">${fmt(r.ingreso)}</td>
            <td style="text-align:right;color:var(--warning);">${fmt(r.gastos)}</td>
            <td style="text-align:right;font-weight:700;color:${color};">${fmt(neta)}</td>
            <td style="text-align:right;color:${color};">${margen}%</td>
        </tr>`;
    }).join('');

    // Fila totales
    if (totales) {
        const neta   = parseFloat(totales.ingreso||0) - parseFloat(totales.gastos||0);
        const margen = totales.ingreso > 0 ? ((neta / totales.ingreso) * 100).toFixed(1) : '0.0';
        tb.innerHTML += `
        <tr style="border-top:2px solid var(--border);background:var(--surface-alt,#f8f9fa);font-weight:700;">
            <td>TOTAL</td>
            <td style="text-align:right;">${totales.movimientos}</td>
            <td style="text-align:right;">${fmt(totales.ingreso)}</td>
            <td style="text-align:right;color:var(--warning);">${fmt(totales.gastos)}</td>
            <td style="text-align:right;color:${neta>=0?'var(--success)':'var(--danger)'};">${fmt(neta)}</td>
            <td style="text-align:right;">${margen}%</td>
        </tr>`;

        const el = document.getElementById('gan_kpis');
        el.style.display = '';
        el.innerHTML = `
            <div class="stat-card">
                <div class="stat-label">Ingresos</div>
                <div class="stat-value" style="font-size:22px;color:var(--success)">${fmt(totales.ingreso)}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Gastos Operadores</div>
                <div class="stat-value" style="font-size:22px;color:var(--warning)">${fmt(totales.gastos)}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Ganancia Neta</div>
                <div class="stat-value" style="font-size:22px;color:${neta>=0?'var(--success)':'var(--danger)'};">${fmt(neta)}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Margen</div>
                <div class="stat-value" style="font-size:22px;">${margen}%</div>
            </div>
        `;
    }
}

// ─── TAB 3: FACTURAS POR CLIENTE ─────────────────────────────
let _facData = [];
function cargarFacturas() {
    const fi = document.getElementById('fac_fecha_ini').value;
    const ff = document.getElementById('fac_fecha_fin').value;
    const ag = document.getElementById('fac_agente').value;
    const st = document.getElementById('fac_status').value;

    fetch(`/TMS/modulos/reportes/api.php?action=facturas&fi=${fi}&ff=${ff}&agente_id=${ag}&status=${st}`)
        .then(r => r.json())
        .then(d => {
            if (!d.success) { showToast(d.message || 'Error', 'danger'); return; }
            _facData = d.rows || [];
            renderFacturas(_facData, d.totales);
        });
}

function renderFacturas(rows, totales) {
    const tb = document.getElementById('fac_tbody');
    document.getElementById('fac_count').textContent = rows.length + ' factura(s)';
    if (!rows.length) {
        tb.innerHTML = `<tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px;">Sin resultados.</td></tr>`;
        document.getElementById('fac_kpis').style.display = 'none';
        return;
    }

    tb.innerHTML = rows.map(r => `
        <tr>
            <td><a href="/TMS/modulos/facturas/index.php" style="color:var(--accent-dark);font-weight:600;">${esc(r.folio)}</a></td>
            <td>${r.fecha_emision||'—'}</td>
            <td>${esc(r.agente_nombre||'—')}</td>
            <td class="hide-mobile" style="text-transform:capitalize;">${r.tipo_factura||'—'}</td>
            <td class="hide-mobile" style="text-align:center;">${r.num_movimientos||0}</td>
            <td style="text-align:right;font-weight:600;">${fmt(r.monto)}</td>
            <td>${badge(r.status)}</td>
            <td class="hide-mobile">${r.fecha_pago||'—'}</td>
        </tr>
    `).join('');

    if (totales) {
        const el = document.getElementById('fac_kpis');
        el.style.display = '';
        el.innerHTML = `
            <div class="stat-card">
                <div class="stat-label">Total facturas</div>
                <div class="stat-value">${totales.total}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pagadas</div>
                <div class="stat-value" style="color:var(--success)">${totales.pagadas}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pendientes</div>
                <div class="stat-value" style="color:var(--warning)">${totales.pendientes}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Monto Total</div>
                <div class="stat-value" style="font-size:22px;">${fmt(totales.monto_total)}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Monto Cobrado</div>
                <div class="stat-value" style="font-size:22px;color:var(--success)">${fmt(totales.monto_pagado)}</div>
            </div>
        `;
    }
}

// ─── Export CSV ───────────────────────────────────────────────
function exportarCSV(tipo) {
    let rows = [], headers = [], filename = '';
    if (tipo === 'movimientos') {
        if (!_movData.length) { showToast('Primero busca resultados.', 'warning'); return; }
        headers = ['ID','Fecha','Origen','Destino','Num Caja','Agente','Operador','Unidad','Status','Servicio','Pago Operador'];
        rows = _movData.map(r => [r.id, r.fecha, r.origen, r.destino, r.num_caja||'', r.agente_nombre||'', r.op_nombre||'', r.unidad_num||'', r.status, r.servicio||0, r.pago_operador||0]);
        filename = `movimientos_${document.getElementById('mov_fecha_ini').value}_${document.getElementById('mov_fecha_fin').value}.csv`;
    } else if (tipo === 'ganancias') {
        if (!_ganData.length) { showToast('Primero calcula resultados.', 'warning'); return; }
        headers = ['Período','Movimientos','Ingreso','Gastos','Neta','Margen%'];
        rows = _ganData.map(r => {
            const neta = parseFloat(r.ingreso||0) - parseFloat(r.gastos||0);
            const margen = r.ingreso > 0 ? ((neta/r.ingreso)*100).toFixed(1) : '0.0';
            return [r.grupo_label, r.movimientos, r.ingreso||0, r.gastos||0, neta.toFixed(2), margen];
        });
        filename = `ganancias_${document.getElementById('gan_fecha_ini').value}_${document.getElementById('gan_fecha_fin').value}.csv`;
    } else if (tipo === 'facturas') {
        if (!_facData.length) { showToast('Primero busca resultados.', 'warning'); return; }
        headers = ['Folio','Fecha Emisión','Cliente','Tipo','Movimientos','Monto','Status','Fecha Pago'];
        rows = _facData.map(r => [r.folio, r.fecha_emision||'', r.agente_nombre||'', r.tipo_factura||'', r.num_movimientos||0, r.monto||0, r.status, r.fecha_pago||'']);
        filename = `facturas_${document.getElementById('fac_fecha_ini').value}_${document.getElementById('fac_fecha_fin').value}.csv`;
    }

    const csv = [headers, ...rows].map(r => r.map(v => `"${String(v).replace(/"/g,'""')}"`).join(',')).join('\n');
    const a = document.createElement('a');
    a.href = 'data:text/csv;charset=utf-8,\uFEFF' + encodeURIComponent(csv);
    a.download = filename;
    a.click();
}

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s || '';
    return d.innerHTML;
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
