<?php
$id = intval($_GET['id'] ?? 0); $edit = $id > 0;
$pageTitle = $edit ? 'Editar Bodega' : 'Nueva Bodega'; $activeModule = 'bodegas';
require_once __DIR__ . '/../../includes/layout.php';
$data = ['nombre'=>'','direccion'=>'','ciudad'=>'','estado'=>'','cp'=>'','telefono'=>'','notas'=>''];
$msg = ''; $tipo_msg = '';
if ($edit) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bodegas WHERE id=$id AND activo=1"));
    if (!$row) { header('Location: index.php'); exit; } $data = $row;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($data) as $k) $data[$k] = clean($conn, $_POST[$k] ?? '');
    if (empty($data['nombre'])) { $msg = 'El nombre es obligatorio.'; $tipo_msg = 'danger'; }
    else {
        if ($edit) $sql = "UPDATE bodegas SET nombre='{$data['nombre']}',direccion='{$data['direccion']}',ciudad='{$data['ciudad']}',estado='{$data['estado']}',cp='{$data['cp']}',telefono='{$data['telefono']}',notas='{$data['notas']}' WHERE id=$id";
        else       $sql = "INSERT INTO bodegas (nombre,direccion,ciudad,estado,cp,telefono,notas) VALUES ('{$data['nombre']}','{$data['direccion']}','{$data['ciudad']}','{$data['estado']}','{$data['cp']}','{$data['telefono']}','{$data['notas']}')";
        if (mysqli_query($conn, $sql)) { header('Location: index.php'); exit; }
        else { $msg = 'Error: ' . mysqli_error($conn); $tipo_msg = 'danger'; }
    }
}
?>
<div class="page-header">
    <div><div class="page-title"><?= $pageTitle ?></div></div>
    <a href="index.php" class="btn btn-outline">← Regresar</a>
</div>
<?php if ($msg): ?><div class="alert alert-<?= $tipo_msg ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<form method="POST">
<div class="card">
    <div class="card-header"><span class="card-title">Información de la Bodega</span></div>
    <div class="form-grid">
        <div class="form-group full"><label>Nombre de la Bodega *</label><input type="text" name="nombre" value="<?= htmlspecialchars($data['nombre']) ?>" placeholder="Nombre o identificador" required></div>
        <div class="form-group full"><label>Dirección</label><input type="text" name="direccion" value="<?= htmlspecialchars($data['direccion']) ?>" placeholder="Calle, número, colonia"></div>
        <div class="form-group"><label>Ciudad / Parque</label><input type="text" name="ciudad" value="<?= htmlspecialchars($data['ciudad']) ?>" placeholder="Ciudad o parque industrial"></div>
        <div class="form-group"><label>Estado</label><input type="text" name="estado" value="<?= htmlspecialchars($data['estado']) ?>" placeholder="TX, NM…"></div>
        <div class="form-group"><label>Código Postal</label><input type="text" name="cp" value="<?= htmlspecialchars($data['cp']) ?>"></div>
        <div class="form-group"><label>Teléfono</label><input type="tel" name="telefono" value="<?= htmlspecialchars($data['telefono']) ?>"></div>
        <div class="form-group full"><label>Notas</label><textarea name="notas"><?= htmlspecialchars($data['notas']) ?></textarea></div>
    </div>
</div>
<div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
    <a href="index.php" class="btn btn-outline">Cancelar</a>
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
        Guardar Bodega
    </button>
</div>
</form>
<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
