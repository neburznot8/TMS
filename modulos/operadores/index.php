<?php
$pageTitle = 'Operadores'; $activeModule = 'operadores';
require_once __DIR__ . '/../../includes/layout.php';
verificarPermiso('operadores','ver');

// Verificar si ya existe la columna usuario_id (migración puede no haberse ejecutado)
$tiene_usuario_id = false;
$cols = mysqli_query($conn, "SHOW COLUMNS FROM operadores LIKE 'usuario_id'");
if ($cols && mysqli_num_rows($cols) > 0) $tiene_usuario_id = true;
?>

<div class="page-header">
    <div><div class="page-title">Operadores</div><div class="page-subtitle">Choferes registrados en el sistema</div></div>
    <?php if (puedo('operadores','crear')): ?>
    <button onclick="abrirForm()" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo Operador
    </button>
    <?php endif; ?>
</div>

<div class="search-bar" style="margin-bottom:16px;">
    <div class="search-input-wrap" style="flex:1;">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="inp-buscar" placeholder="Buscar por nombre, licencia, teléfono…" oninput="doBuscar()">
    </div>
    <?php if (puedo('operadores','eliminar')): ?>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-muted);cursor:pointer;white-space:nowrap;">
        <input type="checkbox" id="chk-eli" onchange="cargarGrid()" style="accent-color:var(--danger);"> Ver eliminados
    </label>
    <?php endif; ?>
</div>

<div id="grid"></div>

<?php if (puedo('operadores','crear')): ?>
<button class="fab" onclick="abrirForm()">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
</button>
<?php endif; ?>

<!-- ══ MODAL OPERADOR (formulario completo) ══════════════════ -->
<div class="modal-backdrop" id="modalOp">
<div class="modal" style="max-width:660px;">
    <div class="modal-header">
        <span class="modal-title" id="op-modal-titulo">Nuevo Operador</span>
        <button class="modal-close" onclick="closeModal('modalOp')">&times;</button>
    </div>

    <!-- Tabs -->
    <div class="modal-tabs-bar" style="padding:0 20px;border-bottom:1px solid var(--border);">
        <button onclick="showTab('info')"     id="tab-info"     class="btn btn-sm btn-primary">👤 Info</button>
        <button onclick="showTab('licencia')" id="tab-licencia" class="btn btn-sm btn-outline">🪪 Licencia</button>
        <button onclick="showTab('acceso')"   id="tab-acceso"   class="btn btn-sm btn-outline">🔐 Acceso</button>
        <button onclick="showTab('archivos')" id="tab-archivos" class="btn btn-sm btn-outline">📎 Archivos</button>
    </div>

    <div class="modal-body">
        <!-- Error global -->
        <div id="op-error" class="alert alert-danger" style="display:none;margin-bottom:14px;"></div>

        <form id="formOp">
            <input type="hidden" id="op-id" name="id" value="0">

            <!-- ── TAB INFO ──────────────────────────────────── -->
            <div id="sec-info">
                <div class="form-grid-modal">
                    <div class="form-group full">
                        <label>Nombre Completo *</label>
                        <input type="text" id="op-nombre" name="nombre" required placeholder="Nombre del chofer">
                    </div>
                    <div class="form-group">
                        <label>Teléfono</label>
                        <input type="tel" id="op-telefono" name="telefono" placeholder="(555) 123-4567">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="op-email" name="email" placeholder="correo@ejemplo.com">
                    </div>
                    <div class="form-group full">
                        <label>Dirección</label>
                        <input type="text" id="op-direccion" name="direccion" placeholder="Calle y número">
                    </div>
                    <div class="form-group">
                        <label>Ciudad</label>
                        <input type="text" id="op-ciudad" name="ciudad">
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <input type="text" id="op-estado" name="estado" placeholder="TX, NM…">
                    </div>
                    <div class="form-group full">
                        <label>Notas</label>
                        <textarea id="op-notas" name="notas" rows="2" placeholder="Observaciones…"></textarea>
                    </div>
                </div>
            </div>

            <!-- ── TAB LICENCIA ──────────────────────────────── -->
            <div id="sec-licencia" style="display:none;">
                <div class="form-grid-modal">
                    <div class="form-group">
                        <label>Número de Licencia</label>
                        <input type="text" id="op-lic-num" name="licencia_num" placeholder="Ej: TX12345678">
                    </div>
                    <div class="form-group">
                        <label>Estado que Emite</label>
                        <input type="text" id="op-lic-est" name="licencia_estado" placeholder="Texas…">
                    </div>
                    <div class="form-group">
                        <label>Fecha de Vencimiento</label>
                        <input type="date" id="op-lic-vence" name="licencia_vence">
                    </div>
                    <div class="form-group">
                        <label>Endorsements</label>
                        <input type="text" id="op-endorse" name="endorsements" placeholder="H, N, T…">
                    </div>
                    <div class="form-group full">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;text-transform:none;letter-spacing:0;font-size:14px;font-weight:400;">
                            <input type="checkbox" id="op-cdl" name="cdl" style="width:18px;height:18px;accent-color:var(--navy-mid);">
                            Tiene CDL (Commercial Driver's License)
                        </label>
                    </div>
                </div>
            </div>

            <!-- ── TAB ACCESO ──────────────────────────────────
                 Muestra campos de login. Se construye dinámicamente
                 según si el operador ya tiene usuario o no.          -->
            <div id="sec-acceso" style="display:none;">
                <div id="acceso-contenido">
                    <!-- Se llena desde JS según el estado -->
                </div>
            </div>

            <!-- ── TAB ARCHIVOS ──────────────────────────────── -->
            <div id="sec-archivos" style="display:none;">
                <div id="arch-contenido-op">
                    <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">
                        Guarda el operador primero para poder subir archivos.
                    </p>
                </div>
            </div>

        </form><!-- fin form -->
    </div><!-- fin modal-body -->

    <div class="modal-footer">
        <button class="btn btn-outline" onclick="closeModal('modalOp')">Cancelar</button>
        <button class="btn btn-accent" id="btn-guardar-op" onclick="guardarOp()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
            Guardar
        </button>
    </div>
</div>
</div>

<!-- ══ MODAL ARCHIVOS INDEPENDIENTE ════════════════════════════ -->
<div class="modal-backdrop" id="modalArch">
<div class="modal" style="max-width:560px;">
    <div class="modal-header">
        <span class="modal-title" id="arch-titulo-op">Archivos</span>
        <button class="modal-close" onclick="closeModal('modalArch')">&times;</button>
    </div>
    <div class="modal-body" id="arch-contenido-standalone">Cargando…</div>
</div>
</div>

<script>
const PUEDE_EDITAR   = <?= puedo('operadores','editar')   ? 'true':'false' ?>;
const PUEDE_ELIMINAR = <?= puedo('operadores','eliminar') ? 'true':'false' ?>;
const TIENE_USUARIO_ID = <?= $tiene_usuario_id ? 'true' : 'false' ?>;

let opIdActual    = 0;
let opUsuarioId   = null; // usuario_id del operador cargado en el modal
let doBuscar      = () => cargarGrid();

document.addEventListener('DOMContentLoaded', () => {
    if (typeof crearDebounce === 'function') doBuscar = crearDebounce(cargarGrid, 280);
    setTimeout(cargarGrid, 100);
});

// ── GRID ──────────────────────────────────────────────────────
async function cargarGrid() {
    const q   = document.getElementById('inp-buscar').value.trim();
    const eli = document.getElementById('chk-eli')?.checked ? '1' : '0';
    const data = await apiGet({ action:'list', q, eliminados:eli });
    const grid = document.getElementById('grid');

    if (!data.success || !data.rows.length) {
        grid.innerHTML = `<div style="padding:48px;text-align:center;color:var(--text-muted);">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"
                style="margin:0 auto 12px;opacity:.3;display:block;">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>No se encontraron operadores.</div>`;
        return;
    }

    let html = `<div class="card" style="padding:0;"><div class="table-wrapper"><table>
        <thead><tr>
            <th>Operador</th>
            <th class="hide-mobile">Teléfono</th>
            <th class="hide-mobile">Licencia</th>
            <th class="hide-mobile">Vence</th>
            <th>CDL</th>
            <th>Acceso</th>
            <th>Acciones</th>
        </tr></thead><tbody>`;

    data.rows.forEach(r => {
        const eli      = r.activo == 0;
        const hoy      = new Date();
        const vence    = r.licencia_vence ? new Date(r.licencia_vence) : null;
        const vencido  = vence && vence < hoy;
        const porVencer= vence && !vencido && (vence - hoy) < 30*24*3600*1000;
        const bdgVence = vencido ? 'badge-danger' : porVencer ? 'badge-warning' : 'badge-success';
        const badgeAcceso = (TIENE_USUARIO_ID && r.usuario_id)
            ? `<span class="badge badge-success" style="font-size:10px;">✓ Login</span>`
            : `<span class="badge badge-secondary" style="font-size:10px;">Sin login</span>`;

        html += `<tr id="fila-${r.id}" style="${eli ? 'opacity:.45;background:var(--danger-bg);' : ''}">
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:34px;height:34px;border-radius:50%;background:var(--navy-light);
                         display:flex;align-items:center;justify-content:center;font-size:13px;
                         font-weight:600;color:var(--navy-mid);flex-shrink:0;">
                        ${escHtml((r.nombre||'?').charAt(0).toUpperCase())}
                    </div>
                    <div>
                        <div style="font-weight:500;">${escHtml(r.nombre)}</div>
                        <div style="font-size:11px;color:var(--text-muted);">${escHtml(r.email||'')}</div>
                        ${eli ? '<span class="badge badge-danger" style="font-size:10px;">Eliminado</span>' : ''}
                    </div>
                </div>
            </td>
            <td class="hide-mobile">${escHtml(r.telefono||'—')}</td>
            <td class="hide-mobile">${r.licencia_num
                ? escHtml(r.licencia_num) + (r.licencia_estado ? ` <span style="font-size:11px;color:var(--text-muted);">(${escHtml(r.licencia_estado)})</span>` : '')
                : '—'}</td>
            <td class="hide-mobile">${vence
                ? `<span class="badge ${bdgVence}">${fmtFecha(r.licencia_vence)}</span>`
                : '—'}</td>
            <td>${r.cdl == 1
                ? '<span class="badge badge-success">CDL</span>'
                : '<span style="color:var(--text-muted);font-size:13px;">No</span>'}</td>
            <td>${TIENE_USUARIO_ID ? badgeAcceso : '<span style="font-size:11px;color:var(--text-muted);">—</span>'}</td>
            <td><div class="td-actions">`;

        if (!eli) {
            if (PUEDE_EDITAR) {
                html += `<button onclick="editarOp(${r.id})" class="btn btn-primary btn-sm" style="gap:4px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Editar</button>`;
            }
            html += `<button onclick="verArchivos(${r.id},'${escHtml(r.nombre)}')" class="btn btn-outline btn-sm" style="gap:4px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                Archivos</button>`;
            if (PUEDE_ELIMINAR) {
                html += `<button onclick="eliminarRegistro(${r.id},'${escHtml(r.nombre)}',cargarGrid)" class="btn btn-danger btn-sm btn-icon" title="Eliminar">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M9 6V4h6v2"/></svg>
                </button>`;
            }
        } else if (PUEDE_ELIMINAR) {
            html += `<button onclick="restaurarRegistro(${r.id},'${escHtml(r.nombre)}',cargarGrid)" class="btn btn-success btn-sm" style="gap:4px;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4"/></svg>
                Restaurar</button>`;
        }

        html += `</div></td></tr>`;
    });

    html += `</tbody></table></div></div>`;
    grid.innerHTML = html;
}

// ── TABS ──────────────────────────────────────────────────────
function showTab(t) {
    ['info','licencia','acceso','archivos'].forEach(s => {
        document.getElementById('sec-'+s).style.display = s === t ? '' : 'none';
        const btn = document.getElementById('tab-'+s);
        if (btn) btn.className = 'btn btn-sm ' + (s === t ? 'btn-primary' : 'btn-outline');
    });
    if (t === 'archivos' && opIdActual > 0) cargarArchivosEnModal(opIdActual);
    if (t === 'acceso') renderAcceso();
}

// ── SECCIÓN ACCESO (renderizada en JS) ────────────────────────
function renderAcceso() {
    const box = document.getElementById('acceso-contenido');
    const esNuevo = opIdActual === 0;

    if (esNuevo) {
        // Alta nueva: checkbox para crear usuario
        box.innerHTML = `
        <div style="margin-bottom:14px;">
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;
                padding:12px 14px;border:1.5px solid var(--border);border-radius:var(--radius-sm);
                background:var(--surface);">
                <input type="checkbox" id="chk-crear-usr"
                    style="width:20px;height:20px;accent-color:var(--navy-mid);flex-shrink:0;"
                    onchange="toggleCamposLogin(this.checked)">
                <div>
                    <div style="font-size:14px;font-weight:600;color:var(--navy);">Crear acceso al sistema</div>
                    <div style="font-size:12px;color:var(--muted);">El operador podrá entrar a TMS Móvil con usuario y contraseña</div>
                </div>
            </label>
        </div>
        <div id="campos-login" style="display:none;">
            <div class="alert alert-info" style="font-size:13px;margin-bottom:12px;">
                Se creará con rol <strong>Operador</strong> automáticamente.
            </div>
            <div class="form-grid-modal">
                <div class="form-group">
                    <label>Nombre de usuario *</label>
                    <input type="text" id="usr-usuario" autocomplete="new-password"
                           placeholder="Ej: juan.perez"
                           oninput="limpiarErrAcceso()">
                    <div class="form-hint">Sin espacios. Se usa para iniciar sesión.</div>
                </div>
                <div class="form-group">
                    <label>Contraseña *</label>
                    <input type="password" id="usr-pass" autocomplete="new-password"
                           placeholder="Mínimo 6 caracteres"
                           oninput="checkPassModal()">
                </div>
                <div class="form-group">
                    <label>Confirmar contraseña *</label>
                    <input type="password" id="usr-pass2" autocomplete="new-password"
                           placeholder="Repetir contraseña"
                           oninput="checkPassModal()">
                    <div id="pass-status-modal" style="font-size:12px;min-height:16px;margin-top:4px;"></div>
                </div>
            </div>
        </div>`;
    } else if (opUsuarioId) {
        // Edición: tiene usuario → mostrar y permitir editar
        const usuarioActual = document.getElementById('op-usuario-actual')?.textContent || '';
        box.innerHTML = `
        <div class="alert alert-success" style="font-size:13px;margin-bottom:14px;display:flex;align-items:center;gap:8px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
            Este operador tiene acceso al sistema como <strong id="lbl-usr-actual">@${escHtml(usuarioActual)}</strong>
        </div>
        <div class="form-grid-modal">
            <div class="form-group">
                <label>Nombre de usuario</label>
                <input type="text" id="usr-usuario" autocomplete="new-password"
                       value="${escHtml(usuarioActual)}"
                       placeholder="nombre.usuario"
                       oninput="limpiarErrAcceso()">
                <div class="form-hint">Cambia si quieres usar otro nombre de usuario.</div>
            </div>
            <div class="form-group">
                <label>Nueva contraseña <span style="font-weight:400;color:var(--muted);">(vacío = no cambiar)</span></label>
                <input type="password" id="usr-pass" autocomplete="new-password"
                       placeholder="Mínimo 6 caracteres"
                       oninput="checkPassModal()">
            </div>
            <div class="form-group">
                <label>Confirmar nueva contraseña</label>
                <input type="password" id="usr-pass2" autocomplete="new-password"
                       placeholder="Repetir contraseña"
                       oninput="checkPassModal()">
                <div id="pass-status-modal" style="font-size:12px;min-height:16px;margin-top:4px;"></div>
            </div>
        </div>`;
    } else {
        // Edición: sin usuario
        box.innerHTML = `
        <div class="alert alert-warning" style="font-size:13px;margin-bottom:14px;">
            Este operador no tiene acceso al sistema. Llena los campos para crear un login.
        </div>
        <div class="form-grid-modal">
            <div class="form-group">
                <label>Nombre de usuario</label>
                <input type="text" id="usr-usuario" autocomplete="new-password"
                       placeholder="nombre.usuario"
                       oninput="limpiarErrAcceso()">
                <div class="form-hint">Sin espacios. Se usa para iniciar sesión.</div>
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" id="usr-pass" autocomplete="new-password"
                       placeholder="Mínimo 6 caracteres"
                       oninput="checkPassModal()">
            </div>
            <div class="form-group">
                <label>Confirmar contraseña</label>
                <input type="password" id="usr-pass2" autocomplete="new-password"
                       placeholder="Repetir contraseña"
                       oninput="checkPassModal()">
                <div id="pass-status-modal" style="font-size:12px;min-height:16px;margin-top:4px;"></div>
            </div>
        </div>`;
    }
}

function toggleCamposLogin(on) {
    const box = document.getElementById('campos-login');
    if (box) box.style.display = on ? '' : 'none';
    if (on) {
        // Sugerir usuario desde el nombre capturado
        const nombre = (document.getElementById('op-nombre')?.value || '').trim();
        const inp    = document.getElementById('usr-usuario');
        if (inp && nombre && !inp.value) {
            inp.value = nombre.toLowerCase()
                .normalize('NFD').replace(/[\u0300-\u036f]/g,'')
                .replace(/[^a-z0-9\s]/g,'').trim().replace(/\s+/g,'.');
        }
        setTimeout(() => inp?.focus(), 80);
    }
}

function checkPassModal() {
    const p1 = document.getElementById('usr-pass')?.value  || '';
    const p2 = document.getElementById('usr-pass2')?.value || '';
    const st = document.getElementById('pass-status-modal');
    if (!st || !p2) { if(st) st.textContent = ''; return; }
    if (p1.length > 0 && p1.length < 6) {
        st.textContent = '✗ Mínimo 6 caracteres'; st.style.color = 'var(--danger)';
    } else if (p1 === p2 && p1.length >= 6) {
        st.textContent = '✓ Las contraseñas coinciden'; st.style.color = 'var(--success)';
    } else {
        st.textContent = '✗ No coinciden'; st.style.color = 'var(--danger)';
    }
}

function limpiarErrAcceso() {
    const err = document.getElementById('op-error');
    if (err) err.style.display = 'none';
}

// ── ABRIR FORMULARIO NUEVO ────────────────────────────────────
function abrirForm() {
    opIdActual  = 0;
    opUsuarioId = null;
    document.getElementById('op-modal-titulo').textContent = 'Nuevo Operador';
    document.getElementById('formOp').reset();
    document.getElementById('op-id').value = '0';
    document.getElementById('op-error').style.display = 'none';
    document.getElementById('btn-guardar-op').disabled = false;
    document.getElementById('arch-contenido-op').innerHTML =
        '<p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Guarda el operador primero para subir archivos.</p>';
    showTab('info');
    openModal('modalOp');
    setTimeout(() => document.getElementById('op-nombre').focus(), 150);
}

// ── CARGAR DATOS PARA EDITAR ──────────────────────────────────
async function editarOp(id) {
    const data = await apiGet({ action:'get', id });
    if (!data.success) { showToast(data.message, 'danger'); return; }

    const r     = data.row;
    opIdActual  = id;
    opUsuarioId = r.usuario_id ? parseInt(r.usuario_id) : null;

    // Guardar username actual para mostrarlo en la tab acceso
    const divUsr = document.getElementById('op-usuario-actual') || (() => {
        const d = document.createElement('span');
        d.id = 'op-usuario-actual'; d.style.display = 'none';
        document.body.appendChild(d); return d;
    })();
    divUsr.textContent = r.usuario_nombre || '';

    document.getElementById('op-modal-titulo').textContent = 'Editar — ' + escHtml(r.nombre);
    document.getElementById('op-id').value          = r.id;
    document.getElementById('op-nombre').value      = r.nombre           || '';
    document.getElementById('op-telefono').value    = r.telefono         || '';
    document.getElementById('op-email').value       = r.email            || '';
    document.getElementById('op-direccion').value   = r.direccion        || '';
    document.getElementById('op-ciudad').value      = r.ciudad           || '';
    document.getElementById('op-estado').value      = r.estado           || '';
    document.getElementById('op-notas').value       = r.notas            || '';
    document.getElementById('op-lic-num').value     = r.licencia_num     || '';
    document.getElementById('op-lic-est').value     = r.licencia_estado  || '';
    document.getElementById('op-lic-vence').value   = r.licencia_vence   || '';
    document.getElementById('op-endorse').value     = r.endorsements     || '';
    document.getElementById('op-cdl').checked       = r.cdl == 1;
    document.getElementById('op-error').style.display = 'none';
    document.getElementById('btn-guardar-op').disabled = false;

    showTab('info');
    openModal('modalOp');
    setTimeout(() => document.getElementById('op-nombre').focus(), 150);
}

// ── GUARDAR ───────────────────────────────────────────────────
async function guardarOp() {
    const btn = document.getElementById('btn-guardar-op');
    const err = document.getElementById('op-error');
    btn.disabled = true; btn.textContent = '…';

    // Construir FormData del formulario principal
    const fd = new FormData(document.getElementById('formOp'));
    fd.set('action', 'save');
    if (document.getElementById('op-cdl').checked) fd.set('cdl','1'); else fd.delete('cdl');

    // ── Campos de acceso al sistema ──────────────────────────
    const usrInput  = document.getElementById('usr-usuario');
    const passInput = document.getElementById('usr-pass');
    const pass2Input= document.getElementById('usr-pass2');
    const usrVal    = usrInput?.value.trim()  || '';
    const passVal   = passInput?.value        || '';
    const pass2Val  = pass2Input?.value       || '';
    const crearUsr  = (opIdActual === 0) && document.getElementById('chk-crear-usr')?.checked;

    // Validaciones de acceso
    if (crearUsr && usrVal) {
        if (passVal.length < 6) {
            mostrarErrorModal('La contraseña debe tener al menos 6 caracteres.');
            btn.disabled = false; btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg> Guardar';
            showTab('acceso'); return;
        }
        if (passVal !== pass2Val) {
            mostrarErrorModal('Las contraseñas no coinciden.');
            btn.disabled = false; btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg> Guardar';
            showTab('acceso'); return;
        }
        fd.set('usr_usuario', usrVal);
        fd.set('usr_password', passVal);
    }

    // Para edición: siempre enviar usr_usuario y usr_password si tienen valor
    if (opIdActual > 0) {
        if (usrVal)  fd.set('usr_usuario',  usrVal);
        if (passVal) {
            if (passVal.length < 6) {
                mostrarErrorModal('La nueva contraseña debe tener al menos 6 caracteres.');
                btn.disabled = false; btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg> Guardar';
                showTab('acceso'); return;
            }
            fd.set('usr_password', passVal);
        }
    }

    const data = await apiPost(fd);

    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg> Guardar';
    btn.disabled = false;

    if (data.success) {
        closeModal('modalOp');
        showToast('✓ ' + data.message, 'success');
        cargarGrid(); // Actualizar el grid sin recargar la página
    } else {
        mostrarErrorModal(data.message || 'Error al guardar.');
    }
}

function mostrarErrorModal(msg) {
    const err = document.getElementById('op-error');
    err.textContent = msg;
    err.style.display = 'flex';
    // Scroll hacia arriba en el modal-body para que se vea el error
    const body = document.querySelector('#modalOp .modal-body');
    if (body) body.scrollTop = 0;
}

// ── ARCHIVOS ──────────────────────────────────────────────────
async function cargarArchivosEnModal(id) {
    const el = document.getElementById('arch-contenido-op');
    el.innerHTML = '<p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Cargando archivos…</p>';
    const data = await apiGet({ action:'archivos', id });
    el.innerHTML = data.html || 'Error al cargar archivos.';
}

async function verArchivos(id, nombre) {
    document.getElementById('arch-titulo-op').textContent = 'Archivos — ' + nombre;
    document.getElementById('arch-contenido-standalone').innerHTML =
        '<div style="padding:20px;text-align:center;color:var(--text-muted);">Cargando…</div>';
    openModal('modalArch');
    const data = await apiGet({ action:'archivos', id });
    document.getElementById('arch-contenido-standalone').innerHTML = data.html || 'Error.';
}

async function subirArchivoOp(id) {
    const form = document.getElementById('form-upload-op-' + id);
    if (!form) return;
    const fd = new FormData(form);
    fd.append('action', 'subir_archivo');
    fd.append('operador_id', id);
    const btn = document.getElementById('btn-subir-op-' + id);
    if (btn) btn.disabled = true;
    const data = await apiPost(fd);
    showToast(data.message, data.success ? 'success' : 'danger');
    if (btn) btn.disabled = false;
    if (data.success) recargarArchsOp(id);
}
async function eliminarArchivoOp(aid, oid) {
    if (!confirm('¿Eliminar este archivo?')) return;
    const data = await apiPost({ action:'eliminar_archivo', arch_id:aid, operador_id:oid });
    showToast(data.message, data.success ? 'success' : 'danger');
    if (data.success) recargarArchsOp(oid);
}
async function restaurarArchivoOp(aid, oid) {
    const data = await apiPost({ action:'restaurar_archivo', arch_id:aid, operador_id:oid });
    showToast(data.message, data.success ? 'success' : 'danger');
    if (data.success) recargarArchsOp(oid);
}
async function recargarArchsOp(id) {
    const data = await apiGet({ action:'archivos', id });
    const html = data.html || '';
    const c1   = document.getElementById('arch-contenido-op');
    const c2   = document.getElementById('arch-contenido-standalone');
    if (c1 && c1.innerHTML.length > 10) c1.innerHTML = html;
    if (c2 && c2.innerHTML.length > 10) c2.innerHTML = html;
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
