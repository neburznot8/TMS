<?php
// /TMS/modulos/permisos/index.php
$pageTitle    = 'Permisos';
$activeModule = 'permisos';
require_once __DIR__ . '/../../includes/layout.php';

// Solo admin
if ($_SESSION['usuario_rol'] !== 'admin') {
    header('Location: /TMS/dashboard.php'); exit;
}

$msg = ''; $tipo_msg = '';

// ── Guardar cambios ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    $rol_id = intval($_POST['rol_id'] ?? 0);

    if ($rol_id > 0) {
        // Obtener todos los módulos
        $mods = mysqli_query($conn, "SELECT id FROM modulos WHERE activo=1");
        while ($m = mysqli_fetch_assoc($mods)) {
            $mid = $m['id'];
            $ver  = isset($_POST["perm_{$mid}_ver"])      ? 1 : 0;
            $crear = isset($_POST["perm_{$mid}_crear"])   ? 1 : 0;
            $edit  = isset($_POST["perm_{$mid}_editar"])  ? 1 : 0;
            $del   = isset($_POST["perm_{$mid}_eliminar"]) ? 1 : 0;

            mysqli_query($conn,
                "INSERT INTO rol_permisos (rol_id, modulo_id, puede_ver, puede_crear, puede_editar, puede_eliminar)
                 VALUES ($rol_id, $mid, $ver, $crear, $edit, $del)
                 ON DUPLICATE KEY UPDATE
                     puede_ver=$ver, puede_crear=$crear, puede_editar=$edit, puede_eliminar=$del");
        }
        $msg = 'Permisos guardados correctamente.'; $tipo_msg = 'success';
    }
}

// ── Asignar rol a usuario ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['asignar_rol'])) {
    $uid = intval($_POST['usuario_id'] ?? 0);
    $rid = intval($_POST['rol_id_usr'] ?? 0);
    if ($uid && $rid) {
        // Quitar roles anteriores y asignar el nuevo
        mysqli_query($conn, "DELETE FROM usuario_roles WHERE usuario_id=$uid");
        mysqli_query($conn, "INSERT INTO usuario_roles (usuario_id, rol_id) VALUES ($uid, $rid)");
        $msg = 'Rol asignado correctamente.'; $tipo_msg = 'success';
    }
}

// Datos
$roles    = mysqli_query($conn, "SELECT * FROM roles WHERE activo=1 ORDER BY id");
$roles_arr = [];
while ($r = mysqli_fetch_assoc($roles)) $roles_arr[$r['id']] = $r;

$modulos  = mysqli_query($conn, "SELECT * FROM modulos WHERE activo=1 ORDER BY orden");
$mods_arr = [];
while ($m = mysqli_fetch_assoc($modulos)) $mods_arr[$m['id']] = $m;

$usuarios = mysqli_query($conn, "SELECT u.*, GROUP_CONCAT(r.nombre SEPARATOR ', ') AS roles_asig
    FROM usuarios u
    LEFT JOIN usuario_roles ur ON ur.usuario_id = u.id
    LEFT JOIN roles r ON r.id = ur.rol_id
    WHERE u.activo = 1
    GROUP BY u.id ORDER BY u.nombre");

$rol_sel = intval($_GET['rol'] ?? array_key_first($roles_arr));

// Permisos actuales del rol seleccionado
$perms_actuales = [];
if ($rol_sel) {
    $rp = mysqli_query($conn, "SELECT modulo_id, puede_ver, puede_crear, puede_editar, puede_eliminar
        FROM rol_permisos WHERE rol_id=$rol_sel");
    while ($r = mysqli_fetch_assoc($rp)) {
        $perms_actuales[$r['modulo_id']] = $r;
    }
}
?>

<div class="page-header">
    <div><div class="page-title">Permisos por Rol</div>
    <div class="page-subtitle">Define qué puede ver y hacer cada rol del sistema</div></div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $tipo_msg ?>" style="margin-bottom:16px;"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- ── SECCIÓN 1: Matriz de permisos ─────────────────────────── -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title">Permisos del Rol</span>
        <!-- Selector de rol -->
        <div style="display:flex;align-items:center;gap:10px;">
            <label style="font-size:13px;color:var(--text-muted);text-transform:none;letter-spacing:0;">Editando rol:</label>
            <div style="display:flex;gap:6px;">
                <?php foreach ($roles_arr as $rid => $rol): ?>
                <a href="?rol=<?= $rid ?>"
                   class="btn btn-sm <?= $rol_sel === $rid ? 'btn-primary' : 'btn-outline' ?>">
                    <?= htmlspecialchars($rol['nombre']) ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if ($rol_sel === array_key_first($roles_arr)): ?>
    <div class="alert alert-warning" style="margin:0 0 16px;">
        El rol <strong><?= htmlspecialchars($roles_arr[$rol_sel]['nombre']) ?></strong> tiene acceso total por defecto y no se puede restringir desde aquí.
    </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="save"   value="1">
        <input type="hidden" name="rol_id" value="<?= $rol_sel ?>">

        <!-- Leyenda -->
        <div style="display:flex;gap:20px;margin-bottom:14px;flex-wrap:wrap;font-size:12px;color:var(--text-muted);">
            <span style="display:flex;align-items:center;gap:5px;">
                <span style="width:14px;height:14px;background:var(--info-bg);border:1px solid var(--info);border-radius:3px;display:inline-block;"></span>Ver
            </span>
            <span style="display:flex;align-items:center;gap:5px;">
                <span style="width:14px;height:14px;background:var(--success-bg);border:1px solid var(--success);border-radius:3px;display:inline-block;"></span>Crear
            </span>
            <span style="display:flex;align-items:center;gap:5px;">
                <span style="width:14px;height:14px;background:var(--warning-bg);border:1px solid var(--warning);border-radius:3px;display:inline-block;"></span>Editar
            </span>
            <span style="display:flex;align-items:center;gap:5px;">
                <span style="width:14px;height:14px;background:var(--danger-bg);border:1px solid var(--danger);border-radius:3px;display:inline-block;"></span>Eliminar
            </span>
        </div>

        <!-- Tabla de permisos -->
        <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Módulo</th>
                    <th style="text-align:center;width:80px;">Ver</th>
                    <th style="text-align:center;width:80px;">Crear</th>
                    <th style="text-align:center;width:80px;">Editar</th>
                    <th style="text-align:center;width:90px;">Eliminar</th>
                    <th style="text-align:center;width:80px;">Todo</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($mods_arr as $mid => $mod):
                $p   = $perms_actuales[$mid] ?? ['puede_ver'=>0,'puede_crear'=>0,'puede_editar'=>0,'puede_eliminar'=>0];
                $todo = $p['puede_ver'] && $p['puede_crear'] && $p['puede_editar'] && $p['puede_eliminar'];
            ?>
            <tr>
                <td>
                    <strong style="font-size:14px;"><?= htmlspecialchars($mod['nombre']) ?></strong>
                    <div style="font-size:11px;color:var(--text-muted);font-family:monospace;"><?= htmlspecialchars($mod['clave']) ?></div>
                </td>
                <td style="text-align:center;">
                    <input type="checkbox" name="perm_<?= $mid ?>_ver"
                           id="v<?= $mid ?>"
                           <?= $p['puede_ver'] ? 'checked' : '' ?>
                           onchange="syncTodo(<?= $mid ?>)"
                           style="width:18px;height:18px;accent-color:var(--info);">
                </td>
                <td style="text-align:center;">
                    <input type="checkbox" name="perm_<?= $mid ?>_crear"
                           id="c<?= $mid ?>"
                           <?= $p['puede_crear'] ? 'checked' : '' ?>
                           onchange="syncTodo(<?= $mid ?>)"
                           style="width:18px;height:18px;accent-color:var(--success);">
                </td>
                <td style="text-align:center;">
                    <input type="checkbox" name="perm_<?= $mid ?>_editar"
                           id="e<?= $mid ?>"
                           <?= $p['puede_editar'] ? 'checked' : '' ?>
                           onchange="syncTodo(<?= $mid ?>)"
                           style="width:18px;height:18px;accent-color:var(--warning);">
                </td>
                <td style="text-align:center;">
                    <input type="checkbox" name="perm_<?= $mid ?>_eliminar"
                           id="d<?= $mid ?>"
                           <?= $p['puede_eliminar'] ? 'checked' : '' ?>
                           onchange="syncTodo(<?= $mid ?>)"
                           style="width:18px;height:18px;accent-color:var(--danger);">
                </td>
                <td style="text-align:center;">
                    <input type="checkbox" id="t<?= $mid ?>"
                           <?= $todo ? 'checked' : '' ?>
                           onchange="toggleTodo(<?= $mid ?>, this.checked)"
                           title="Activar / desactivar todo"
                           style="width:18px;height:18px;accent-color:var(--navy-mid);">
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <div style="display:flex;justify-content:flex-end;margin-top:16px;gap:10px;">
            <button type="button" class="btn btn-outline" onclick="toggleTodos(true)">Activar todo</button>
            <button type="button" class="btn btn-outline" onclick="toggleTodos(false)">Quitar todo</button>
            <button type="submit" class="btn btn-accent">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
                Guardar Permisos
            </button>
        </div>
    </form>
</div>

<!-- ── SECCIÓN 2: Asignar rol a usuarios ─────────────────────── -->
<div class="card" style="padding:0;">
    <div class="card-header" style="padding:16px 20px;">
        <span class="card-title">Rol Asignado por Usuario</span>
        <span style="font-size:12px;color:var(--text-muted);">El rol determina qué puede ver cada persona</span>
    </div>
    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Usuario</th>
                <th>Rol Actual</th>
                <th>Cambiar Rol</th>
            </tr>
        </thead>
        <tbody>
        <?php mysqli_data_seek($usuarios, 0); while ($u = mysqli_fetch_assoc($usuarios)):
            // Obtener rol actual del usuario
            $rol_actual = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT r.id, r.nombre FROM usuario_roles ur
                 JOIN roles r ON r.id=ur.rol_id
                 WHERE ur.usuario_id={$u['id']} LIMIT 1"));
        ?>
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:34px;height:34px;border-radius:50%;background:var(--navy-light);
                        display:flex;align-items:center;justify-content:center;font-size:13px;
                        font-weight:600;color:var(--navy-mid);flex-shrink:0;">
                        <?= strtoupper(substr($u['nombre'],0,1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:500;"><?= htmlspecialchars($u['nombre']) ?></div>
                        <div style="font-size:11px;color:var(--text-muted);font-family:monospace;">@<?= htmlspecialchars($u['usuario']) ?></div>
                    </div>
                </div>
            </td>
            <td>
                <?php if ($rol_actual): ?>
                    <span class="badge <?= $rol_actual['nombre']==='Administrador' ? 'badge-warning':'badge-info' ?>">
                        <?= htmlspecialchars($rol_actual['nombre']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge badge-danger">Sin rol asignado</span>
                <?php endif; ?>
            </td>
            <td>
                <form method="POST" style="display:flex;align-items:center;gap:8px;">
                    <input type="hidden" name="asignar_rol"  value="1">
                    <input type="hidden" name="usuario_id"   value="<?= $u['id'] ?>">
                    <select name="rol_id_usr" style="font-size:13px;padding:6px 10px;">
                        <?php foreach ($roles_arr as $rid => $rol): ?>
                        <option value="<?= $rid ?>" <?= ($rol_actual && $rol_actual['id']==$rid) ? 'selected':'' ?>>
                            <?= htmlspecialchars($rol['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Asignar</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>

<script>
const modIds = [<?= implode(',', array_keys($mods_arr)) ?>];

function toggleTodo(mid, on) {
    ['v','c','e','d'].forEach(p => {
        const el = document.getElementById(p + mid);
        if (el) el.checked = on;
    });
}

function syncTodo(mid) {
    const todo = ['v','c','e','d'].every(p => {
        const el = document.getElementById(p + mid);
        return el && el.checked;
    });
    const t = document.getElementById('t' + mid);
    if (t) t.checked = todo;
}

function toggleTodos(on) {
    modIds.forEach(mid => {
        toggleTodo(mid, on);
        const t = document.getElementById('t' + mid);
        if (t) t.checked = on;
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
