<?php
// /TMS/modulos/facturas/delete.php
require_once __DIR__ . '/../../config/db.php';
verificarSesion();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        // Desmarcar los movimientos asociados como "no facturados"
        $movs = mysqli_query($conn, "SELECT movimiento_id FROM facturas_movimientos WHERE factura_id=$id AND activo=1");
        while ($m = mysqli_fetch_assoc($movs)) {
            mysqli_query($conn, "UPDATE movimientos SET facturado=0 WHERE id={$m['movimiento_id']}");
        }
        // Baja lógica en la factura (la pivote se deja intacta para auditoría)
        mysqli_query($conn, "UPDATE facturas SET activo=0 WHERE id=$id");
        jsonResponse(true, 'Factura eliminada. Los movimientos vuelven a estar disponibles.');
    }
}
jsonResponse(false, 'Solicitud inválida.');
