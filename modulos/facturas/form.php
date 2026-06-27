<?php
// /TMS/modulos/facturas/form.php
// El formulario cambia dinámicamente según el tipo del agente seleccionado:
//   individual → selección de 1 movimiento sin facturar
//   grupal     → selección múltiple de movimientos sin facturar (checkboxes)
//   factoraje  → subida de archivo PDF/imagen de la factura del agente

$id   = intval($_GET['id'] ?? 0);
$edit = $id > 0;
$pageTitle    = $edit ? 'Editar Factura' : 'Nueva Factura';
$activeModule = 'facturas';
require_once __DIR__ . '/../../includes/layout.php';

// Catálogos
$agentes_res = mysqli_query($conn, "SELECT id, nombre, tipo FROM agentes WHERE activo=1 ORDER BY nombre");
$agentes_arr = [];
while ($a = mysqli_fetch_assoc($agentes_res)) $agentes_arr[$a['id']] = $a;

$data = [
    'folio'        => '',
    'agente_id'    => '',
    'tipo_factura' => 'individual',
    'monto'        => '',
    'status'       => 'borrador',
    'fecha_emision'=> date('Y-m-d'),
    'fecha_vence'  => '',
    'fecha_pago'   => '',
    'notas'        => '',
];
$movs_asignados = []; // IDs de movimientos ya en esta factura
$msg = ''; $tipo_msg = '';

if ($edit) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM facturas WHERE id=$id AND activo=1"));
    if (!$row) { header('Location: index.php'); exit; }
    $data = array_merge($data, $row);
    // Cargar movimientos vinculados
    $rm = mysqli_query($conn, "SELECT movimiento_id FROM facturas_movimientos WHERE factura_id=$id AND activo=1");
    while ($r = mysqli_fetch_assoc($rm)) $movs_asignados[] = $r['movimiento_id'];
}

// Autogenerar folio si es nuevo (misma lógica que siguienteFolioFactura en api.php)
if (!$edit && empty($data['folio'])) {
    $res_folio = mysqli_query($conn,
        "SELECT MAX(CAST(SUBSTRING(folio, 5) AS UNSIGNED)) AS max_num
         FROM facturas WHERE folio REGEXP '^FAC-[0-9]+'");
    $num_folio = intval(mysqli_fetch_assoc($res_folio)['max_num'] ?? 0) + 1;
    $data['folio'] = 'FAC-' . str_pad($num_folio, 5, '0', STR_PAD_LEFT);
}

// ─── PROCESAR POST ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['folio']         = clean($conn, $_POST['folio']         ?? '');
    $data['agente_id']     = intval($_POST['agente_id']     ?? 0);
    $data['tipo_factura']  = clean($conn, $_POST['tipo_factura']  ?? 'individual');
    $data['monto']         = floatval($_POST['monto']       ?? 0);
    $data['status']        = clean($conn, $_POST['status']        ?? 'borrador');
    $data['fecha_emision'] = clean($conn, $_POST['fecha_emision'] ?? '');
    $data['fecha_vence']   = clean($conn, $_POST['fecha_vence']   ?? '');
    $data['fecha_pago']    = clean($conn, $_POST['fecha_pago']    ?? '');
    $data['notas']         = clean($conn, $_POST['notas']         ?? '');

    $movs_post = array_map('intval', $_POST['movimientos'] ?? []);
    if (isset($_POST['movimiento_id']) && intval($_POST['movimiento_id'])) {
        $movs_post = [intval($_POST['movimiento_id'])];
    }

    // Subida de archivo factoraje
    $archivo_factoraje = $data['archivo_factoraje'] ?? '';
    if ($data['tipo_factura'] === 'factoraje' && isset($_FILES['archivo_factoraje']) && $_FILES['archivo_factoraje']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['archivo_factoraje'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf','jpg','jpeg','png']) && $file['size'] <= 10*1024*1024) {
            $dir = $_SERVER['DOCUMENT_ROOT'] . "/TMS/uploads/facturas/";
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $nf  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/','_',$file['name']);
            if (move_uploaded_file($file['tmp_name'], $dir.$nf)) {
                $archivo_factoraje = "/TMS/uploads/facturas/$nf";
            }
        }
    }

    if (empty($data['folio'])) {
        $msg = 'El folio es obligatorio.'; $tipo_msg = 'danger';
    } elseif (!$edit && $data['tipo_factura'] === 'factoraje' && empty($archivo_factoraje)) {
        $msg = 'Para factoraje debes subir el archivo de factura del agente.'; $tipo_msg = 'danger';
    } elseif (mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM facturas WHERE folio='{$data['folio']}' AND activo=1" .
            ($edit ? " AND id != $id" : "")))) {
        $msg = "El folio «{$data['folio']}» ya está en uso por otra factura activa."; $tipo_msg = 'danger';
    } else {
        $ag  = $data['agente_id'] ?: 'NULL';
        $fe  = $data['fecha_emision'] ? "'{$data['fecha_emision']}'" : 'NULL';
        $fv  = $data['fecha_vence']   ? "'{$data['fecha_vence']}'"   : 'NULL';
        $fp  = $data['fecha_pago']    ? "'{$data['fecha_pago']}'"    : 'NULL';
        $af  = $archivo_factoraje     ? "'$archivo_factoraje'"        : 'NULL';

        if ($edit) {
            $sql = "UPDATE facturas SET folio='{$data['folio']}', agente_id=$ag,
                tipo_factura='{$data['tipo_factura']}', monto={$data['monto']},
                status='{$data['status']}', fecha_emision=$fe, fecha_vence=$fv,
                fecha_pago=$fp, notas='{$data['notas']}', archivo_factoraje=$af
                WHERE id=$id";
        } else {
            $sql = "INSERT INTO facturas (folio,agente_id,tipo_factura,monto,status,fecha_emision,fecha_vence,fecha_pago,notas,archivo_factoraje)
                VALUES ('{$data['folio']}',$ag,'{$data['tipo_factura']}',{$data['monto']},
                '{$data['status']}',$fe,$fv,$fp,'{$data['notas']}',$af)";
        }

        try {
            if (mysqli_query($conn, $sql)) {
                $fac_id = $edit ? $id : mysqli_insert_id($conn);

                // Actualizar tabla pivote
                if (!$edit) {
                    // Verificar disponibilidad: activo, no facturado y finalizado
                    $error_mov = '';
                    foreach ($movs_post as $mid) {
                        if (!$mid) continue;
                        $chk = mysqli_fetch_assoc(mysqli_query($conn,
                            "SELECT activo, facturado, status FROM movimientos WHERE id=$mid LIMIT 1"));
                        if (!$chk || !intval($chk['activo']) || intval($chk['facturado']) || $chk['status'] !== 'finalizado') {
                            $error_mov = "El movimiento #$mid no está disponible (debe estar finalizado y sin factura previa).";
                            break;
                        }
                    }
                    if ($error_mov) {
                        mysqli_query($conn, "DELETE FROM facturas WHERE id=$fac_id");
                        $msg = $error_mov; $tipo_msg = 'danger';
                    } else {
                        foreach ($movs_post as $mid) {
                            if ($mid) mysqli_query($conn, "INSERT IGNORE INTO facturas_movimientos (factura_id,movimiento_id) VALUES ($fac_id,$mid)");
                        }
                        foreach ($movs_post as $mid) {
                            if ($mid) mysqli_query($conn, "UPDATE movimientos SET facturado=1 WHERE id=$mid");
                        }
                        header('Location: index.php'); exit;
                    }
                } else {
                    // Edición: desactivar los anteriores y reinsertar
                    mysqli_query($conn, "UPDATE facturas_movimientos SET activo=0 WHERE factura_id=$fac_id");
                    foreach ($movs_post as $mid) {
                        if ($mid) mysqli_query($conn,
                            "INSERT INTO facturas_movimientos (factura_id,movimiento_id,activo)
                             VALUES ($fac_id,$mid,1)
                             ON DUPLICATE KEY UPDATE activo=1");
                    }
                    // Marcar movimientos como facturados
                    foreach ($movs_post as $mid) {
                        if ($mid) mysqli_query($conn, "UPDATE movimientos SET facturado=1 WHERE id=$mid");
                    }
                    header('Location: index.php'); exit;
                }
            } else {
                $msg = 'Error: ' . mysqli_error($conn); $tipo_msg = 'danger';
            }
        } catch (mysqli_sql_exception $e) {
            $msg = $e->getCode() === 1062
                ? "El folio '{$data['folio']}' ya existe. Usa otro folio."
                : 'Error de base de datos: ' . $e->getMessage();
            $tipo_msg = 'danger';
        }
    }
}

// Movimientos sin facturar del agente seleccionado (para el selector AJAX)
// También preparamos todos los movimientos disponibles por agente en JSON
$movs_por_agente = [];
$res_movs = mysqli_query($conn,
    "SELECT m.id, m.agente_id, m.fecha, m.origen, m.destino, m.num_caja, m.referencia
     FROM movimientos m
     WHERE m.activo=1 AND m.facturado=0 AND m.status='finalizado'
     ORDER BY m.fecha DESC");
while ($mv = mysqli_fetch_assoc($res_movs)) {
    $movs_por_agente[$mv['agente_id']][] = $mv;
}
// Incluir también los ya asignados a ESTA factura (para edición)
if ($edit && $movs_asignados) {
    $ids_str = implode(',', $movs_asignados);
    $res_edit = mysqli_query($conn,
        "SELECT m.id, m.agente_id, m.fecha, m.origen, m.destino, m.num_caja, m.referencia
         FROM movimientos m WHERE m.id IN($ids_str) AND m.activo=1");
    while ($mv = mysqli_fetch_assoc($res_edit)) {
        $aid = $mv['agente_id'];
        $existe = false;
        if (isset($movs_por_agente[$aid])) {
            foreach ($movs_por_agente[$aid] as $em) { if ($em['id']==$mv['id']) { $existe=true; break; } }
        }
        if (!$existe) $movs_por_agente[$aid][] = $mv;
    }
}
?>

<div class="page-header">
    <div>
        <div class="page-title"><?= $pageTitle ?></div>
        <div class="page-subtitle">
            El formulario cambia según el tipo del agente seleccionado
        </div>
    </div>
    <a href="index.php" class="btn btn-outline">← Regresar</a>
</div>

<?php if ($msg): ?><div class="alert alert-<?= $tipo_msg ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<!-- Leyenda de tipos -->
<div style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;">
    <div style="display:flex;align-items:center;gap:8px;padding:10px 16px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius-sm);flex:1;min-width:180px;">
        <span style="width:10px;height:10px;border-radius:50%;background:var(--info);flex-shrink:0;"></span>
        <div>
            <div style="font-size:12px;font-weight:600;color:var(--navy);">Individual</div>
            <div style="font-size:11px;color:var(--text-muted);">Una factura por cada movimiento</div>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:8px;padding:10px 16px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius-sm);flex:1;min-width:180px;">
        <span style="width:10px;height:10px;border-radius:50%;background:var(--accent);flex-shrink:0;"></span>
        <div>
            <div style="font-size:12px;font-weight:600;color:var(--navy);">Grupal</div>
            <div style="font-size:11px;color:var(--text-muted);">Factura consolidada de varios movimientos</div>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:8px;padding:10px 16px;background:var(--white);border:1px solid var(--border);border-radius:var(--radius-sm);flex:1;min-width:180px;">
        <span style="width:10px;height:10px;border-radius:50%;background:var(--text-muted);flex-shrink:0;"></span>
        <div>
            <div style="font-size:12px;font-weight:600;color:var(--navy);">Factoraje</div>
            <div style="font-size:11px;color:var(--text-muted);">El agente emite su propia factura</div>
        </div>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" id="formFactura">

<!-- Sección 1: Agente -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Agente y Tipo de Factura</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Agente *</label>
            <select name="agente_id" id="sel_agente" onchange="onAgenteChange(this)" required>
                <option value="">— Seleccionar agente —</option>
                <?php foreach ($agentes_arr as $a): ?>
                <option value="<?= $a['id'] ?>"
                    data-tipo="<?= $a['tipo'] ?>"
                    <?= $data['agente_id']==$a['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($a['nombre']) ?>
                    — <?php
                        $tl=['individual'=>'Individual','grupal'=>'Grupal','factoria'=>'Factoraje'];
                        echo $tl[$a['tipo']]??$a['tipo'];
                    ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Tipo de Factura (detectado automáticamente)</label>
            <div id="tipo_display" style="display:flex;align-items:center;gap:10px;height:41px;">
                <span id="tipo_badge" class="badge badge-secondary">—</span>
                <span id="tipo_desc" style="font-size:12px;color:var(--text-muted);"></span>
            </div>
            <input type="hidden" name="tipo_factura" id="tipo_factura_hidden" value="<?= htmlspecialchars($data['tipo_factura']) ?>">
        </div>
    </div>
</div>

<!-- Sección 2: Movimientos — cambia según tipo -->

<!-- INDIVIDUAL: 1 movimiento -->
<div id="sec_individual" class="card" style="margin-bottom:16px;display:none;">
    <div class="card-header">
        <span class="card-title">Movimiento a Facturar</span>
        <span class="badge badge-info">1 movimiento por factura</span>
    </div>
    <div class="form-group">
        <label>Seleccionar Movimiento *</label>
        <select name="movimiento_id" id="sel_mov_individual">
            <option value="">— Primero selecciona un agente —</option>
        </select>
        <div class="form-hint">Solo se muestran movimientos finalizados sin facturar de este agente.</div>
    </div>
</div>

<!-- GRUPAL: N movimientos con checkboxes -->
<div id="sec_grupal" class="card" style="margin-bottom:16px;display:none;">
    <div class="card-header">
        <span class="card-title">Movimientos a Consolidar</span>
        <span class="badge badge-warning">Selecciona uno o más</span>
    </div>
    <div id="lista_movs_grupal" style="display:flex;flex-direction:column;gap:8px;">
        <p style="color:var(--text-muted);font-size:14px;">Primero selecciona un agente.</p>
    </div>
    <div id="subtotal_grupal" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);display:none;">
        <span style="font-size:13px;color:var(--text-muted);">Movimientos seleccionados: </span>
        <strong id="cnt_sel">0</strong>
    </div>
</div>

<!-- FACTORAJE: Subir archivo -->
<div id="sec_factoraje" class="card" style="margin-bottom:16px;display:none;">
    <div class="card-header">
        <span class="card-title">Factura del Agente</span>
        <span class="badge badge-secondary">El agente emite la factura</span>
    </div>
    <?php if ($edit && !empty($data['archivo_factoraje'])): ?>
    <div class="alert alert-info" style="margin-bottom:14px;">
        Archivo actual:
        <a href="<?= htmlspecialchars($data['archivo_factoraje']) ?>" target="_blank" style="font-weight:600;">Ver factura adjunta</a>
        — sube un nuevo archivo para reemplazarlo.
    </div>
    <?php endif; ?>
    <div class="form-group" style="margin-bottom:14px;">
        <label>Archivo de Factura (PDF, JPG, PNG — máx. 10 MB)</label>
        <input type="file" name="archivo_factoraje" accept=".pdf,.jpg,.jpeg,.png"
               style="padding:8px;border:1px dashed var(--border-dark);border-radius:var(--radius-sm);background:#FAFAF8;width:100%;">
        <div class="form-hint">Sube la factura que el agente emitió. Formatos: PDF, JPG, PNG.</div>
    </div>
    <!-- También mostrar movimientos relacionados (opcional en factoraje) -->
    <div style="margin-top:4px;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;text-transform:none;letter-spacing:0;">
            <input type="checkbox" id="chk_movs_factoraje" style="accent-color:var(--navy-mid);"
                   onchange="document.getElementById('sec_movs_factoraje').style.display=this.checked?'block':'none'">
            <span>Vincular movimientos a esta factura (opcional)</span>
        </label>
    </div>
    <div id="sec_movs_factoraje" style="display:none;margin-top:12px;">
        <div id="lista_movs_factoraje" style="display:flex;flex-direction:column;gap:8px;">
            <p style="color:var(--text-muted);font-size:14px;">Primero selecciona un agente.</p>
        </div>
    </div>
</div>

<!-- Sección 3: Datos de la factura -->
<div class="card" style="margin-bottom:16px;">
    <div class="card-header"><span class="card-title">Datos de la Factura</span></div>
    <div class="form-grid">
        <div class="form-group">
            <label>Folio *</label>
            <input type="text" name="folio" value="<?= htmlspecialchars($data['folio']) ?>"
                   required style="font-family:monospace;font-size:15px;">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status">
                <?php foreach (['borrador'=>'Borrador','asignada'=>'Asignada','en_proceso'=>'En Proceso','pagada'=>'Pagada','cancelada'=>'Cancelada'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $data['status']===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Monto ($)</label>
            <input type="number" name="monto" step="0.01" min="0"
                   value="<?= htmlspecialchars($data['monto']) ?>" placeholder="0.00" id="inp_monto">
        </div>
        <div class="form-group">
            <label>Fecha de Emisión</label>
            <input type="date" name="fecha_emision" value="<?= htmlspecialchars($data['fecha_emision']) ?>">
        </div>
        <div class="form-group">
            <label>Fecha de Vencimiento</label>
            <input type="date" name="fecha_vence" value="<?= htmlspecialchars($data['fecha_vence']??'') ?>">
        </div>
        <div class="form-group">
            <label>Fecha de Pago</label>
            <input type="date" name="fecha_pago" value="<?= htmlspecialchars($data['fecha_pago']??'') ?>">
        </div>
        <div class="form-group full">
            <label>Notas</label>
            <textarea name="notas" rows="3" placeholder="Observaciones, términos, etc..."><?= htmlspecialchars($data['notas']??'') ?></textarea>
        </div>
    </div>
</div>

<div style="display:flex;gap:10px;justify-content:flex-end;flex-wrap:wrap;">
    <a href="index.php" class="btn btn-outline">Cancelar</a>
    <button type="submit" class="btn btn-accent">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/></svg>
        Guardar Factura
    </button>
</div>

</form>

<script>
// Datos de movimientos por agente (inyectados desde PHP)
const movsData = <?= json_encode($movs_por_agente) ?>;
const movsAsignados = <?= json_encode($movs_asignados) ?>;
const tipoDescMap = {
    individual: 'Una factura por movimiento',
    grupal:     'Factura consolidada de varios movimientos',
    factoraje:  'El agente emite su propia factura'
};
const tipoBadge = {
    individual: 'badge-info',
    grupal:     'badge-warning',
    factoraje:  'badge-secondary'
};
const tipoLabel = {
    individual: 'Individual',
    grupal:     'Grupal',
    factoraje:  'Factoraje'
};

function onAgenteChange(sel) {
    const opt    = sel.options[sel.selectedIndex];
    const agId   = parseInt(sel.value) || 0;
    const tipoAg = opt.dataset.tipo || '';

    // Mapear tipo agente → tipo factura
    const tipoFac = tipoAg === 'factoria' ? 'factoraje' : tipoAg;
    document.getElementById('tipo_factura_hidden').value = tipoFac;

    // Badge de tipo
    const badge = document.getElementById('tipo_badge');
    const desc  = document.getElementById('tipo_desc');
    badge.className = 'badge ' + (tipoBadge[tipoFac] || 'badge-secondary');
    badge.textContent = tipoLabel[tipoFac] || '—';
    desc.textContent  = tipoDescMap[tipoFac] || '';

    // Mostrar sección correcta
    document.getElementById('sec_individual').style.display = tipoFac==='individual' ? '' : 'none';
    document.getElementById('sec_grupal').style.display     = tipoFac==='grupal'     ? '' : 'none';
    document.getElementById('sec_factoraje').style.display  = tipoFac==='factoraje'  ? '' : 'none';

    // Poblar movimientos
    const movs = movsData[agId] || [];
    renderMovsIndividual(movs);
    renderMovsGrupal(movs);
    renderMovsFactoraje(movs);
}

function fmtMov(m) {
    let lbl = (m.fecha ? m.fecha.substring(0,10) : '') + ' — ' + (m.origen||'') + ' → ' + (m.destino||'');
    if (m.num_caja)  lbl += ' (Caja: ' + m.num_caja + ')';
    if (m.referencia) lbl += ' · ' + m.referencia;
    return lbl;
}

function renderMovsIndividual(movs) {
    const sel = document.getElementById('sel_mov_individual');
    sel.innerHTML = '<option value="">— Seleccionar movimiento —</option>';
    movs.forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.id;
        opt.textContent = fmtMov(m);
        if (movsAsignados.includes(parseInt(m.id))) opt.selected = true;
        sel.appendChild(opt);
    });
    if (!movs.length) sel.innerHTML = '<option value="">Sin movimientos disponibles para este agente</option>';
}

function renderMovsGrupal(movs) {
    const cont = document.getElementById('lista_movs_grupal');
    const sub  = document.getElementById('subtotal_grupal');
    if (!movs.length) {
        cont.innerHTML = '<p style="color:var(--text-muted);font-size:14px;">No hay movimientos sin facturar para este agente.</p>';
        sub.style.display = 'none'; return;
    }
    cont.innerHTML = '';
    sub.style.display = '';
    movs.forEach(m => {
        const chk   = movsAsignados.includes(parseInt(m.id));
        const div   = document.createElement('div');
        div.style.cssText = 'display:flex;align-items:flex-start;gap:10px;padding:10px 14px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;';
        div.innerHTML = `
            <input type="checkbox" name="movimientos[]" value="${m.id}"
                   id="mov_${m.id}" ${chk?'checked':''}
                   onchange="updateCntSel()"
                   style="margin-top:2px;accent-color:var(--navy-mid);width:16px;height:16px;flex-shrink:0;">
            <label for="mov_${m.id}" style="cursor:pointer;font-size:13px;line-height:1.5;">
                <strong>${m.origen||'?'} → ${m.destino||'?'}</strong><br>
                <span style="color:var(--text-muted);">${m.fecha||''} ${m.num_caja?'· Caja '+m.num_caja:''} ${m.referencia?'· Ref: '+m.referencia:''}</span>
            </label>`;
        cont.appendChild(div);
    });
    updateCntSel();
}

function renderMovsFactoraje(movs) {
    const cont = document.getElementById('lista_movs_factoraje');
    if (!movs.length) { cont.innerHTML = '<p style="color:var(--text-muted);font-size:14px;">Sin movimientos disponibles.</p>'; return; }
    cont.innerHTML = '';
    movs.forEach(m => {
        const chk = movsAsignados.includes(parseInt(m.id));
        const div = document.createElement('div');
        div.style.cssText = 'display:flex;align-items:flex-start;gap:10px;padding:10px 14px;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);';
        div.innerHTML = `
            <input type="checkbox" name="movimientos[]" value="${m.id}"
                   id="movf_${m.id}" ${chk?'checked':''}
                   style="margin-top:2px;accent-color:var(--navy-mid);width:16px;height:16px;flex-shrink:0;">
            <label for="movf_${m.id}" style="cursor:pointer;font-size:13px;line-height:1.5;">
                <strong>${m.origen||'?'} → ${m.destino||'?'}</strong><br>
                <span style="color:var(--text-muted);">${m.fecha||''} ${m.num_caja?'· Caja '+m.num_caja:''}</span>
            </label>`;
        cont.appendChild(div);
    });
}

function updateCntSel() {
    const cnt = document.querySelectorAll('#lista_movs_grupal input[type=checkbox]:checked').length;
    document.getElementById('cnt_sel').textContent = cnt;
}

// Inicializar si es edición
window.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('sel_agente');
    if (sel.value) onAgenteChange(sel);
});
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
