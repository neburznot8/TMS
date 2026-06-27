<?php
// /TMS/modulos/agentes/form.php
$id   = intval($_GET['id'] ?? 0);
$edit = $id > 0;
$pageTitle    = $edit ? 'Editar Agente' : 'Nuevo Agente';
$activeModule = 'agentes';
require_once __DIR__ . '/../../includes/layout.php';

$data = ['tipo'=>'individual','nombre'=>'','direccion'=>'','ciudad'=>'','estado'=>'','cp'=>'',
         'telefono'=>'','email'=>'','mc'=>'','rfc'=>'','ein'=>'',
         'contacto_nombre'=>'','contacto_email'=>'','contacto_tel'=>'','notas'=>''];
$msg  = ''; $tipo_msg = '';

if ($edit) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM agentes WHERE id=$id AND activo=1"));
    if (!$row) { header('Location: index.php'); exit; }
    $data = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($data) as $k) {
        $data[$k] = clean($conn, $_POST[$k] ?? '');
    }
    if (empty($data['nombre'])) {
        $msg = 'El nombre es obligatorio.'; $tipo_msg = 'danger';
    } else {
        if ($edit) {
            $sql = "UPDATE agentes SET tipo='{$data['tipo']}', nombre='{$data['nombre']}',
                direccion='{$data['direccion']}', ciudad='{$data['ciudad']}', estado='{$data['estado']}',
                cp='{$data['cp']}', telefono='{$data['telefono']}', email='{$data['email']}',
                mc='{$data['mc']}', rfc='{$data['rfc']}', ein='{$data['ein']}',
                contacto_nombre='{$data['contacto_nombre']}', contacto_email='{$data['contacto_email']}',
                contacto_tel='{$data['contacto_tel']}', notas='{$data['notas']}' WHERE id=$id";
        } else {
            $sql = "INSERT INTO agentes (tipo,nombre,direccion,ciudad,estado,cp,telefono,email,mc,rfc,ein,contacto_nombre,contacto_email,contacto_tel,notas)
                VALUES ('{$data['tipo']}','{$data['nombre']}','{$data['direccion']}','{$data['ciudad']}',
                '{$data['estado']}','{$data['cp']}','{$data['telefono']}','{$data['email']}',
                '{$data['mc']}','{$data['rfc']}','{$data['ein']}','{$data['contacto_nombre']}',
                '{$data['contacto_email']}','{$data['contacto_tel']}','{$data['notas']}')";
        }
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
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Clasificación</span></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <?php foreach(['individual'=>'Factura Individual','grupal'=>'Factura Grupal','factoria'=>'Factoría'] as $v=>$l): ?>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 16px;border:1px solid var(--border);border-radius:var(--radius-sm);<?= $data['tipo']===$v ? 'border-color:var(--navy-mid);background:var(--navy-light);' : '' ?>">
            <input type="radio" name="tipo" value="<?= $v ?>" <?= $data['tipo']===$v ? 'checked' : '' ?> style="accent-color:var(--navy-mid);">
            <span style="font-size:14px;"><?= $l ?></span>
        </label>
        <?php endforeach; ?>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Información General</span></div>
    <div class="form-grid">
        <div class="form-group full">
            <label>Nombre / Razón Social *</label>
            <input type="text" name="nombre" value="<?= htmlspecialchars($data['nombre']) ?>" required>
        </div>
        <div class="form-group full">
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?= htmlspecialchars($data['direccion']) ?>">
        </div>
        <div class="form-group"><label>Ciudad</label><input type="text" name="ciudad" value="<?= htmlspecialchars($data['ciudad']) ?>"></div>
        <div class="form-group"><label>Estado</label><input type="text" name="estado" value="<?= htmlspecialchars($data['estado']) ?>"></div>
        <div class="form-group"><label>Código Postal</label><input type="text" name="cp" value="<?= htmlspecialchars($data['cp']) ?>"></div>
        <div class="form-group"><label>Teléfono</label><input type="tel" name="telefono" value="<?= htmlspecialchars($data['telefono']) ?>"></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($data['email']) ?>"></div>
        <div class="form-group"><label>MC #</label><input type="text" name="mc" value="<?= htmlspecialchars($data['mc']) ?>"></div>
        <div class="form-group"><label>RFC</label><input type="text" name="rfc" value="<?= htmlspecialchars($data['rfc']) ?>"></div>
        <div class="form-group"><label>EIN</label><input type="text" name="ein" value="<?= htmlspecialchars($data['ein']) ?>"></div>
    </div>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Contacto</span></div>
    <div class="form-grid">
        <div class="form-group"><label>Nombre Contacto</label><input type="text" name="contacto_nombre" value="<?= htmlspecialchars($data['contacto_nombre']) ?>"></div>
        <div class="form-group"><label>Email Contacto</label><input type="email" name="contacto_email" value="<?= htmlspecialchars($data['contacto_email']) ?>"></div>
        <div class="form-group"><label>Teléfono Contacto</label><input type="tel" name="contacto_tel" value="<?= htmlspecialchars($data['contacto_tel']) ?>"></div>
        <div class="form-group full"><label>Notas</label><textarea name="notas"><?= htmlspecialchars($data['notas']) ?></textarea></div>
    </div>
</div>

<div style="display:flex;gap:10px;justify-content:flex-end;">
    <a href="index.php" class="btn btn-outline">Cancelar</a>
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
        Guardar Agente
    </button>
</div>
</form>
<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
