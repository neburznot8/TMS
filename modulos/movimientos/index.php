<?php
$pageTitle = 'Movimientos';
$activeModule = 'movimientos';

require_once __DIR__ . '/../../includes/layout.php';
verificarPermiso('movimientos','ver');
?>

<div class="page-header">
    <div>
        <div class="page-title">Movimientos</div>
        <div class="page-subtitle">Control de viajes y cargas</div>
    </div>

    <?php if (puedo('movimientos','crear')): ?>
    <button onclick="abrirForm()" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nuevo Movimiento
    </button>
    <?php endif; ?>
</div>

<div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
    <button onclick="setStatus('')" id="fst-" class="btn btn-primary btn-sm">Todos</button>
   <!--  <button onclick="setStatus('asignado')" id="fst-asignado" class="btn btn-outline btn-sm">Asignado</button> -->
    <button onclick="setStatus('en_proceso')" id="fst-en_proceso" class="btn btn-outline btn-sm">En Proceso</button>
    <button onclick="setStatus('finalizado')" id="fst-finalizado" class="btn btn-outline btn-sm">Finalizado</button>
    <button onclick="setStatus('cancelado')" id="fst-cancelado" class="btn btn-outline btn-sm">Cancelado</button>
</div>

<div class="search-bar" style="margin-bottom:16px;">
    <div class="search-input-wrap" style="flex:1;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" id="inp-buscar" placeholder="Buscar por caja, origen, destino, agente…" oninput="doBuscar()">
    </div>

    <?php if (puedo('movimientos','eliminar')): ?>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;white-space:nowrap;">
        <input type="checkbox" id="chk-eli" onchange="cargarGrid()" style="accent-color:var(--danger);">
        Ver eliminados
    </label>
    <?php endif; ?>
</div>

<div id="grid"></div>

<?php if (puedo('movimientos','crear')): ?>
<button class="fab" onclick="abrirForm()">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="12" y1="5" x2="12" y2="19"/>
        <line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
</button>
<?php endif; ?>

<div class="modal-backdrop" id="modalForm">
    <div class="modal" style="max-width:1050px;width:95%;">
        <div class="modal-header">
            <span class="modal-title" id="modal-titulo">Nuevo Movimiento</span>
            <button class="modal-close" onclick="closeModal('modalForm')">&times;</button>
        </div>

        <div class="modal-body modal-body-tabs">
            <div class="modal-tabs-bar">
                <button onclick="showTab('asig')" id="tab-asig" class="btn btn-sm btn-primary">Movimiento</button>
                <button onclick="showTab('docs')" id="tab-docs" class="btn btn-sm btn-outline">Documentos / Status</button>
            </div>

            <form id="formMov" onsubmit="guardar(event)" style="padding:20px;">
                <input type="hidden" id="mov-id" name="id" value="0">

                <!-- TAB: MOVIMIENTO -->
                <div id="sec-asig">

                    <div class="section-box">
                        <div class="section-title">Asignación</div>
                        <div class="form-grid-modal">
                            <div class="form-group">
                                <label>Agente / Cliente</label>
                                <select id="mov-agente" name="agente_id">
                                    <option value="">Cargando…</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Unidad (Tractor)</label>
                                <select id="mov-unidad" name="unidad_id">
                                    <option value="">Cargando…</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Operador (Chofer)</label>
                                <select id="mov-operador" name="operador_id">
                                    <option value="">Cargando…</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Fecha</label>
                                <input type="date" id="mov-fecha" name="fecha">
                            </div>
                        </div>
                    </div>

                    <div class="section-box">
                        <div class="section-title">Ruta</div>
                        <div class="form-grid-modal">
                            <div class="form-group">
                                <label>Origen / Bodega de salida</label>
                                <select id="mov-origen-select" onchange="usarBodegaComoTexto('origen')">
                                    <option value="">— Seleccionar bodega —</option>
                                    <option value="manual">Capturar manualmente</option>
                                </select>
                                <input type="text" name="origen" id="mov-origen" placeholder="Origen manual o bodega" style="margin-top:8px;">
                            </div>

                            <div class="form-group">
                                <label>Destino / Bodega de entrega</label>
                                <select id="mov-destino-select" onchange="usarBodegaComoTexto('destino')">
                                    <option value="">— Seleccionar bodega —</option>
                                    <option value="manual">Capturar manualmente</option>
                                </select>
                                <input type="text" name="destino" id="mov-destino" placeholder="Destino manual o bodega" style="margin-top:8px;">
                            </div>

                            <div class="form-group">
                                <label>Número de Caja</label>
                                <input type="text" name="num_caja" id="mov-caja" placeholder="Ej: 1042">
                            </div>

                            <div class="form-group">
                                <label>Referencia</label>
                                <input type="text" name="referencia" id="mov-ref">
                            </div>
                        </div>
                    </div>

                    <div class="section-box">
                        <div class="section-title">Costos</div>
                        <div class="form-grid-modal">
                            <div class="form-group">
                                <label>Cargo al Cliente ($)</label>
                                <input type="number" name="servicio" id="mov-servicio" step="0.01" min="0" placeholder="0.00">
                            </div>

                            <div class="form-group">
                                <label>Pago al Operador ($)</label>
                                <input type="number" name="pago_operador" id="mov-pago" step="0.01" min="0" placeholder="0.00">
                            </div>
                        </div>
                    </div>

                    <div class="section-box">
                        <div class="section-title">Comentarios</div>
                        <div class="form-grid-modal">
                            <div class="form-group full">
                                <label>Comentario</label>
                                <textarea name="comentario" id="mov-comentario" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- TAB: DOCUMENTOS / STATUS -->
                <div id="sec-docs" style="display:none;">

                    <div class="section-box">
                        <div class="section-title">Documentos</div>
                        <div class="form-grid-modal">
                            <div class="form-group">
                                <label>BOL / Intercambio</label>
                                <button type="button" class="btn btn-outline btn-sm" onclick="seleccionarArchivo('bol_intercambio')">
                                    Subir BOL / Intercambio
                                </button>
                                <input type="file" id="file-bol_intercambio" style="display:none;" accept="image/*,.pdf" onchange="subirArchivoMovimiento(this, 'bol_intercambio')">
                            </div>

                            <div class="form-group">
                                <label>Confirmación</label>
                                <button type="button" class="btn btn-outline btn-sm" onclick="seleccionarArchivo('confirmacion')">
                                    Subir Confirmación
                                </button>
                                <input type="file" id="file-confirmacion" style="display:none;" accept="image/*,.pdf" onchange="subirArchivoMovimiento(this, 'confirmacion')">
                            </div>

                            <div class="form-group full">
                                <label>Documentos cargados</label>
                                <div id="docs-movimiento" style="border:1px solid var(--border);border-radius:10px;padding:10px;font-size:13px;color:var(--text-muted);">
                                    Guarda primero el movimiento para poder cargar documentos.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="section-box">
                        <div class="section-title">Cierre del Movimiento</div>
                        <div class="form-grid-modal">
                            <div class="form-group">
                                <label>Status del Movimiento</label>
                                <select name="status" id="mov-status">
                                    <!--<option value="asignado">Asignado</option>-->
                                    <option value="en_proceso">En Proceso</option>
                                    <option value="finalizado">Finalizado</option>
                                    <option value="cancelado">Cancelado</option>
                                </select>
                            </div>

                            <div class="form-group" style="justify-content:flex-end;">
                                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:22px;text-transform:none;letter-spacing:0;">
                                    <input type="checkbox" name="finalizado" id="mov-finalizado" style="width:18px;height:18px;accent-color:var(--success);">
                                    <span>Marcar como Finalizado</span>
                                </label>
                            </div>
                        </div>

                        <div id="cambio-rapido" style="display:none;margin-top:16px;padding-top:16px;border-top:1px solid var(--border);">
                            <div style="font-size:13px;font-weight:600;color:var(--navy);margin-bottom:10px;">
                                Cambio rápido de status
                            </div>

                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <!--
                                <button type="button" onclick="cambioRapido('asignado')" class="btn btn-outline btn-sm">Asignado</button>
                                <button type="button" onclick="cambioRapido('en_proceso')" class="btn btn-outline btn-sm">En Proceso</button>
                                -->
                                <button type="button" onclick="cambioRapido('finalizado')" class="btn btn-success btn-sm">✓ Finalizado</button>
                                <button type="button" onclick="cambioRapido('cancelado')" class="btn btn-danger btn-sm">✗ Cancelado</button>
                            </div>
                        </div>
                    </div>

                </div>

                <div id="form-error" class="alert alert-danger" style="display:none;margin-top:12px;"></div>
            </form>
        </div>

        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalForm')">Cerrar</button>

            <button class="btn btn-accent" id="btn-guardar" onclick="guardar(event)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                </svg>
                Guardar
            </button>
        </div>
    </div>
</div>


<style>
.section-box {
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 16px;
    margin-bottom: 16px;
    background: #fff;
}

.section-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: .04em;
}

.modal .form-grid-modal {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.modal .form-group.full {
    grid-column: 1 / -1;
}

@media (max-width: 900px) {
    .modal .form-grid-modal {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .modal .form-grid-modal {
        grid-template-columns: 1fr;
    }
}
</style>


<script>
const PUEDE_EDITAR   = <?= puedo('movimientos','editar')   ? 'true' : 'false' ?>;
const PUEDE_ELIMINAR = <?= puedo('movimientos','eliminar') ? 'true' : 'false' ?>;

let filtroStatus = '';
let catalogosCargados = false;
let movIdActual = 0;

let doBuscar = function () {
    cargarGrid();
};

function showTab(t) {
    ['asig','docs'].forEach(s => {
        const sec = document.getElementById('sec-' + s);
        const btn = document.getElementById('tab-' + s);

        if (sec) sec.style.display = s === t ? '' : 'none';
        if (btn) btn.className = 'btn btn-sm ' + (s === t ? 'btn-primary' : 'btn-outline');
    });
}


function setStatus(s) {
    filtroStatus = s;

    document.querySelectorAll('[id^="fst-"]').forEach(b => {
        b.className = 'btn btn-sm ' + (b.id === 'fst-' + s ? 'btn-primary' : 'btn-outline');
    });

    cargarGrid();
}

async function cargarGrid() {
    const grid = document.getElementById('grid');
    if (!grid) return;

    try {
        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--text-muted);">
                Cargando movimientos...
            </div>
        `;

        const q = document.getElementById('inp-buscar')?.value.trim() || '';
        const eli = document.getElementById('chk-eli')?.checked ? '1' : '0';

        const data = await apiGet({
            action: 'list',
            q: q,
            status: filtroStatus,
            eliminados: eli
        });

        console.log('Respuesta movimientos:', data);

        if (!data || !data.success) {
            grid.innerHTML = `
                <div style="padding:32px;text-align:center;color:var(--danger);">
                    ${escHtml(data?.message || 'No se pudo cargar la información de movimientos.')}
                </div>
            `;
            return;
        }

        if (!data.rows || !data.rows.length) {
            grid.innerHTML = `
                <div style="padding:48px;text-align:center;color:var(--text-muted);">
                    No hay movimientos con los filtros aplicados.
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
                                <th>Fecha</th>
                                <th>Ruta</th>
                                <th class="hide-mobile">Agente</th>
                                <th class="hide-mobile">Operador</th>
                                <th>Status</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        data.rows.forEach(r => {
            const eliminado = Number(r.activo) === 0;
            const origenSafe = escHtml(r.origen || '?');
            const destinoSafe = escHtml(r.destino || '?');
            const labelDelete = `ruta ${origenSafe} → ${destinoSafe}`;

            html += `
                <tr id="fila-${r.id}" style="${eliminado ? 'opacity:.45;background:var(--danger-bg);' : ''}">
                    <td style="white-space:nowrap;font-size:13px;">${fmtFecha(r.fecha)}</td>

                    <td>
                        <div style="font-weight:500;font-size:13px;">
                            ${origenSafe} → ${destinoSafe}
                        </div>

                        ${r.num_caja ? `<div style="font-size:11px;color:var(--text-muted);">Caja: ${escHtml(r.num_caja)}</div>` : ''}

                        ${eliminado ? '<span class="badge badge-danger" style="font-size:10px;">Eliminado</span>' : ''}
                    </td>

                    <td class="hide-mobile">${escHtml(r.agente_nombre || '—')}</td>
                    <td class="hide-mobile">${escHtml(r.op_nombre || '—')}</td>
                    <td>${typeof BADGE_STATUS_MOV !== 'undefined' ? (BADGE_STATUS_MOV[r.status] || escHtml(r.status || '—')) : escHtml(r.status || '—')}</td>

                    <td>
                        <div class="td-actions">
            `;

            if (!eliminado) {
                if (PUEDE_EDITAR) {
                    html += `
                        <button onclick="editarMov(${r.id})" class="btn btn-primary btn-sm" style="gap:4px;">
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
                        <button onclick="eliminarRegistro(${r.id}, '${labelDelete}', cargarGrid)" class="btn btn-danger btn-sm btn-icon">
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
                    <button onclick="restaurarRegistro(${r.id}, 'movimiento #${r.id}', cargarGrid)" class="btn btn-success btn-sm" style="gap:4px;">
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
        console.error('Error cargando movimientos:', err);

        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--danger);">
                Error cargando movimientos. Revisa la consola con F12.
            </div>
        `;
    }
}

async function cargarCatalogos() {
    if (catalogosCargados) return;

    try {
        const data = await apiGet({
            action: 'catalogos'
        });

        if (!data || !data.success) {
            showToast(data?.message || 'No se pudieron cargar catálogos.', 'danger');
            return;
        }

        const llenar = (id, arr, fn) => {
            const sel = document.getElementById(id);
            if (!sel) return;

            const val = sel.value;
            sel.innerHTML = '<option value="">— Seleccionar —</option>';

            if (id === 'mov-origen-select' || id === 'mov-destino-select') {
                sel.innerHTML += '<option value="manual">Capturar manualmente</option>';
            }

            (arr || []).forEach(x => {
                const o = document.createElement('option');
                o.value = x.id;
                o.textContent = fn(x);

                if (String(x.id) === String(val)) {
                    o.selected = true;
                }

                sel.appendChild(o);
            });
        };
        

        llenar('mov-agente', data.agentes || [], a => a.nombre || '');
        llenar('mov-unidad', data.unidades || [], u => `${u.numero || ''} — ${u.marca || ''} ${u.modelo || ''}`.trim());
        llenar('mov-operador', data.operadores || [], o => o.nombre || '');
        llenar('mov-origen-select', data.bodegas || [], b => `${b.nombre || ''}${b.ciudad ? ' — ' + b.ciudad : ''}`);
        llenar('mov-destino-select', data.bodegas || [], b => `${b.nombre || ''}${b.ciudad ? ' — ' + b.ciudad : ''}`);

        catalogosCargados = true;

    } catch (err) {
        console.error('Error cargando catálogos:', err);
        showToast('Error cargando catálogos. Revisa consola.', 'danger');
    }
}

function abrirForm() {
    movIdActual = 0;

    const docsBox = document.getElementById('docs-movimiento');
    if (docsBox) {
        docsBox.innerHTML = 'Guarda primero el movimiento para poder cargar documentos.';
    }

    document.getElementById('modal-titulo').textContent = 'Nuevo Movimiento';
    document.getElementById('formMov').reset();
    document.getElementById('mov-origen-select').value = '';
    document.getElementById('mov-destino-select').value = '';
    document.getElementById('mov-id').value = '0';
    document.getElementById('mov-fecha').value = new Date().toISOString().split('T')[0];
    document.getElementById('form-error').style.display = 'none';
    document.getElementById('btn-guardar').disabled = false;
    document.getElementById('cambio-rapido').style.display = 'none';

    showTab('asig');
    openModal('modalForm');

    
    cargarCatalogos().then(() => {
        document.getElementById('mov-origen-select').value = '';
        document.getElementById('mov-destino-select').value = '';
    });
}

function usarBodegaComoTexto(tipo) {
    const sel = document.getElementById(`mov-${tipo}-select`);
    const input = document.getElementById(`mov-${tipo}`);

    if (!sel || !input) return;

    if (sel.value === 'manual' || sel.value === '') {
        input.value = '';
        input.readOnly = false;
        input.focus();
        return;
    }

    const texto = sel.options[sel.selectedIndex].textContent;
    input.value = texto;
    input.readOnly = true;
}

async function editarMov(id) {
    try {
        await cargarCatalogos();

        const data = await apiGet({
            action: 'get',
            id: id
        });

        if (!data || !data.success) {
            showToast(data?.message || 'No se pudo cargar el movimiento.', 'danger');
            return;
        }

        const r = data.row;
        movIdActual = id;

        document.getElementById('modal-titulo').textContent = `Editar #${id} — ${r.origen || '?'} → ${r.destino || '?'}`;
        document.getElementById('mov-id').value = r.id;
        document.getElementById('mov-agente').value = r.agente_id || '';
        document.getElementById('mov-unidad').value = r.unidad_id || '';
        document.getElementById('mov-operador').value = r.operador_id || '';
        //document.getElementById('mov-bodega').value = r.bodega_id || '';
        document.getElementById('mov-fecha').value = r.fecha || '';
        document.getElementById('mov-caja').value = r.num_caja || '';
        document.getElementById('mov-origen').value = r.origen || '';
        document.getElementById('mov-destino').value = r.destino || '';

        document.getElementById('mov-origen-select').value = '';
        document.getElementById('mov-destino-select').value = '';

        document.getElementById('mov-ref').value = r.referencia || '';
        document.getElementById('mov-servicio').value = r.servicio || '';
        //document.getElementById('mov-bol').value = r.bol_intercambio || '';
        //document.getElementById('mov-confirm').value = r.confirmacion || '';
        document.getElementById('mov-pago').value = r.pago_operador || '';
        document.getElementById('mov-comentario').value = r.comentario || '';
        
        document.getElementById('mov-status').value = r.status || 'en_proceso';
        document.getElementById('mov-finalizado').checked = Number(r.finalizado) === 1;
        document.getElementById('form-error').style.display = 'none';
        document.getElementById('btn-guardar').disabled = false;
        document.getElementById('cambio-rapido').style.display = '';
        

        showTab('asig');
        openModal('modalForm');
        cargarArchivosMovimiento(id);

    } catch (err) {
        console.error('Error editando movimiento:', err);
        showToast('Error cargando movimiento. Revisa consola.', 'danger');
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

        const fd = new FormData(document.getElementById('formMov'));

        if (!document.getElementById('mov-finalizado').checked) {
            fd.delete('finalizado');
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
            if (data.id) {
                movIdActual = data.id;
                document.getElementById('mov-id').value = data.id;

                const docsBox = document.getElementById('docs-movimiento');
                if (docsBox) {
                    docsBox.innerHTML = 'Ahora puedes cargar documentos para este movimiento.';
                }

                document.getElementById('modal-titulo').textContent = `Editar #${data.id}`;
                document.getElementById('cambio-rapido').style.display = '';
            }

            showToast(data.message || 'Movimiento guardado correctamente.', 'success');
            cargarGrid();
        } else {
            errBox.textContent = data?.message || 'No se pudo guardar el movimiento.';
            errBox.style.display = 'flex';
        }

    } catch (err) {
        console.error('Error guardando movimiento:', err);

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;

        btn.disabled = false;

        errBox.textContent = 'Error guardando movimiento. Revisa consola.';
        errBox.style.display = 'flex';
    }
}

async function cambioRapido(status) {
    if (!movIdActual) return;

    try {
        const data = await apiPost({
            action: 'cambio_status',
            id: movIdActual,
            status: status
        });

        if (data && data.success) {
            showToast(data.message || 'Status actualizado.', 'success');
            document.getElementById('mov-status').value = status;
            document.getElementById('mov-finalizado').checked = status === 'finalizado';
            closeModal('modalForm');
            cargarGrid();
        } else {
            showToast(data?.message || 'No se pudo cambiar el status.', 'danger');
        }

    } catch (err) {
        console.error('Error cambio rápido:', err);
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


function seleccionarArchivo(tipo) {
    if (!movIdActual) {
        showToast('Primero guarda el movimiento antes de subir archivos.', 'warning');
        return;
    }

    document.getElementById('file-' + tipo).click();
}

async function subirArchivoMovimiento(input, tipo) {
    if (!input.files || !input.files[0]) return;
    if (!movIdActual) {
        showToast('Primero guarda el movimiento.', 'warning');
        return;
    }

    let file = input.files[0];

    if (file.type.startsWith('image/')) {
        file = await resizeImagen(file, 1280, 1280, 0.75);
    }

    const fd = new FormData();
    fd.append('action', 'upload_file');
    fd.append('movimiento_id', movIdActual);
    fd.append('tipo_documento', tipo);
    fd.append('archivo', file);

    const data = await apiPost(fd);

    if (data && data.success) {
        showToast('Archivo cargado correctamente.', 'success');
        cargarArchivosMovimiento(movIdActual);
    } else {
        showToast(data?.message || 'No se pudo subir el archivo.', 'danger');
    }

    input.value = '';
}

function resizeImagen(file, maxWidth, maxHeight, quality) {
    return new Promise((resolve) => {
        const img = new Image();
        const reader = new FileReader();

        reader.onload = e => {
            img.onload = () => {
                let width = img.width;
                let height = img.height;

                if (width > height && width > maxWidth) {
                    height = Math.round(height * maxWidth / width);
                    width = maxWidth;
                } else if (height > maxHeight) {
                    width = Math.round(width * maxHeight / height);
                    height = maxHeight;
                }

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;

                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);

                canvas.toBlob(blob => {
                    const resizedFile = new File(
                        [blob],
                        file.name.replace(/\.[^/.]+$/, '') + '.jpg',
                        { type: 'image/jpeg' }
                    );
                    resolve(resizedFile);
                }, 'image/jpeg', quality);
            };

            img.src = e.target.result;
        };

        reader.readAsDataURL(file);
    });
}

async function cargarArchivosMovimiento(id) {
    const box = document.getElementById('docs-movimiento');
    if (!box) return;

    const data = await apiGet({
        action: 'list_files',
        movimiento_id: id
    });

    if (!data || !data.success || !data.rows.length) {
        box.innerHTML = 'Sin documentos cargados.';
        return;
    }

    let html = '<div style="display:flex;flex-direction:column;gap:8px;">';

    data.rows.forEach(a => {
        html += `
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;border-bottom:1px solid var(--border);padding-bottom:6px;">
                <div>
                    <strong>${escHtml(a.tipo_documento)}</strong><br>
                    <span>${escHtml(a.nombre_original)}</span>
                </div>
                <div style="display:flex;gap:6px;">
                    <a href="/TMS/${escHtml(a.ruta)}" target="_blank" class="btn btn-outline btn-sm">Ver</a>
                    <button type="button" class="btn btn-danger btn-sm" onclick="eliminarArchivoMovimiento(${a.id})">Eliminar</button>
                </div>
            </div>
        `;
    });

    html += '</div>';
    box.innerHTML = html;
}

async function eliminarArchivoMovimiento(id) {
    const data = await apiPost({
        action: 'delete_file',
        id: id
    });

    if (data && data.success) {
        showToast('Archivo eliminado.', 'success');
        cargarArchivosMovimiento(movIdActual);
    } else {
        showToast(data?.message || 'No se pudo eliminar.', 'danger');
    }
}


</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>