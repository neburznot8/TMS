<?php
$pageTitle = 'Agentes';
$activeModule = 'agentes';

require_once __DIR__ . '/../../includes/layout.php';
verificarPermiso('agentes','ver');
?>

<div class="page-header">
    <div>
        <div class="page-title">Agentes</div>
        <div class="page-subtitle">Directorio de clientes y cuentas</div>
    </div>

    <?php if (puedo('agentes','crear')): ?>
    <button onclick="abrirForm()" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nuevo Agente
    </button>
    <?php endif; ?>
</div>

<div style="display:flex;gap:6px;margin-bottom:12px;flex-wrap:wrap;">
    <button onclick="setFiltroTipo('')" id="ftipo-" class="btn btn-primary btn-sm">Todos</button>
    <button onclick="setFiltroTipo('individual')" id="ftipo-individual" class="btn btn-outline btn-sm">Individual</button>
    <button onclick="setFiltroTipo('grupal')" id="ftipo-grupal" class="btn btn-outline btn-sm">Grupal</button>
    <button onclick="setFiltroTipo('factoria')" id="ftipo-factoria" class="btn btn-outline btn-sm">Factoría</button>
</div>

<div class="search-bar" style="margin-bottom:16px;">
    <div class="search-input-wrap" style="flex:1;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>

        <input type="text" id="inp-buscar" placeholder="Buscar por nombre, MC, email…" oninput="doBuscar()">
    </div>

    <?php if (puedo('agentes','eliminar')): ?>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;white-space:nowrap;">
        <input type="checkbox" id="chk-eli" onchange="cargarGrid()" style="accent-color:var(--danger);">
        Ver eliminados
    </label>
    <?php endif; ?>
</div>

<div id="grid"></div>

<?php if (puedo('agentes','crear')): ?>
<button class="fab" onclick="abrirForm()">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="12" y1="5" x2="12" y2="19"/>
        <line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
</button>
<?php endif; ?>

<div class="modal-backdrop" id="modalForm">
    <div class="modal" style="max-width:680px;">
        <div class="modal-header">
            <span class="modal-title" id="modal-titulo">Nuevo Agente</span>
            <button class="modal-close" onclick="closeModal('modalForm')">&times;</button>
        </div>

        <div class="modal-body modal-body-tabs">
            <form id="formAg" onsubmit="guardar(event)" style="padding:20px;">
                <input type="hidden" id="ag-id" name="id" value="0">

                <!-- Tipo DENTRO del form para que FormData lo capture -->
                <div class="form-group full" style="margin-bottom:16px;">
                    <label>Tipo de Agente</label>
                    <select id="ag-tipo" name="tipo" onchange="onTipoChange()"
                            style="font-size:15px;padding:11px 14px;">
                        <option value="individual">📄 Factura Individual — una factura por movimiento</option>
                        <option value="grupal">📋 Factura Grupal — factura consolidada</option>
                        <option value="factoria">🏭 Factoría — el agente emite su propia factura</option>
                    </select>
                </div>

                <div class="form-grid-modal" style="margin-bottom:14px;">
                    <div class="form-group full">
                        <label>Nombre / Razón Social *</label>
                        <input type="text" id="ag-nombre" name="nombre" required>
                    </div>

                    <div class="form-group full">
                        <label>Dirección</label>
                        <input type="text" name="direccion" id="ag-dir">
                    </div>

                    <div class="form-group">
                        <label>Ciudad</label>
                        <input type="text" name="ciudad" id="ag-ciudad">
                    </div>

                    <div class="form-group">
                        <label>Estado</label>
                        <input type="text" name="estado" id="ag-estado">
                    </div>

                    <div class="form-group">
                        <label>CP</label>
                        <input type="text" name="cp" id="ag-cp">
                    </div>

                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" name="telefono" id="ag-tel">
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="ag-email">
                    </div>

                    <div class="form-group">
                        <label>MC #</label>
                        <input type="text" name="mc" id="ag-mc">
                    </div>

                    <div class="form-group">
                        <label>RFC</label>
                        <input type="text" name="rfc" id="ag-rfc">
                    </div>

                    <div class="form-group">
                        <label>EIN</label>
                        <input type="text" name="ein" id="ag-ein">
                    </div>
                </div>

                <div style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:10px;">
                    Contacto
                </div>

                <div class="form-grid-modal">
                    <div class="form-group">
                        <label>Nombre Contacto</label>
                        <input type="text" name="contacto_nombre" id="ag-cnombre">
                    </div>

                    <div class="form-group">
                        <label>Email Contacto</label>
                        <input type="email" name="contacto_email" id="ag-cemail">
                    </div>

                    <div class="form-group">
                        <label>Tel. Contacto</label>
                        <input type="tel" name="contacto_tel" id="ag-ctel">
                    </div>

                    <div class="form-group full">
                        <label>Notas</label>
                        <textarea name="notas" id="ag-notas" rows="2"></textarea>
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
const PUEDE_EDITAR   = <?= puedo('agentes','editar')   ? 'true' : 'false' ?>;
const PUEDE_ELIMINAR = <?= puedo('agentes','eliminar') ? 'true' : 'false' ?>;

let filtroTipo = '';

const BADGE_TIPO = {
    individual: '<span class="badge badge-info">Individual</span>',
    grupal: '<span class="badge badge-warning">Grupal</span>',
    factoria: '<span class="badge badge-secondary">Factoría</span>'
};

let doBuscar = function () {
    cargarGrid();
};

function setFiltroTipo(t) {
    filtroTipo = t;

    document.querySelectorAll('[id^="ftipo-"]').forEach(b => {
        b.className = 'btn btn-sm ' + (b.id === 'ftipo-' + t ? 'btn-primary' : 'btn-outline');
    });

    cargarGrid();
}

function onTipoChange() {
    // select inline — nada extra que hacer, el value ya está en el form
}

async function cargarGrid() {
    const grid = document.getElementById('grid');

    if (!grid) return;

    try {
        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--text-muted);">
                Cargando agentes...
            </div>
        `;

        const q = document.getElementById('inp-buscar')?.value.trim() || '';
        const eli = document.getElementById('chk-eli')?.checked ? '1' : '0';

        const data = await apiGet({
            action: 'list',
            q: q,
            tipo: filtroTipo,
            eliminados: eli
        });

        console.log('Respuesta agentes:', data);

        if (!data || !data.success) {
            grid.innerHTML = `
                <div style="padding:32px;text-align:center;color:var(--danger);">
                    ${escHtml(data?.message || 'No se pudo cargar la información de agentes.')}
                </div>
            `;
            return;
        }

        if (!data.rows || !data.rows.length) {
            grid.innerHTML = `
                <div style="padding:48px;text-align:center;color:var(--text-muted);">
                    No se encontraron agentes.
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
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th class="hide-mobile">Teléfono</th>
                                <th class="hide-mobile">MC</th>
                                <th class="hide-mobile">Ciudad</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        data.rows.forEach(r => {
            const eliminado = Number(r.activo) === 0;
            const nombreSafe = escHtml(r.nombre || '');

            html += `
                <tr id="fila-${r.id}" style="${eliminado ? 'opacity:.45;background:var(--danger-bg);' : ''}">
                    <td>
                        <div style="font-weight:500;">${nombreSafe}</div>
                        <div style="font-size:11px;color:var(--text-muted);">${escHtml(r.email || '')}</div>
                        ${eliminado ? '<span class="badge badge-danger" style="font-size:10px;">Eliminado</span>' : ''}
                    </td>
                    <td>${BADGE_TIPO[r.tipo] || escHtml(r.tipo || '—')}</td>
                    <td class="hide-mobile">${escHtml(r.telefono || '—')}</td>
                    <td class="hide-mobile">${escHtml(r.mc || '—')}</td>
                    <td class="hide-mobile">${escHtml(r.ciudad || '—')}</td>
                    <td>
                        <div class="td-actions">
            `;

            if (!eliminado) {
                if (PUEDE_EDITAR) {
                    html += `
                        <button onclick="editarAg(${r.id})" class="btn btn-primary btn-sm" style="gap:4px;">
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
                        <button onclick="eliminarRegistro(${r.id}, '${nombreSafe}', cargarGrid)" class="btn btn-danger btn-sm btn-icon">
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
                    <button onclick="restaurarRegistro(${r.id}, '${nombreSafe}', cargarGrid)" class="btn btn-success btn-sm" style="gap:4px;">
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
        console.error('Error cargando agentes:', err);

        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--danger);">
                Error cargando agentes. Revisa la consola del navegador con F12.
            </div>
        `;
    }
}

function resetForm() {
    document.getElementById('formAg').reset();
    document.getElementById('ag-id').value = '0';
    document.getElementById('form-error').style.display = 'none';
    document.getElementById('btn-guardar').disabled = false;
    document.getElementById('ag-tipo').value = 'individual';
    onTipoChange();
}

function abrirForm() {
    document.getElementById('modal-titulo').textContent = 'Nuevo Agente';
    resetForm();
    openModal('modalForm');

    setTimeout(() => {
        document.getElementById('ag-nombre')?.focus();
    }, 150);
}

async function editarAg(id) {
    try {
        const data = await apiGet({
            action: 'get',
            id: id
        });

        if (!data.success) {
            showToast(data.message || 'No se pudo cargar el agente.', 'danger');
            return;
        }

        const r = data.row;

        document.getElementById('modal-titulo').textContent = 'Editar — ' + (r.nombre || '');
        document.getElementById('ag-id').value = r.id;
        document.getElementById('ag-nombre').value = r.nombre || '';
        document.getElementById('ag-dir').value = r.direccion || '';
        document.getElementById('ag-ciudad').value = r.ciudad || '';
        document.getElementById('ag-estado').value = r.estado || '';
        document.getElementById('ag-cp').value = r.cp || '';
        document.getElementById('ag-tel').value = r.telefono || '';
        document.getElementById('ag-email').value = r.email || '';
        document.getElementById('ag-mc').value = r.mc || '';
        document.getElementById('ag-rfc').value = r.rfc || '';
        document.getElementById('ag-ein').value = r.ein || '';
        document.getElementById('ag-cnombre').value = r.contacto_nombre || '';
        document.getElementById('ag-cemail').value = r.contacto_email || '';
        document.getElementById('ag-ctel').value = r.contacto_tel || '';
        document.getElementById('ag-notas').value = r.notas || '';

        const selTipo = document.getElementById('ag-tipo');
        if (selTipo) selTipo.value = r.tipo || 'individual';

        document.getElementById('form-error').style.display = 'none';
        document.getElementById('btn-guardar').disabled = false;

        openModal('modalForm');

        setTimeout(() => {
            document.getElementById('ag-nombre')?.focus();
        }, 150);

    } catch (err) {
        console.error('Error cargando agente:', err);
        showToast('Error cargando agente. Revisa consola.', 'danger');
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

        const data = await apiPost(new FormData(document.getElementById('formAg')));

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;

        btn.disabled = false;

        if (data.success) {
            closeModal('modalForm');
            showToast(data.message || 'Agente guardado correctamente.', 'success');
            cargarGrid();
        } else {
            errBox.textContent = data.message || 'No se pudo guardar el agente.';
            errBox.style.display = 'flex';
        }

    } catch (err) {
        console.error('Error guardando agente:', err);

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;

        btn.disabled = false;

        errBox.textContent = 'Error guardando agente. Revisa consola.';
        errBox.style.display = 'flex';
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