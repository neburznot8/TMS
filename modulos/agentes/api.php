<?php
// /TMS/modulos/agentes/api.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';
verificarSesion();
header('Content-Type: application/json; charset=utf-8');

$M = $_SERVER['REQUEST_METHOD'];
$A = $M === 'GET' ? clean($conn, $_GET['action'] ?? 'list') : clean($conn, $_POST['action'] ?? 'save');

$tipo_labels = ['individual'=>'Factura Individual','grupal'=>'Factura Grupal','factoria'=>'Factoría'];

/// ── LIST ──────────────────────────────────────────────────────
if ($M === 'GET' && $A === 'list') {
    $q    = clean($conn, $_GET['q'] ?? '');
    $tipo = clean($conn, $_GET['tipo'] ?? '');
    $eli  = ($_GET['eliminados'] ?? '0') === '1';

    $w = $eli ? "WHERE 1=1" : "WHERE activo=1";

    if ($tipo) {
        $w .= " AND tipo='$tipo'";
    }

    if ($q) {
        $w .= " AND (
            nombre LIKE '%$q%' 
            OR mc LIKE '%$q%' 
            OR telefono LIKE '%$q%' 
            OR email LIKE '%$q%'
        )";
    }

    $sql = "SELECT * FROM agentes $w ORDER BY activo DESC, nombre ASC";
    $res = mysqli_query($conn, $sql);

    if (!$res) {
        echo json_encode([
            'success' => false,
            'message' => 'Error BD: ' . mysqli_error($conn),
            'sql' => $sql
        ]);
        exit;
    }

    $rows = [];

    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = $r;
    }

    echo json_encode([
        'success' => true,
        'rows' => $rows,
        'tipo_labels' => $tipo_labels
    ]);
    exit;
}

// ── GET ONE ───────────────────────────────────────────────────
if ($M === 'GET' && $A === 'get') {
    $id  = intval($_GET['id'] ?? 0);
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM agentes WHERE id=$id LIMIT 1"));
    echo json_encode($row
        ? ['success' => true, 'row' => $row]
        : ['success' => false, 'message' => 'Agente no encontrado.']);
    exit;
}

// ── SAVE (crear o editar) ─────────────────────────────────────
if ($M === 'POST' && ($A === 'save' || !$A)) {
    $id     = intval($_POST['id'] ?? 0);
    $editar = $id > 0;

    if ($editar && !puedo('agentes','editar')) jsonResponse(false, 'Sin permiso para editar.');
    if (!$editar && !puedo('agentes','crear')) jsonResponse(false, 'Sin permiso para crear.');

    // Leer y sanitizar cada campo individualmente (evita bugs con closures PHP)
    $tipo            = clean($conn, $_POST['tipo']            ?? 'individual');
    $nombre          = clean($conn, $_POST['nombre']          ?? '');
    $direccion       = clean($conn, $_POST['direccion']       ?? '');
    $ciudad          = clean($conn, $_POST['ciudad']          ?? '');
    $estado          = clean($conn, $_POST['estado']          ?? '');
    $cp              = clean($conn, $_POST['cp']              ?? '');
    $telefono        = clean($conn, $_POST['telefono']        ?? '');
    $email           = clean($conn, $_POST['email']           ?? '');
    $mc              = clean($conn, $_POST['mc']              ?? '');
    $rfc             = clean($conn, $_POST['rfc']             ?? '');
    $ein             = clean($conn, $_POST['ein']             ?? '');
    $contacto_nombre = clean($conn, $_POST['contacto_nombre'] ?? '');
    $contacto_email  = clean($conn, $_POST['contacto_email']  ?? '');
    $contacto_tel    = clean($conn, $_POST['contacto_tel']    ?? '');
    $notas           = clean($conn, $_POST['notas']           ?? '');

    if (!$nombre) jsonResponse(false, 'El nombre / razón social es obligatorio.');

    // Validar tipo
    $tipos_validos = ['individual', 'grupal', 'factoria'];
    if (!in_array($tipo, $tipos_validos)) $tipo = 'individual';

    $antes = $editar ? obtenerAntes($conn, 'agentes', $id) : null;

    if ($editar) {
        $sql = "UPDATE agentes SET
            tipo='$tipo', nombre='$nombre', direccion='$direccion',
            ciudad='$ciudad', estado='$estado', cp='$cp',
            telefono='$telefono', email='$email',
            mc='$mc', rfc='$rfc', ein='$ein',
            contacto_nombre='$contacto_nombre', contacto_email='$contacto_email',
            contacto_tel='$contacto_tel', notas='$notas'
            WHERE id=$id";
        if (!mysqli_query($conn, $sql)) jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
        $despues = obtenerAntes($conn, 'agentes', $id);
        registrarBitacora($conn, 'agentes', 'editar', 'agentes', $id,
            "Editó agente $nombre: " . describirCambios($antes, $despues), $antes, $despues);
        jsonResponse(true, "Agente $nombre actualizado.");
    } else {
        $sql = "INSERT INTO agentes
            (tipo, nombre, direccion, ciudad, estado, cp,
             telefono, email, mc, rfc, ein,
             contacto_nombre, contacto_email, contacto_tel, notas)
            VALUES
            ('$tipo','$nombre','$direccion','$ciudad','$estado','$cp',
             '$telefono','$email','$mc','$rfc','$ein',
             '$contacto_nombre','$contacto_email','$contacto_tel','$notas')";
        if (!mysqli_query($conn, $sql)) jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
        $nid     = mysqli_insert_id($conn);
        $despues = obtenerAntes($conn, 'agentes', $nid);
        registrarBitacora($conn, 'agentes', 'crear', 'agentes', $nid,
            "Creó agente $nombre (tipo: $tipo)", null, $despues);
        jsonResponse(true, "Agente $nombre registrado.", ['id' => $nid]);
    }
}

// ── DELETE (lógico) ───────────────────────────────────────────
if ($M === 'POST' && $A === 'delete') {
    if (!puedo('agentes', 'eliminar')) jsonResponse(false, 'Sin permiso.');
    $id    = intval($_POST['id'] ?? 0);
    $movs_activos = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c FROM movimientos WHERE agente_id=$id AND activo=1 AND status IN ('asignado','en_proceso')"));
    if ($movs_activos && intval($movs_activos['c']) > 0) {
        jsonResponse(false, "No se puede eliminar: el agente tiene {$movs_activos['c']} movimiento(s) en curso. Finaliza o cancélalos primero.");
    }
    $antes = obtenerAntes($conn, 'agentes', $id);
    $uid   = intval($_SESSION['usuario_id'] ?? 0);
    mysqli_query($conn, "UPDATE agentes SET activo=0, deleted_at=NOW(), deleted_by=$uid WHERE id=$id");
    registrarBitacora($conn, 'agentes', 'eliminar', 'agentes', $id,
        "Eliminó agente {$antes['nombre']}", $antes, null);
    jsonResponse(true, "Agente eliminado. Puedes restaurarlo desde «Ver eliminados».");
}

// ── RESTAURAR ─────────────────────────────────────────────────
if ($M === 'POST' && $A === 'restaurar') {
    if (!puedo('agentes', 'eliminar')) jsonResponse(false, 'Sin permiso.');
    $id    = intval($_POST['id'] ?? 0);
    $antes = obtenerAntes($conn, 'agentes', $id);
    mysqli_query($conn, "UPDATE agentes SET activo=1, deleted_at=NULL, deleted_by=NULL WHERE id=$id");
    $despues = obtenerAntes($conn, 'agentes', $id);
    registrarBitacora($conn, 'agentes', 'restaurar', 'agentes', $id,
        "Restauró agente {$antes['nombre']}", $antes, $despues);
    jsonResponse(true, "Agente {$antes['nombre']} restaurado.");
}

jsonResponse(false, 'Acción no reconocida: ' . $A);
