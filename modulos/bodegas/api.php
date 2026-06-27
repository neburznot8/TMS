<?php
// /TMS/modulos/bodegas/api.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';
verificarSesion();
header('Content-Type: application/json; charset=utf-8');

$M = $_SERVER['REQUEST_METHOD'];
$A = $M === 'GET' ? clean($conn,$_GET['action'] ?? 'list') : clean($conn,$_POST['action'] ?? 'save');

if ($M === 'GET' && $A === 'list') {
    $q   = clean($conn,$_GET['q'] ?? '');
    $eli = ($_GET['eliminados'] ?? '0') === '1';
    $w   = $eli ? "WHERE 1" : "WHERE activo=1";
    if ($q) $w .= " AND (nombre LIKE '%$q%' OR ciudad LIKE '%$q%' OR estado LIKE '%$q%')";
    $res = mysqli_query($conn,"SELECT * FROM bodegas $w ORDER BY activo DESC, nombre ASC");
    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
    echo json_encode(['success'=>true,'rows'=>$rows]); exit;
}

if ($M === 'GET' && $A === 'get') {
    $id  = intval($_GET['id'] ?? 0);
    $row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM bodegas WHERE id=$id LIMIT 1"));
    echo json_encode($row ? ['success'=>true,'row'=>$row] : ['success'=>false,'message'=>'No encontrada.']);
    exit;
}

if ($M === 'POST' && ($A === 'save' || !$A)) {
    $id     = intval($_POST['id'] ?? 0);
    $editar = $id > 0;
    if ($editar && !puedo('bodegas','editar')) jsonResponse(false,'Sin permiso.');
    if (!$editar && !puedo('bodegas','crear')) jsonResponse(false,'Sin permiso.');

    $campos = ['nombre','direccion','ciudad','estado','cp','telefono','notas'];
    $data   = [];
    foreach ($campos as $c) $data[$c] = clean($conn,$_POST[$c] ?? '');
    if (!$data['nombre']) jsonResponse(false,'El nombre es obligatorio.');

    $antes = $editar ? obtenerAntes($conn,'bodegas',$id) : null;
    $sets  = implode(',', array_map(fn($c)=>"$c='{$data[$c]}'",$campos));

    if ($editar) {
        mysqli_query($conn,"UPDATE bodegas SET $sets WHERE id=$id");
        $despues = obtenerAntes($conn,'bodegas',$id);
        registrarBitacora($conn,'bodegas','editar','bodegas',$id,"Editó bodega {$data['nombre']}: ".describirCambios($antes,$despues),$antes,$despues);
        jsonResponse(true,"Bodega {$data['nombre']} actualizada.");
    } else {
        $cols = implode(',',$campos);
        $vals = implode(',',array_map(fn($c)=>"'{$data[$c]}'",$campos));
        mysqli_query($conn,"INSERT INTO bodegas ($cols) VALUES ($vals)");
        $nid = mysqli_insert_id($conn);
        $despues = obtenerAntes($conn,'bodegas',$nid);
        registrarBitacora($conn,'bodegas','crear','bodegas',$nid,"Creó bodega {$data['nombre']}",null,$despues);
        jsonResponse(true,"Bodega {$data['nombre']} registrada.",['id'=>$nid]);
    }
}

if ($M === 'POST' && $A === 'delete') {
    if (!puedo('bodegas','eliminar')) jsonResponse(false,'Sin permiso.');
    $id = intval($_POST['id'] ?? 0); $antes = obtenerAntes($conn,'bodegas',$id);
    $uid = intval($_SESSION['usuario_id'] ?? 0);
    mysqli_query($conn,"UPDATE bodegas SET activo=0,deleted_at=NOW(),deleted_by=$uid WHERE id=$id");
    registrarBitacora($conn,'bodegas','eliminar','bodegas',$id,"Eliminó bodega {$antes['nombre']}",$antes,null);
    jsonResponse(true,"Bodega eliminada.");
}

if ($M === 'POST' && $A === 'restaurar') {
    if (!puedo('bodegas','eliminar')) jsonResponse(false,'Sin permiso.');
    $id = intval($_POST['id'] ?? 0); $antes = obtenerAntes($conn,'bodegas',$id);
    mysqli_query($conn,"UPDATE bodegas SET activo=1,deleted_at=NULL,deleted_by=NULL WHERE id=$id");
    registrarBitacora($conn,'bodegas','restaurar','bodegas',$id,"Restauró bodega {$antes['nombre']}",$antes,obtenerAntes($conn,'bodegas',$id));
    jsonResponse(true,"Bodega {$antes['nombre']} restaurada.");
}

jsonResponse(false,'Acción no reconocida.');
