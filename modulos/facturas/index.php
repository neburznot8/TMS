<?php
$pageTitle = 'Facturas';
$activeModule = 'facturas';

require_once __DIR__ . '/../../includes/layout.php';
verificarPermiso('facturas','ver');
?>

<div class="page-header">
    <div>
        <div class="page-title">Facturas</div>
        <div class="page-subtitle">Control de facturación</div>
    </div>

    <?php if (puedo('facturas','crear')): ?>
    <button onclick="abrirForm()" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nueva Factura
    </button>
    <?php endif; ?>
</div>

<div id="stats-facturas" style="margin-bottom:16px;">
    <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(120px,1fr));">
        <div class="stat-card">
            <div class="stat-label">Por Cobrar</div>
            <div class="stat-value" style="font-size:16px;">…</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Cobrado</div>
            <div class="stat-value" style="font-size:16px;">…</div>
        </div>
    </div>
</div>

<div style="display:flex;gap:6px;margin-bottom:8px;flex-wrap:wrap;">
    <button onclick="setStatus('')" id="fst-" class="btn btn-primary btn-sm">Todos</button>
    <button onclick="setStatus('borrador')" id="fst-borrador" class="btn btn-outline btn-sm">Borrador</button>
    <button onclick="setStatus('asignada')" id="fst-asignada" class="btn btn-outline btn-sm">Asignada</button>
    <button onclick="setStatus('en_proceso')" id="fst-en_proceso" class="btn btn-outline btn-sm">En Proceso</button>
    <button onclick="setStatus('pagada')" id="fst-pagada" class="btn btn-outline btn-sm">Pagada</button>
    <button onclick="setStatus('cancelada')" id="fst-cancelada" class="btn btn-outline btn-sm">Cancelada</button>
</div>

<div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
    <button onclick="setTipo('')" id="ftipo-" class="btn btn-outline btn-sm" style="font-size:11px;">Todos los tipos</button>
    <button onclick="setTipo('individual')" id="ftipo-individual" class="btn btn-outline btn-sm" style="font-size:11px;">Individual</button>
    <button onclick="setTipo('grupal')" id="ftipo-grupal" class="btn btn-outline btn-sm" style="font-size:11px;">Grupal</button>
    <button onclick="setTipo('factoraje')" id="ftipo-factoraje" class="btn btn-outline btn-sm" style="font-size:11px;">Factoraje</button>
</div>

<div class="search-bar" style="margin-bottom:16px;">
    <div class="search-input-wrap" style="flex:1;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" id="inp-buscar" placeholder="Buscar por folio o agente…" oninput="doBuscar()">
    </div>

    <?php if (puedo('facturas','eliminar')): ?>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;white-space:nowrap;">
        <input type="checkbox" id="chk-eli" onchange="cargarGrid()" style="accent-color:var(--danger);">
        Ver eliminadas
    </label>
    <?php endif; ?>
</div>

<div id="grid"></div>

<?php if (puedo('facturas','crear')): ?>
<button class="fab" onclick="abrirForm()">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="12" y1="5" x2="12" y2="19"/>
        <line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
</button>
<?php endif; ?>

<div class="modal-backdrop" id="modalForm">
    <div class="modal" style="max-width:980px;">
        <div class="modal-header">
            <span class="modal-title" id="modal-titulo">Nueva Factura</span>
            <button class="modal-close" onclick="closeModal('modalForm')">&times;</button>
        </div>

        <div class="modal-body">
            <form id="formFac" onsubmit="guardar(event)">
                <input type="hidden" id="fac-id" name="id" value="0">
                <input type="hidden" id="fac-tipo" name="tipo_factura" value="individual">
                <input type="hidden" id="modo-factura" name="modo_factura" value="individual_por_movimiento">

                <div class="form-grid-modal" style="margin-bottom:16px;">
                    <div class="form-group">
                        <label>Folio</label>
                        <input type="text" id="fac-folio" name="folio" style="font-family:monospace;font-size:15px;" placeholder="FAC-00001" title="Se genera automáticamente, pero puedes cambiarlo">
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select id="fac-status" name="status">
                            <option value="borrador">Borrador</option>
                            <option value="asignada">Asignada</option>
                            <option value="en_proceso">En Proceso</option>
                            <option value="pagada">Pagada</option>
                            <option value="cancelada">Cancelada</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Agente</label>
                        <select id="fac-agente" name="agente_id" onchange="onAgenteChange()">
                            <option value="">— Seleccionar agente —</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Tipo detectado</label>
                        <div id="fac-tipo-badge" style="display:flex;align-items:center;height:41px;">
                            <span class="badge badge-secondary">Selecciona un agente</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Monto total consolidado ($)</label>
                        <input type="number" id="fac-monto" name="monto" step="0.01" min="0" placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label>Fecha Emisión</label>
                        <input type="date" id="fac-emision" name="fecha_emision">
                    </div>

                    <div class="form-group">
                        <label>Fecha Vence</label>
                        <input type="date" id="fac-vence" name="fecha_vence">
                    </div>

                    <div class="form-group">
                        <label>Fecha Pago</label>
                        <input type="date" id="fac-pago" name="fecha_pago">
                    </div>

                    <div class="form-group full">
                        <label>Notas</label>
                        <textarea id="fac-notas" name="notas" rows="2"></textarea>
                    </div>
                </div>

                <div style="border-top:1px solid var(--border);padding-top:14px;margin-top:6px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:10px;">
                        <div>
                            <div style="font-size:13px;font-weight:600;color:var(--navy);">Movimientos disponibles para facturar</div>
                            <div id="modo-ayuda" style="font-size:12px;color:var(--text-muted);margin-top:3px;">
                                Selecciona un agente para cargar movimientos.
                            </div>
                        </div>

                        <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;white-space:nowrap;">
                            <input type="checkbox" id="chk-todos-movs" onchange="cargarMovimientosDisponibles()" style="accent-color:var(--navy-mid);">
                            Ver todos disponibles
                        </label>
                    </div>

                    <div id="movs-disponibles" style="min-height:80px;">
                        <div style="padding:24px;text-align:center;color:var(--text-muted);border:1px dashed var(--border);border-radius:var(--radius-sm);">
                            Selecciona un agente para ver movimientos pendientes.
                        </div>
                    </div>
                </div>

                <div id="cambio-rapido-fac" style="display:none;padding-top:14px;border-top:1px solid var(--border);margin-top:14px;">
                    <div style="font-size:13px;font-weight:600;color:var(--navy);margin-bottom:10px;">
                        Cambio rápido de status
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button type="button" onclick="cambioRapido('asignada')" class="btn btn-outline btn-sm">Asignada</button>
                        <button type="button" onclick="cambioRapido('en_proceso')" class="btn btn-outline btn-sm">En Proceso</button>
                        <button type="button" onclick="cambioRapido('pagada')" class="btn btn-success btn-sm">✓ Pagada</button>
                        <button type="button" onclick="cambioRapido('cancelada')" class="btn btn-danger btn-sm">✗ Cancelada</button>
                    </div>
                </div>

                <div id="form-error" class="alert alert-danger" style="display:none;margin-top:12px;"></div>
            </form>
        </div>

        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalForm')">Cancelar</button>

            <button class="btn btn-accent" id="btn-guardar" onclick="guardar(event)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                </svg>
                Guardar
            </button>
        </div>
    </div>
</div>

<script>
const PUEDE_EDITAR   = <?= puedo('facturas','editar')   ? 'true' : 'false' ?>;
const PUEDE_ELIMINAR = <?= puedo('facturas','eliminar') ? 'true' : 'false' ?>;

let filtroStatus = '';
let filtroTipo = '';
let facIdActual = 0;
let agentesData = [];
let movimientosDisponibles = [];

let doBuscar = function () {
    cargarGrid();
};

const TIPO_FAC_LABEL = {
    individual: 'Individual',
    grupal: 'Grupal',
    factoraje: 'Factoraje',
    factoria: 'Factoría'
};

const TIPO_FAC_BADGE = {
    individual: 'badge-info',
    grupal: 'badge-warning',
    factoraje: 'badge-secondary',
    factoria: 'badge-secondary'
};

const TIPO_MAP = {
    individual: 'individual',
    grupal: 'grupal',
    factoria: 'factoraje'
};

function setStatus(s) {
    filtroStatus = s;

    document.querySelectorAll('[id^="fst-"]').forEach(b => {
        b.className = 'btn btn-sm ' + (b.id === 'fst-' + s ? 'btn-primary' : 'btn-outline');
    });

    cargarGrid();
}

function setTipo(t) {
    filtroTipo = t;

    document.querySelectorAll('[id^="ftipo-"]').forEach(b => {
        b.className = 'btn btn-sm ' + (b.id === 'ftipo-' + t ? 'btn-primary' : 'btn-outline');
        b.style.fontSize = '11px';
    });

    cargarGrid();
}

function pintarStats(rows) {
    const stats = document.getElementById('stats-facturas');
    if (!stats) return;

    const dataRows = Array.isArray(rows) ? rows : [];

    const activas = dataRows.filter(r =>
        Number(r.activo) === 1 &&
        r.status !== 'pagada' &&
        r.status !== 'cancelada'
    );

    const pagadas = dataRows.filter(r =>
        Number(r.activo) === 1 &&
        r.status === 'pagada'
    );

    const totPend = activas.reduce((s, r) => s + parseFloat(r.monto || 0), 0);
    const totPag = pagadas.reduce((s, r) => s + parseFloat(r.monto || 0), 0);

    stats.innerHTML = `
        <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(120px,1fr));">
            <div class="stat-card">
                <div class="stat-label">Por Cobrar</div>
                <div class="stat-value" style="font-size:16px;color:var(--warning);">${fmtMoneda(totPend)}</div>
                <div class="stat-sub">${activas.length} facturas</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Cobrado</div>
                <div class="stat-value" style="font-size:16px;color:var(--success);">${fmtMoneda(totPag)}</div>
                <div class="stat-sub">${pagadas.length} pagadas</div>
            </div>
        </div>
    `;
}

async function cargarGrid() {
    const grid = document.getElementById('grid');
    if (!grid) return;

    try {
        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--text-muted);">
                Cargando facturas...
            </div>
        `;

        const q = document.getElementById('inp-buscar')?.value.trim() || '';
        const eli = document.getElementById('chk-eli')?.checked ? '1' : '0';

        const data = await apiGet({
            action: 'list',
            q: q,
            status: filtroStatus,
            tipo: filtroTipo,
            eliminados: eli
        });

        console.log('Respuesta facturas:', data);

        if (!data || !data.success) {
            pintarStats([]);

            grid.innerHTML = `
                <div style="padding:32px;text-align:center;color:var(--danger);">
                    ${escHtml(data?.message || 'No se pudo cargar la información de facturas.')}
                </div>
            `;
            return;
        }

        pintarStats(data.rows || []);

        if (!data.rows || !data.rows.length) {
            grid.innerHTML = `
                <div style="padding:48px;text-align:center;color:var(--text-muted);">
                    No hay facturas con los filtros aplicados.
                </div>
            `;
            return;
        }

        let html = `
            <div class="card" style="padding:0;">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Folio</th>
                                <th>Tipo</th>
                                <th>Agente</th>
                                <th class="hide-mobile">Movimientos</th>
                                <th>Monto</th>
                                <th class="hide-mobile">Emisión</th>
                                <th>Status</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        data.rows.forEach(r => {
            const eliminado = Number(r.activo) === 0;
            const folioSafe = escHtml(r.folio || '#' + r.id);
            const bdgTipo = TIPO_FAC_BADGE[r.tipo_factura] || 'badge-secondary';
            const lblTipo = TIPO_FAC_LABEL[r.tipo_factura] || escHtml(r.tipo_factura || '—');

            html += `
                <tr id="fila-${r.id}" style="${eliminado ? 'opacity:.45;background:var(--danger-bg);' : ''}">
                    <td>
                        <strong style="font-family:monospace;font-size:13px;">${folioSafe}</strong>
                        ${eliminado ? '<br><span class="badge badge-danger" style="font-size:10px;">Eliminada</span>' : ''}
                    </td>

                    <td><span class="badge ${bdgTipo}">${lblTipo}</span></td>

                    <td style="font-size:13px;">${escHtml(r.agente_nombre || '—')}</td>

                    <td class="hide-mobile">
                        ${Number(r.num_movs) > 0
                            ? `<span class="badge badge-info">${escHtml(r.num_movs)} mov.</span>`
                            : '<span style="font-size:12px;color:var(--text-muted);">—</span>'
                        }
                    </td>

                    <td><strong>${fmtMoneda(r.monto || 0)}</strong></td>
                    <td class="hide-mobile" style="font-size:12px;">${fmtFecha(r.fecha_emision)}</td>
                    <td>${typeof BADGE_STATUS_FAC !== 'undefined' ? (BADGE_STATUS_FAC[r.status] || escHtml(r.status || '—')) : escHtml(r.status || '—')}</td>

                    <td>
                        <div class="td-actions">
            `;

            if (!eliminado) {
                if (PUEDE_EDITAR) {
                    html += `
                        <button onclick="editarFac(${r.id})" class="btn btn-primary btn-sm" style="gap:4px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                            </svg>
                            Editar
                        </button>
                    `;
                }

                if (PUEDE_ELIMINAR) {
                    html += `
                        <button onclick="eliminarRegistro(${r.id}, 'factura ${folioSafe}', cargarGrid)" class="btn btn-danger btn-sm btn-icon">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6l-1 14H6L5 6"/>
                                <path d="M9 6V4h6v2"/>
                            </svg>
                        </button>
                    `;
                }
            } else if (PUEDE_ELIMINAR) {
                html += `
                    <button onclick="restaurarRegistro(${r.id}, 'factura ${folioSafe}', cargarGrid)" class="btn btn-success btn-sm" style="gap:4px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="1 4 1 10 7 10"/>
                            <path d="M3.51 15a9 9 0 1 0 .49-4"/>
                        </svg>
                        Restaurar
                    </button>
                `;
            }

            html += `
                        </div>
                    </td>
                </tr>
            `;
        });

        html += `
                        </tbody>
                    </table>
                </div>
            </div>
        `;

        grid.innerHTML = html;

    } catch (err) {
        console.error('Error cargando facturas:', err);
        pintarStats([]);

        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--danger);">
                Error cargando facturas. Revisa la consola con F12.
            </div>
        `;
    }
}

async function cargarAgentes() {
    if (agentesData.length) return;

    try {
        const res = await fetch('../agentes/api.php?action=list');

        if (!res.ok) {
            throw new Error('HTTP ' + res.status + ' - ' + res.statusText);
        }

        const data = await res.json();

        if (!data || !data.success) {
            showToast(data?.message || 'No se pudieron cargar agentes.', 'danger');
            return;
        }

        agentesData = data.rows || [];

        const sel = document.getElementById('fac-agente');
        if (!sel) return;

        sel.innerHTML = '<option value="">— Seleccionar agente —</option>';

        agentesData.forEach(a => {
            const o = document.createElement('option');
            o.value = a.id;
            o.dataset.tipo = a.tipo;
            o.textContent = `${a.nombre || ''} (${TIPO_FAC_LABEL[a.tipo] || a.tipo || '—'})`;
            sel.appendChild(o);
        });

    } catch (err) {
        console.error('Error cargando agentes:', err);
        showToast('Error cargando agentes. Revisa consola.', 'danger');
    }
}

function obtenerAgenteSeleccionado() {
    const sel = document.getElementById('fac-agente');
    const opt = sel?.options[sel.selectedIndex];

    if (!opt || !opt.value) return null;

    return {
        id: opt.value,
        tipo: opt.dataset.tipo || 'individual'
    };
}

function onAgenteChange() {
    const agente = obtenerAgenteSeleccionado();

    const tipoAgente = agente?.tipo || '';
    const tipoFactura = TIPO_MAP[tipoAgente] || tipoAgente || 'individual';

    document.getElementById('fac-tipo').value = tipoFactura;

    const modo = tipoFactura === 'individual' ? 'individual_por_movimiento' : 'consolidada';
    document.getElementById('modo-factura').value = modo;

    const montoPrincipal = document.getElementById('fac-monto');

    const badge = document.getElementById('fac-tipo-badge');
    const lbl = TIPO_FAC_LABEL[tipoFactura] || '—';
    const cls = TIPO_FAC_BADGE[tipoFactura] || 'badge-secondary';

    badge.innerHTML = agente
        ? `<span class="badge ${cls}">${lbl}</span>`
        : '<span class="badge badge-secondary">Selecciona un agente</span>';

    if (modo === 'individual_por_movimiento') {
        montoPrincipal.disabled = true;
        montoPrincipal.value = '';
        document.getElementById('modo-ayuda').textContent = 'Modo individual: se creará una factura por cada movimiento seleccionado. Captura monto por movimiento.';
    } else {
        montoPrincipal.disabled = false;
        document.getElementById('modo-ayuda').textContent = 'Modo consolidado: se creará una sola factura con todos los movimientos seleccionados.';
    }

    cargarMovimientosDisponibles();
}

async function cargarMovimientosDisponibles() {
    const cont = document.getElementById('movs-disponibles');
    const agente = obtenerAgenteSeleccionado();
    const todos = document.getElementById('chk-todos-movs')?.checked ? '1' : '0';

    if (!cont) return;

    if (!agente && todos !== '1') {
        cont.innerHTML = `
            <div style="padding:24px;text-align:center;color:var(--text-muted);border:1px dashed var(--border);border-radius:var(--radius-sm);">
                Selecciona un agente para ver movimientos pendientes.
            </div>
        `;
        return;
    }

    try {
        cont.innerHTML = `
            <div style="padding:24px;text-align:center;color:var(--text-muted);">
                Cargando movimientos disponibles...
            </div>
        `;

        const params = new URLSearchParams({
            action: 'movimientos_disponibles',
            agente_id: agente?.id || '0',
            todos: todos
        });

        const data = await apiGet(Object.fromEntries(params.entries()));

        if (!data || !data.success) {
            cont.innerHTML = `
                <div style="padding:24px;text-align:center;color:var(--danger);">
                    ${escHtml(data?.message || 'No se pudieron cargar movimientos.')}
                </div>
            `;
            return;
        }

        movimientosDisponibles = data.rows || [];

        if (!movimientosDisponibles.length) {
            cont.innerHTML = `
                <div style="padding:24px;text-align:center;color:var(--text-muted);border:1px dashed var(--border);border-radius:var(--radius-sm);">
                    No hay movimientos disponibles para facturar.
                </div>
            `;
            return;
        }

        renderMovimientosDisponibles();

    } catch (err) {
        console.error('Error cargando movimientos disponibles:', err);
        cont.innerHTML = `
            <div style="padding:24px;text-align:center;color:var(--danger);">
                Error cargando movimientos disponibles.
            </div>
        `;
    }
}

function renderMovimientosDisponibles() {
    const cont = document.getElementById('movs-disponibles');
    const modo = document.getElementById('modo-factura').value;

    let html = `
        <div class="card" style="padding:0;">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th style="width:42px;"></th>
                            <th>Fecha</th>
                            <th>Ruta</th>
                            <th class="hide-mobile">Agente</th>
                            <th class="hide-mobile">Caja</th>
                            ${modo === 'individual_por_movimiento' ? '<th>Monto factura</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>
    `;

    movimientosDisponibles.forEach(m => {
        html += `
            <tr>
                <td>
                    <input type="checkbox" class="mov-check" value="${m.id}" onchange="actualizarResumenMovs()" style="accent-color:var(--navy-mid);">
                </td>
                <td style="white-space:nowrap;font-size:12px;">${fmtFecha(m.fecha)}</td>
                <td>
                    <div style="font-size:13px;font-weight:500;">
                        ${escHtml(m.origen || '?')} → ${escHtml(m.destino || '?')}
                    </div>
                    ${m.servicio ? `<div style="font-size:11px;color:var(--text-muted);">${escHtml(m.servicio)}</div>` : ''}
                </td>
                <td class="hide-mobile" style="font-size:12px;">${escHtml(m.agente_nombre || '—')}</td>
                <td class="hide-mobile" style="font-size:12px;">${escHtml(m.num_caja || '—')}</td>
                ${modo === 'individual_por_movimiento'
                    ? `<td><input type="number" class="monto-mov" data-mov-id="${m.id}" step="0.01" min="0" placeholder="0.00" style="width:105px;"></td>`
                    : ''
                }
            </tr>
        `;
    });

    html += `
                    </tbody>
                </table>
            </div>
            <div id="resumen-movs" style="padding:10px 14px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted);">
                0 movimientos seleccionados.
            </div>
        </div>
    `;

    cont.innerHTML = html;
}

function actualizarResumenMovs() {
    const checks = Array.from(document.querySelectorAll('.mov-check:checked'));
    const resumen = document.getElementById('resumen-movs');

    if (resumen) {
        resumen.textContent = `${checks.length} movimiento(s) seleccionado(s).`;
    }
}

async function abrirForm() {
    facIdActual = 0;

    document.getElementById('modal-titulo').textContent = 'Nueva Factura';
    document.getElementById('formFac').reset();
    document.getElementById('fac-id').value = '0';
    document.getElementById('fac-emision').value = new Date().toISOString().split('T')[0];
    document.getElementById('form-error').style.display = 'none';
    document.getElementById('btn-guardar').disabled = false;
    document.getElementById('cambio-rapido-fac').style.display = 'none';
    document.getElementById('fac-tipo-badge').innerHTML = '<span class="badge badge-secondary">Selecciona un agente</span>';
    document.getElementById('modo-ayuda').textContent = 'Selecciona un agente para cargar movimientos.';
    document.getElementById('fac-monto').disabled = false;

    document.getElementById('movs-disponibles').innerHTML = `
        <div style="padding:24px;text-align:center;color:var(--text-muted);border:1px dashed var(--border);border-radius:var(--radius-sm);">
            Selecciona un agente para ver movimientos pendientes.
        </div>
    `;

    try {
        const fol = await apiGet({
            action: 'siguiente_folio'
        });

        document.getElementById('fac-folio').value = fol?.folio || '';
    } catch (err) {
        console.error('Error obteniendo folio:', err);
        document.getElementById('fac-folio').value = '';
    }

    openModal('modalForm');

    await cargarAgentes();
}

async function editarFac(id) {
    try {
        await cargarAgentes();

        const data = await apiGet({
            action: 'get',
            id: id
        });

        if (!data || !data.success) {
            showToast(data?.message || 'No se pudo cargar la factura.', 'danger');
            return;
        }

        const r = data.row;
        facIdActual = id;

        document.getElementById('modal-titulo').textContent = 'Editar — ' + (r.folio || '#' + id);
        document.getElementById('fac-id').value = r.id;
        document.getElementById('fac-folio').value = r.folio || '';
        document.getElementById('fac-agente').value = r.agente_id || '';
        document.getElementById('fac-status').value = r.status || 'borrador';
        document.getElementById('fac-monto').value = r.monto || '';
        document.getElementById('fac-emision').value = r.fecha_emision || '';
        document.getElementById('fac-vence').value = r.fecha_vence || '';
        document.getElementById('fac-pago').value = r.fecha_pago || '';
        document.getElementById('fac-notas').value = r.notas || '';
        document.getElementById('fac-tipo').value = r.tipo_factura || 'individual';

        document.getElementById('movs-disponibles').innerHTML = `
            <div style="padding:24px;text-align:center;color:var(--text-muted);border:1px dashed var(--border);border-radius:var(--radius-sm);">
                La edición de movimientos ligados se manejará en una siguiente fase. Aquí puedes editar el encabezado/status de la factura.
            </div>
        `;

        document.getElementById('form-error').style.display = 'none';
        document.getElementById('btn-guardar').disabled = false;
        document.getElementById('cambio-rapido-fac').style.display = '';

        onAgenteChange();
        document.getElementById('movs-disponibles').innerHTML = `
            <div style="padding:24px;text-align:center;color:var(--text-muted);border:1px dashed var(--border);border-radius:var(--radius-sm);">
                La edición de movimientos ligados se manejará en una siguiente fase. Aquí puedes editar el encabezado/status de la factura.
            </div>
        `;

        openModal('modalForm');

    } catch (err) {
        console.error('Error editando factura:', err);
        showToast('Error cargando factura. Revisa consola.', 'danger');
    }
}

async function guardar(e) {
    if (e) e.preventDefault();

    const btn = document.getElementById('btn-guardar');
    const errBox = document.getElementById('form-error');

    try {
        btn.disabled = true;
        btn.textContent = '…';
        errBox.style.display = 'none';

        const fd = new FormData(document.getElementById('formFac'));

        const checks = Array.from(document.querySelectorAll('.mov-check:checked'));
        const modo = document.getElementById('modo-factura').value;
        const idFactura = parseInt(document.getElementById('fac-id').value || '0', 10);

        checks.forEach(chk => {
            fd.append('movimientos[]', chk.value);
        });

        if (modo === 'individual_por_movimiento') {
            checks.forEach(chk => {
                const input = document.querySelector(`.monto-mov[data-mov-id="${chk.value}"]`);
                fd.append(`montos_movimiento[${chk.value}]`, input ? input.value : '');
            });
        }

        const data = await apiPost(fd);

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;

        btn.disabled = false;

        if (data && data.success) {
            closeModal('modalForm');
            showToast(data.message || 'Factura guardada correctamente.', 'success');
            cargarGrid();
        } else {
            errBox.textContent = data?.message || 'No se pudo guardar la factura.';
            errBox.style.display = 'flex';
        }

    } catch (err) {
        console.error('Error guardando factura:', err);

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;

        btn.disabled = false;

        errBox.textContent = 'Error guardando factura. Revisa consola.';
        errBox.style.display = 'flex';
    }
}

async function cambioRapido(status) {
    if (!facIdActual) return;

    try {
        const data = await apiPost({
            action: 'cambio_status',
            id: facIdActual,
            status: status
        });

        if (data && data.success) {
            showToast(data.message || 'Status actualizado.', 'success');
            document.getElementById('fac-status').value = status;
            closeModal('modalForm');
            cargarGrid();
        } else {
            showToast(data?.message || 'No se pudo cambiar el status.', 'danger');
        }

    } catch (err) {
        console.error('Error cambio rápido factura:', err);
        showToast('Error cambiando status. Revisa consola.', 'danger');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof crearDebounce === 'function') {
        doBuscar = crearDebounce(cargarGrid, 280);
    }

    setTimeout(() => {
        cargarGrid();
    }, 100);
});
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>