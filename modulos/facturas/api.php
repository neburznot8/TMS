<?php
// /TMS/modulos/facturas/api.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/bitacora.php';

verificarSesion();

header('Content-Type: application/json; charset=utf-8');

$M = $_SERVER['REQUEST_METHOD'];
$A = $M === 'GET'
    ? clean($conn, $_GET['action'] ?? 'list')
    : clean($conn, $_POST['action'] ?? 'save');

$label_status = [
    'borrador'   => 'Borrador',
    'asignada'   => 'Asignada',
    'en_proceso' => 'En Proceso',
    'pagada'     => 'Pagada',
    'cancelada'  => 'Cancelada'
];

$tipos_validos = ['individual', 'grupal', 'factoraje'];

function siguienteFolioFactura($conn) {
    // Use MAX of the numeric suffix from standard FAC-NNNNN folios only.
    // Ignores non-standard folios (e.g. FAC-TEST-005) that would break intval().
    $res = mysqli_query($conn, "
        SELECT MAX(CAST(SUBSTRING(folio, 5) AS UNSIGNED)) AS max_num
        FROM facturas
        WHERE folio REGEXP '^FAC-[0-9]+'
    ");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    $num = intval($row['max_num'] ?? 0) + 1;
    return 'FAC-' . str_pad($num, 5, '0', STR_PAD_LEFT);
}

function folioDesdeNumero($num) {
    return 'FAC-' . str_pad($num, 5, '0', STR_PAD_LEFT);
}

function numeroDesdeFolio($folio) {
    return intval(str_replace('FAC-', '', $folio));
}

function limpiarIdsMovimientos($arr) {
    $out = [];

    if (!is_array($arr)) return $out;

    foreach ($arr as $v) {
        $id = intval($v);
        if ($id > 0) $out[] = $id;
    }

    return array_values(array_unique($out));
}

function movimientoDisponible($conn, $movimiento_id) {
    $movimiento_id = intval($movimiento_id);

    $res = mysqli_query($conn, "
        SELECT id, facturado, activo, status
        FROM movimientos
        WHERE id=$movimiento_id
        LIMIT 1
    ");

    if (!$res) return false;

    $row = mysqli_fetch_assoc($res);

    if (!$row) return false;

    return intval($row['activo']) === 1
        && intval($row['facturado']) === 0
        && $row['status'] === 'finalizado';
}

function ligarMovimientoFactura($conn, $factura_id, $movimiento_id) {
    $factura_id = intval($factura_id);
    $movimiento_id = intval($movimiento_id);

    if (!mysqli_query($conn, "
        INSERT INTO facturas_movimientos (factura_id, movimiento_id, activo)
        VALUES ($factura_id, $movimiento_id, 1)
    ")) {
        return false;
    }

    if (!mysqli_query($conn, "
        UPDATE movimientos
        SET facturado=1
        WHERE id=$movimiento_id
    ")) {
        return false;
    }

    return true;
}

// ── SIGUIENTE FOLIO ───────────────────────────────────────────
if ($M === 'GET' && $A === 'siguiente_folio') {
    echo json_encode([
        'success' => true,
        'folio' => siguienteFolioFactura($conn)
    ]);
    exit;
}

// ── MOVIMIENTOS DISPONIBLES ──────────────────────────────────
if ($M === 'GET' && $A === 'movimientos_disponibles') {
    $agente_id = intval($_GET['agente_id'] ?? 0);
    $todos     = ($_GET['todos'] ?? '0') === '1';

    $w = "WHERE m.activo=1 AND IFNULL(m.facturado,0)=0 AND m.status='finalizado'";

    if (!$todos && $agente_id > 0) {
        $w .= " AND m.agente_id=$agente_id";
    }

    $sql = "SELECT
            m.id,
            m.fecha,
            m.num_caja,
            m.origen,
            m.destino,
            m.servicio,
            m.pago_operador,
            m.agente_id,
            a.nombre AS agente_nombre
        FROM movimientos m
        LEFT JOIN agentes a ON m.agente_id=a.id
        $w
        ORDER BY m.fecha DESC, m.id DESC
        LIMIT 300";

    $res = mysqli_query($conn, $sql);

    if (!$res) {
        jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
    }

    $rows = [];

    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = $r;
    }

    echo json_encode([
        'success' => true,
        'rows' => $rows
    ]);
    exit;
}

// ── LIST ──────────────────────────────────────────────────────
if ($M === 'GET' && $A === 'list') {
    $q      = clean($conn, $_GET['q'] ?? '');
    $status = clean($conn, $_GET['status'] ?? '');
    $tipo   = clean($conn, $_GET['tipo'] ?? '');
    $eli    = ($_GET['eliminados'] ?? '0') === '1';

    $w = $eli ? "WHERE f.activo IN (0,1)" : "WHERE f.activo=1";

    if ($status) $w .= " AND f.status='$status'";
    if ($tipo)   $w .= " AND f.tipo_factura='$tipo'";
    if ($q)      $w .= " AND (f.folio LIKE '%$q%' OR a.nombre LIKE '%$q%')";

    $sql = "SELECT f.*, a.nombre agente_nombre,
        (SELECT COUNT(*)
         FROM facturas_movimientos fm
         WHERE fm.factura_id=f.id AND fm.activo=1) num_movs
        FROM facturas f
        LEFT JOIN agentes a ON f.agente_id=a.id
        $w
        ORDER BY f.created_at DESC
        LIMIT 200";

    $res = mysqli_query($conn, $sql);

    if (!$res) {
        jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
    }

    $rows = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $rows[] = $r;
    }

    echo json_encode([
        'success' => true,
        'rows' => $rows
    ]);
    exit;
}

// ── GET ONE ───────────────────────────────────────────────────
if ($M === 'GET' && $A === 'get') {
    $id = intval($_GET['id'] ?? 0);

    $res = mysqli_query($conn, "SELECT * FROM facturas WHERE id=$id LIMIT 1");

    if (!$res) {
        jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
    }

    $r = mysqli_fetch_assoc($res);

    if (!$r) {
        jsonResponse(false, 'No encontrada.');
    }

    $movs = [];

    $rm = mysqli_query($conn, "SELECT fm.movimiento_id, m.origen, m.destino, m.fecha, m.num_caja
        FROM facturas_movimientos fm
        JOIN movimientos m ON m.id=fm.movimiento_id
        WHERE fm.factura_id=$id AND fm.activo=1");

    if ($rm) {
        while ($mv = mysqli_fetch_assoc($rm)) {
            $movs[] = $mv;
        }
    }

    $r['movimientos_ids'] = array_column($movs, 'movimiento_id');

    echo json_encode([
        'success' => true,
        'row' => $r,
        'movimientos' => $movs
    ]);
    exit;
}

// ── SAVE ──────────────────────────────────────────────────────
if ($M === 'POST' && ($A === 'save' || !$A)) {
    $id     = intval($_POST['id'] ?? 0);
    $editar = $id > 0;

    if ($editar && !puedo('facturas', 'editar')) {
        jsonResponse(false, 'Sin permiso para editar.');
    }

    if (!$editar && !puedo('facturas', 'crear')) {
        jsonResponse(false, 'Sin permiso para crear.');
    }

    $folio         = clean($conn, $_POST['folio'] ?? '');
    $status        = clean($conn, $_POST['status'] ?? 'borrador');
    $agente_id     = intval($_POST['agente_id'] ?? 0);
    $tipo_factura  = clean($conn, $_POST['tipo_factura'] ?? 'individual');
    $modo_factura  = clean($conn, $_POST['modo_factura'] ?? 'individual_por_movimiento');
    $monto         = floatval($_POST['monto'] ?? 0);
    $fecha_emision = clean($conn, $_POST['fecha_emision'] ?? '');
    $fecha_vence   = clean($conn, $_POST['fecha_vence'] ?? '');
    $fecha_pago    = clean($conn, $_POST['fecha_pago'] ?? '');
    $notas         = clean($conn, $_POST['notas'] ?? '');

    $movimientos = limpiarIdsMovimientos($_POST['movimientos'] ?? []);
    $montos_movimiento = $_POST['montos_movimiento'] ?? [];

    if (!array_key_exists($status, $label_status)) {
        $status = 'borrador';
    }

    if (!in_array($tipo_factura, $tipos_validos)) {
        $tipo_factura = 'individual';
    }

    if ($agente_id <= 0) {
        jsonResponse(false, 'Selecciona un agente.');
    }

    $agente_sql        = $agente_id > 0 ? $agente_id : "NULL";
    $fecha_emision_sql = $fecha_emision ? "'$fecha_emision'" : "NULL";
    $fecha_vence_sql   = $fecha_vence   ? "'$fecha_vence'"   : "NULL";
    $fecha_pago_sql    = $fecha_pago    ? "'$fecha_pago'"    : "NULL";

    // Edición: solo actualiza encabezado. No cambia movimientos ligados en esta fase.
    if ($editar) {
        $antes = obtenerAntes($conn, 'facturas', $id);

        if (!$antes) {
            jsonResponse(false, 'Factura no encontrada.');
        }

        $folioFinal = $folio ?: ($antes['folio'] ?? siguienteFolioFactura($conn));
        if ($folioFinal !== ($antes['folio'] ?? '')) {
            $dupCheck = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM facturas WHERE folio='$folioFinal' AND activo=1 AND id != $id"));
            if ($dupCheck) jsonResponse(false, "El folio «$folioFinal» ya está en uso por otra factura activa.");
        }

        $sql = "UPDATE facturas SET
            folio='$folioFinal',
            status='$status',
            agente_id=$agente_sql,
            tipo_factura='$tipo_factura',
            monto=$monto,
            fecha_emision=$fecha_emision_sql,
            fecha_vence=$fecha_vence_sql,
            fecha_pago=$fecha_pago_sql,
            notas='$notas'
            WHERE id=$id";

        if (!mysqli_query($conn, $sql)) {
            jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
        }

        $despues = obtenerAntes($conn, 'facturas', $id);

        registrarBitacora(
            $conn,
            'facturas',
            'editar',
            'facturas',
            $id,
            "Editó factura $folioFinal",
            $antes,
            $despues
        );

        jsonResponse(true, "Factura $folioFinal actualizada.");
    }

    // Nueva factura: requiere movimientos seleccionados.
    if (empty($movimientos)) {
        jsonResponse(false, 'Selecciona al menos un movimiento para facturar.');
    }

    foreach ($movimientos as $mid) {
        if (!movimientoDisponible($conn, $mid)) {
            jsonResponse(false, "El movimiento #$mid ya fue facturado o no está disponible.");
        }
    }

    mysqli_begin_transaction($conn);

    try {
        $foliosCreados = [];

        if ($modo_factura === 'individual_por_movimiento' || $tipo_factura === 'individual') {
            if ($folio && preg_match('/[0-9]/', $folio)) {
                $num_folio = intval(preg_replace('/\D+/', '', $folio));
                $contador  = $num_folio > 0 ? $num_folio : numeroDesdeFolio(siguienteFolioFactura($conn));
            } else {
                $contador = numeroDesdeFolio(siguienteFolioFactura($conn));
            }

            foreach ($movimientos as $mid) {
                $monto_ind = floatval($montos_movimiento[$mid] ?? 0);

                if ($monto_ind <= 0) {
                    throw new Exception("Falta monto para el movimiento #$mid.");
                }

                $folioNuevo = folioDesdeNumero($contador);
                $dupInd = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT id FROM facturas WHERE folio='$folioNuevo' AND activo=1"));
                if ($dupInd) throw new Exception("El folio «$folioNuevo» ya está en uso. Elige un número de inicio diferente.");

                $sql = "INSERT INTO facturas
                    (folio, status, agente_id, tipo_factura, monto, fecha_emision, fecha_vence, fecha_pago, notas)
                    VALUES
                    ('$folioNuevo', '$status', $agente_sql, 'individual', $monto_ind, $fecha_emision_sql, $fecha_vence_sql, $fecha_pago_sql, '$notas')";

                if (!mysqli_query($conn, $sql)) {
                    throw new Exception('Error BD creando factura: ' . mysqli_error($conn));
                }

                $fid = mysqli_insert_id($conn);

                if (!ligarMovimientoFactura($conn, $fid, $mid)) {
                    throw new Exception('Error ligando movimiento: ' . mysqli_error($conn));
                }

                $despues = obtenerAntes($conn, 'facturas', $fid);

                registrarBitacora(
                    $conn,
                    'facturas',
                    'crear',
                    'facturas',
                    $fid,
                    "Creó factura individual $folioNuevo para movimiento #$mid",
                    null,
                    $despues
                );

                $foliosCreados[] = $folioNuevo;
                $contador++;
            }

            mysqli_commit($conn);

            jsonResponse(true, 'Facturas creadas: ' . implode(', ', $foliosCreados));
        }

        // Consolidada / grupal / factoraje
        if ($monto <= 0) {
            throw new Exception('Captura el monto total de la factura consolidada.');
        }

        $folioNuevo = ($folio && trim($folio) !== '') ? $folio : siguienteFolioFactura($conn);
        $dupGrup = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM facturas WHERE folio='$folioNuevo' AND activo=1"));
        if ($dupGrup) throw new Exception("El folio «$folioNuevo» ya está en uso. Elige un número diferente.");

        $tipoGuardar = $tipo_factura === 'factoraje' ? 'factoraje' : 'grupal';

        $sql = "INSERT INTO facturas
            (folio, status, agente_id, tipo_factura, monto, fecha_emision, fecha_vence, fecha_pago, notas)
            VALUES
            ('$folioNuevo', '$status', $agente_sql, '$tipoGuardar', $monto, $fecha_emision_sql, $fecha_vence_sql, $fecha_pago_sql, '$notas')";

        if (!mysqli_query($conn, $sql)) {
            throw new Exception('Error BD creando factura: ' . mysqli_error($conn));
        }

        $fid = mysqli_insert_id($conn);

        foreach ($movimientos as $mid) {
            if (!ligarMovimientoFactura($conn, $fid, $mid)) {
                throw new Exception('Error ligando movimiento: ' . mysqli_error($conn));
            }
        }

        $despues = obtenerAntes($conn, 'facturas', $fid);

        registrarBitacora(
            $conn,
            'facturas',
            'crear',
            'facturas',
            $fid,
            "Creó factura consolidada $folioNuevo con " . count($movimientos) . " movimientos",
            null,
            $despues
        );

        mysqli_commit($conn);

        jsonResponse(true, "Factura consolidada $folioNuevo registrada.");

    } catch (Exception $e) {
        mysqli_rollback($conn);
        jsonResponse(false, $e->getMessage());
    }
}

// ── CAMBIO RÁPIDO DE STATUS ───────────────────────────────────
if ($M === 'POST' && $A === 'cambio_status') {
    if (!puedo('facturas', 'editar')) {
        jsonResponse(false, 'Sin permiso.');
    }

    $id       = intval($_POST['id'] ?? 0);
    $nuevo_st = clean($conn, $_POST['status'] ?? '');

    if (!array_key_exists($nuevo_st, $label_status)) {
        jsonResponse(false, 'Status no válido.');
    }

    $antes = obtenerAntes($conn, 'facturas', $id);

    if (!$antes) {
        jsonResponse(false, 'Factura no encontrada.');
    }

    $folio = $antes['folio'] ?? "#$id";

    // Validate allowed status transitions
    $transiciones = [
        'borrador'   => ['asignada', 'cancelada'],
        'asignada'   => ['borrador', 'en_proceso', 'cancelada'],
        'en_proceso' => ['asignada', 'pagada', 'cancelada'],
        'pagada'     => [],
        'cancelada'  => [],
    ];
    $estado_actual = $antes['status'] ?? '';
    $permitidos    = $transiciones[$estado_actual] ?? [];
    if (!in_array($nuevo_st, $permitidos)) {
        jsonResponse(false, "Transición no permitida: «{$estado_actual}» → «{$nuevo_st}».");
    }

    $sqlPago = $nuevo_st === 'pagada' ? ", fecha_pago=CURDATE()" : "";

    if (!mysqli_query($conn, "UPDATE facturas SET status='$nuevo_st' $sqlPago WHERE id=$id")) {
        jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
    }

    // Liberar movimientos al cancelar la factura
    if ($nuevo_st === 'cancelada') {
        $movs_rel = mysqli_query($conn, "SELECT movimiento_id FROM facturas_movimientos WHERE factura_id=$id AND activo=1");
        if ($movs_rel) {
            while ($mv = mysqli_fetch_assoc($movs_rel)) {
                mysqli_query($conn, "UPDATE movimientos SET facturado=0 WHERE id=" . intval($mv['movimiento_id']));
            }
        }
    }

    $despues = obtenerAntes($conn, 'facturas', $id);

    registrarBitacora(
        $conn,
        'facturas',
        'cambio_status',
        'facturas',
        $id,
        "Status factura $folio: «{$antes['status']}» → «{$nuevo_st}»",
        $antes,
        $despues
    );

    jsonResponse(true, 'Status actualizado: ' . $label_status[$nuevo_st]);
}

// ── DELETE ────────────────────────────────────────────────────
if ($M === 'POST' && $A === 'delete') {
    if (!puedo('facturas', 'eliminar')) {
        jsonResponse(false, 'Sin permiso.');
    }

    $id    = intval($_POST['id'] ?? 0);
    $antes = obtenerAntes($conn, 'facturas', $id);
    $uid   = intval($_SESSION['usuario_id'] ?? 0);

    if (!$antes) {
        jsonResponse(false, 'Factura no encontrada.');
    }

    $movs = mysqli_query($conn, "SELECT movimiento_id FROM facturas_movimientos WHERE factura_id=$id AND activo=1");

    if ($movs) {
        while ($mv = mysqli_fetch_assoc($movs)) {
            $movimiento_id = intval($mv['movimiento_id']);
            mysqli_query($conn, "UPDATE movimientos SET facturado=0 WHERE id=$movimiento_id");
        }
    }

    mysqli_query($conn, "UPDATE facturas_movimientos SET activo=0 WHERE factura_id=$id");

    if (!mysqli_query($conn, "UPDATE facturas SET activo=0, deleted_at=NOW(), deleted_by=$uid WHERE id=$id")) {
        jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
    }

    registrarBitacora(
        $conn,
        'facturas',
        'eliminar',
        'facturas',
        $id,
        "Eliminó factura {$antes['folio']}",
        $antes,
        null
    );

    jsonResponse(true, 'Factura eliminada. Los movimientos vuelven a estar disponibles.');
}

// ── RESTAURAR ─────────────────────────────────────────────────
if ($M === 'POST' && $A === 'restaurar') {
    if (!puedo('facturas', 'eliminar')) {
        jsonResponse(false, 'Sin permiso.');
    }

    $id    = intval($_POST['id'] ?? 0);
    $antes = obtenerAntes($conn, 'facturas', $id);

    if (!$antes) {
        jsonResponse(false, 'Factura no encontrada.');
    }

    $movs = mysqli_query($conn, "SELECT movimiento_id FROM facturas_movimientos WHERE factura_id=$id AND activo=0");

    if ($movs) {
        while ($mv = mysqli_fetch_assoc($movs)) {
            $movimiento_id = intval($mv['movimiento_id']);

            $check = mysqli_query($conn, "
                SELECT id
                FROM facturas_movimientos
                WHERE movimiento_id=$movimiento_id
                AND activo=1
                LIMIT 1
            ");

            if ($check && mysqli_num_rows($check) > 0) {
                jsonResponse(false, "No se puede restaurar. El movimiento #$movimiento_id ya está ligado a otra factura activa.");
            }
        }
    }

    mysqli_query($conn, "UPDATE facturas_movimientos SET activo=1 WHERE factura_id=$id");

    $movs2 = mysqli_query($conn, "SELECT movimiento_id FROM facturas_movimientos WHERE factura_id=$id AND activo=1");

    if ($movs2) {
        while ($mv = mysqli_fetch_assoc($movs2)) {
            $movimiento_id = intval($mv['movimiento_id']);
            mysqli_query($conn, "UPDATE movimientos SET facturado=1 WHERE id=$movimiento_id");
        }
    }

    if (!mysqli_query($conn, "UPDATE facturas SET activo=1, deleted_at=NULL, deleted_by=NULL WHERE id=$id")) {
        jsonResponse(false, 'Error BD: ' . mysqli_error($conn));
    }

    $despues = obtenerAntes($conn, 'facturas', $id);

    registrarBitacora(
        $conn,
        'facturas',
        'restaurar',
        'facturas',
        $id,
        "Restauró factura {$antes['folio']}",
        $antes,
        $despues
    );

    jsonResponse(true, "Factura {$antes['folio']} restaurada.");
}

jsonResponse(false, 'Acción no reconocida: ' . $A);