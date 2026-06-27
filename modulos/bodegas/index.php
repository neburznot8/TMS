<?php
$pageTitle = 'Bodegas';
$activeModule = 'bodegas';

require_once __DIR__ . '/../../includes/layout.php';
verificarPermiso('bodegas','ver');
?>

<div class="page-header">
    <div>
        <div class="page-title">Bodegas</div>
        <div class="page-subtitle">Puntos de recolección de material</div>
    </div>

    <?php if (puedo('bodegas','crear')): ?>
    <button onclick="abrirForm()" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nueva Bodega
    </button>
    <?php endif; ?>
</div>

<div class="search-bar" style="margin-bottom:16px;">
    <div class="search-input-wrap" style="flex:1;">
        <input type="text" id="inp-buscar" placeholder="Buscar por nombre, ciudad, estado…" oninput="doBuscar()">
    </div>

    <?php if (puedo('bodegas','eliminar')): ?>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;">
        <input type="checkbox" id="chk-eli" onchange="cargarGrid()" style="accent-color:var(--danger);">
        Ver eliminadas
    </label>
    <?php endif; ?>
</div>

<div id="grid"></div>

<?php if (puedo('bodegas','crear')): ?>
<button class="fab" onclick="abrirForm()">+</button>
<?php endif; ?>


<div class="modal-backdrop" id="modalBod">
    <div class="modal" style="max-width:620px;">
        <div class="modal-header">
            <span class="modal-title" id="bod-modal-titulo">Nueva Bodega</span>
            <button class="modal-close" onclick="closeModal('modalBod')">&times;</button>
        </div>

        <div class="modal-body">
            <div id="bod-error" class="alert alert-danger" style="display:none;margin-bottom:14px;"></div>

            <form id="formBod">
                <input type="hidden" id="bod-id" name="id" value="0">

                <div class="form-grid-modal">
                    <div class="form-group full">
                        <label>Nombre de la Bodega *</label>
                        <input type="text" id="bod-nombre" name="nombre" required>
                    </div>

                    <div class="form-group full">
                        <label>Dirección</label>
                        <input type="text" id="bod-direccion" name="direccion">
                    </div>

                    <div class="form-group">
                        <label>Ciudad / Parque</label>
                        <input type="text" id="bod-ciudad" name="ciudad">
                    </div>

                    <div class="form-group">
                        <label>Estado</label>
                        <input type="text" id="bod-estado" name="estado">
                    </div>

                    <div class="form-group">
                        <label>Código Postal</label>
                        <input type="text" id="bod-cp" name="cp">
                    </div>

                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" id="bod-telefono" name="telefono">
                    </div>

                    <div class="form-group full">
                        <label>Notas</label>
                        <textarea id="bod-notas" name="notas" rows="3"></textarea>
                    </div>
                </div>
            </form>
        </div>

        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalBod')">Cancelar</button>
            <button class="btn btn-accent" id="btn-guardar-bod" onclick="guardarBod()">Guardar Bodega</button>
        </div>
    </div>
</div>


<script>
const PUEDE_EDITAR   = <?= puedo('bodegas','editar')   ? 'true':'false' ?>;
const PUEDE_ELIMINAR = <?= puedo('bodegas','eliminar') ? 'true':'false' ?>;

// 🔥 FIX IMPORTANTE
let doBuscar = function () {
    cargarGrid();
};

async function cargarGrid() {
    const grid = document.getElementById('grid');
    if (!grid) return;

    try {
        grid.innerHTML = `<div style="padding:32px;text-align:center;">Cargando...</div>`;

        const q = document.getElementById('inp-buscar')?.value.trim() || '';
        const eli = document.getElementById('chk-eli')?.checked ? '1' : '0';

        const data = await apiGet({
            action:'list',
            q,
            eliminados:eli
        });

        if (!data || !data.success || !data.rows.length) {
            grid.innerHTML = `<div style="padding:48px;text-align:center;color:var(--text-muted);">
                No se encontraron bodegas.
            </div>`;
            return;
        }

        let html = `
        <div class="card" style="padding:0;">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th class="hide-mobile">Dirección</th>
                            <th>Ciudad / Estado</th>
                            <th class="hide-mobile">Teléfono</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        data.rows.forEach(r => {
            const eliminado = r.activo == 0;

            html += `
            <tr style="${eliminado ? 'opacity:.45;background:var(--danger-bg);' : ''}">
                <td>
                    <strong>${escHtml(r.nombre)}</strong>
                    ${eliminado ? '<br><span class="badge badge-danger">Eliminada</span>' : ''}
                </td>

                <td class="hide-mobile">${escHtml(r.direccion || '—')}</td>

                <td>${escHtml((r.ciudad || '') + (r.estado ? ', ' + r.estado : ''))}</td>

                <td class="hide-mobile">${escHtml(r.telefono || '—')}</td>

                <td>
                    <div class="td-actions">
            `;

            if (!eliminado) {
                if (PUEDE_EDITAR) {
                    html += `<button onclick="editarBod(${r.id})" class="btn btn-primary btn-sm">Editar</button>`;
                }

                if (PUEDE_ELIMINAR) {
                    html += `<button onclick="eliminarRegistro(${r.id},'${escHtml(r.nombre)}',cargarGrid)" class="btn btn-danger btn-sm">Eliminar</button>`;
                }
            } else if (PUEDE_ELIMINAR) {
                html += `<button onclick="restaurarRegistro(${r.id},'${escHtml(r.nombre)}',cargarGrid)" class="btn btn-success btn-sm">Restaurar</button>`;
            }

            html += `</div></td></tr>`;
        });

        html += `
                    </tbody>
                </table>
            </div>
        </div>
        `;

        grid.innerHTML = html;

    } catch (err) {
        console.error(err);
        grid.innerHTML = `<div style="padding:32px;color:red;">Error cargando bodegas</div>`;
    }
}

function abrirForm() {
    document.getElementById('bod-modal-titulo').textContent = 'Nueva Bodega';
    document.getElementById('formBod').reset();
    document.getElementById('bod-id').value = '0';
    document.getElementById('bod-error').style.display = 'none';

    openModal('modalBod');

    setTimeout(() => {
        document.getElementById('bod-nombre').focus();
    }, 150);
}

async function editarBod(id) {
    const data = await apiGet({ action:'get', id });

    if (!data.success) {
        showToast(data.message || 'No se pudo cargar la bodega.', 'danger');
        return;
    }

    const r = data.row;

    document.getElementById('bod-modal-titulo').textContent = 'Editar Bodega';
    document.getElementById('bod-id').value        = r.id || 0;
    document.getElementById('bod-nombre').value    = r.nombre || '';
    document.getElementById('bod-direccion').value = r.direccion || '';
    document.getElementById('bod-ciudad').value    = r.ciudad || '';
    document.getElementById('bod-estado').value    = r.estado || '';
    document.getElementById('bod-cp').value        = r.cp || '';
    document.getElementById('bod-telefono').value  = r.telefono || '';
    document.getElementById('bod-notas').value     = r.notas || '';

    document.getElementById('bod-error').style.display = 'none';

    openModal('modalBod');

    setTimeout(() => {
        document.getElementById('bod-nombre').focus();
    }, 150);
}

async function guardarBod() {
    const btn = document.getElementById('btn-guardar-bod');
    const err = document.getElementById('bod-error');

    btn.disabled = true;
    btn.textContent = 'Guardando...';

    const fd = new FormData(document.getElementById('formBod'));
    fd.set('action', 'save');

    try {
        const resp = await fetch('api.php', {
            method: 'POST',
            body: fd
        });

        const data = await resp.json();

        if (!data.success) {
            err.textContent = data.message || 'Error al guardar.';
            err.style.display = 'block';
            btn.disabled = false;
            btn.textContent = 'Guardar Bodega';
            return;
        }

        closeModal('modalBod');
        await cargarGrid();

        if (typeof showToast === 'function') {
            showToast(data.message || 'Bodega guardada.', 'success');
        }

    } catch (e) {
        console.error(e);
        err.textContent = 'Error inesperado al guardar.';
        err.style.display = 'block';
    }

    btn.disabled = false;
    btn.textContent = 'Guardar Bodega';
}

// 🔥 ESTE ES EL ARREGLO CLAVE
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