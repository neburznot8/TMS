<?php
// /TMS/modulos/operadores/api.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';
verificarSesion();
header('Content-Type: application/json; charset=utf-8');

$M = $_SERVER['REQUEST_METHOD'];
$A = $M === 'GET' ? clean($conn, $_GET['action'] ?? 'list') : clean($conn, $_POST['action'] ?? 'save');

// ── LIST ──────────────────────────────────────────────────────
if ($M === 'GET' && $A === 'list') {
    $q   = clean($conn, $_GET['q'] ?? '');
    $eli = ($_GET['eliminados'] ?? '0') === '1';

    $w = $eli ? "WHERE 1=1" : "WHERE activo=1";

    if ($q) {
        $w .= " AND (
            nombre LIKE '%$q%' 
            OR licencia_num LIKE '%$q%' 
            OR telefono LIKE '%$q%' 
            OR email LIKE '%$q%'
        )";
    }

    $res = mysqli_query($conn, "
        SELECT * 
        FROM operadores 
        $w 
        ORDER BY activo DESC, nombre ASC
    ");

    if (!$res) {
        jsonResponse(false, 'Error al cargar operadores: ' . mysqli_error($conn));
    }

    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;

    echo json_encode(['success'=>true,'rows'=>$rows]);
    exit;
}

// ── GET ONE ───────────────────────────────────────────────────
if ($M === 'GET' && $A === 'get') {
    $id = intval($_GET['id'] ?? 0);

    $row = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT * 
        FROM operadores 
        WHERE id=$id 
        LIMIT 1
    "));

    if ($row && !empty($row['usuario_id'])) {
        $uid = intval($row['usuario_id']);
        $usr = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT usuario 
            FROM usuarios 
            WHERE id=$uid 
            LIMIT 1
        "));

        $row['usuario_nombre'] = $usr['usuario'] ?? '';
    } else if ($row) {
        $row['usuario_nombre'] = '';
    }

    echo json_encode($row ? ['success'=>true,'row'=>$row] : ['success'=>false,'message'=>'No encontrado.']);
    exit;
}

// ── ARCHIVOS HTML ─────────────────────────────────────────────
if ($M === 'GET' && $A === 'archivos') {
    $id  = intval($_GET['id'] ?? 0);
    $op  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM operadores WHERE id=$id LIMIT 1"));
    if (!$op) { echo json_encode(['success'=>false,'html'=>'<p>No encontrado.</p>']); exit; }

    $puede_subir    = puedo('operadores','crear');
    $puede_eliminar = puedo('operadores','eliminar');
    $arcs = mysqli_query($conn,"SELECT * FROM operadores_archivos WHERE operador_id=$id ORDER BY activo DESC, created_at DESC");
    $tipo_labels = ['licencia'=>'Licencia','medico'=>'Médico','foto'=>'Foto','otro'=>'Otro'];
    $tipo_badges = ['licencia'=>'badge-info','medico'=>'badge-success','foto'=>'badge-secondary','otro'=>'badge-secondary'];

    ob_start();
    if ($puede_subir): ?>
    <div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border);">
        <form id="form-upload-op-<?= $id ?>" onsubmit="subirArchivoOp(<?= $id ?>);return false;">
            <div class="form-grid" style="margin-bottom:10px;">
                <div class="form-group">
                    <label>Tipo</label>
                    <select name="tipo_archivo">
                        <?php foreach($tipo_labels as $v=>$l): ?><option value="<?=$v?>"><?=$l?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Archivo (PDF, JPG, PNG — máx 10MB)</label>
                    <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png,.webp" required
                           style="padding:7px;border:1px dashed var(--border-dark);border-radius:var(--radius-sm);font-size:13px;width:100%;">
                </div>
            </div>
            <button type="submit" id="btn-subir-op-<?=$id?>" class="btn btn-primary btn-sm">Subir</button>
        </form>
    </div>
    <?php endif;
    $archs = [];
    while ($a = mysqli_fetch_assoc($arcs)) $archs[] = $a;
    echo '<div class="file-list">';
    if (!$archs) echo '<p style="color:var(--text-muted);font-size:13px;text-align:center;padding:16px 0;">Sin archivos.</p>';
    foreach ($archs as $a):
        $del = !$a['activo'];
        echo '<div class="file-item" style="'.($del?'opacity:.5;background:var(--danger-bg);':'').'">';
        echo '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="'.($del?'var(--danger)':'var(--navy-mid)').'" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>';
        echo '<div style="flex:1;min-width:0;"><div class="file-item-name">'.htmlspecialchars($a['nombre_orig']??'').'</div>';
        echo '<div style="font-size:11px;color:var(--text-muted);">'.date('d/m/Y H:i',strtotime($a['created_at'])).($del?' · <span style="color:var(--danger);">Eliminado</span>':'').'</div></div>';
        echo '<span class="badge '.($tipo_badges[$a['tipo']]??'badge-secondary').'">'.$tipo_labels[$a['tipo']].'</span>';
        if (!$del) {
            echo '<a href="'.htmlspecialchars($a['ruta']).'" target="_blank" class="btn btn-outline btn-sm btn-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></a>';
            if ($puede_eliminar) echo '<button onclick="eliminarArchivoOp('.$a['id'].','.$id.')" class="btn btn-danger btn-sm btn-icon"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg></button>';
        } elseif ($puede_eliminar) {
            echo '<button onclick="restaurarArchivoOp('.$a['id'].','.$id.')" class="btn btn-success btn-sm" style="font-size:12px;">Restaurar</button>';
        }
        echo '</div>';
    endforeach;
    echo '</div>';
    $html = ob_get_clean();
    echo json_encode(['success'=>true,'html'=>$html]); exit;
}

// ── SAVE ──────────────────────────────────────────────────────
// ── SAVE ──────────────────────────────────────────────────────
if ($M === 'POST' && ($A === 'save' || !$A)) {
    $id     = intval($_POST['id'] ?? 0);
    $editar = $id > 0;

    if ($editar && !puedo('operadores','editar')) jsonResponse(false,'Sin permiso.');
    if (!$editar && !puedo('operadores','crear')) jsonResponse(false,'Sin permiso.');

    $nombre          = clean($conn,$_POST['nombre'] ?? '');
    $telefono        = clean($conn,$_POST['telefono'] ?? '');
    $email           = clean($conn,$_POST['email'] ?? '');
    $direccion       = clean($conn,$_POST['direccion'] ?? '');
    $ciudad          = clean($conn,$_POST['ciudad'] ?? '');
    $estado          = clean($conn,$_POST['estado'] ?? '');
    $licencia_num    = clean($conn,$_POST['licencia_num'] ?? '');
    $licencia_estado = clean($conn,$_POST['licencia_estado'] ?? '');
    $licencia_vence  = clean($conn,$_POST['licencia_vence'] ?? '');
    $cdl             = isset($_POST['cdl']) ? 1 : 0;
    $endorsements    = clean($conn,$_POST['endorsements'] ?? '');
    $notas           = clean($conn,$_POST['notas'] ?? '');
    $vence_sql       = $licencia_vence ? "'$licencia_vence'" : 'NULL';

    $usr_usuario  = clean($conn, $_POST['usr_usuario'] ?? '');
    $usr_password = $_POST['usr_password'] ?? '';

    if (!$nombre) jsonResponse(false,'El nombre es obligatorio.');

    $antes = $editar ? obtenerAntes($conn,'operadores',$id) : null;
    $usuario_id = null;

    if ($editar && $antes) {
        $usuario_id = !empty($antes['usuario_id']) ? intval($antes['usuario_id']) : null;
    }

    // Crear usuario nuevo si mandaron username y no hay usuario ligado
    if ($usr_usuario && !$usuario_id) {
        if (strlen($usr_password) < 6) {
            jsonResponse(false, 'La contraseña debe tener al menos 6 caracteres para crear el acceso.');
        }

        $dup = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM usuarios WHERE usuario='$usr_usuario' LIMIT 1"));
        if ($dup) jsonResponse(false, "El usuario «$usr_usuario» ya existe.");

        $hash = password_hash($usr_password, PASSWORD_DEFAULT);

        mysqli_query($conn, "
            INSERT INTO usuarios (nombre, usuario, password, rol)
            VALUES ('$nombre', '$usr_usuario', '$hash', 'operador')
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false, 'Error al crear usuario: ' . mysqli_error($conn));
        }

        $usuario_id = mysqli_insert_id($conn);

        $rolOp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM roles WHERE nombre='Operador' LIMIT 1"));
        if ($rolOp && $usuario_id) {
            mysqli_query($conn, "
                INSERT IGNORE INTO usuario_roles (usuario_id, rol_id)
                VALUES ($usuario_id, {$rolOp['id']})
            ");
        }
    }

    // Actualizar usuario existente
    if ($usr_usuario && $usuario_id) {
        $dup = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT id FROM usuarios 
            WHERE usuario='$usr_usuario' AND id != $usuario_id 
            LIMIT 1
        "));

        if ($dup) jsonResponse(false, "El usuario «$usr_usuario» ya está en uso.");

        mysqli_query($conn, "
            UPDATE usuarios 
            SET nombre='$nombre', usuario='$usr_usuario'
            WHERE id=$usuario_id
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false, 'Error al actualizar usuario: ' . mysqli_error($conn));
        }
    }

    // Cambiar contraseña
    if ($usr_password && $usuario_id) {
        if (strlen($usr_password) < 6) {
            jsonResponse(false, 'La contraseña debe tener al menos 6 caracteres.');
        }

        $hash = password_hash($usr_password, PASSWORD_DEFAULT);

        mysqli_query($conn, "
            UPDATE usuarios SET password='$hash' WHERE id=$usuario_id
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false, 'Error al cambiar contraseña: ' . mysqli_error($conn));
        }
    }

    $uid_sql = $usuario_id ? intval($usuario_id) : 'NULL';

    if ($editar) {
        mysqli_query($conn, "
            UPDATE operadores SET
                usuario_id=$uid_sql,
                nombre='$nombre',
                telefono='$telefono',
                email='$email',
                direccion='$direccion',
                ciudad='$ciudad',
                estado='$estado',
                licencia_num='$licencia_num',
                licencia_estado='$licencia_estado',
                licencia_vence=$vence_sql,
                cdl=$cdl,
                endorsements='$endorsements',
                notas='$notas'
            WHERE id=$id
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false, 'Error al actualizar operador: ' . mysqli_error($conn));
        }

        $despues = obtenerAntes($conn,'operadores',$id);
        registrarBitacora($conn,'operadores','editar','operadores',$id,
            "Editó operador $nombre", $antes, $despues);

        jsonResponse(true,"Operador $nombre actualizado.");
    } else {
        mysqli_query($conn, "
            INSERT INTO operadores (
                usuario_id, nombre, telefono, email, direccion, ciudad, estado,
                licencia_num, licencia_estado, licencia_vence, cdl, endorsements, notas
            ) VALUES (
                $uid_sql, '$nombre', '$telefono', '$email', '$direccion', '$ciudad', '$estado',
                '$licencia_num', '$licencia_estado', $vence_sql, $cdl, '$endorsements', '$notas'
            )
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false, 'Error al crear operador: ' . mysqli_error($conn));
        }

        $nid = mysqli_insert_id($conn);
        $despues = obtenerAntes($conn,'operadores',$nid);

        registrarBitacora($conn,'operadores','crear','operadores',$nid,
            "Creó operador $nombre", null, $despues);

        jsonResponse(true,"Operador $nombre registrado.",['id'=>$nid]);
    }
}


// ── DELETE ────────────────────────────────────────────────────
if ($M === 'POST' && $A === 'delete') {
    if (!puedo('operadores','eliminar')) jsonResponse(false,'Sin permiso.');

    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) jsonResponse(false,'ID inválido.');

    $antes = obtenerAntes($conn,'operadores',$id);
    if (!$antes) jsonResponse(false,'Operador no encontrado.');

    $uid_sesion = intval($_SESSION['usuario_id'] ?? 0);

    // Eliminar lógico del operador
    mysqli_query($conn, "
        UPDATE operadores 
        SET activo=0, deleted_at=NOW(), deleted_by=$uid_sesion 
        WHERE id=$id
    ");

    if (mysqli_error($conn)) {
        jsonResponse(false, 'Error al eliminar operador: ' . mysqli_error($conn));
    }

    // Si el operador tiene usuario ligado, eliminar lógico del usuario
    $usuario_id = !empty($antes['usuario_id']) ? intval($antes['usuario_id']) : 0;

    if ($usuario_id > 0) {
        mysqli_query($conn, "
            UPDATE usuarios 
            SET activo=0
            WHERE id=$usuario_id
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false, 'Operador eliminado, pero error al eliminar usuario: ' . mysqli_error($conn));
        }
    }

    registrarBitacora(
        $conn,
        'operadores',
        'eliminar',
        'operadores',
        $id,
        "Eliminó operador {$antes['nombre']}" . ($usuario_id ? " y desactivó su usuario ligado ID $usuario_id" : ""),
        $antes,
        null
    );

    jsonResponse(true, $usuario_id
        ? "Operador eliminado y usuario de acceso desactivado."
        : "Operador eliminado."
    );
}

// ── RESTAURAR ─────────────────────────────────────────────────
// ── RESTAURAR ─────────────────────────────────────────────────
if ($M === 'POST' && $A === 'restaurar') {

    if (!puedo('operadores','eliminar')) {
        jsonResponse(false,'Sin permiso.');
    }

    $id = intval($_POST['id'] ?? 0);

    $antes = obtenerAntes($conn,'operadores',$id);

    if (!$antes) {
        jsonResponse(false,'Operador no encontrado.');
    }

    // Restaurar operador
    mysqli_query($conn,"
        UPDATE operadores 
        SET activo=1, deleted_at=NULL, deleted_by=NULL 
        WHERE id=$id
    ");

    if (mysqli_error($conn)) {
        jsonResponse(false,'Error al restaurar operador: ' . mysqli_error($conn));
    }

    // Restaurar usuario ligado
    $usuario_id = !empty($antes['usuario_id']) ? intval($antes['usuario_id']) : 0;

    if ($usuario_id > 0) {

        mysqli_query($conn,"
            UPDATE usuarios
            SET activo=1
            WHERE id=$usuario_id
        ");

        if (mysqli_error($conn)) {
            jsonResponse(false,'Operador restaurado, pero hubo error al restaurar usuario: ' . mysqli_error($conn));
        }
    }

    registrarBitacora(
        $conn,
        'operadores',
        'restaurar',
        'operadores',
        $id,
        "Restauró operador {$antes['nombre']}" .
        ($usuario_id ? " y reactivó usuario ID $usuario_id" : ""),
        $antes,
        obtenerAntes($conn,'operadores',$id)
    );

    jsonResponse(
        true,
        $usuario_id
            ? "Operador y acceso restaurados."
            : "Operador restaurado."
    );
}

// ── SUBIR ARCHIVO ─────────────────────────────────────────────
if ($M === 'POST' && $A === 'subir_archivo') {
    if (!puedo('operadores','crear')) jsonResponse(false,'Sin permiso.');
    $id   = intval($_POST['operador_id'] ?? 0);
    $tipo = clean($conn,$_POST['tipo_archivo'] ?? 'otro');
    $file = $_FILES['archivo'] ?? null;
    if (!$file || $file['error'] !== UPLOAD_ERR_OK) jsonResponse(false,'Error al subir.');
    $ext = strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    if (!in_array($ext,['pdf','jpg','jpeg','png','webp'])) jsonResponse(false,'Formato no permitido.');
    if ($file['size'] > 10*1024*1024) jsonResponse(false,'Máximo 10 MB.');
    $dir = $_SERVER['DOCUMENT_ROOT']."/TMS/uploads/operadores/$id/";
    if (!is_dir($dir)) mkdir($dir,0755,true);
    $nf  = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/','_',$file['name']);
    $rut = "/TMS/uploads/operadores/$id/$nf";
    if (!move_uploaded_file($file['tmp_name'],$dir.$nf)) jsonResponse(false,'No se pudo guardar.');
    $nom = clean($conn,$file['name']);
    mysqli_query($conn,"INSERT INTO operadores_archivos (operador_id,tipo,nombre_orig,nombre_archivo,ruta) VALUES ($id,'$tipo','$nom','$nf','$rut')");
    $aid = mysqli_insert_id($conn);
    registrarBitacora($conn,'operadores','subir_archivo','operadores_archivos',$aid,"Subió archivo «$nom» a operador ID $id");
    jsonResponse(true,'Archivo subido.');
}

// ── ELIMINAR ARCHIVO ──────────────────────────────────────────
if ($M === 'POST' && $A === 'eliminar_archivo') {
    if (!puedo('operadores','eliminar')) jsonResponse(false,'Sin permiso.');
    $aid = intval($_POST['arch_id'] ?? 0);
    $oid = intval($_POST['operador_id'] ?? 0);
    $uid = intval($_SESSION['usuario_id'] ?? 0);
    $a   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM operadores_archivos WHERE id=$aid AND operador_id=$oid"));
    if (!$a) jsonResponse(false,'No encontrado.');
    mysqli_query($conn,"UPDATE operadores_archivos SET activo=0,deleted_at=NOW(),deleted_by=$uid WHERE id=$aid");
    registrarBitacora($conn,'operadores','eliminar_archivo','operadores_archivos',$aid,"Eliminó archivo «{$a['nombre_orig']}» de operador ID $oid",$a,null);
    jsonResponse(true,'Archivo eliminado. Puedes restaurarlo.');
}

// ── RESTAURAR ARCHIVO ─────────────────────────────────────────
if ($M === 'POST' && $A === 'restaurar_archivo') {
    if (!puedo('operadores','eliminar')) jsonResponse(false,'Sin permiso.');
    $aid = intval($_POST['arch_id'] ?? 0);
    $oid = intval($_POST['operador_id'] ?? 0);
    $a   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM operadores_archivos WHERE id=$aid AND operador_id=$oid"));
    if (!$a) jsonResponse(false,'No encontrado.');
    mysqli_query($conn,"UPDATE operadores_archivos SET activo=1,deleted_at=NULL,deleted_by=NULL WHERE id=$aid");
    registrarBitacora($conn,'operadores','restaurar','operadores_archivos',$aid,"Restauró archivo «{$a['nombre_orig']}»");
    jsonResponse(true,'Archivo restaurado.');
}

jsonResponse(false,'Acción no reconocida.');
