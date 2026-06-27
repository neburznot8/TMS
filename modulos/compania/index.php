<?php
// /TMS/modulos/compania/index.php  — Información de la empresa
$pageTitle = 'Mi Compañía'; $activeModule = 'compania';
require_once __DIR__ . '/../../includes/layout.php';

$compania = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM compania WHERE activo=1 LIMIT 1"));
if (!$compania) {
    mysqli_query($conn, "INSERT INTO compania (nombre) VALUES ('Mi Empresa')");
    $compania = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM compania WHERE activo=1 LIMIT 1"));
}
$cid  = $compania['id'];
$msg  = ''; $tipo_msg = '';

// Procesar datos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_info'])) {
    $nombre_nuevo = clean($conn, $_POST['nombre'] ?? '');
    if (!$nombre_nuevo) {
        $msg = 'El nombre de la compañía es obligatorio.'; $tipo_msg = 'danger';
    } else {
        $fields = ['nombre','direccion','ciudad','estado','cp','telefono','email','tx_dot','us_dot','mc','ein'];
        $sets   = [];
        foreach ($fields as $f) $sets[] = "$f='" . clean($conn, $_POST[$f] ?? '') . "'";
        mysqli_query($conn, "UPDATE compania SET " . implode(',', $sets) . " WHERE id=$cid");
        $msg = 'Información guardada.'; $tipo_msg = 'success';
        $compania = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM compania WHERE id=$cid"));
    }
}

// Subir archivo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $tipo_arch = clean($conn, $_POST['tipo_archivo'] ?? 'otro');
    $file = $_FILES['archivo'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($file['error'] === UPLOAD_ERR_OK && in_array($ext, ['pdf','jpg','jpeg','png'])) {
        $dir  = $_SERVER['DOCUMENT_ROOT'] . "/TMS/uploads/compania/";
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $nf   = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        $ruta = "/TMS/uploads/compania/$nf";
        if (move_uploaded_file($file['tmp_name'], $dir . $nf)) {
            $nom = clean($conn, $file['name']);
            mysqli_query($conn, "INSERT INTO compania_archivos (compania_id,tipo,nombre_orig,nombre_archivo,ruta) VALUES ($cid,'$tipo_arch','$nom','$nf','$ruta')");
            $msg = 'Archivo subido.'; $tipo_msg = 'success';
        }
    } else { $msg = 'Formato no válido.'; $tipo_msg = 'danger'; }
}

// Eliminar archivo
if (isset($_GET['del'])) {
    $del = intval($_GET['del']);
    $a   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM compania_archivos WHERE id=$del AND compania_id=$cid"));
    if ($a) { $f = $_SERVER['DOCUMENT_ROOT'].$a['ruta']; if(file_exists($f)) unlink($f); mysqli_query($conn, "UPDATE compania_archivos SET activo=0 WHERE id=$del"); header("Location: index.php?msg=del"); exit; }
}

$archivos = mysqli_query($conn, "SELECT * FROM compania_archivos WHERE compania_id=$cid AND activo=1 ORDER BY created_at DESC");
$tipo_labels = ['aseguranza'=>'Aseguranza','permiso'=>'Permiso','otro'=>'Otro'];
?>

<div class="page-header">
    <div><div class="page-title">Mi Compañía</div><div class="page-subtitle">Información corporativa y documentos</div></div>
</div>

<?php if ($msg): ?><div class="alert alert-<?= $tipo_msg ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<!-- Tabs -->
<div style="display:flex;gap:4px;margin-bottom:20px;border-bottom:1px solid var(--border);">
    <button onclick="showTab('info')" id="tab-info" class="btn btn-primary btn-sm" style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;border-bottom:none;">Información</button>
    <button onclick="showTab('docs')" id="tab-docs" class="btn btn-outline btn-sm" style="border-radius:var(--radius-sm) var(--radius-sm) 0 0;border-bottom:none;">Documentos</button>
</div>

<!-- Tab Información -->
<div id="section-info">
<form method="POST">
<input type="hidden" name="save_info" value="1">
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Datos de la Empresa</span></div>
    <div class="form-grid">
        <div class="form-group full"><label>Nombre de la Compañía</label><input type="text" name="nombre" value="<?= htmlspecialchars($compania['nombre']) ?>"></div>
        <div class="form-group full"><label>Dirección</label><input type="text" name="direccion" value="<?= htmlspecialchars($compania['direccion'] ?? '') ?>"></div>
        <div class="form-group"><label>Ciudad</label><input type="text" name="ciudad" value="<?= htmlspecialchars($compania['ciudad'] ?? '') ?>"></div>
        <div class="form-group"><label>Estado</label><input type="text" name="estado" value="<?= htmlspecialchars($compania['estado'] ?? '') ?>"></div>
        <div class="form-group"><label>Código Postal</label><input type="text" name="cp" value="<?= htmlspecialchars($compania['cp'] ?? '') ?>"></div>
        <div class="form-group"><label>Teléfono</label><input type="tel" name="telefono" value="<?= htmlspecialchars($compania['telefono'] ?? '') ?>"></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($compania['email'] ?? '') ?>"></div>
    </div>
</div>
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Números de Registro</span></div>
    <div class="form-grid">
        <div class="form-group"><label>TX DOT #</label><input type="text" name="tx_dot" value="<?= htmlspecialchars($compania['tx_dot'] ?? '') ?>"></div>
        <div class="form-group"><label>US DOT #</label><input type="text" name="us_dot" value="<?= htmlspecialchars($compania['us_dot'] ?? '') ?>"></div>
        <div class="form-group"><label>MC #</label><input type="text" name="mc" value="<?= htmlspecialchars($compania['mc'] ?? '') ?>"></div>
        <div class="form-group"><label>EIN</label><input type="text" name="ein" value="<?= htmlspecialchars($compania['ein'] ?? '') ?>"></div>
    </div>
</div>
<div style="display:flex;justify-content:flex-end;">
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
        Guardar Información
    </button>
</div>
</form>
</div>

<!-- Tab Documentos -->
<div id="section-docs" style="display:none;">
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Subir Documento</span></div>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid" style="margin-bottom:14px;">
            <div class="form-group">
                <label>Tipo</label>
                <select name="tipo_archivo">
                    <?php foreach ($tipo_labels as $v=>$l): ?><option value="<?= $v ?>"><?= $l ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Archivo (PDF, JPG, PNG)</label>
                <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required
                       style="padding:8px;border:1px dashed var(--border-dark);border-radius:var(--radius-sm);">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Subir</button>
    </form>
</div>

<div class="card" style="padding:0;">
    <div class="card-header" style="padding:16px 20px;"><span class="card-title">Archivos</span></div>
    <?php if (mysqli_num_rows($archivos) === 0): ?>
        <div style="padding:32px;text-align:center;color:var(--text-muted);">Sin documentos subidos.</div>
    <?php else: ?>
    <div class="file-list" style="padding:16px;">
        <?php while ($a = mysqli_fetch_assoc($archivos)): ?>
        <div class="file-item">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <div style="flex:1;min-width:0;"><div class="file-item-name"><?= htmlspecialchars($a['nombre_orig']) ?></div><div style="font-size:11px;color:var(--text-muted);"><?= date('d/m/Y',strtotime($a['created_at'])) ?></div></div>
            <span class="badge badge-info"><?= $tipo_labels[$a['tipo']] ?? $a['tipo'] ?></span>
            <a href="<?= $a['ruta'] ?>" target="_blank" class="btn btn-outline btn-sm btn-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></a>
            <a href="?del=<?= $a['id'] ?>" onclick="return confirm('¿Eliminar?')" class="btn btn-danger btn-sm btn-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg></a>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>
</div>

<script>
function showTab(t) {
    document.getElementById('section-info').style.display = t==='info' ? '' : 'none';
    document.getElementById('section-docs').style.display = t==='docs' ? '' : 'none';
    document.getElementById('tab-info').className = 'btn btn-sm ' + (t==='info' ? 'btn-primary' : 'btn-outline');
    document.getElementById('tab-docs').className = 'btn btn-sm ' + (t==='docs' ? 'btn-primary' : 'btn-outline');
    document.querySelectorAll('[id^="tab-"]').forEach(b => { b.style.borderRadius='var(--radius-sm) var(--radius-sm) 0 0'; b.style.borderBottom='none'; });
}
<?php if (isset($_GET['msg'])): ?>showTab('docs');<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
