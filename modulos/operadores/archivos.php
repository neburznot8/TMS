<?php
// /TMS/modulos/operadores/archivos.php
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$pageTitle    = 'Archivos de Operador';
$activeModule = 'operadores';
require_once __DIR__ . '/../../includes/layout.php';

$operador = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM operadores WHERE id=$id AND activo=1"));
if (!$operador) { header('Location: index.php'); exit; }

$msg  = '';
$tipo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $tipo_arch = clean($conn, $_POST['tipo_archivo'] ?? 'otro');
    $file      = $_FILES['archivo'];
    $allowed   = ['pdf','jpg','jpeg','png','webp'];
    $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = 'Error al subir.'; $tipo = 'danger';
    } elseif (!in_array($ext, $allowed)) {
        $msg = 'Formato no permitido. Solo PDF, JPG, PNG.'; $tipo = 'danger';
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $msg = 'Archivo muy grande (máx 10MB).'; $tipo = 'danger';
    } else {
        $upload_dir  = $_SERVER['DOCUMENT_ROOT'] . "/TMS/uploads/operadores/$id/";
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        $nombre_arch = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        $ruta        = "/TMS/uploads/operadores/$id/$nombre_arch";
        if (move_uploaded_file($file['tmp_name'], $upload_dir . $nombre_arch)) {
            $nom = clean($conn, $file['name']);
            mysqli_query($conn, "INSERT INTO operadores_archivos (operador_id,tipo,nombre_orig,nombre_archivo,ruta)
                VALUES ($id,'$tipo_arch','$nom','$nombre_arch','$ruta')");
            $msg = 'Archivo subido.'; $tipo = 'success';
        } else { $msg = 'No se pudo guardar.'; $tipo = 'danger'; }
    }
}

if (isset($_GET['del'])) {
    $del = intval($_GET['del']);
    $a   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM operadores_archivos WHERE id=$del AND operador_id=$id"));
    if ($a) {
        $f = $_SERVER['DOCUMENT_ROOT'] . $a['ruta'];
        if (file_exists($f)) unlink($f);
        mysqli_query($conn, "UPDATE operadores_archivos SET activo=0 WHERE id=$del");
        header("Location: archivos.php?id=$id"); exit;
    }
}

$archivos = mysqli_query($conn, "SELECT * FROM operadores_archivos WHERE operador_id=$id AND activo=1 ORDER BY created_at DESC");
$tipo_labels = ['licencia'=>'Licencia','medico'=>'Médico','foto'=>'Foto','otro'=>'Otro'];
$tipo_badges = ['licencia'=>'badge-info','medico'=>'badge-success','foto'=>'badge-secondary','otro'=>'badge-secondary'];
?>

<div class="page-header">
    <div>
        <div class="page-title">Archivos — <?= htmlspecialchars($operador['nombre']) ?></div>
        <div class="page-subtitle">Licencias, documentos médicos, fotografías</div>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="form.php?id=<?= $id ?>" class="btn btn-outline btn-sm">Editar</a>
        <a href="index.php" class="btn btn-outline btn-sm">← Regresar</a>
    </div>
</div>

<?php if (isset($_GET['saved'])): ?><div class="alert alert-success">✓ Operador guardado. Puedes agregar archivos.</div><?php endif; ?>
<?php if ($msg): ?><div class="alert alert-<?= $tipo ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><span class="card-title">Subir Documento</span></div>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid" style="margin-bottom:14px;">
            <div class="form-group">
                <label>Tipo</label>
                <select name="tipo_archivo">
                    <?php foreach ($tipo_labels as $v => $l): ?>
                        <option value="<?= $v ?>"><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Archivo (PDF, JPG, PNG — máx 10MB)</label>
                <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png,.webp" required
                       style="padding:8px;border:1px dashed var(--border-dark);border-radius:var(--radius-sm);background:#FAFAF8;">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
            Subir Archivo
        </button>
    </form>
</div>

<div class="card" style="padding:0;">
    <div class="card-header" style="padding:16px 20px;">
        <span class="card-title">Documentos</span>
        <span class="badge badge-info"><?= mysqli_num_rows($archivos) ?></span>
    </div>
    <?php if (mysqli_num_rows($archivos) === 0): ?>
        <div style="padding:32px;text-align:center;color:var(--text-muted);">Sin archivos aún.</div>
    <?php else: ?>
    <div class="file-list" style="padding:16px;">
        <?php while ($a = mysqli_fetch_assoc($archivos)): ?>
        <div class="file-item">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <div style="flex:1;min-width:0;">
                <div class="file-item-name"><?= htmlspecialchars($a['nombre_orig']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= date('d/m/Y', strtotime($a['created_at'])) ?></div>
            </div>
            <span class="badge <?= $tipo_badges[$a['tipo']] ?? 'badge-secondary' ?>"><?= $tipo_labels[$a['tipo']] ?? $a['tipo'] ?></span>
            <a href="<?= $a['ruta'] ?>" target="_blank" class="btn btn-outline btn-sm btn-icon">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
            <a href="archivos.php?id=<?= $id ?>&del=<?= $a['id'] ?>" onclick="return confirm('¿Eliminar?')" class="btn btn-danger btn-sm btn-icon">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
            </a>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
