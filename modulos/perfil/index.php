<?php
// /TMS/modulos/perfil/index.php  — Accesible por cualquier usuario
$pageTitle    = 'Mi Perfil';
$activeModule = 'perfil';
require_once __DIR__ . '/../../includes/layout.php';

$uid      = intval($_SESSION['usuario_id']);
$perfil   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM usuarios WHERE id=$uid"));
$msg      = ''; $tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Actualizar datos personales ──────────────────────────
    if (isset($_POST['save_info'])) {
        $nombre  = clean($conn, $_POST['nombre']  ?? '');
        $usuario = clean($conn, $_POST['usuario'] ?? '');

        if (!$nombre || !$usuario) {
            $msg = 'Nombre y usuario son obligatorios.'; $tipo_msg = 'danger';
        } else {
            $dup = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM usuarios WHERE usuario='$usuario' AND id != $uid LIMIT 1"));
            if ($dup) {
                $msg = "El usuario '$usuario' ya está en uso."; $tipo_msg = 'danger';
            } else {
                mysqli_query($conn, "UPDATE usuarios SET nombre='$nombre', usuario='$usuario' WHERE id=$uid");
                $_SESSION['usuario_nombre'] = $nombre;
                $perfil['nombre']  = $nombre;
                $perfil['usuario'] = $usuario;
                $msg = 'Información actualizada correctamente.'; $tipo_msg = 'success';
            }
        }
    }

    // ── Cambiar contraseña ───────────────────────────────────
    if (isset($_POST['save_pass'])) {
        $actual  = $_POST['pass_actual']  ?? '';
        $nueva   = $_POST['pass_nueva']   ?? '';
        $confirm = $_POST['pass_confirm'] ?? '';

        if (!$actual || !$nueva || !$confirm) {
            $msg = 'Todos los campos de contraseña son obligatorios.'; $tipo_msg = 'danger';
        } elseif (!password_verify($actual, $perfil['password'])) {
            $msg = 'La contraseña actual no es correcta.'; $tipo_msg = 'danger';
        } elseif (strlen($nueva) < 6) {
            $msg = 'La nueva contraseña debe tener al menos 6 caracteres.'; $tipo_msg = 'danger';
        } elseif ($nueva !== $confirm) {
            $msg = 'Las contraseñas nuevas no coinciden.'; $tipo_msg = 'danger';
        } else {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE usuarios SET password='$hash' WHERE id=$uid");
            $msg = 'Contraseña actualizada correctamente.'; $tipo_msg = 'success';
            $perfil = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM usuarios WHERE id=$uid"));
        }
    }
}

$iniciales = strtoupper(substr($perfil['nombre'],0,1) .
    (strpos($perfil['nombre'],' ') !== false
        ? substr(strrchr($perfil['nombre'],' '),1,1) : ''));
?>

<div class="page-header">
    <div><div class="page-title">Mi Perfil</div><div class="page-subtitle">Edita tu información personal y contraseña</div></div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $tipo_msg ?>" style="margin-bottom:16px;"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Avatar y resumen -->
<div class="card" style="margin-bottom:16px;display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
    <div style="width:64px;height:64px;border-radius:50%;flex-shrink:0;
        background:<?= $perfil['rol']==='admin' ? 'var(--accent-light)':'var(--navy-light)' ?>;
        display:flex;align-items:center;justify-content:center;
        font-size:24px;font-weight:600;
        color:<?= $perfil['rol']==='admin' ? 'var(--accent-dark)':'var(--navy-mid)' ?>;">
        <?= $iniciales ?>
    </div>
    <div>
        <div style="font-size:18px;font-weight:600;color:var(--navy);"><?= htmlspecialchars($perfil['nombre']) ?></div>
        <div style="font-size:13px;color:var(--text-muted);font-family:monospace;">@<?= htmlspecialchars($perfil['usuario']) ?></div>
        <div style="margin-top:5px;">
            <span class="badge <?= $perfil['rol']==='admin' ? 'badge-warning':'badge-secondary' ?>">
                <?= $perfil['rol']==='admin' ? '★ Administrador':'Operador' ?>
            </span>
        </div>
    </div>
    <div style="margin-left:auto;font-size:12px;color:var(--text-muted);text-align:right;" class="hide-mobile">
        Último acceso:<br>
        <strong><?= $perfil['ultimo_login'] ? date('d/m/Y H:i', strtotime($perfil['ultimo_login'])) : 'No registrado' ?></strong>
    </div>
</div>

<!-- Tabs -->
<div style="display:flex;gap:4px;margin-bottom:20px;border-bottom:1px solid var(--border);">
    <button onclick="showTab('datos')" id="tab-datos"
            class="btn btn-primary btn-sm"
            style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;border-bottom:none;">
        Mis Datos
    </button>
    <button onclick="showTab('pass')" id="tab-pass"
            class="btn btn-outline btn-sm"
            style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;border-bottom:none;">
        Cambiar Contraseña
    </button>
    <button onclick="showTab('tema')" id="tab-tema"
            class="btn btn-outline btn-sm"
            style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;border-bottom:none;">
        Tema
    </button>
</div>

<!-- Tab: Mis Datos -->
<div id="section-datos">
<form method="POST">
<input type="hidden" name="save_info" value="1">
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Información Personal</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Nombre Completo *</label>
            <input type="text" name="nombre" value="<?= htmlspecialchars($perfil['nombre']) ?>" required>
        </div>
        <div class="form-group">
            <label>Nombre de Usuario *</label>
            <input type="text" name="usuario" value="<?= htmlspecialchars($perfil['usuario']) ?>"
                   required pattern="[a-zA-Z0-9._\-]+"
                   title="Sin espacios — solo letras, números, puntos y guiones">
            <div class="form-hint">Sin espacios. Este es el nombre con el que inicias sesión.</div>
        </div>
        <?php if ($perfil['rol'] === 'admin'): ?>
        <div class="form-group full">
            <div class="alert alert-warning" style="font-size:13px;">
                Tu rol de <strong>Administrador</strong> solo puede ser cambiado por otro administrador desde el módulo de Usuarios.
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<div style="display:flex;justify-content:flex-end;">
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
        Guardar Cambios
    </button>
</div>
</form>
</div>

<!-- Tab: Contraseña -->
<div id="section-pass" style="display:none;">
<form method="POST" autocomplete="off">
<input type="hidden" name="save_pass" value="1">
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Cambiar Contraseña</span></div>
    <div class="form-grid">
        <div class="form-group full">
            <label>Contraseña Actual *</label>
            <input type="password" name="pass_actual" required placeholder="Tu contraseña actual" autocomplete="current-password">
        </div>
        <div class="form-group">
            <label>Nueva Contraseña *</label>
            <input type="password" name="pass_nueva" id="pn1" required minlength="6"
                   placeholder="Mínimo 6 caracteres" autocomplete="new-password" oninput="checkPerfPass()">
        </div>
        <div class="form-group">
            <label>Confirmar Nueva Contraseña *</label>
            <input type="password" name="pass_confirm" id="pn2" required
                   placeholder="Repite la nueva contraseña" autocomplete="new-password" oninput="checkPerfPass()">
            <div id="perf-pass-status" style="font-size:12px;margin-top:6px;min-height:16px;"></div>
        </div>
    </div>
</div>
<div style="display:flex;justify-content:flex-end;">
    <button type="submit" class="btn btn-primary" id="btn-save-pass">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        Actualizar Contraseña
    </button>
</div>
</form>
</div>

<!-- Tab: Tema -->
<div id="section-tema" style="display:none;">
<style>
.tema-card {
    width: 168px;
    padding: 14px;
    border: 2px solid var(--border);
    border-radius: var(--radius-sm);
    cursor: pointer;
    background: var(--white);
    transition: border-color .15s;
}
.tema-card:hover { border-color: var(--border-dark); }
.tema-card.is-active { border-color: var(--navy-mid); box-shadow: var(--shadow-sm); }
.tema-swatch-row { display: flex; gap: 6px; margin-bottom: 10px; }
.tema-dot { width: 22px; height: 22px; border-radius: 50%; flex-shrink: 0; }
.tema-nombre { font-size: 14px; font-weight: 600; color: var(--navy); }
.tema-desc { font-size: 12px; color: var(--text-muted); margin: 2px 0 8px; }
.tema-check { font-size: 12px; font-weight: 600; color: var(--success); display: none; }
.tema-card.is-active .tema-check { display: block; }
</style>
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Tema Visual</span></div>
    <div class="form-hint" style="margin-bottom:14px;">
        Elige la apariencia del sistema. El cambio se aplica de inmediato y se recuerda en este navegador.
    </div>
    <div style="display:flex;gap:14px;flex-wrap:wrap;">

        <div class="tema-card" data-tema="default" onclick="seleccionarTema('default')">
            <div class="tema-swatch-row">
                <span class="tema-dot" style="background:#0C2D4E;"></span>
                <span class="tema-dot" style="background:#EF9F27;"></span>
                <span class="tema-dot" style="background:#F4F2EC;border:1px solid #D3D1C7;"></span>
            </div>
            <div class="tema-nombre">Default Blue</div>
            <div class="tema-desc">Tema original del sistema</div>
            <div class="tema-check">✓ Activo</div>
        </div>

        <div class="tema-card" data-tema="dark" onclick="seleccionarTema('dark')">
            <div class="tema-swatch-row">
                <span class="tema-dot" style="background:#0F172A;"></span>
                <span class="tema-dot" style="background:#38BDF8;"></span>
                <span class="tema-dot" style="background:#020617;border:1px solid #334155;"></span>
            </div>
            <div class="tema-nombre">Executive Dark</div>
            <div class="tema-desc">Modo oscuro completo</div>
            <div class="tema-check">✓ Activo</div>
        </div>

        <div class="tema-card" data-tema="green" onclick="seleccionarTema('green')">
            <div class="tema-swatch-row">
                <span class="tema-dot" style="background:#14532D;"></span>
                <span class="tema-dot" style="background:#22C55E;"></span>
                <span class="tema-dot" style="background:#F0FDF4;border:1px solid #DCFCE7;"></span>
            </div>
            <div class="tema-nombre">Logistics Green</div>
            <div class="tema-desc">Acentos verdes, fondo claro</div>
            <div class="tema-check">✓ Activo</div>
        </div>

        <div class="tema-card" data-tema="orange" onclick="seleccionarTema('orange')">
            <div class="tema-swatch-row">
                <span class="tema-dot" style="background:#7C2D12;"></span>
                <span class="tema-dot" style="background:#F97316;"></span>
                <span class="tema-dot" style="background:#FFFBEB;border:1px solid #FFEDD5;"></span>
            </div>
            <div class="tema-nombre">Industrial Orange</div>
            <div class="tema-desc">Estilo transporte / almacén</div>
            <div class="tema-check">✓ Activo</div>
        </div>

        <div class="tema-card" data-tema="neptune" onclick="seleccionarTema('neptune')">
            <div class="tema-swatch-row">
                <span class="tema-dot" style="background:#ECECEC;border:1px solid #D0D0D0;"></span>
                <span class="tema-dot" style="background:#157FCC;"></span>
                <span class="tema-dot" style="background:#FFFFFF;border:1px solid #D0D0D0;"></span>
            </div>
            <div class="tema-nombre">Neptune</div>
            <div class="tema-desc">Plano y corporativo, estilo ExtJS</div>
            <div class="tema-check">✓ Activo</div>
        </div>

    </div>
</div>
</div>

<script>
function showTab(t) {
    document.getElementById('section-datos').style.display = t==='datos' ? '' : 'none';
    document.getElementById('section-pass').style.display  = t==='pass'  ? '' : 'none';
    document.getElementById('section-tema').style.display  = t==='tema'  ? '' : 'none';
    document.getElementById('tab-datos').className = 'btn btn-sm ' + (t==='datos' ? 'btn-primary':'btn-outline');
    document.getElementById('tab-pass').className  = 'btn btn-sm ' + (t==='pass'  ? 'btn-primary':'btn-outline');
    document.getElementById('tab-tema').className  = 'btn btn-sm ' + (t==='tema'  ? 'btn-primary':'btn-outline');
    ['tab-datos','tab-pass','tab-tema'].forEach(id => {
        const b = document.getElementById(id);
        b.style.borderRadius = 'var(--radius-sm) var(--radius-sm) 0 0';
        b.style.borderBottom = 'none';
    });
}

// Resalta la tarjeta del tema actualmente activo (sin aplicar ni mostrar toast)
function marcarTemaActivo(tema) {
    document.querySelectorAll('.tema-card').forEach(c => {
        c.classList.toggle('is-active', c.dataset.tema === tema);
    });
}

// Click en una tarjeta de tema: aplica + guarda + resalta + notifica
function seleccionarTema(tema) {
    aplicarTema(tema);
    marcarTemaActivo(tema);
    if (typeof showToast === 'function') {
        const nombres = { default: 'Default Blue', dark: 'Executive Dark', green: 'Logistics Green', orange: 'Industrial Orange', neptune: 'Neptune' };
        showToast('Tema aplicado: ' + (nombres[tema] || tema), 'success');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    marcarTemaActivo(typeof obtenerTema === 'function' ? obtenerTema() : 'default');
});

function checkPerfPass() {
    const p1  = document.getElementById('pn1').value;
    const p2  = document.getElementById('pn2').value;
    const st  = document.getElementById('perf-pass-status');
    if (!p2) { st.textContent = ''; return; }
    if (p1 === p2 && p1.length >= 6) {
        st.textContent = '✓ Las contraseñas coinciden';
        st.style.color = 'var(--success)';
    } else {
        st.textContent = p1 !== p2 ? '✗ No coinciden' : '✗ Mínimo 6 caracteres';
        st.style.color = 'var(--danger)';
    }
}

// Si hay un mensaje de error de contraseña, abrir ese tab
<?php if ($tipo_msg === 'danger' && isset($_POST['save_pass'])): ?>
showTab('pass');
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
