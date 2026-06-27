<?php
// /TMS/modulos/bitacora/api.php
// Endpoint puro JSON — no carga layout ni HTML
require_once __DIR__ . '/../../config/db.php';
verificarSesion();
if ($_SESSION['usuario_rol'] !== 'admin') {
    echo json_encode(['success'=>false,'message'=>'Sin permiso.']); exit;
}
header('Content-Type: application/json; charset=utf-8');

$action = clean($conn, $_GET['action'] ?? 'diff');

// ── DIFF: detalle de un registro ──────────────────────────────
if ($action === 'diff') {
    $did = intval($_GET['id'] ?? 0);
    $b   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bitacora WHERE id=$did LIMIT 1"));
    if (!$b) { echo json_encode(['success'=>false,'html'=>'<p>Registro no encontrado.</p>']); exit; }

    $antes   = !empty($b['json_antes'])   ? json_decode($b['json_antes'],   true) : null;
    $despues = !empty($b['json_despues']) ? json_decode($b['json_despues'], true) : null;
    $ignorar = ['updated_at','activo','deleted_at','deleted_by','password','created_at'];

    $label_accion = [
        'crear'=>'Crear','editar'=>'Editar','eliminar'=>'Eliminar','restaurar'=>'Restaurar',
        'cambio_status'=>'Cambio status','subir_archivo'=>'Subir archivo',
        'eliminar_archivo'=>'Eliminar archivo','login'=>'Login','logout'=>'Logout',
    ];
    $badge = ['crear'=>'badge-success','editar'=>'badge-warning','eliminar'=>'badge-danger',
              'restaurar'=>'badge-info','cambio_status'=>'badge-warning','login'=>'badge-success',
              'logout'=>'badge-secondary','subir_archivo'=>'badge-info','eliminar_archivo'=>'badge-danger'];

    ob_start(); ?>
    <div style="padding:20px 24px;">

        <!-- Cabecera del evento -->
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
            <span class="badge <?= $badge[$b['accion']] ?? 'badge-secondary' ?>">
                <?= $label_accion[$b['accion']] ?? htmlspecialchars($b['accion']) ?>
            </span>
            <span style="font-size:13px;color:var(--navy);font-weight:500;"><?= ucfirst(htmlspecialchars($b['modulo'])) ?></span>
            <span style="font-size:12px;color:var(--text-muted);">·</span>
            <span style="font-size:12px;color:var(--text-muted);"><?= date('d/m/Y H:i:s', strtotime($b['created_at'])) ?></span>
            <span style="font-size:12px;color:var(--text-muted);">·</span>
            <span style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($b['usuario_nombre'] ?? '—') ?></span>
            <?php if ($b['ip']): ?>
            <span style="font-size:11px;color:var(--text-muted);font-family:monospace;">(<?= htmlspecialchars($b['ip']) ?>)</span>
            <?php endif; ?>
        </div>

        <!-- Descripción -->
        <?php if ($b['descripcion']): ?>
        <div style="background:var(--surface);border-radius:var(--radius-sm);padding:10px 14px;
                    font-size:13px;color:var(--text);margin-bottom:16px;border-left:3px solid var(--navy-mid);">
            <?= htmlspecialchars($b['descripcion']) ?>
        </div>
        <?php endif; ?>

        <?php if ($antes || $despues):
            $campos = array_unique(array_merge(
                $antes   ? array_keys($antes)   : [],
                $despues ? array_keys($despues) : []
            ));
            $filas = [];
            foreach ($campos as $campo) {
                if (in_array($campo, $ignorar)) continue;
                $va = $antes[$campo]   ?? null;
                $vd = $despues[$campo] ?? null;
                // Para crear: mostrar todos los campos con valor
                if (!$antes && ($vd === null || $vd === '')) continue;
                // Para editar/eliminar: solo cambios
                if ($antes && (string)$va === (string)$vd) continue;
                $filas[] = ['campo'=>$campo,'antes'=>$va,'despues'=>$vd];
            }
        ?>

        <?php if ($filas): ?>
        <div style="font-size:12px;font-weight:600;color:var(--text-muted);
                    text-transform:uppercase;letter-spacing:.8px;margin-bottom:8px;">
            <?= $antes ? 'Campos modificados' : 'Valores registrados' ?>
        </div>
        <div style="overflow-x:auto;border-radius:var(--radius-sm);border:1px solid var(--border);">
        <table style="width:100%;font-size:13px;border-collapse:collapse;">
            <thead>
                <tr style="background:var(--surface);">
                    <th style="padding:9px 14px;text-align:left;border-bottom:1px solid var(--border);font-size:11px;text-transform:uppercase;letter-spacing:.5px;">Campo</th>
                    <?php if ($antes): ?>
                    <th style="padding:9px 14px;text-align:left;border-bottom:1px solid var(--border);font-size:11px;color:var(--danger);">Antes</th>
                    <?php endif; ?>
                    <th style="padding:9px 14px;text-align:left;border-bottom:1px solid var(--border);font-size:11px;color:var(--success);"><?= $antes ? 'Después' : 'Valor' ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($filas as $i => $f): ?>
            <tr style="<?= $i % 2 === 0 ? '' : 'background:var(--surface);' ?>">
                <td style="padding:8px 14px;border-bottom:1px solid var(--border);
                           font-family:monospace;font-weight:600;font-size:12px;color:var(--navy);
                           white-space:nowrap;">
                    <?= htmlspecialchars($f['campo']) ?>
                </td>
                <?php if ($antes): ?>
                <td style="padding:8px 14px;border-bottom:1px solid var(--border);
                           color:var(--danger);font-family:monospace;font-size:12px;word-break:break-all;">
                    <?= $f['antes'] !== null ? htmlspecialchars($f['antes']) : '<em style="opacity:.5;">vacío</em>' ?>
                </td>
                <?php endif; ?>
                <td style="padding:8px 14px;border-bottom:1px solid var(--border);
                           color:var(--success);font-family:monospace;font-size:12px;word-break:break-all;">
                    <?= $f['despues'] !== null ? htmlspecialchars($f['despues']) : '<em style="opacity:.5;">vacío</em>' ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <p style="color:var(--text-muted);font-size:13px;padding:12px 0;">
            <?= $antes ? 'No se detectaron cambios en campos principales.' : 'Sin detalle de campos para esta acción.' ?>
        </p>
        <?php endif; ?>

        <?php else: ?>
        <p style="color:var(--text-muted);font-size:13px;">Sin detalle de campos para esta acción.</p>
        <?php endif; ?>

    </div>
    <?php
    $html = ob_get_clean();
    echo json_encode(['success'=>true, 'html'=>$html]);
    exit;
}

// ── EXPORT CSV ────────────────────────────────────────────────
if ($action === 'export') {
    $filtro_modulo  = clean($conn, $_GET['modulo']  ?? '');
    $filtro_accion  = clean($conn, $_GET['accion']  ?? '');
    $filtro_usuario = clean($conn, $_GET['usuario'] ?? '');
    $filtro_fecha   = clean($conn, $_GET['fecha']   ?? '');

    $where = "WHERE 1";
    if ($filtro_modulo)  $where .= " AND modulo='$filtro_modulo'";
    if ($filtro_accion)  $where .= " AND accion='$filtro_accion'";
    if ($filtro_usuario) $where .= " AND usuario_nombre LIKE '%$filtro_usuario%'";
    if ($filtro_fecha)   $where .= " AND DATE(created_at)='$filtro_fecha'";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bitacora_tms_'.date('Ymd_His').'.csv"');
    echo "\xEF\xBB\xBF";
    echo "ID,Fecha,Usuario,IP,Módulo,Acción,Tabla,ID Registro,Descripción\n";

    $res = mysqli_query($conn, "SELECT * FROM bitacora $where ORDER BY created_at DESC");
    while ($r = mysqli_fetch_assoc($res)) {
        $fila = [$r['id'],$r['created_at'],$r['usuario_nombre'],$r['ip'],
                 $r['modulo'],$r['accion'],$r['tabla'],$r['registro_id'],$r['descripcion']];
        echo implode(',', array_map(fn($v)=>'"'.str_replace('"','""',(string)$v).'"', $fila))."\n";
    }
    exit;
}

echo json_encode(['success'=>false,'message'=>'Acción no reconocida.']);
