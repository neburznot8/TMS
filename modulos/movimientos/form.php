<?php
// /TMS/modulos/movimientos/form.php
$id = intval($_GET['id'] ?? 0); $edit = $id > 0;
$pageTitle = $edit ? 'Editar Movimiento' : 'Nuevo Movimiento'; $activeModule = 'movimientos';
require_once __DIR__ . '/../../includes/layout.php';

// Cargar catálogos para selects
$agentes    = mysqli_query($conn, "SELECT id, nombre, tipo FROM agentes WHERE activo=1 ORDER BY nombre");
$operadores = mysqli_query($conn, "SELECT id, nombre FROM operadores WHERE activo=1 ORDER BY nombre");
$unidades   = mysqli_query($conn, "SELECT id, numero, marca, modelo FROM unidades WHERE activo=1 AND status='activa' ORDER BY numero");
$bodegas    = mysqli_query($conn, "SELECT id, nombre, ciudad FROM bodegas WHERE activo=1 ORDER BY nombre");

$data = ['agente_id'=>'','unidad_id'=>'','operador_id'=>'','bodega_id'=>'','fecha'=>date('Y-m-d'),
         'num_caja'=>'','origen'=>'','destino'=>'','referencia'=>'','comentario'=>'',
         'pago_operador'=>'','servicio'=>'','bol_intercambio'=>'','confirmacion'=>'',
         'status'=>'asignado','finalizado'=>0];
$msg = ''; $tipo_msg = '';

if ($edit) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM movimientos WHERE id=$id AND activo=1"));
    if (!$row) { header('Location: index.php'); exit; }
    $data = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'agente_id'      => intval($_POST['agente_id']      ?? 0),
        'unidad_id'      => intval($_POST['unidad_id']      ?? 0),
        'operador_id'    => intval($_POST['operador_id']    ?? 0),
        'bodega_id'      => intval($_POST['bodega_id']      ?? 0),
        'fecha'          => clean($conn, $_POST['fecha']          ?? ''),
        'num_caja'       => clean($conn, $_POST['num_caja']       ?? ''),
        'origen'         => clean($conn, $_POST['origen']         ?? ''),
        'destino'        => clean($conn, $_POST['destino']        ?? ''),
        'referencia'     => clean($conn, $_POST['referencia']     ?? ''),
        'comentario'     => clean($conn, $_POST['comentario']     ?? ''),
        'pago_operador'  => floatval($_POST['pago_operador']  ?? 0),
        'servicio'       => clean($conn, $_POST['servicio']       ?? ''),
        'bol_intercambio'=> clean($conn, $_POST['bol_intercambio']?? ''),
        'confirmacion'   => clean($conn, $_POST['confirmacion']   ?? ''),
        'status'         => clean($conn, $_POST['status']         ?? 'asignado'),
        'finalizado'     => isset($_POST['finalizado']) ? 1 : 0,
    ];

    $ag = $data['agente_id']   ?: 'NULL';
    $un = $data['unidad_id']   ?: 'NULL';
    $op = $data['operador_id'] ?: 'NULL';
    $bo = $data['bodega_id']   ?: 'NULL';
    $fe = $data['fecha']       ? "'{$data['fecha']}'" : 'NULL';

    if ($edit) {
        $sql = "UPDATE movimientos SET
            agente_id=$ag, unidad_id=$un, operador_id=$op, bodega_id=$bo, fecha=$fe,
            num_caja='{$data['num_caja']}', origen='{$data['origen']}', destino='{$data['destino']}',
            referencia='{$data['referencia']}', comentario='{$data['comentario']}',
            pago_operador={$data['pago_operador']}, servicio='{$data['servicio']}',
            bol_intercambio='{$data['bol_intercambio']}', confirmacion='{$data['confirmacion']}',
            status='{$data['status']}', finalizado={$data['finalizado']}
            WHERE id=$id";
    } else {
        $sql = "INSERT INTO movimientos
            (agente_id,unidad_id,operador_id,bodega_id,fecha,num_caja,origen,destino,referencia,
             comentario,pago_operador,servicio,bol_intercambio,confirmacion,status,finalizado)
            VALUES ($ag,$un,$op,$bo,$fe,
            '{$data['num_caja']}','{$data['origen']}','{$data['destino']}','{$data['referencia']}',
            '{$data['comentario']}',{$data['pago_operador']},'{$data['servicio']}',
            '{$data['bol_intercambio']}','{$data['confirmacion']}','{$data['status']}',{$data['finalizado']})";
    }
    if (mysqli_query($conn, $sql)) { header('Location: index.php'); exit; }
    else { $msg = 'Error: ' . mysqli_error($conn); $tipo_msg = 'danger'; }
}
?>

<div class="page-header">
    <div>
        <div class="page-title"><?= $pageTitle ?></div>
        <div class="page-subtitle"><?= $edit ? 'Modifica los datos del movimiento' : 'Registra un nuevo viaje o carga' ?></div>
    </div>
    <a href="index.php" class="btn btn-outline">← Regresar</a>
</div>

<?php if ($msg): ?><div class="alert alert-<?= $tipo_msg ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<form method="POST">

<!-- Sección 1: Asignación -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Asignación</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Agente / Cliente</label>
            <select name="agente_id">
                <option value="">— Seleccionar agente —</option>
                <?php mysqli_data_seek($agentes,0); while($a=mysqli_fetch_assoc($agentes)): ?>
                <option value="<?= $a['id'] ?>" <?= $data['agente_id']==$a['id']?'selected':'' ?>>
                    <?= htmlspecialchars($a['nombre']) ?> (<?= ucfirst($a['tipo']) ?>)
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Unidad (Tractor)</label>
            <select name="unidad_id">
                <option value="">— Seleccionar unidad —</option>
                <?php mysqli_data_seek($unidades,0); while($u=mysqli_fetch_assoc($unidades)): ?>
                <option value="<?= $u['id'] ?>" <?= $data['unidad_id']==$u['id']?'selected':'' ?>>
                    <?= htmlspecialchars($u['numero'] . ' — ' . $u['marca'] . ' ' . $u['modelo']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Operador (Chofer)</label>
            <select name="operador_id">
                <option value="">— Seleccionar operador —</option>
                <?php mysqli_data_seek($operadores,0); while($o=mysqli_fetch_assoc($operadores)): ?>
                <option value="<?= $o['id'] ?>" <?= $data['operador_id']==$o['id']?'selected':'' ?>>
                    <?= htmlspecialchars($o['nombre']) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Bodega de Origen</label>
            <select name="bodega_id">
                <option value="">— Seleccionar bodega —</option>
                <?php mysqli_data_seek($bodegas,0); while($b=mysqli_fetch_assoc($bodegas)): ?>
                <option value="<?= $b['id'] ?>" <?= $data['bodega_id']==$b['id']?'selected':'' ?>>
                    <?= htmlspecialchars($b['nombre'] . ($b['ciudad'] ? ' — '.$b['ciudad'] : '')) ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
</div>

<!-- Sección 2: Detalles del viaje -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Detalles del Movimiento</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Fecha</label>
            <input type="date" name="fecha" value="<?= htmlspecialchars($data['fecha']) ?>">
        </div>
        <div class="form-group">
            <label>Número de Caja</label>
            <input type="text" name="num_caja" value="<?= htmlspecialchars($data['num_caja']) ?>" placeholder="Ej: 1042">
        </div>
        <div class="form-group">
            <label>Origen</label>
            <input type="text" name="origen" value="<?= htmlspecialchars($data['origen']) ?>" placeholder="Ciudad / Bodega de inicio">
        </div>
        <div class="form-group">
            <label>Destino</label>
            <input type="text" name="destino" value="<?= htmlspecialchars($data['destino']) ?>" placeholder="Ciudad / Bodega de entrega">
        </div>
        <div class="form-group">
            <label>Referencia</label>
            <input type="text" name="referencia" value="<?= htmlspecialchars($data['referencia']) ?>" placeholder="Número de referencia">
        </div>
        <div class="form-group">
            <label>Servicio</label>
            <input type="text" name="servicio" value="<?= htmlspecialchars($data['servicio']) ?>" placeholder="Tipo de servicio">
        </div>
        <div class="form-group">
            <label>BOL / Intercambio</label>
            <input type="text" name="bol_intercambio" value="<?= htmlspecialchars($data['bol_intercambio']) ?>" placeholder="Número de BOL">
        </div>
        <div class="form-group">
            <label>Confirmación</label>
            <input type="text" name="confirmacion" value="<?= htmlspecialchars($data['confirmacion']) ?>" placeholder="Número de confirmación">
        </div>
        <div class="form-group">
            <label>Pago al Operador ($)</label>
            <input type="number" name="pago_operador" step="0.01" min="0" value="<?= htmlspecialchars($data['pago_operador']) ?>" placeholder="0.00">
        </div>
        <div class="form-group full">
            <label>Comentario</label>
            <textarea name="comentario" rows="3" placeholder="Notas u observaciones del movimiento..."><?= htmlspecialchars($data['comentario']) ?></textarea>
        </div>
    </div>
</div>

<!-- Sección 3: Status -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Status del Movimiento</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <option value="asignado"   <?= $data['status']==='asignado'   ? 'selected':'' ?>>Asignado</option>
                <option value="en_proceso" <?= $data['status']==='en_proceso' ? 'selected':'' ?>>En Proceso</option>
                <option value="finalizado" <?= $data['status']==='finalizado' ? 'selected':'' ?>>Finalizado</option>
                <option value="cancelado"  <?= $data['status']==='cancelado'  ? 'selected':'' ?>>Cancelado</option>
            </select>
        </div>
        <div class="form-group" style="justify-content:flex-end;">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:22px;">
                <input type="checkbox" name="finalizado" <?= $data['finalizado'] ? 'checked':'' ?> style="width:18px;height:18px;accent-color:var(--success);">
                <span>Marcar como Finalizado</span>
            </label>
        </div>
    </div>
</div>

<div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">
    <a href="index.php" class="btn btn-outline">Cancelar</a>
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
        <?= $edit ? 'Guardar Cambios' : 'Registrar Movimiento' ?>
    </button>
</div>
</form>

<?php if ($edit):
    $intercambios = mysqli_query($conn,
        "SELECT * FROM movimientos_intercambios WHERE movimiento_id=$id AND activo=1 ORDER BY created_at DESC");
    $n_int = mysqli_num_rows($intercambios);
?>
<div class="card" style="margin-top:20px;">
    <div class="card-header" style="justify-content:space-between;align-items:center;">
        <span class="card-title">Fotos de Campo (<?= $n_int ?>)</span>
        <span style="font-size:11px;color:var(--text-muted);font-style:italic;">Subidas desde la app móvil — solo lectura</span>
    </div>
    <?php if ($n_int === 0): ?>
    <div style="padding:32px;text-align:center;color:var(--text-muted);font-size:13px;">
        El operador no ha subido archivos de intercambio para este movimiento.
    </div>
    <?php else: ?>
    <div style="padding:16px 20px;display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;">
        <?php while ($arch = mysqli_fetch_assoc($intercambios)):
            $ext    = strtolower(pathinfo($arch['nombre_archivo'] ?? '', PATHINFO_EXTENSION));
            $es_img = in_array($ext, ['jpg','jpeg','png','webp','heic']);
        ?>
        <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden;">
            <?php if ($es_img): ?>
            <a href="<?= htmlspecialchars($arch['ruta']) ?>" target="_blank" rel="noopener">
                <img src="<?= htmlspecialchars($arch['ruta']) ?>"
                     style="width:100%;height:140px;object-fit:cover;display:block;"
                     alt="Intercambio"
                     onerror="this.style.display='none';this.nextSibling.style.display='flex'">
                <div style="display:none;height:140px;align-items:center;justify-content:center;background:#f5f5f5;font-size:12px;color:var(--text-muted);">No disponible</div>
            </a>
            <?php else: ?>
            <a href="<?= htmlspecialchars($arch['ruta']) ?>" target="_blank" rel="noopener"
               style="display:flex;align-items:center;justify-content:center;height:100px;background:#fff8f8;text-decoration:none;">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </a>
            <?php endif; ?>
            <div style="padding:8px 10px;font-size:11px;border-top:1px solid var(--border);background:var(--surface);">
                <div style="font-weight:600;color:var(--navy);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                     title="<?= htmlspecialchars($arch['nombre_orig'] ?? '') ?>">
                    <?= htmlspecialchars($arch['notas'] ?: ($arch['nombre_orig'] ?: $arch['nombre_archivo'])) ?>
                </div>
                <div style="color:var(--text-muted);margin-top:3px;">
                    <?= htmlspecialchars($arch['usuario_nombre'] ?? '—') ?><br>
                    <?= date('d/m/Y H:i', strtotime($arch['created_at'])) ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
