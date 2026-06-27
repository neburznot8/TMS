<?php
// /TMS/includes/api_base.php
// Incluir al inicio de cada api.php de módulo
// Ya tiene: sesión, permisos, bitácora, cabecera JSON, helpers

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';
verificarSesion();
header('Content-Type: application/json; charset=utf-8');

$METHOD = $_SERVER['REQUEST_METHOD'];
$ACTION = $METHOD === 'GET'
    ? clean($conn, $_GET['action']  ?? 'list')
    : clean($conn, $_POST['action'] ?? 'save');
