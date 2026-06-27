<?php
// /TMS/modulos/reportes/api.php
require_once __DIR__ . '/../../config/db.php';
verificarSesion();
verificarPermiso('reportes');
header('Content-Type: application/json; charset=utf-8');

$action = clean($conn, $_GET['action'] ?? '');

// ── Helpers ──────────────────────────────────────────────────
function sanitizaFecha($f) {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $f) ? $f : date('Y-m-d');
}

// ════════════════════════════════════════════════════════════
// REPORTE 1 — MOVIMIENTOS POR FECHA
// ════════════════════════════════════════════════════════════
if ($action === 'movimientos') {
    $fi  = sanitizaFecha($_GET['fi'] ?? date('Y-m-01'));
    $ff  = sanitizaFecha($_GET['ff'] ?? date('Y-m-d'));
    $st  = clean($conn, $_GET['status']      ?? '');
    $oid = intval($_GET['operador_id']        ?? 0);
    $uid = intval($_GET['unidad_id']          ?? 0);

    $where = "WHERE m.activo=1 AND m.fecha BETWEEN '$fi' AND '$ff'";
    if ($st)  $where .= " AND m.status='$st'";
    if ($oid) $where .= " AND m.operador_id=$oid";
    if ($uid) $where .= " AND m.unidad_id=$uid";

    $sql = "SELECT
                m.id, m.fecha, m.origen, m.destino, m.num_caja,
                m.status, m.servicio, m.pago_operador, m.facturado,
                a.nombre  AS agente_nombre,
                o.nombre  AS op_nombre,
                u.numero  AS unidad_num,
                COALESCE((
                    SELECT f.monto FROM facturas_movimientos fm
                    JOIN facturas f ON f.id = fm.factura_id
                    WHERE fm.movimiento_id = m.id AND fm.activo=1 AND f.activo=1
                    LIMIT 1
                ), 0) AS monto_facturado
            FROM movimientos m
            LEFT JOIN agentes   a ON m.agente_id   = a.id
            LEFT JOIN operadores o ON m.operador_id = o.id
            LEFT JOIN unidades   u ON m.unidad_id   = u.id
            $where
            ORDER BY m.fecha DESC, m.id DESC";

    $res  = mysqli_query($conn, $sql);
    $rows = [];
    $total_ingreso = 0;
    $total_gastos  = 0;
    $total_fin     = 0;

    while ($r = mysqli_fetch_assoc($res)) {
        $rows[]         = $r;
        $total_ingreso += floatval($r['monto_facturado']);
        $total_gastos  += floatval($r['pago_operador']);
        if ($r['status'] === 'finalizado') $total_fin++;
    }

    echo json_encode([
        'success' => true,
        'rows'    => $rows,
        'totales' => [
            'total'       => count($rows),
            'finalizados' => $total_fin,
            'ingreso'     => number_format($total_ingreso, 2, '.', ''),
            'gastos'      => number_format($total_gastos,  2, '.', ''),
        ]
    ]);
    exit;
}

// ════════════════════════════════════════════════════════════
// REPORTE 2 — GANANCIAS
// ════════════════════════════════════════════════════════════
if ($action === 'ganancias') {
    $fi    = sanitizaFecha($_GET['fi'] ?? date('Y-m-01'));
    $ff    = sanitizaFecha($_GET['ff'] ?? date('Y-m-d'));
    $grupo = clean($conn, $_GET['grupo'] ?? 'mes');

    // Columna de agrupación
    $grupos_validos = ['dia','semana','mes','agente','operador'];
    if (!in_array($grupo, $grupos_validos)) $grupo = 'mes';

    switch ($grupo) {
        case 'dia':
            $group_col   = "DATE_FORMAT(m.fecha,'%Y-%m-%d')";
            $label_col   = "DATE_FORMAT(m.fecha,'%d/%m/%Y')";
            break;
        case 'semana':
            $group_col   = "YEARWEEK(m.fecha,1)";
            $label_col   = "CONCAT('Semana ',WEEK(m.fecha,1),' – ',YEAR(m.fecha))";
            break;
        case 'mes':
            $group_col   = "DATE_FORMAT(m.fecha,'%Y-%m')";
            $label_col   = "CONCAT(CASE MONTH(m.fecha)
                WHEN 1 THEN 'Enero' WHEN 2 THEN 'Febrero' WHEN 3 THEN 'Marzo'
                WHEN 4 THEN 'Abril' WHEN 5 THEN 'Mayo' WHEN 6 THEN 'Junio'
                WHEN 7 THEN 'Julio' WHEN 8 THEN 'Agosto' WHEN 9 THEN 'Septiembre'
                WHEN 10 THEN 'Octubre' WHEN 11 THEN 'Noviembre' WHEN 12 THEN 'Diciembre'
            END, ' ', YEAR(m.fecha))";
            break;
        case 'agente':
            $group_col   = "IFNULL(m.agente_id,0)";
            $label_col   = "IFNULL(a.nombre,'Sin agente')";
            break;
        case 'operador':
            $group_col   = "IFNULL(m.operador_id,0)";
            $label_col   = "IFNULL(o.nombre,'Sin operador')";
            break;
    }

    $sql = "SELECT
                $group_col          AS grupo_key,
                $label_col          AS grupo_label,
                COUNT(m.id)         AS movimientos,
                COALESCE(SUM((
                    SELECT f.monto FROM facturas_movimientos fm
                    JOIN facturas f ON f.id = fm.factura_id
                    WHERE fm.movimiento_id = m.id AND fm.activo=1 AND f.activo=1
                    LIMIT 1
                )), 0)              AS ingreso,
                SUM(m.pago_operador) AS gastos
            FROM movimientos m
            LEFT JOIN agentes   a ON m.agente_id   = a.id
            LEFT JOIN operadores o ON m.operador_id = o.id
            WHERE m.activo=1
              AND m.status != 'cancelado'
              AND m.fecha BETWEEN '$fi' AND '$ff'
            GROUP BY grupo_key, grupo_label
            ORDER BY grupo_key ASC";

    $res  = mysqli_query($conn, $sql);
    $rows = [];
    $tot  = ['movimientos'=>0,'ingreso'=>0,'gastos'=>0];

    while ($r = mysqli_fetch_assoc($res)) {
        $rows[]            = $r;
        $tot['movimientos'] += intval($r['movimientos']);
        $tot['ingreso']     += floatval($r['ingreso']);
        $tot['gastos']      += floatval($r['gastos']);
    }

    // Formatear totales
    $tot['ingreso'] = number_format($tot['ingreso'], 2, '.', '');
    $tot['gastos']  = number_format($tot['gastos'],  2, '.', '');

    echo json_encode(['success'=>true, 'rows'=>$rows, 'totales'=>$tot]);
    exit;
}

// ════════════════════════════════════════════════════════════
// REPORTE 3 — FACTURAS POR CLIENTE
// ════════════════════════════════════════════════════════════
if ($action === 'facturas') {
    $fi  = sanitizaFecha($_GET['fi'] ?? date('Y-m-01'));
    $ff  = sanitizaFecha($_GET['ff'] ?? date('Y-m-d'));
    $ag  = intval($_GET['agente_id'] ?? 0);
    $st  = clean($conn, $_GET['status'] ?? '');

    $where = "WHERE f.activo=1 AND f.fecha_emision BETWEEN '$fi' AND '$ff'";
    if ($ag) $where .= " AND f.agente_id=$ag";
    if ($st) $where .= " AND f.status='$st'";

    $sql = "SELECT
                f.id, f.folio, f.tipo_factura, f.monto, f.status,
                f.fecha_emision, f.fecha_vence, f.fecha_pago,
                a.nombre AS agente_nombre,
                COUNT(fm.movimiento_id) AS num_movimientos
            FROM facturas f
            LEFT JOIN agentes              a  ON f.agente_id = a.id
            LEFT JOIN facturas_movimientos fm ON f.id = fm.factura_id AND fm.activo=1
            $where
            GROUP BY f.id
            ORDER BY f.fecha_emision DESC, f.id DESC";

    $res  = mysqli_query($conn, $sql);
    $rows = [];
    $tot  = ['total'=>0,'pagadas'=>0,'pendientes'=>0,'monto_total'=>0,'monto_pagado'=>0];

    while ($r = mysqli_fetch_assoc($res)) {
        $rows[]            = $r;
        $tot['total']++;
        $tot['monto_total'] += floatval($r['monto']);
        if ($r['status'] === 'pagada') {
            $tot['pagadas']++;
            $tot['monto_pagado'] += floatval($r['monto']);
        } elseif (!in_array($r['status'], ['cancelada'])) {
            $tot['pendientes']++;
        }
    }

    $tot['monto_total']  = number_format($tot['monto_total'],  2, '.', '');
    $tot['monto_pagado'] = number_format($tot['monto_pagado'], 2, '.', '');

    echo json_encode(['success'=>true, 'rows'=>$rows, 'totales'=>$tot]);
    exit;
}

echo json_encode(['success'=>false, 'message'=>'Acción no reconocida.']);
