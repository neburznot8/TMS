<?php
// ============================================================
//  TMS — config/db.php  v3
//  Conexión + helpers de sesión y permisos
// ============================================================

$servername = "localhost";
$username   = "mysqluser";
$password   = "3xpr3558*G";
$database   = "TMS";

define('BASE_URL', '/TMS');

if (session_status() === PHP_SESSION_NONE) session_start();

$conn = mysqli_connect($servername, $username, $password, $database);
if (!$conn) {
    die(json_encode(['success'=>false,'message'=>'Error de conexión: '.mysqli_connect_error()]));
}
mysqli_set_charset($conn, 'utf8mb4');

// ─── Verificar sesión activa ──────────────────────────────────
function verificarSesion() {
    if (!isset($_SESSION['usuario_id'])) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['success'=>false,'redirect'=>'/TMS/index.php']);
            exit;
        }
        header('Location: /TMS/index.php');
        exit;
    }
}

// ─── Cargar permisos en sesión (llamar después del login) ─────
function cargarPermisos($conn, $usuario_id) {
    $uid  = intval($usuario_id);
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT rol FROM usuarios WHERE id=$uid"));

    // Admin legacy → acceso total automático
    if ($user && $user['rol'] === 'admin') {
        $mods = mysqli_query($conn, "SELECT clave FROM modulos WHERE activo=1");
        $p = [];
        while ($m = mysqli_fetch_assoc($mods)) {
            $p[$m['clave']] = ['ver'=>1,'crear'=>1,'editar'=>1,'eliminar'=>1];
        }
        $_SESSION['permisos'] = $p;
        return $p;
    }

    // Consultar permisos reales
    $res = mysqli_query($conn,
        "SELECT m.clave, rp.puede_ver v, rp.puede_crear c, rp.puede_editar e, rp.puede_eliminar d
         FROM usuario_roles ur
         JOIN rol_permisos rp ON rp.rol_id = ur.rol_id
         JOIN modulos m       ON m.id = rp.modulo_id AND m.activo=1
         WHERE ur.usuario_id = $uid");

    $p = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $k = $r['clave'];
        if (!isset($p[$k])) $p[$k] = ['ver'=>0,'crear'=>0,'editar'=>0,'eliminar'=>0];
        // Si tiene el permiso en CUALQUIER rol asignado, se concede
        $p[$k]['ver']      = max($p[$k]['ver'],      (int)$r['v']);
        $p[$k]['crear']    = max($p[$k]['crear'],    (int)$r['c']);
        $p[$k]['editar']   = max($p[$k]['editar'],   (int)$r['e']);
        $p[$k]['eliminar'] = max($p[$k]['eliminar'], (int)$r['d']);
    }
    $_SESSION['permisos'] = $p;
    return $p;
}

// ─── Verificar permiso y cortar ejecución si no tiene ─────────
function verificarPermiso($modulo, $accion = 'ver') {
    if (($_SESSION['usuario_rol'] ?? '') === 'admin') return true;
    $p = $_SESSION['permisos'] ?? [];
    if (!empty($p[$modulo][$accion])) return true;

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header('Content-Type: application/json');
        echo json_encode(['success'=>false,'message'=>'Sin permiso.']);
        exit;
    }
    http_response_code(403);
    $titulo = 'Acceso denegado';
    include $_SERVER['DOCUMENT_ROOT'].'/TMS/includes/403.php';
    exit;
}

// ─── Helper inline: ¿tiene permiso? (no corta, retorna bool) ──
function puedo($modulo, $accion = 'ver') {
    if (($_SESSION['usuario_rol'] ?? '') === 'admin') return true;
    $p = $_SESSION['permisos'] ?? [];
    return !empty($p[$modulo][$accion]);
}

// ─── Helpers globales ─────────────────────────────────────────
function jsonResponse($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success'=>$success,'message'=>$message], $data));
    exit;
}

function clean($conn, $value) {
    return mysqli_real_escape_string($conn, trim($value));
}
