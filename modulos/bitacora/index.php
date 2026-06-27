<?php
// /TMS/modulos/bitacora/index.php
$pageTitle    = 'Bitácora';
$activeModule = 'bitacora';
require_once __DIR__ . '/../../includes/layout.php';
if ($_SESSION['usuario_rol'] !== 'admin') { header('Location: /TMS/dashboard.php'); exit; }

$filtro_modulo  = clean($conn, $_GET['modulo']  ?? '');
$filtro_accion  = clean($conn, $_GET['accion']  ?? '');
$filtro_usuario = clean($conn, $_GET['usuario'] ?? '');
$filtro_fecha   = clean($conn, $_GET['fecha']   ?? '');
$pagina         = max(1, intval($_GET['p'] ?? 1));
$por_pagina     = 50;
$offset         = ($pagina - 1) * $por_pagina;

$where = "WHERE 1";
if ($filtro_modulo)  $where .= " AND modulo='$filtro_modulo'";
if ($filtro_accion)  $where .= " AND accion='$filtro_accion'";
if ($filtro_usuario) $where .= " AND usuario_nombre LIKE '%$filtro_usuario%'";
if ($filtro_fecha)   $where .= " AND DATE(created_at)='$filtro_fecha'";

$total   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM bitacora $where"))['c'];
$result  = mysqli_query($conn, "SELECT * FROM bitacora $where ORDER BY created_at DESC LIMIT $por_pagina OFFSET $offset");
$paginas = ceil($total / $por_pagina);

$modulos_dist = mysqli_query($conn, "SELECT DISTINCT modulo FROM bitacora ORDER BY modulo");

$badge_accion = [
    'crear'=>'badge-success','editar'=>'badge-warning','eliminar'=>'badge-danger',
    'restaurar'=>'badge-info','cambio_status'=>'badge-warning',
    'subir_archivo'=>'badge-info','eliminar_archivo'=>'badge-danger',
    'login'=>'badge-success','logout'=>'badge-secondary','ver'=>'badge-secondary',
];
$label_accion = [
    'crear'=>'Crear','editar'=>'Editar','eliminar'=>'Eliminar','restaurar'=>'Restaurar',
    'cambio_status'=>'Status','subir_archivo'=>'Subir archivo',
    'eliminar_archivo'=>'Eliminar archivo','login'=>'Login','logout'=>'Logout','ver'=>'Ver',
];

$qs_filtros = http_build_query(array_filter([
    'modulo'=>$filtro_modulo,'accion'=>$filtro_accion,
    'usuario'=>$filtro_usuario,'fecha'=>$filtro_fecha
]));
?>

<div class="page-header">
    <div>
        <div class="page-title">Bitácora de Auditoría</div>
        <div class="page-subtitle"><?= number_format($total) ?> registros totales</div>
    </div>
    <a href="api.php?action=export&<?= $qs_filtros ?>" class="btn btn-outline btn-sm">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Exportar CSV
    </a>
</div>

<!-- Filtros -->
<form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:flex-end;">
    <div class="form-group" style="min-width:130px;margin:0;">
        <label>Módulo</label>
        <select name="modulo" onchange="this.form.submit()">
            <option value="">Todos</option>
            <?php while ($m = mysqli_fetch_assoc($modulos_dist)): ?>
            <option value="<?= $m['modulo'] ?>" <?= $filtro_modulo===$m['modulo']?'selected':'' ?>>
                <?= ucfirst($m['modulo']) ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="form-group" style="min-width:130px;margin:0;">
        <label>Acción</label>
        <select name="accion" onchange="this.form.submit()">
            <option value="">Todas</option>
            <?php foreach ($label_accion as $v=>$l): ?>
            <option value="<?= $v ?>" <?= $filtro_accion===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group" style="min-width:150px;margin:0;">
        <label>Usuario</label>
        <input type="text" name="usuario" value="<?= htmlspecialchars($filtro_usuario) ?>" placeholder="Nombre…">
    </div>
    <div class="form-group" style="min-width:140px;margin:0;">
        <label>Fecha</label>
        <input type="date" name="fecha" value="<?= htmlspecialchars($filtro_fecha) ?>">
    </div>
    <input type="hidden" name="p" value="1">
    <button type="submit" class="btn btn-primary" style="margin-top:auto;">Filtrar</button>
    <a href="?" class="btn btn-outline" style="margin-top:auto;">Limpiar</a>
</form>

<!-- Tabla -->
<div class="card" style="padding:0;">
<?php if (mysqli_num_rows($result) === 0): ?>
    <div style="padding:40px;text-align:center;color:var(--text-muted);">Sin registros con los filtros aplicados.</div>
<?php else: ?>
<div class="table-wrapper">
<table>
    <thead>
        <tr>
            <th>Fecha / Hora</th>
            <th>Usuario</th>
            <th>Módulo</th>
            <th>Acción</th>
            <th>Descripción</th>
            <th class="hide-mobile">Registro</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
    <tr>
        <td style="white-space:nowrap;font-size:12px;">
            <div><?= date('d/m/Y', strtotime($row['created_at'])) ?></div>
            <strong style="font-family:monospace;"><?= date('H:i:s', strtotime($row['created_at'])) ?></strong>
        </td>
        <td>
            <div style="font-size:13px;font-weight:500;"><?= htmlspecialchars($row['usuario_nombre'] ?? '—') ?></div>
            <?php if ($row['ip']): ?>
            <div style="font-size:10px;color:var(--text-muted);font-family:monospace;"><?= htmlspecialchars($row['ip']) ?></div>
            <?php endif; ?>
        </td>
        <td style="font-size:13px;font-weight:500;color:var(--navy);"><?= ucfirst(htmlspecialchars($row['modulo'])) ?></td>
        <td>
            <span class="badge <?= $badge_accion[$row['accion']] ?? 'badge-secondary' ?>">
                <?= $label_accion[$row['accion']] ?? htmlspecialchars($row['accion']) ?>
            </span>
        </td>
        <td style="font-size:13px;max-width:240px;">
            <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"
                 title="<?= htmlspecialchars($row['descripcion']??'') ?>">
                <?= htmlspecialchars($row['descripcion'] ?? '—') ?>
            </div>
        </td>
        <td class="hide-mobile" style="font-size:11px;color:var(--text-muted);font-family:monospace;">
            <?= $row['tabla'] ? htmlspecialchars($row['tabla']).'<br>#'.$row['registro_id'] : '—' ?>
        </td>
        <td>
            <?php if (!empty($row['json_antes']) || !empty($row['json_despues'])): ?>
            <button onclick="verDiff(<?= $row['id'] ?>)"
                    class="btn btn-outline btn-sm btn-icon" title="Ver detalle de cambios">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </button>
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</div>

<!-- Paginación -->
<?php if ($paginas > 1): ?>
<div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between;
            border-top:1px solid var(--border);flex-wrap:wrap;gap:8px;">
    <div style="font-size:13px;color:var(--text-muted);">
        Página <?= $pagina ?> de <?= $paginas ?> · <?= number_format($total) ?> registros
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <?php if ($pagina > 1): ?>
        <a href="?<?= $qs_filtros ?>&p=<?= $pagina-1 ?>" class="btn btn-outline btn-sm">← Ant.</a>
        <?php endif; ?>
        <?php for ($i = max(1,$pagina-2); $i <= min($paginas,$pagina+2); $i++): ?>
        <a href="?<?= $qs_filtros ?>&p=<?= $i ?>"
           class="btn btn-sm <?= $i===$pagina?'btn-primary':'btn-outline' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($pagina < $paginas): ?>
        <a href="?<?= $qs_filtros ?>&p=<?= $pagina+1 ?>" class="btn btn-outline btn-sm">Sig. →</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
</div>

<!-- Modal DIFF -->
<div class="modal-backdrop" id="modalDiff">
    <div class="modal" style="max-width:680px;">
        <div class="modal-header">
            <span class="modal-title">Detalle del Evento</span>
            <button class="modal-close" onclick="closeModal('modalDiff')">&times;</button>
        </div>
        <div class="modal-body" id="diff-contenido" style="padding:0;min-height:120px;">
            <div style="padding:30px;text-align:center;color:var(--text-muted);">Selecciona un registro.</div>
        </div>
    </div>
</div>

<script>
async function verDiff(id) {
    const contenido = document.getElementById('diff-contenido');
    contenido.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-muted);">Cargando detalle…</div>';
    openModal('modalDiff');
    try {
        const res  = await fetch('api.php?action=diff&id=' + id);
        const data = await res.json();
        contenido.innerHTML = data.html || '<p style="padding:20px;color:var(--danger);">Error al cargar.</p>';
    } catch(e) {
        contenido.innerHTML = '<p style="padding:20px;color:var(--danger);">Error de conexión.</p>';
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/layout_end.php'; ?>
