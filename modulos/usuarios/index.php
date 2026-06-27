<?php
// /TMS/modulos/usuarios/index.php
$pageTitle    = 'Usuarios';
$activeModule = 'usuarios';
require_once __DIR__ . '/../../includes/layout.php';

if ($_SESSION['usuario_rol'] !== 'admin') {
    header('Location: /TMS/dashboard.php'); exit;
}

$msg = ''; $tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ── CREAR ────────────────────────────────────────────────
    if ($_POST['action'] === 'create') {
        $nombre  = clean($conn, $_POST['nombre']  ?? '');
        $usuario = clean($conn, $_POST['usuario'] ?? '');
        $pass    = $_POST['password'] ?? '';
        $rol     = clean($conn, $_POST['rol']     ?? 'operador');

        if (!$nombre || !$usuario || !$pass) {
            $msg = 'Todos los campos son obligatorios.'; $tipo_msg = 'danger';
        } elseif (strlen($pass) < 6) {
            $msg = 'La contraseña debe tener al menos 6 caracteres.'; $tipo_msg = 'danger';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            try {
                if (mysqli_query($conn, "INSERT INTO usuarios (nombre,usuario,password,rol) VALUES ('$nombre','$usuario','$hash','$rol')")) {
                    $msg = "Usuario '$usuario' creado correctamente."; $tipo_msg = 'success';
                } else {
                    $msg = 'Error: ' . mysqli_error($conn); $tipo_msg = 'danger';
                }
            } catch (mysqli_sql_exception $e) {
                $msg = $e->getCode() === 1062
                    ? "El usuario '$usuario' ya existe, elige otro nombre."
                    : 'Error de base de datos: ' . $e->getMessage();
                $tipo_msg = 'danger';
            }
        }
    }

    // ── EDITAR ───────────────────────────────────────────────
    if ($_POST['action'] === 'edit') {
        $uid     = intval($_POST['uid']     ?? 0);
        $nombre  = clean($conn, $_POST['nombre']  ?? '');
        $usuario = clean($conn, $_POST['usuario'] ?? '');
        $rol     = clean($conn, $_POST['rol']     ?? 'operador');

        if (!$uid || !$nombre || !$usuario) {
            $msg = 'Nombre y usuario son obligatorios.'; $tipo_msg = 'danger';
        } else {
            $dup = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM usuarios WHERE usuario='$usuario' AND id != $uid LIMIT 1"));
            if ($dup) {
                $msg = "El usuario '$usuario' ya está en uso por otra cuenta."; $tipo_msg = 'danger';
            } else {
                mysqli_query($conn, "UPDATE usuarios SET nombre='$nombre', usuario='$usuario', rol='$rol' WHERE id=$uid");
                if ($uid === intval($_SESSION['usuario_id'])) {
                    $_SESSION['usuario_nombre'] = $nombre;
                    $_SESSION['usuario_rol']    = $rol;
                }
                $msg = "Usuario actualizado correctamente."; $tipo_msg = 'success';
            }
        }
    }

    // ── RESET PASSWORD ───────────────────────────────────────
    if ($_POST['action'] === 'reset_pass') {
        $uid  = intval($_POST['uid']      ?? 0);
        $pass = $_POST['new_pass'] ?? '';
        if (!$uid || strlen($pass) < 6) {
            $msg = 'La contraseña debe tener al menos 6 caracteres.'; $tipo_msg = 'danger';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE usuarios SET password='$hash' WHERE id=$uid");
            $msg = 'Contraseña actualizada correctamente.'; $tipo_msg = 'success';
        }
    }

    // ── ACTIVAR / DESACTIVAR ─────────────────────────────────
    if ($_POST['action'] === 'toggle') {
        $uid    = intval($_POST['uid']    ?? 0);
        $activo = intval($_POST['activo'] ?? 0);
        if ($uid === intval($_SESSION['usuario_id'])) {
            $msg = 'No puedes desactivar tu propia cuenta.'; $tipo_msg = 'warning';
        } else {
            $nuevo = $activo ? 0 : 1;
            mysqli_query($conn, "UPDATE usuarios SET activo=$nuevo WHERE id=$uid");
            $msg = 'Usuario ' . ($nuevo ? 'activado' : 'desactivado') . '.'; $tipo_msg = 'success';
        }
    }
}

$usuarios = mysqli_query($conn, "SELECT * FROM usuarios ORDER BY activo DESC, rol ASC, nombre ASC");
?>

<div class="page-header">
    <div>
        <div class="page-title">Usuarios del Sistema</div>
        <div class="page-subtitle">Gestión de accesos — solo administradores</div>
    </div>
    <button onclick="openModal('modalNuevo')" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo Usuario
    </button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $tipo_msg ?>" style="margin-bottom:16px;">
    <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<!-- ── TABLA DE USUARIOS ──────────────────────────────────── -->
<div class="card" style="padding:0;">
<div class="table-wrapper">
<table>
    <thead>
        <tr>
            <th>Nombre</th>
            <th>Usuario</th>
            <th>Rol</th>
            <th class="hide-mobile">Último acceso</th>
            <th>Status</th>
            <th style="text-align:center;">Acciones</th>
        </tr>
    </thead>
    <tbody>
    <?php while ($u = mysqli_fetch_assoc($usuarios)):
        $es_yo = ($u['id'] == $_SESSION['usuario_id']);
    ?>
    <tr id="row-u-<?= $u['id'] ?>" style="<?= !$u['activo'] ? 'opacity:.45;' : '' ?>">

        <!-- Nombre -->
        <td>
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:50%;
                    background:<?= $u['rol']==='admin' ? 'var(--accent-light)':'var(--navy-light)' ?>;
                    display:flex;align-items:center;justify-content:center;
                    font-size:14px;font-weight:600;flex-shrink:0;
                    color:<?= $u['rol']==='admin' ? 'var(--accent-dark)':'var(--navy-mid)' ?>;">
                    <?= strtoupper(substr($u['nombre'],0,1)) ?>
                </div>
                <div>
                    <div style="font-weight:500;font-size:14px;"><?= htmlspecialchars($u['nombre']) ?></div>
                    <?php if ($es_yo): ?>
                        <div style="font-size:10px;color:var(--navy-mid);font-weight:600;letter-spacing:.5px;">← TÚ</div>
                    <?php endif; ?>
                </div>
            </div>
        </td>

        <!-- Usuario -->
        <td style="font-family:monospace;font-size:13px;color:var(--text-muted);">
            <?= htmlspecialchars($u['usuario']) ?>
        </td>

        <!-- Rol -->
        <td>
            <span class="badge <?= $u['rol']==='admin' ? 'badge-warning':'badge-secondary' ?>">
                <?= $u['rol']==='admin' ? '★ Admin':'Operador' ?>
            </span>
        </td>

        <!-- Último login -->
        <td class="hide-mobile" style="font-size:12px;color:var(--text-muted);">
            <?= $u['ultimo_login'] ? date('d/m/Y H:i', strtotime($u['ultimo_login'])) : 'Nunca' ?>
        </td>

        <!-- Status -->
        <td>
            <span class="badge <?= $u['activo'] ? 'badge-success':'badge-danger' ?>">
                <?= $u['activo'] ? 'Activo':'Inactivo' ?>
            </span>
        </td>

        <!-- Acciones -->
        <td>
            <div class="td-actions" style="justify-content:center;">

                <!-- ✏️ EDITAR -->
                <button
                    class="btn btn-primary btn-sm"
                    style="gap:5px;"
                    title="Editar nombre, usuario y rol"
                    onclick="abrirEditar(
                        <?= $u['id'] ?>,
                        '<?= addslashes(htmlspecialchars($u['nombre'])) ?>',
                        '<?= addslashes(htmlspecialchars($u['usuario'])) ?>',
                        '<?= $u['rol'] ?>'
                    )">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Editar
                </button>

                <!-- 🔑 CONTRASEÑA -->
                <button
                    class="btn btn-outline btn-sm"
                    style="gap:5px;"
                    title="Cambiar contraseña"
                    onclick="abrirResetPass(<?= $u['id'] ?>, '<?= addslashes(htmlspecialchars($u['nombre'])) ?>')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                    Contraseña
                </button>

                <!-- ✓/✗ ACTIVAR / DESACTIVAR -->
                <?php if (!$es_yo): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('<?= $u['activo'] ? '¿Desactivar a '.$u['nombre'].'? No podrá entrar al sistema.' : '¿Activar a '.$u['nombre'].'?' ?>')">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="uid"    value="<?= $u['id'] ?>">
                    <input type="hidden" name="activo" value="<?= $u['activo'] ?>">
                    <button type="submit"
                        class="btn <?= $u['activo'] ? 'btn-danger':'btn-success' ?> btn-sm"
                        style="gap:5px;"
                        title="<?= $u['activo'] ? 'Desactivar usuario':'Activar usuario' ?>">
                        <?php if ($u['activo']): ?>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="15" y1="9" x2="9" y2="15"/>
                                <line x1="9" y1="9" x2="15" y2="15"/>
                            </svg>
                            Desactivar
                        <?php else: ?>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Activar
                        <?php endif; ?>
                    </button>
                </form>
                <?php endif; ?>

            </div>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</div>
</div>

<p style="font-size:12px;color:var(--text-muted);margin-top:12px;padding:0 4px;">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:middle;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    Los usuarios inactivos no pueden iniciar sesión pero sus datos se conservan. Para eliminación definitiva usa phpMyAdmin.
</p>


<!-- ══ MODAL: NUEVO USUARIO ══════════════════════════════════ -->
<div class="modal-backdrop" id="modalNuevo">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Nuevo Usuario</span>
            <button class="modal-close" onclick="closeModal('modalNuevo')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="formNuevo" autocomplete="off">
                <input type="hidden" name="action" value="create">
                <div class="form-group" style="margin-bottom:14px;">
                    <label>Nombre Completo *</label>
                    <input type="text" name="nombre" required placeholder="Ej: Juan Ramírez" autocomplete="off">
                </div>
                <div class="form-group" style="margin-bottom:14px;">
                    <label>Nombre de Usuario *</label>
                    <input type="text" name="usuario" required placeholder="Ej: juan.ramirez"
                           pattern="[a-zA-Z0-9._\-]+" title="Sin espacios — solo letras, números, puntos y guiones" autocomplete="off">
                    <div class="form-hint">Sin espacios. Se usa para iniciar sesión.</div>
                </div>
                <div class="form-group" style="margin-bottom:14px;">
                    <label>Contraseña *</label>
                    <input type="password" name="password" required placeholder="Mínimo 6 caracteres" minlength="6" autocomplete="new-password">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Rol *</label>
                    <select name="rol">
                        <option value="operador">Operador — acceso normal al sistema</option>
                        <option value="admin">Administrador — acceso total + gestión de usuarios</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalNuevo')">Cancelar</button>
            <button class="btn btn-accent" onclick="document.getElementById('formNuevo').submit()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
                Crear Usuario
            </button>
        </div>
    </div>
</div>


<!-- ══ MODAL: EDITAR USUARIO ══════════════════════════════════ -->
<div class="modal-backdrop" id="modalEditar">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title">Editar Usuario</span>
            <button class="modal-close" onclick="closeModal('modalEditar')">&times;</button>
        </div>
        <div class="modal-body">

            <div class="alert alert-info" style="margin-bottom:16px;font-size:13px;">
                Aquí puedes cambiar el nombre, el usuario y el rol. Para cambiar la contraseña
                usa el botón <strong>Contraseña</strong> en la tabla.
            </div>

            <form method="POST" id="formEditar" autocomplete="off">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="uid"    id="edit-uid">

                <div class="form-group" style="margin-bottom:14px;">
                    <label>Nombre Completo *</label>
                    <input type="text" name="nombre" id="edit-nombre" required
                           placeholder="Nombre completo" autocomplete="off">
                </div>
                <div class="form-group" style="margin-bottom:14px;">
                    <label>Nombre de Usuario *</label>
                    <input type="text" name="usuario" id="edit-usuario" required
                           placeholder="sin espacios"
                           pattern="[a-zA-Z0-9._\-]+"
                           title="Sin espacios — solo letras, números, puntos y guiones"
                           autocomplete="off">
                    <div class="form-hint">Sin espacios. Cambiar esto afecta el acceso del usuario.</div>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Rol *</label>
                    <select name="rol" id="edit-rol">
                        <option value="operador">Operador — acceso normal al sistema</option>
                        <option value="admin">Administrador — acceso total + gestión de usuarios</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalEditar')">Cancelar</button>
            <button class="btn btn-accent" onclick="document.getElementById('formEditar').submit()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
                Guardar Cambios
            </button>
        </div>
    </div>
</div>


<!-- ══ MODAL: CAMBIAR CONTRASEÑA ══════════════════════════════ -->
<div class="modal-backdrop" id="modalPass">
    <div class="modal" style="max-width:400px;">
        <div class="modal-header">
            <span class="modal-title">Cambiar Contraseña</span>
            <button class="modal-close" onclick="closeModal('modalPass')">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
                Cambiando contraseña de: <strong id="pass-nombre" style="color:var(--navy);"></strong>
            </p>
            <form method="POST" id="formPass" autocomplete="off">
                <input type="hidden" name="action"   value="reset_pass">
                <input type="hidden" name="uid"      id="pass-uid">
                <div class="form-group" style="margin-bottom:14px;">
                    <label>Nueva Contraseña *</label>
                    <input type="password" name="new_pass" id="inp-pass1"
                           required minlength="6"
                           placeholder="Mínimo 6 caracteres"
                           autocomplete="new-password"
                           oninput="verificarPass()">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Confirmar Contraseña *</label>
                    <input type="password" id="inp-pass2"
                           placeholder="Repite la contraseña"
                           autocomplete="new-password"
                           oninput="verificarPass()">
                    <div id="pass-status" style="font-size:12px;margin-top:6px;min-height:16px;"></div>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-outline" onclick="closeModal('modalPass')">Cancelar</button>
            <button class="btn btn-primary" id="btn-guardar-pass" onclick="enviarPass()" disabled>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                Actualizar Contraseña
            </button>
        </div>
    </div>
</div>


<script>
// ── Abrir modal EDITAR con los datos del usuario ──────────────
function abrirEditar(uid, nombre, usuario, rol) {
    document.getElementById('edit-uid').value     = uid;
    document.getElementById('edit-nombre').value  = nombre;
    document.getElementById('edit-usuario').value = usuario;
    // Seleccionar el rol correcto en el <select>
    const sel = document.getElementById('edit-rol');
    for (let i = 0; i < sel.options.length; i++) {
        sel.options[i].selected = (sel.options[i].value === rol);
    }
    openModal('modalEditar');
    // Foco en el primer campo
    setTimeout(() => document.getElementById('edit-nombre').focus(), 150);
}

// ── Abrir modal CONTRASEÑA ────────────────────────────────────
function abrirResetPass(uid, nombre) {
    document.getElementById('pass-uid').value            = uid;
    document.getElementById('pass-nombre').textContent   = nombre;
    document.getElementById('inp-pass1').value           = '';
    document.getElementById('inp-pass2').value           = '';
    document.getElementById('pass-status').textContent   = '';
    document.getElementById('pass-status').style.color   = '';
    document.getElementById('btn-guardar-pass').disabled = true;
    openModal('modalPass');
    setTimeout(() => document.getElementById('inp-pass1').focus(), 150);
}

// ── Verificar que las contraseñas coincidan ───────────────────
function verificarPass() {
    const p1  = document.getElementById('inp-pass1').value;
    const p2  = document.getElementById('inp-pass2').value;
    const st  = document.getElementById('pass-status');
    const btn = document.getElementById('btn-guardar-pass');

    if (p1.length > 0 && p1.length < 6) {
        st.textContent = '✗ Mínimo 6 caracteres';
        st.style.color = 'var(--danger)';
        btn.disabled   = true;
        return;
    }
    if (!p2) {
        st.textContent = '';
        btn.disabled   = true;
        return;
    }
    if (p1 === p2 && p1.length >= 6) {
        st.textContent = '✓ Las contraseñas coinciden';
        st.style.color = 'var(--success)';
        btn.disabled   = false;
    } else {
        st.textContent = '✗ Las contraseñas no coinciden';
        st.style.color = 'var(--danger)';
        btn.disabled   = true;
    }
}

// ── Enviar formulario de contraseña ──────────────────────────
function enviarPass() {
    const p1 = document.getElementById('inp-pass1').value;
    const p2 = document.getElementById('inp-pass2').value;
    if (p1.length < 6 || p1 !== p2) return;
    document.getElementById('formPass').submit();
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
