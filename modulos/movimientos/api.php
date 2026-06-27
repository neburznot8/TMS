<?php
// /TMS/modulos/movimientos/api.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';
verificarSesion();
header('Content-Type: application/json; charset=utf-8');

$M = $_SERVER['REQUEST_METHOD'];
$A = $M === 'GET' ? clean($conn,$_GET['action'] ?? 'list') : clean($conn,$_POST['action'] ?? 'save');

$label_status = [
    // 'asignado' => 'Asignado',
    'en_proceso' => 'En Proceso',
    'finalizado' => 'Finalizado',
    'cancelado'  => 'Cancelado'
];

// ── LIST ──────────────────────────────────────────────────────
if ($M === 'GET' && $A === 'list') {
    $q      = clean($conn,$_GET['q']      ?? '');
    $status = clean($conn,$_GET['status'] ?? '');
    $eli    = ($_GET['eliminados'] ?? '0') === '1';
    $w      = $eli ? "WHERE m.activo=1 OR m.activo=0" : "WHERE m.activo=1";
    if (!$eli) $w = "WHERE m.activo=1";
    if ($status) $w .= " AND m.status='$status'";
    if ($q)      $w .= " AND (m.num_caja LIKE '%$q%' OR m.origen LIKE '%$q%' OR m.destino LIKE '%$q%' OR a.nombre LIKE '%$q%' OR o.nombre LIKE '%$q%')";

    $res = mysqli_query($conn,"SELECT m.*, a.nombre agente_nombre, o.nombre op_nombre, u.numero unidad_num
        FROM movimientos m
        LEFT JOIN agentes a    ON m.agente_id=a.id
        LEFT JOIN operadores o ON m.operador_id=o.id
        LEFT JOIN unidades u   ON m.unidad_id=u.id
        $w ORDER BY m.fecha DESC, m.created_at DESC LIMIT 200");
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    echo json_encode(['success'=>true,'rows'=>$rows]); exit;
}

// ── GET ONE ───────────────────────────────────────────────────
if ($M === 'GET' && $A === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $r  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM movimientos WHERE id=$id LIMIT 1"));
    echo json_encode($r ? ['success'=>true,'row'=>$r] : ['success'=>false,'message'=>'No encontrado.']);
    exit;
}

// ── GET CATÁLOGOS para selects del formulario ─────────────────
if ($M === 'GET' && $A === 'catalogos') {
    $ag = mysqli_query($conn,"SELECT id,nombre,tipo FROM agentes WHERE activo=1 ORDER BY nombre");
    $op = mysqli_query($conn,"SELECT id,nombre FROM operadores WHERE activo=1 ORDER BY nombre");
    $un = mysqli_query($conn,"SELECT id,numero,marca,modelo FROM unidades WHERE activo=1 AND status='activa' ORDER BY numero");
    $bo = mysqli_query($conn,"SELECT id,nombre,ciudad FROM bodegas WHERE activo=1 ORDER BY nombre");
    $toArr = function($r){ $a=[]; while($x=mysqli_fetch_assoc($r)) $a[]=$x; return $a; };
    echo json_encode(['success'=>true,'agentes'=>$toArr($ag),'operadores'=>$toArr($op),'unidades'=>$toArr($un),'bodegas'=>$toArr($bo)]);
    exit;
}

// ── SAVE ──────────────────────────────────────────────────────
if ($M === 'POST' && ($A === 'save' || !$A)) {
    $id     = intval($_POST['id'] ?? 0);
    $editar = $id > 0;
    if ($editar && !puedo('movimientos','editar')) jsonResponse(false,'Sin permiso.');
    if (!$editar && !puedo('movimientos','crear')) jsonResponse(false,'Sin permiso.');

    $antes = $editar ? obtenerAntes($conn,'movimientos',$id) : null;

    $ag  = intval($_POST['agente_id']   ?? 0) ?: 'NULL';
    $un  = intval($_POST['unidad_id']   ?? 0) ?: 'NULL';
    $op  = intval($_POST['operador_id'] ?? 0) ?: 'NULL';
    $bo  = intval($_POST['bodega_id']   ?? 0) ?: 'NULL';
    $fe  = clean($conn,$_POST['fecha'] ?? '') ?: date('Y-m-d');
    $fe  = "'$fe'";

    $num_caja       = clean($conn,$_POST['num_caja']       ?? '');
    $origen         = clean($conn,$_POST['origen']         ?? '');
    $destino        = clean($conn,$_POST['destino']        ?? '');
    $referencia     = clean($conn,$_POST['referencia']     ?? '');
    $comentario     = clean($conn,$_POST['comentario']     ?? '');
    $pago_operador  = floatval($_POST['pago_operador']     ?? 0);
    $servicio       = clean($conn,$_POST['servicio']       ?? '');

    $bol          = clean($conn,$_POST['bol_intercambio'] ?? '');
    $confirmacion = clean($conn,$_POST['confirmacion']   ?? '');

    $status = clean($conn,$_POST['status'] ?? 'en_proceso');
    $finalizado     = isset($_POST['finalizado']) ? 1 : 0;

    // Required field validation
    if ($ag === 'NULL')  jsonResponse(false, 'El agente es obligatorio.');
    if ($un === 'NULL')  jsonResponse(false, 'La unidad es obligatoria.');
    if ($op === 'NULL')  jsonResponse(false, 'El operador es obligatorio.');
    if (!$origen)        jsonResponse(false, 'El origen es obligatorio.');
    if (!$destino)       jsonResponse(false, 'El destino es obligatorio.');

    if ($editar) {
        // Detectar cambio de status para bitácora especial
        $status_anterior = $antes['status'] ?? '';
        mysqli_query($conn,"UPDATE movimientos SET agente_id=$ag,unidad_id=$un,operador_id=$op,bodega_id=$bo,
            fecha=$fe,num_caja='$num_caja',origen='$origen',destino='$destino',referencia='$referencia',
            comentario='$comentario',pago_operador=$pago_operador,servicio='$servicio',
            bol_intercambio='$bol',confirmacion='$confirmacion',status='$status',finalizado=$finalizado
            WHERE id=$id");
        $despues = obtenerAntes($conn,'movimientos',$id);

        if ($status_anterior !== $status) {
            registrarBitacora($conn,'movimientos','cambio_status','movimientos',$id,
                "Status: «$status_anterior» → «$status» | Ruta: $origen → $destino",$antes,$despues);
        } else {
            registrarBitacora($conn,'movimientos','editar','movimientos',$id,
                "Editó movimiento #$id ($origen → $destino): ".describirCambios($antes,$despues),$antes,$despues);
        }
        jsonResponse(true,"Movimiento actualizado.");
    } else {
        mysqli_query($conn,"INSERT INTO movimientos (agente_id,unidad_id,operador_id,bodega_id,fecha,
            num_caja,origen,destino,referencia,comentario,pago_operador,servicio,bol_intercambio,
            confirmacion,status,finalizado)
            VALUES ($ag,$un,$op,$bo,$fe,'$num_caja','$origen','$destino','$referencia',
            '$comentario',$pago_operador,'$servicio','$bol','$confirmacion','$status',$finalizado)");
        $nid     = mysqli_insert_id($conn);
        $despues = obtenerAntes($conn,'movimientos',$nid);
        registrarBitacora($conn,'movimientos','crear','movimientos',$nid,
            "Creó movimiento #$nid: $origen → $destino",null,$despues);
        jsonResponse(true,"Movimiento registrado: $origen → $destino.",['id'=>$nid]);
    }
}

// ── CAMBIO RÁPIDO DE STATUS ───────────────────────────────────
if ($M === 'POST' && $A === 'cambio_status') {
    
    if (!puedo('movimientos','editar') && !puedo('movimientos','crear')) {
    jsonResponse(false,'Sin permiso.');
    }

    $id        = intval($_POST['id'] ?? 0);
    $nuevo_st  = clean($conn,$_POST['status'] ?? '');

    // 'asignado' y 'en_proceso' se dejan fuera del cambio rápido.
    // Si algún día se requiere reactivar:
    // $opciones = ['asignado','en_proceso','finalizado','cancelado'];

    $opciones  = ['finalizado','cancelado'];

    if (!in_array($nuevo_st,$opciones)) jsonResponse(false,'Status no válido.');
    $antes = obtenerAntes($conn,'movimientos',$id);
    if ($nuevo_st === 'cancelado' && intval($antes['facturado'] ?? 0) === 1) {
        jsonResponse(false, 'No se puede cancelar: el movimiento ya tiene una factura asignada. Elimina la factura primero.');
    }
    mysqli_query($conn,"UPDATE movimientos SET status='$nuevo_st',
        finalizado=".($nuevo_st==='finalizado'?1:0)." WHERE id=$id");
    $despues = obtenerAntes($conn,'movimientos',$id);
    registrarBitacora($conn,'movimientos','cambio_status','movimientos',$id,
        "Status: «{$antes['status']}» → «{$nuevo_st}»",$antes,$despues);
    jsonResponse(true,'Status actualizado a: '.$label_status[$nuevo_st]);
}

// ── DELETE ────────────────────────────────────────────────────
if ($M === 'POST' && $A === 'delete') {
    if (!puedo('movimientos','eliminar')) jsonResponse(false,'Sin permiso.');
    $id = intval($_POST['id'] ?? 0);
    $antes = obtenerAntes($conn,'movimientos',$id);
    $uid = intval($_SESSION['usuario_id'] ?? 0);
    mysqli_query($conn,"UPDATE movimientos SET activo=0,deleted_at=NOW(),deleted_by=$uid WHERE id=$id");
    registrarBitacora($conn,'movimientos','eliminar','movimientos',$id,
        "Eliminó movimiento #$id ({$antes['origen']} → {$antes['destino']})",$antes,null);
    jsonResponse(true,'Movimiento eliminado. Puedes restaurarlo.');
}

// ── RESTAURAR ─────────────────────────────────────────────────
if ($M === 'POST' && $A === 'restaurar') {
    if (!puedo('movimientos','eliminar')) jsonResponse(false,'Sin permiso.');
    $id = intval($_POST['id'] ?? 0);
    $antes = obtenerAntes($conn,'movimientos',$id);
    mysqli_query($conn,"UPDATE movimientos SET activo=1,deleted_at=NULL,deleted_by=NULL WHERE id=$id");
    registrarBitacora($conn,'movimientos','restaurar','movimientos',$id,
        "Restauró movimiento #$id",$antes,obtenerAntes($conn,'movimientos',$id));
    jsonResponse(true,"Movimiento #$id restaurado.");
}

if ($M === 'GET' && $A === 'list_files') {
    $movimiento_id = intval($_GET['movimiento_id'] ?? 0);

    $res = mysqli_query($conn, "
        SELECT *
        FROM movimientos_archivos
        WHERE movimiento_id=$movimiento_id
        AND activo=1
        ORDER BY created_at DESC
    ");

    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;

    echo json_encode(['success'=>true,'rows'=>$rows]);
    exit;
}

if ($M === 'POST' && $A === 'upload_file') {
    if (!puedo('movimientos','editar')) jsonResponse(false,'Sin permiso.');

    $movimiento_id = intval($_POST['movimiento_id'] ?? 0);
    $tipo = clean($conn, $_POST['tipo_documento'] ?? '');

    if (!$movimiento_id) jsonResponse(false,'Movimiento no válido.');
    $existe = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT id FROM movimientos 
    WHERE id=$movimiento_id 
    AND activo=1 
    LIMIT 1
    "));

    if (!$existe) {
        jsonResponse(false,'El movimiento no existe o está eliminado.');
    }
    
    if (!in_array($tipo, ['bol_intercambio','confirmacion'])) jsonResponse(false,'Tipo de documento no válido.');
    if (!isset($_FILES['archivo'])) jsonResponse(false,'No se recibió archivo.');

    $file = $_FILES['archivo'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(false,'Error al subir archivo.');
    }

    $permitidos = ['application/pdf','image/jpeg','image/png','image/webp'];
    $mime = mime_content_type($file['tmp_name']);

    if (!in_array($mime, $permitidos)) {
        jsonResponse(false,'Tipo de archivo no permitido.');
    }

    $baseDir = __DIR__ . '/../../uploads/movimientos/' . $movimiento_id;
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0775, true);
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $nombreArchivo = $tipo . '_' . date('Ymd_His') . '_' . rand(1000,9999) . '.' . $ext;
    $destino = $baseDir . '/' . $nombreArchivo;

    if (!move_uploaded_file($file['tmp_name'], $destino)) {
        jsonResponse(false,'No se pudo guardar el archivo.');
    }

    $rutaRelativa = 'uploads/movimientos/' . $movimiento_id . '/' . $nombreArchivo;
    $nombreOriginal = clean($conn, $file['name']);
    $size = intval($file['size']);
    $uid = intval($_SESSION['usuario_id'] ?? 0);

    mysqli_query($conn, "
        INSERT INTO movimientos_archivos
        (movimiento_id,tipo_documento,nombre_original,nombre_archivo,ruta,mime_type,size_bytes,created_by)
        VALUES
        ($movimiento_id,'$tipo','$nombreOriginal','$nombreArchivo','$rutaRelativa','$mime',$size,$uid)
    ");

    jsonResponse(true,'Archivo cargado correctamente.');
}

if ($M === 'POST' && $A === 'delete_file') {
    if (!puedo('movimientos','editar')) jsonResponse(false,'Sin permiso.');

    $id = intval($_POST['id'] ?? 0);
    $uid = intval($_SESSION['usuario_id'] ?? 0);

    mysqli_query($conn, "
        UPDATE movimientos_archivos
        SET activo=0
        WHERE id=$id
    ");

    jsonResponse(true,'Archivo eliminado.');
}

jsonResponse(false,'Acción no reconocida.');
