<?php
require_once __DIR__ . '/../../config/db.php'; verificarSesion();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $id = intval($_POST['id'] ?? 0); if ($id > 0) { mysqli_query($conn, "UPDATE bodegas SET activo=0 WHERE id=$id"); jsonResponse(true, 'Bodega eliminada.'); } }
jsonResponse(false, 'Solicitud inválida.');
