<?php
// /TMS/modulos/unidades/index.php
$pageTitle    = 'Unidades';
$activeModule = 'unidades';

require_once __DIR__ . '/../../includes/layout.php';
require_once __DIR__ . '/../../includes/bitacora.php';

verificarPermiso('unidades', 'ver');
?>

<div class="page-header">
    <div>
        <div class="page-title">Unidades</div>
        <div class="page-subtitle">Tractores y equipos de la flota</div>
    </div>

    <?php if (puedo('unidades','crear')): ?>
    <button onclick="abrirFormulario()" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nueva Unidad
    </button>
    <?php endif; ?>
</div>

<div class="search-bar" style="margin-bottom:16px;">
    <div class="search-input-wrap" style="flex:1;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8"/>
            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input type="text" id="inp-buscar" placeholder="Buscar por número, marca, placas…" oninput="buscarUnidades()">
    </div>

    <select id="sel-status" onchange="buscarUnidades()" class="btn btn-outline" style="font-size:13px;padding:9px 12px;">
        <option value="">Todos los status</option>
        <option value="activa">Activa</option>
        <option value="mantenimiento">Mantenimiento</option>
        <option value="inactiva">Inactiva</option>
    </select>

    <?php if (puedo('unidades','eliminar')): ?>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;white-space:nowrap;">
        <input type="checkbox" id="chk-eliminados" onchange="_fetchUnidades()" style="accent-color:var(--danger);">
        Ver eliminados
    </label>
    <?php endif; ?>
</div>

<div id="grid-unidades">
    <div style="padding:40px;text-align:center;color:var(--text-muted);">
        <div style="font-size:13px;">Cargando unidades…</div>
    </div>
</div>

<?php if (puedo('unidades','crear')): ?>
<button class="fab" onclick="abrirFormulario()" title="Nueva unidad">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <line x1="12" y1="5" x2="12" y2="19"/>
        <line x1="5" y1="12" x2="19" y2="12"/>
    </svg>
</button>
<?php endif; ?>

<div class="modal-backdrop" id="modalUnidad">
    <div class="modal" style="max-width:620px;">
        <div class="modal-header">
            <span class="modal-title" id="modal-titulo">Nueva Unidad</span>
            <button class="modal-close" onclick="closeModal('modalUnidad')">&times;</button>
        </div>

        <div class="modal-body">
            <form id="formUnidad" onsubmit="guardarUnidad(event)">
                <input type="hidden" id="u-id" name="id" value="0">

                <div class="form-grid-modal">
                    <div class="form-group">
                        <label>Número de Unidad *</label>
                        <input type="text" id="u-numero" name="numero" placeholder="Ej: T-001" required>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select id="u-status" name="status">
                            <option value="activa">Activa</option>
                            <option value="mantenimiento">Mantenimiento</option>
                            <option value="inactiva">Inactiva</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Marca</label>
                        <input type="text" id="u-marca" name="marca" placeholder="Ej: Kenworth">
                    </div>

                    <div class="form-group">
                        <label>Modelo</label>
                        <input type="text" id="u-modelo" name="modelo" placeholder="Ej: T680">
                    </div>

                    <div class="form-group">
                        <label>Año</label>
                        <input type="number" id="u-anio" name="anio" placeholder="<?= date('Y') ?>" min="1990" max="<?= date('Y')+1 ?>">
                    </div>

                    <div class="form-group">
                        <label>Color</label>
                        <input type="text" id="u-color" name="color" placeholder="Ej: Blanco">
                    </div>

                    <div class="form-group">
                        <label>Placas</label>
                        <input type="text" id="u-placas" name="placas" placeholder="Ej: ABC-1234">
                    </div>

                    <div class="form-group">
                        <label>VIN / Serie</label>
                        <input type="text" id="u-vin" name="vin" placeholder="Número de serie">
                    </div>

                    <div class="form-group full">
                        <label>Notas</label>
                        <textarea id="u-notas" name="notas" rows="2" placeholder="Observaciones…"></textarea>
                    </div>
                </div>

                <div id="form-error" class="alert alert-danger" style="display:none;margin-top:12px;"></div>
            </form>
        </div>

        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalUnidad')">Cancelar</button>

            <button class="btn btn-accent" id="btn-guardar" onclick="guardarUnidad(event)">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                </svg>
                Guardar
            </button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="modalArchivos">
    <div class="modal" style="max-width:580px;">
        <div class="modal-header">
            <span class="modal-title" id="arch-titulo">Archivos</span>
            <button class="modal-close" onclick="closeModal('modalArchivos')">&times;</button>
        </div>
        <div class="modal-body" id="arch-contenido">Cargando…</div>
    </div>
</div>

<script>
const PUEDE_EDITAR   = <?= puedo('unidades','editar')   ? 'true' : 'false' ?>;
const PUEDE_ELIMINAR = <?= puedo('unidades','eliminar') ? 'true' : 'false' ?>;
const PUEDE_CREAR    = <?= puedo('unidades','crear')    ? 'true' : 'false' ?>;

const API_URL = 'api.php';

const badgeSt = {
    activa: '<span class="badge badge-success">Activa</span>',
    mantenimiento: '<span class="badge badge-warning">Mantenimiento</span>',
    inactiva: '<span class="badge badge-danger">Inactiva</span>'
};

let debounceTimer = null;

function buscarUnidades() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(_fetchUnidades, 280);
}

async function fetchJson(url, options = {}) {
    const res = await fetch(url, options);

    if (!res.ok) {
        throw new Error('HTTP ' + res.status + ' - ' + res.statusText);
    }

    return await res.json();
}

async function _fetchUnidades() {
    const grid = document.getElementById('grid-unidades');
    if (!grid) return;

    try {
        const q = document.getElementById('inp-buscar')?.value.trim() || '';
        const status = document.getElementById('sel-status')?.value || '';
        const eliminados = document.getElementById('chk-eliminados')?.checked ? '1' : '0';

        const params = new URLSearchParams({
            action: 'list',
            q: q,
            status: status,
            eliminados: eliminados
        });

        const data = await fetchJson(API_URL + '?' + params.toString());

        console.log('Respuesta unidades:', data);

        if (!data || !data.success) {
            grid.innerHTML = `
                <div style="padding:32px;text-align:center;color:var(--danger);">
                    ${escHtml(data?.message || 'No se pudo cargar la información de unidades.')}
                </div>
            `;
            return;
        }

        if (!data.rows || !data.rows.length) {
            grid.innerHTML = `
                <div style="padding:48px;text-align:center;color:var(--text-muted);">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" style="margin:0 auto 12px;opacity:.3;display:block;">
                        <rect x="1" y="3" width="15" height="13"/>
                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                        <circle cx="5.5" cy="18.5" r="2.5"/>
                        <circle cx="18.5" cy="18.5" r="2.5"/>
                    </svg>
                    No se encontraron unidades.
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
                                <th>Unidad</th>
                                <th class="hide-mobile">Marca / Modelo</th>
                                <th class="hide-mobile">Placas</th>
                                <th>Status</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
        `;

        data.rows.forEach(u => {
            const eliminada = Number(u.activo) === 0;
            const numeroSafe = escHtml(u.numero || '');
            const marcaModelo = `${u.marca || ''} ${u.modelo || ''}`.trim();

            html += `
                <tr id="fila-${u.id}" style="${eliminada ? 'opacity:.45;background:var(--danger-bg);' : ''}">
                    <td>
                        <strong style="font-size:14px;">${numeroSafe}</strong>
                        ${u.anio ? `<div style="font-size:11px;color:var(--text-muted);">${escHtml(u.anio)}</div>` : ''}
                        ${eliminada ? '<span class="badge badge-danger" style="font-size:10px;">Eliminado</span>' : ''}
                    </td>

                    <td class="hide-mobile">${escHtml(marcaModelo || '—')}</td>
                    <td class="hide-mobile">${escHtml(u.placas || '—')}</td>
                    <td>${badgeSt[u.status] || escHtml(u.status || '—')}</td>

                    <td>
                        <div class="td-actions">
            `;

            if (!eliminada) {
                if (PUEDE_EDITAR) {
                    html += `
                        <button onclick="editarUnidad(${u.id})" class="btn btn-outline btn-sm btn-icon" title="Editar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                            </svg>
                        </button>
                    `;
                }

                html += `
                    <button onclick="abrirArchivos(${u.id}, '${numeroSafe}')" class="btn btn-outline btn-sm btn-icon" title="Archivos">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>
                    </button>
                `;

                if (PUEDE_ELIMINAR) {
                    html += `
                        <button onclick="eliminarUnidad(${u.id}, '${numeroSafe}')" class="btn btn-danger btn-sm btn-icon" title="Eliminar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6l-1 14H6L5 6"/>
                                <path d="M9 6V4h6v2"/>
                            </svg>
                        </button>
                    `;
                }
            } else if (PUEDE_ELIMINAR) {
                html += `
                    <button onclick="restaurarUnidad(${u.id}, '${numeroSafe}')" class="btn btn-success btn-sm" title="Restaurar" style="gap:5px;">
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
        console.error('Error cargando unidades:', err);

        grid.innerHTML = `
            <div style="padding:32px;text-align:center;color:var(--danger);">
                Error cargando unidades. Revisa consola con F12.
            </div>
        `;
    }
}

function abrirFormulario() {
    document.getElementById('modal-titulo').textContent = 'Nueva Unidad';
    document.getElementById('formUnidad').reset();
    document.getElementById('u-id').value = '0';
    document.getElementById('form-error').style.display = 'none';
    document.getElementById('btn-guardar').disabled = false;

    openModal('modalUnidad');

    setTimeout(() => {
        document.getElementById('u-numero')?.focus();
    }, 150);
}

async function editarUnidad(id) {
    try {
        const data = await fetchJson(API_URL + '?action=get&id=' + encodeURIComponent(id));

        if (!data || !data.success) {
            showToast(data?.message || 'Error al cargar.', 'danger');
            return;
        }

        const u = data.row;

        document.getElementById('modal-titulo').textContent = 'Editar Unidad — ' + (u.numero || '');
        document.getElementById('u-id').value = u.id;
        document.getElementById('u-numero').value = u.numero || '';
        document.getElementById('u-marca').value = u.marca || '';
        document.getElementById('u-modelo').value = u.modelo || '';
        document.getElementById('u-anio').value = u.anio || '';
        document.getElementById('u-color').value = u.color || '';
        document.getElementById('u-placas').value = u.placas || '';
        document.getElementById('u-vin').value = u.vin || '';
        document.getElementById('u-notas').value = u.notas || '';
        document.getElementById('u-status').value = u.status || 'activa';
        document.getElementById('form-error').style.display = 'none';
        document.getElementById('btn-guardar').disabled = false;

        openModal('modalUnidad');

        setTimeout(() => {
            document.getElementById('u-numero')?.focus();
        }, 150);

    } catch (err) {
        console.error('Error cargando unidad:', err);
        showToast('Error cargando unidad. Revisa consola.', 'danger');
    }
}

async function guardarUnidad(e) {
    if (e) e.preventDefault();

    const btn = document.getElementById('btn-guardar');
    const errBox = document.getElementById('form-error');

    try {
        btn.disabled = true;
        btn.innerHTML = '…Guardando';
        errBox.style.display = 'none';

        const fd = new FormData(document.getElementById('formUnidad'));

        const data = await fetchJson(API_URL, {
            method: 'POST',
            body: fd
        });

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;
        btn.disabled = false;

        if (data.success) {
            closeModal('modalUnidad');
            showToast(data.message || 'Unidad guardada correctamente.', 'success');
            _fetchUnidades();
        } else {
            errBox.textContent = data.message || 'No se pudo guardar la unidad.';
            errBox.style.display = 'flex';
        }

    } catch (err) {
        console.error('Error guardando unidad:', err);

        btn.innerHTML = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            </svg>
            Guardar
        `;
        btn.disabled = false;

        errBox.textContent = 'Error guardando unidad. Revisa consola.';
        errBox.style.display = 'flex';
    }
}

async function eliminarUnidad(id, numero) {
    if (!confirm(`¿Eliminar la unidad "${numero}"? Podrás recuperarla después.`)) return;

    try {
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('id', id);

        const data = await fetchJson(API_URL, {
            method: 'POST',
            body: fd
        });

        showToast(data.message, data.success ? 'success' : 'danger');

        if (data.success) _fetchUnidades();

    } catch (err) {
        console.error('Error eliminando unidad:', err);
        showToast('Error eliminando unidad.', 'danger');
    }
}

async function restaurarUnidad(id, numero) {
    if (!confirm(`¿Restaurar la unidad "${numero}"?`)) return;

    try {
        const fd = new FormData();
        fd.append('action', 'restaurar');
        fd.append('id', id);

        const data = await fetchJson(API_URL, {
            method: 'POST',
            body: fd
        });

        showToast(data.message, data.success ? 'success' : 'danger');

        if (data.success) _fetchUnidades();

    } catch (err) {
        console.error('Error restaurando unidad:', err);
        showToast('Error restaurando unidad.', 'danger');
    }
}

async function abrirArchivos(id, numero) {
    document.getElementById('arch-titulo').textContent = 'Archivos — ' + numero;
    document.getElementById('arch-contenido').innerHTML = `
        <div style="padding:20px;text-align:center;color:var(--text-muted);">
            Cargando archivos…
        </div>
    `;

    openModal('modalArchivos');

    try {
        const data = await fetchJson(API_URL + '?action=archivos&id=' + encodeURIComponent(id));
        document.getElementById('arch-contenido').innerHTML = data.html || 'Error al cargar archivos.';
    } catch (err) {
        console.error('Error cargando archivos:', err);
        document.getElementById('arch-contenido').innerHTML = 'Error al cargar archivos.';
    }
}

async function subirArchivo(id) {
    const form = document.getElementById('form-upload-' + id);
    const btn = document.getElementById('btn-subir-' + id);

    if (!form) return;

    try {
        const fd = new FormData(form);
        fd.append('action', 'subir_archivo');
        fd.append('unidad_id', id);

        if (btn) btn.disabled = true;

        const data = await fetchJson(API_URL, {
            method: 'POST',
            body: fd
        });

        showToast(data.message, data.success ? 'success' : 'danger');

        if (data.success) {
            await recargarArchivos(id);
        }

    } catch (err) {
        console.error('Error subiendo archivo:', err);
        showToast('Error subiendo archivo.', 'danger');
    } finally {
        if (btn) btn.disabled = false;
    }
}

async function eliminarArchivo(arch_id, unidad_id) {
    if (!confirm('¿Eliminar este archivo? Quedará en el historial de recuperación.')) return;

    try {
        const fd = new FormData();
        fd.append('action', 'eliminar_archivo');
        fd.append('arch_id', arch_id);
        fd.append('unidad_id', unidad_id);

        const data = await fetchJson(API_URL, {
            method: 'POST',
            body: fd
        });

        showToast(data.message, data.success ? 'success' : 'danger');

        if (data.success) {
            await recargarArchivos(unidad_id);
        }

    } catch (err) {
        console.error('Error eliminando archivo:', err);
        showToast('Error eliminando archivo.', 'danger');
    }
}

async function restaurarArchivo(arch_id, unidad_id) {
    try {
        const fd = new FormData();
        fd.append('action', 'restaurar_archivo');
        fd.append('arch_id', arch_id);
        fd.append('unidad_id', unidad_id);

        const data = await fetchJson(API_URL, {
            method: 'POST',
            body: fd
        });

        showToast(data.message, data.success ? 'success' : 'danger');

        if (data.success) {
            await recargarArchivos(unidad_id);
        }

    } catch (err) {
        console.error('Error restaurando archivo:', err);
        showToast('Error restaurando archivo.', 'danger');
    }
}

async function recargarArchivos(unidad_id) {
    try {
        const data = await fetchJson(API_URL + '?action=archivos&id=' + encodeURIComponent(unidad_id));
        document.getElementById('arch-contenido').innerHTML = data.html || '';
    } catch (err) {
        console.error('Error recargando archivos:', err);
        document.getElementById('arch-contenido').innerHTML = 'Error recargando archivos.';
    }
}

function escHtml(str) {
    if (str === null || str === undefined) return '';

    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        _fetchUnidades();
    }, 100);
});
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>