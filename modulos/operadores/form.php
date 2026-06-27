<?php
// /TMS/modulos/operadores/form.php
$id   = intval($_GET['id'] ?? 0);
$edit = $id > 0;

$pageTitle    = $edit ? 'Editar Operador' : 'Nuevo Operador';
$activeModule = 'operadores';
require_once __DIR__ . '/../../includes/layout.php';

$data = ['nombre'=>'','telefono'=>'','email'=>'','direccion'=>'','ciudad'=>'','estado'=>'',
         'licencia_num'=>'','licencia_estado'=>'','licencia_vence'=>'','cdl'=>0,
         'endorsements'=>'','notas'=>'','usuario_id'=>null];
$msg  = '';
$tipo = '';
$usuario_ligado = null;

if ($edit) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM operadores WHERE id=$id AND activo=1"));
    if (!$row) { header('Location: index.php'); exit; }
    $data = $row;
    if (!empty($data['usuario_id'])) {
        $usuario_ligado = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id, nombre, usuario, rol FROM usuarios WHERE id={$data['usuario_id']} LIMIT 1"));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nombre'          => clean($conn, $_POST['nombre']          ?? ''),
        'telefono'        => clean($conn, $_POST['telefono']        ?? ''),
        'email'           => clean($conn, $_POST['email']           ?? ''),
        'direccion'       => clean($conn, $_POST['direccion']       ?? ''),
        'ciudad'          => clean($conn, $_POST['ciudad']          ?? ''),
        'estado'          => clean($conn, $_POST['estado']          ?? ''),
        'licencia_num'    => clean($conn, $_POST['licencia_num']    ?? ''),
        'licencia_estado' => clean($conn, $_POST['licencia_estado'] ?? ''),
        'licencia_vence'  => clean($conn, $_POST['licencia_vence']  ?? ''),
        'cdl'             => isset($_POST['cdl']) ? 1 : 0,
        'endorsements'    => clean($conn, $_POST['endorsements']    ?? ''),
        'notas'           => clean($conn, $_POST['notas']           ?? ''),
        'usuario_id'      => $edit ? ($row['usuario_id'] ?? null) : null,
    ];

    $usr_usuario   = clean($conn, $_POST['usr_usuario']  ?? '');
    $usr_password  = $_POST['usr_password']  ?? '';
    $usr_password2 = $_POST['usr_password2'] ?? '';
    $crear_usuario = !$edit && !empty($usr_usuario);
    $cambiar_pass  = $edit  && !empty($usr_password);

    $error = '';
    if (empty($data['nombre'])) {
        $error = 'El nombre del operador es obligatorio.';
    } elseif ($crear_usuario && strlen($usr_password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($crear_usuario && $usr_password !== $usr_password2) {
        $error = 'Las contraseñas no coinciden.';
    } elseif ($cambiar_pass && strlen($usr_password) < 6) {
        $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
    }

    if ($error) {
        $msg = $error; $tipo = 'danger';
    } else {
        $vence = $data['licencia_vence'] ? "'{$data['licencia_vence']}'" : 'NULL';

        // ── 1. Crear usuario nuevo ─────────────────────────────────
        if ($crear_usuario) {
            $dup = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM usuarios WHERE usuario='$usr_usuario' LIMIT 1"));
            if ($dup) {
                $msg = "El usuario «$usr_usuario» ya existe. Elige otro nombre.";
                $tipo = 'danger';
                goto mostrar_form;
            }
            $hash = password_hash($usr_password, PASSWORD_DEFAULT);
            mysqli_query($conn,
                "INSERT INTO usuarios (nombre, usuario, password, rol)
                 VALUES ('{$data['nombre']}', '$usr_usuario', '$hash', 'operador')");
            $data['usuario_id'] = mysqli_insert_id($conn);

            // Asignar rol Operador en sistema de permisos (si existe la tabla)
            $rol_op = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM roles WHERE nombre='Operador' LIMIT 1"));
            if ($rol_op && $data['usuario_id']) {
                mysqli_query($conn,
                    "INSERT IGNORE INTO usuario_roles (usuario_id, rol_id)
                     VALUES ({$data['usuario_id']}, {$rol_op['id']})");
            }
        }

        // ── 2. Cambiar contraseña de usuario existente ─────────────
        if ($cambiar_pass && $data['usuario_id']) {
            $hash = password_hash($usr_password, PASSWORD_DEFAULT);
            mysqli_query($conn,
                "UPDATE usuarios SET password='$hash' WHERE id={$data['usuario_id']}");
        }

        // ── 3. Cambiar nombre de usuario en edición ─────────────────
        if ($edit && !empty($usr_usuario) && $data['usuario_id']) {
            $dup = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM usuarios WHERE usuario='$usr_usuario'
                 AND id != {$data['usuario_id']} LIMIT 1"));
            if ($dup) {
                $msg = "El usuario «$usr_usuario» ya está en uso por otra cuenta.";
                $tipo = 'danger';
                goto mostrar_form;
            }
            // Actualizar nombre y usuario en tabla usuarios
            mysqli_query($conn,
                "UPDATE usuarios SET nombre='{$data['nombre']}', usuario='$usr_usuario'
                 WHERE id={$data['usuario_id']}");
        }

        // ── 4. Guardar / actualizar operador ───────────────────────
        $uid_sql = $data['usuario_id'] ? intval($data['usuario_id']) : 'NULL';

        if ($edit) {
            $sql = "UPDATE operadores SET
                usuario_id=$uid_sql,
                nombre='{$data['nombre']}', telefono='{$data['telefono']}', email='{$data['email']}',
                direccion='{$data['direccion']}', ciudad='{$data['ciudad']}', estado='{$data['estado']}',
                licencia_num='{$data['licencia_num']}', licencia_estado='{$data['licencia_estado']}',
                licencia_vence=$vence, cdl={$data['cdl']}, endorsements='{$data['endorsements']}',
                notas='{$data['notas']}' WHERE id=$id";
        } else {
            $sql = "INSERT INTO operadores
                (usuario_id, nombre, telefono, email, direccion, ciudad, estado,
                 licencia_num, licencia_estado, licencia_vence, cdl, endorsements, notas)
                VALUES ($uid_sql, '{$data['nombre']}', '{$data['telefono']}', '{$data['email']}',
                '{$data['direccion']}', '{$data['ciudad']}', '{$data['estado']}',
                '{$data['licencia_num']}', '{$data['licencia_estado']}', $vence,
                {$data['cdl']}, '{$data['endorsements']}', '{$data['notas']}')";
        }

        if (mysqli_query($conn, $sql)) {
            $new_id = $edit ? $id : mysqli_insert_id($conn);
            header("Location: archivos.php?id=$new_id&saved=1");
            exit;
        } else {
            $msg = 'Error al guardar: ' . mysqli_error($conn);
            $tipo = 'danger';
        }
    }
}

mostrar_form:
// Recargar usuario ligado en caso de error con usuario existente
if ($edit && !empty($data['usuario_id']) && !$usuario_ligado) {
    $usuario_ligado = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT id, nombre, usuario FROM usuarios WHERE id={$data['usuario_id']} LIMIT 1"));
}
?>

<div class="page-header">
    <div>
        <div class="page-title"><?= $pageTitle ?></div>
        <div class="page-subtitle"><?= $edit ? 'Modifica los datos del operador' : 'Registra un nuevo chofer' ?></div>
    </div>
    <a href="index.php" class="btn btn-outline">← Regresar</a>
</div>

<?php if ($msg): ?><div class="alert alert-<?= $tipo ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<form method="POST" autocomplete="off">

<!-- ── INFO PERSONAL ─────────────────────────────────────── -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Información Personal</span></div>
    <div class="form-grid">
        <div class="form-group full">
            <label>Nombre Completo *</label>
            <input type="text" name="nombre" value="<?= htmlspecialchars($data['nombre']) ?>"
                   placeholder="Nombre del chofer" required id="inp_nombre">
        </div>
        <div class="form-group">
            <label>Teléfono</label>
            <input type="tel" name="telefono" value="<?= htmlspecialchars($data['telefono']) ?>" placeholder="(555) 123-4567">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($data['email']) ?>" placeholder="correo@ejemplo.com">
        </div>
        <div class="form-group full">
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?= htmlspecialchars($data['direccion']) ?>" placeholder="Calle y número">
        </div>
        <div class="form-group">
            <label>Ciudad</label>
            <input type="text" name="ciudad" value="<?= htmlspecialchars($data['ciudad']) ?>" placeholder="Ciudad">
        </div>
        <div class="form-group">
            <label>Estado</label>
            <input type="text" name="estado" value="<?= htmlspecialchars($data['estado']) ?>" placeholder="TX, NM, ...">
        </div>
    </div>
</div>

<!-- ── LICENCIA ───────────────────────────────────────────── -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Licencia de Conducir</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Número de Licencia</label>
            <input type="text" name="licencia_num" value="<?= htmlspecialchars($data['licencia_num']) ?>" placeholder="Ej: TX12345678">
        </div>
        <div class="form-group">
            <label>Estado que Emite</label>
            <input type="text" name="licencia_estado" value="<?= htmlspecialchars($data['licencia_estado']) ?>" placeholder="Texas, California…">
        </div>
        <div class="form-group">
            <label>Fecha de Vencimiento</label>
            <input type="date" name="licencia_vence" value="<?= htmlspecialchars($data['licencia_vence']) ?>">
        </div>
        <div class="form-group">
            <label>Endorsements</label>
            <input type="text" name="endorsements" value="<?= htmlspecialchars($data['endorsements']) ?>" placeholder="H, N, T, P…">
        </div>
        <div class="form-group full">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="cdl" <?= $data['cdl'] ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:var(--navy-mid);">
                <span>Tiene CDL (Commercial Driver's License)</span>
            </label>
        </div>
        <div class="form-group full">
            <label>Notas</label>
            <textarea name="notas" rows="3" placeholder="Observaciones adicionales..."><?= htmlspecialchars($data['notas']) ?></textarea>
        </div>
    </div>
</div>

<!-- ── ACCESO AL SISTEMA ──────────────────────────────────── -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header">
        <span class="card-title">🔐 Acceso al Sistema</span>
        <?php if ($usuario_ligado): ?>
            <span class="badge badge-success" style="display:flex;align-items:center;gap:6px;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                @<?= htmlspecialchars($usuario_ligado['usuario']) ?>
            </span>
        <?php elseif (!$edit): ?>
            <span class="badge badge-info">Opcional</span>
        <?php else: ?>
            <span class="badge badge-secondary">Sin usuario</span>
        <?php endif; ?>
    </div>

    <?php if ($edit && $usuario_ligado): ?>
    <!-- EDICIÓN con usuario existente -->
    <div style="padding:16px 20px;">
        <div class="alert alert-info" style="margin-bottom:16px;font-size:13px;">
            <strong>@<?= htmlspecialchars($usuario_ligado['usuario']) ?></strong> puede iniciar sesión en el sistema.
            Deja los campos vacíos si no quieres hacer cambios.
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label>Nombre de usuario</label>
                <input type="text" name="usr_usuario"
                       value="<?= htmlspecialchars($usuario_ligado['usuario']) ?>"
                       autocomplete="new-password" placeholder="nombre.usuario">
            </div>
            <div class="form-group">
                <label>Nueva contraseña <span style="font-weight:400;color:var(--muted);">(vacío = no cambiar)</span></label>
                <input type="password" name="usr_password"
                       autocomplete="new-password" placeholder="Mínimo 6 caracteres">
            </div>
        </div>
    </div>

    <?php elseif ($edit && !$usuario_ligado): ?>
    <!-- EDICIÓN sin usuario — ofrecer crear -->
    <div style="padding:16px 20px;">
        <div class="alert alert-warning" style="margin-bottom:16px;font-size:13px;">
            Este operador no tiene acceso al sistema. Llena los campos para crear un login.
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label>Nombre de usuario</label>
                <input type="text" name="usr_usuario" id="inp_usr_usuario"
                       autocomplete="new-password" placeholder="nombre.usuario">
                <div class="form-hint">Sin espacios. Se usa para iniciar sesión.</div>
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="usr_password" id="inp_usr_pass"
                       autocomplete="new-password" placeholder="Mínimo 6 caracteres" oninput="checkPass()">
            </div>
            <div class="form-group">
                <label>Confirmar contraseña</label>
                <input type="password" name="usr_password2" id="inp_usr_pass2"
                       autocomplete="new-password" placeholder="Repetir contraseña" oninput="checkPass()">
                <div id="pass_status" style="font-size:12px;min-height:16px;margin-top:4px;"></div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- ALTA NUEVA -->
    <div style="padding:16px 20px;">
        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;padding:12px 0;border-bottom:1px solid var(--border);">
            <input type="checkbox" id="chk_crear_usuario"
                   style="width:20px;height:20px;accent-color:var(--navy-mid);flex-shrink:0;"
                   onchange="toggleLoginFields(this.checked)">
            <div>
                <div style="font-size:14px;font-weight:500;color:var(--navy);">Crear acceso al sistema para este operador</div>
                <div style="font-size:12px;color:var(--muted);margin-top:2px;">Le permitirá entrar a TMS Móvil y ver sus movimientos</div>
            </div>
        </label>

        <div id="login_fields" style="display:none;margin-top:14px;">
            <div class="alert alert-info" style="margin-bottom:14px;font-size:13px;">
                Se creará automáticamente con rol <strong>Operador</strong>.
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Nombre de usuario *</label>
                    <input type="text" name="usr_usuario" id="inp_usr_usuario"
                           placeholder="Ej: juan.perez" autocomplete="new-password">
                    <div class="form-hint">Sin espacios — letras, números y puntos.</div>
                </div>
                <div class="form-group">
                    <label>Contraseña *</label>
                    <input type="password" name="usr_password" id="inp_usr_pass"
                           autocomplete="new-password" placeholder="Mínimo 6 caracteres"
                           oninput="checkPass()">
                </div>
                <div class="form-group">
                    <label>Confirmar contraseña *</label>
                    <input type="password" name="usr_password2" id="inp_usr_pass2"
                           autocomplete="new-password" placeholder="Repetir contraseña"
                           oninput="checkPass()">
                    <div id="pass_status" style="font-size:12px;min-height:16px;margin-top:4px;"></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Botones -->
<div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;margin-bottom:20px;">
    <a href="index.php" class="btn btn-outline">Cancelar</a>
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            <polyline points="17 21 17 13 7 13 7 21"/>
        </svg>
        <?= $edit ? 'Guardar Cambios' : 'Guardar Operador' ?>
    </button>
</div>

</form>

<script>
function toggleLoginFields(on) {
    const box = document.getElementById('login_fields');
    if (!box) return;
    box.style.display = on ? '' : 'none';

    if (!on) {
        // Limpiar campos para que no se envíen datos vacíos
        ['inp_usr_usuario','inp_usr_pass','inp_usr_pass2'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        const st = document.getElementById('pass_status');
        if (st) st.textContent = '';
        return;
    }

    // Sugerir usuario basado en el nombre capturado
    const nombre   = document.getElementById('inp_nombre')?.value.trim() || '';
    const inpUsr   = document.getElementById('inp_usr_usuario');
    if (inpUsr && nombre && !inpUsr.value) {
        // "Juan Pérez García" → "juan.perez.garcia"
        const sugerido = nombre.toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')   // quitar acentos
            .replace(/[^a-z0-9\s]/g, '')        // solo letras/números
            .trim()
            .replace(/\s+/g, '.');              // espacios → puntos
        inpUsr.value = sugerido;
    }
    setTimeout(() => inpUsr?.focus(), 100);
}

function checkPass() {
    const p1 = document.getElementById('inp_usr_pass')?.value  || '';
    const p2 = document.getElementById('inp_usr_pass2')?.value || '';
    const st = document.getElementById('pass_status');
    if (!st || !p2) { if(st) st.textContent = ''; return; }

    if (p1.length < 6) {
        st.textContent = '✗ Mínimo 6 caracteres';
        st.style.color = 'var(--danger)';
    } else if (p1 === p2) {
        st.textContent = '✓ Las contraseñas coinciden';
        st.style.color = 'var(--success)';
    } else {
        st.textContent = '✗ No coinciden';
        st.style.color = 'var(--danger)';
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
