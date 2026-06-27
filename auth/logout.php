<?php
// /TMS/auth/logout.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/bitacora.php';
if (isset($_SESSION['usuario_id'])) {
    registrarBitacora($conn, 'sistema', 'logout', 'usuarios', $_SESSION['usuario_id'],
        "Cierre de sesión: " . ($_SESSION['usuario_nombre'] ?? ''));
}
session_destroy();
header('Location: /TMS/index.php');
exit;
