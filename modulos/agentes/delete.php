<?php
require_once __DIR__ . '/../../config/db.php';
verificarSesion();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) { mysqli_query($conn, "UPDATE agentes SET activo=0 WHERE id=$id"); jsonResponse(true, 'Agente eliminado.'); }
}
jsonResponse(false, 'Solicitud inválida.');
