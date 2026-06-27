<?php
// /TMS/modulos/unidades/api.php
// Endpoint AJAX único para el módulo de Unidades
// Retorna siempre JSON

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';
verificarSesion();

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'];
$action = $method === 'GET'
    ? clean($conn, $_GET['action']  ?? 'list')
    : clean($conn, $_POST['action'] ?? 'save');

// ══════════════════════════════════════════════════════════════
//  GET: LISTAR
// ══════════════════════════════════════════════════════════════
if ($method === 'GET' && $action === 'list') {
    $q          = clean($conn, $_GET['q']          ?? '');
    $status     = clean($conn, $_GET['status']     ?? '');
    $eliminados = ($_GET['eliminados'] ?? '0') === '1';

    $where = $eliminados ? "WHERE 1" : "WHERE activo = 1";
    if ($status) $where .= " AND status = '$status'";
    if ($q)      $where .= " AND (numero LIKE '%$q%' OR marca LIKE '%$q%' OR modelo LIKE '%$q%' OR placas LIKE '%$q%' OR vin LIKE '%$q%')";

    $res  = mysqli_query($conn, "SELECT * FROM unidades $where ORDER BY activo DESC, numero ASC");
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    echo json_encode(['success' => true, 'rows' => $rows]);
    exit;
}

// ══════════════════════════════════════════════════════════════
//  GET: OBTENER UNO (para editar)
// ══════════════════════════════════════════════════════════════
if ($method === 'GET' && $action === 'get') {
    $id  = intval($_GET['id'] ?? 0);
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM unidades WHERE id=$id LIMIT 1"));
    if ($row) echo json_encode(['success' => true, 'row' => $row]);
    else      echo json_encode(['success' => false, 'message' => 'Unidad no encontrada.']);
    exit;
}

// ══════════════════════════════════════════════════════════════
//  GET: ARCHIVOS (HTML renderizado para el modal)
// ══════════════════════════════════════════════════════════════
if ($method === 'GET' && $action === 'archivos') {
    $id     = intval($_GET['id'] ?? 0);
    $unidad = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM unidades WHERE id=$id LIMIT 1"));
    if (!$unidad) { echo json_encode(['success'=>false,'html'=>'<p>Unidad no encontrada.</p>']); exit; }

    $puede_subir    = puedo('unidades','crear');
    $puede_eliminar = puedo('unidades','eliminar');

    $archivos  = [];
    $res_arch  = mysqli_query($conn, "SELECT * FROM unidades_archivos WHERE unidad_id=$id ORDER BY activo DESC, created_at DESC");
    while ($a = mysqli_fetch_assoc($res_arch)) $archivos[] = $a;

    $tipo_labels = ['aseguranza'=>'Aseguranza','titulo'=>'Título','foto'=>'Foto','mantenimiento'=>'Mantenimiento','otro'=>'Otro'];
    $tipo_badges = ['aseguranza'=>'badge-info','titulo'=>'badge-success','foto'=>'badge-secondary','mantenimiento'=>'badge-warning','otro'=>'badge-secondary'];

    ob_start();
    ?>
    <?php if ($puede_subir): ?>
    <div style="margin-bottom:18px;padding-bottom:18px;border-bottom:1px solid var(--border);">
        <div style="font-size:13px;font-weight:600;color:var(--navy);margin-bottom:10px;">Subir Archivo</div>
        <form id="form-upload-<?= $id ?>" onsubmit="subirArchivo(<?= $id ?>); return false;">
            <div class="form-grid" style="margin-bottom:10px;">
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo_archivo">
                        <?php foreach ($tipo_labels as $v=>$l): ?>
                        <option value="<?= $v ?>"><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Archivo (PDF, JPG, PNG — máx 10 MB)</label>
                    <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png,.webp" required
                           style="padding:7px;border:1px dashed var(--border-dark);border-radius:var(--radius-sm);font-size:13px;width:100%;">
                </div>
            </div>
            <button type="submit" id="btn-subir-<?= $id ?>" class="btn btn-primary btn-sm">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>
                Subir Archivo
            </button>
        </form>
    </div>
    <?php endif; ?>

    <div style="font-size:13px;font-weight:600;color:var(--navy);margin-bottom:10px;">
        Documentos
        <span class="badge badge-info" style="margin-left:6px;"><?= count(array_filter($archivos, fn($a)=>$a['activo'])) ?> activos</span>
        <?php $eliminados_count = count(array_filter($archivos, fn($a)=>!$a['activo'])); ?>
        <?php if ($eliminados_count): ?>
        <span class="badge badge-secondary" style="margin-left:4px;"><?= $eliminados_count ?> eliminados</span>
        <?php endif; ?>
    </div>

    <?php if (empty($archivos)): ?>
    <p style="color:var(--text-muted);font-size:13px;text-align:center;padding:20px 0;">Sin archivos subidos.</p>
    <?php else: ?>
    <div class="file-list">
        <?php foreach ($archivos as $a):
            $eliminado_arch = !$a['activo'];
            $es_img = in_array(strtolower(pathinfo($a['nombre_archivo']??'', PATHINFO_EXTENSION)), ['jpg','jpeg','png','webp']);
        ?>
        <div class="file-item" style="<?= $eliminado_arch ? 'opacity:.5;background:var(--danger-bg);' : '' ?>">
            <?php if ($es_img): ?>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--navy-mid)" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            <?php else: ?>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <?php endif; ?>
            <div style="flex:1;min-width:0;">
                <div class="file-item-name"><?= htmlspecialchars($a['nombre_orig']??$a['nombre_archivo']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);">
                    <?= date('d/m/Y H:i', strtotime($a['created_at'])) ?>
                    <?= $eliminado_arch ? ' · <span style="color:var(--danger);">Eliminado</span>' : '' ?>
                </div>
            </div>
            <span class="badge <?= $tipo_badges[$a['tipo']] ?? 'badge-secondary' ?>"><?= $tipo_labels[$a['tipo']] ?? $a['tipo'] ?></span>
            <?php if (!$eliminado_arch): ?>
                <a href="<?= htmlspecialchars($a['ruta']) ?>" target="_blank" class="btn btn-outline btn-sm btn-icon" title="Ver">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </a>
                <?php if ($puede_eliminar): ?>
                <button onclick="eliminarArchivo(<?= $a['id'] ?>, <?= $id ?>)" class="btn btn-danger btn-sm btn-icon" title="Eliminar">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                </button>
                <?php endif; ?>
            <?php elseif ($puede_eliminar): ?>
                <button onclick="restaurarArchivo(<?= $a['id'] ?>, <?= $id ?>)" class="btn btn-success btn-sm" style="font-size:12px;gap:4px;">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4"/></svg>
                    Restaurar
                </button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php
    $html = ob_get_clean();
    echo json_encode(['success'=>true, 'html'=>$html]);
    exit;
}

// ══════════════════════════════════════════════════════════════
//  POST: GUARDAR (crear o editar)
// ══════════════════════════════════════════════════════════════
if ($method === 'POST' && ($action === 'save' || !$action)) {
    $id     = intval($_POST['id'] ?? 0);
    $editar = $id > 0;

    if ($editar && !puedo('unidades','editar'))  jsonResponse(false, 'Sin permiso para editar.');
    if (!$editar && !puedo('unidades','crear'))  jsonResponse(false, 'Sin permiso para crear.');

    $numero = clean($conn, $_POST['numero'] ?? '');
    $marca  = clean($conn, $_POST['marca']  ?? '');
    $modelo = clean($conn, $_POST['modelo'] ?? '');
    $anio   = intval($_POST['anio']   ?? 0);
    $color  = clean($conn, $_POST['color']  ?? '');
    $placas = clean($conn, $_POST['placas'] ?? '');
    $vin    = clean($conn, $_POST['vin']    ?? '');
    $notas  = clean($conn, $_POST['notas']  ?? '');
    $status = clean($conn, $_POST['status'] ?? 'activa');

    if (!$numero) jsonResponse(false, 'El número de unidad es obligatorio.');

    $antes = $editar ? obtenerAntes($conn, 'unidades', $id) : null;

    if ($editar) {
        mysqli_query($conn,
            "UPDATE unidades SET numero='$numero', marca='$marca', modelo='$modelo',
             anio=" . ($anio ?: 'NULL') . ", color='$color', placas='$placas', vin='$vin',
             notas='$notas', status='$status' WHERE id=$id");
        $despues = obtenerAntes($conn, 'unidades', $id);
        $desc    = describirCambios($antes, $despues);
        registrarBitacora($conn, 'unidades', 'editar', 'unidades', $id, "Editó unidad $numero: $desc", $antes, $despues);
        jsonResponse(true, "Unidad $numero actualizada.");
    } else {
        $dup = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM unidades WHERE numero='$numero' AND activo=1 LIMIT 1"));
        if ($dup) jsonResponse(false, "Ya existe una unidad activa con el número '$numero'.");
        mysqli_query($conn,
            "INSERT INTO unidades (numero, marca, modelo, anio, color, placas, vin, notas, status)
             VALUES ('$numero','$marca','$modelo'," . ($anio ?: 'NULL') . ",'$color','$placas','$vin','$notas','$status')");
        $new_id  = mysqli_insert_id($conn);
        $despues = obtenerAntes($conn, 'unidades', $new_id);
        registrarBitacora($conn, 'unidades', 'crear', 'unidades', $new_id, "Creó unidad $numero", null, $despues);
        jsonResponse(true, "Unidad $numero agregada a la flota.", ['id' => $new_id]);
    }
}

// ══════════════════════════════════════════════════════════════
//  POST: ELIMINAR (lógico)
// ══════════════════════════════════════════════════════════════
if ($method === 'POST' && $action === 'delete') {
    if (!puedo('unidades','eliminar')) jsonResponse(false, 'Sin permiso.');
    $id     = intval($_POST['id'] ?? 0);
    $antes  = obtenerAntes($conn, 'unidades', $id);
    $uid    = intval($_SESSION['usuario_id'] ?? 0);
    mysqli_query($conn, "UPDATE unidades SET activo=0, deleted_at=NOW(), deleted_by=$uid WHERE id=$id");
    registrarBitacora($conn, 'unidades', 'eliminar', 'unidades', $id,
        "Eliminó unidad {$antes['numero']}", $antes, null);
    jsonResponse(true, "Unidad eliminada. Puedes restaurarla desde «Ver eliminados».");
}

// ══════════════════════════════════════════════════════════════
//  POST: RESTAURAR
// ══════════════════════════════════════════════════════════════
if ($method === 'POST' && $action === 'restaurar') {
    if (!puedo('unidades','eliminar')) jsonResponse(false, 'Sin permiso.');
    $id    = intval($_POST['id'] ?? 0);
    $antes = obtenerAntes($conn, 'unidades', $id);
    mysqli_query($conn, "UPDATE unidades SET activo=1, deleted_at=NULL, deleted_by=NULL WHERE id=$id");
    registrarBitacora($conn, 'unidades', 'restaurar', 'unidades', $id,
        "Restauró unidad {$antes['numero']}", $antes, obtenerAntes($conn,'unidades',$id));
    jsonResponse(true, "Unidad {$antes['numero']} restaurada.");
}

// ══════════════════════════════════════════════════════════════
//  POST: SUBIR ARCHIVO
// ══════════════════════════════════════════════════════════════
if ($method === 'POST' && $action === 'subir_archivo') {
    if (!puedo('unidades','crear')) jsonResponse(false, 'Sin permiso.');
    $id        = intval($_POST['unidad_id'] ?? 0);
    $tipo_arch = clean($conn, $_POST['tipo_archivo'] ?? 'otro');
    $file      = $_FILES['archivo'] ?? null;

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) jsonResponse(false, 'Error al subir el archivo.');
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf','jpg','jpeg','png','webp'];
    if (!in_array($ext, $allowed)) jsonResponse(false, 'Formato no permitido. Solo PDF, JPG, PNG.');
    if ($file['size'] > 10 * 1024 * 1024) jsonResponse(false, 'El archivo excede 10 MB.');

    $dir = $_SERVER['DOCUMENT_ROOT'] . "/TMS/uploads/unidades/$id/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $nombre_arch = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $ruta        = "/TMS/uploads/unidades/$id/$nombre_arch";

    if (!move_uploaded_file($file['tmp_name'], $dir . $nombre_arch))
        jsonResponse(false, 'No se pudo guardar el archivo.');

    $nom = clean($conn, $file['name']);
    mysqli_query($conn,
        "INSERT INTO unidades_archivos (unidad_id, tipo, nombre_orig, nombre_archivo, ruta)
         VALUES ($id, '$tipo_arch', '$nom', '$nombre_arch', '$ruta')");
    $arch_id = mysqli_insert_id($conn);
    registrarBitacora($conn, 'unidades', 'subir_archivo', 'unidades_archivos', $arch_id,
        "Subió archivo «$nom» (tipo: $tipo_arch) a unidad ID $id");
    jsonResponse(true, 'Archivo subido correctamente.');
}

// ══════════════════════════════════════════════════════════════
//  POST: ELIMINAR ARCHIVO (lógico)
// ══════════════════════════════════════════════════════════════
if ($method === 'POST' && $action === 'eliminar_archivo') {
    if (!puedo('unidades','eliminar')) jsonResponse(false, 'Sin permiso.');
    $arch_id  = intval($_POST['arch_id']  ?? 0);
    $unidad_id= intval($_POST['unidad_id']?? 0);
    $uid      = intval($_SESSION['usuario_id'] ?? 0);
    $arch     = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM unidades_archivos WHERE id=$arch_id AND unidad_id=$unidad_id"));
    if (!$arch) jsonResponse(false, 'Archivo no encontrado.');
    mysqli_query($conn,
        "UPDATE unidades_archivos SET activo=0, deleted_at=NOW(), deleted_by=$uid WHERE id=$arch_id");
    registrarBitacora($conn, 'unidades', 'eliminar_archivo', 'unidades_archivos', $arch_id,
        "Eliminó archivo «{$arch['nombre_orig']}» de unidad ID $unidad_id", $arch, null);
    jsonResponse(true, 'Archivo eliminado. Puedes restaurarlo.');
}

// ══════════════════════════════════════════════════════════════
//  POST: RESTAURAR ARCHIVO
// ══════════════════════════════════════════════════════════════
if ($method === 'POST' && $action === 'restaurar_archivo') {
    if (!puedo('unidades','eliminar')) jsonResponse(false, 'Sin permiso.');
    $arch_id   = intval($_POST['arch_id']   ?? 0);
    $unidad_id = intval($_POST['unidad_id'] ?? 0);
    $arch      = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM unidades_archivos WHERE id=$arch_id AND unidad_id=$unidad_id"));
    if (!$arch) jsonResponse(false, 'Archivo no encontrado.');
    mysqli_query($conn,
        "UPDATE unidades_archivos SET activo=1, deleted_at=NULL, deleted_by=NULL WHERE id=$arch_id");
    registrarBitacora($conn, 'unidades', 'restaurar', 'unidades_archivos', $arch_id,
        "Restauró archivo «{$arch['nombre_orig']}» en unidad ID $unidad_id");
    jsonResponse(true, 'Archivo restaurado.');
}

jsonResponse(false, 'Acción no reconocida.');
