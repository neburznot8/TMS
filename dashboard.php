<?php
// /TMS/dashboard.php
$pageTitle    = 'Dashboard';
$activeModule = 'dashboard';
require_once __DIR__ . '/includes/layout.php';

// ─── Stats del dashboard ──────────────────────────────────
$stats = [

    'facturas_pend' => mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c 
         FROM facturas 
         WHERE activo=1 
         AND status IN('borrador','asignada','en_proceso')"
    ))['c'] ?? 0,

    'facturas_pagadas' => mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c 
         FROM facturas 
         WHERE activo=1 
         AND status='pagada'"
    ))['c'] ?? 0,

    'movimientos_hoy' => mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c 
         FROM movimientos 
         WHERE activo=1 
         AND fecha=CURDATE()"
    ))['c'] ?? 0,

    'movimientos_proceso' => mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) c 
         FROM movimientos 
         WHERE activo=1 
         AND status='en_proceso'"
    ))['c'] ?? 0,
];

// Últimos 8 movimientos
$movimientos_recientes = mysqli_query($conn,
    "SELECT m.*, a.nombre agente_nombre, o.nombre operador_nombre, u.numero unidad_num
     FROM movimientos m
     LEFT JOIN agentes a ON m.agente_id = a.id
     LEFT JOIN operadores o ON m.operador_id = o.id
     LEFT JOIN unidades u ON m.unidad_id = u.id
     WHERE m.activo = 1
     ORDER BY m.created_at DESC LIMIT 8");

$badge_status = [
    'asignado'   => 'badge-asignado',
    'en_proceso' => 'badge-proceso',
    'finalizado' => 'badge-finalizado',
    'cancelado'  => 'badge-cancelado',
];
$label_status = [
    'asignado'   => 'Asignado',
    'en_proceso' => 'En proceso',
    'finalizado' => 'Finalizado',
    'cancelado'  => 'Cancelado',
];
?>

<div class="page-header">
    <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?></div>
    </div>
    <a href="/TMS/modulos/movimientos/form.php" class="btn btn-accent">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Nuevo Movimiento
    </a>
</div>

<!-- Stats -->

<div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">

    <div class="stat-card">
        <div class="stat-label">Facturas Pendientes</div>
        <div class="stat-value" style="color:<?= $stats['facturas_pend'] > 0 ? 'var(--warning)' : 'var(--navy)' ?>">
            <?= $stats['facturas_pend'] ?>
        </div>
        <div class="stat-sub">por cobrar</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Facturas Pagadas</div>
        <div class="stat-value" style="color:var(--success)">
            <?= $stats['facturas_pagadas'] ?>
        </div>
        <div class="stat-sub">completadas</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Movimientos Hoy</div>
        <div class="stat-value">
            <?= $stats['movimientos_hoy'] ?>
        </div>
        <div class="stat-sub"><?= date('d M') ?></div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Movimientos en Proceso</div>
        <div class="stat-value" style="color:<?= $stats['movimientos_proceso'] > 0 ? 'var(--status-proceso)' : 'var(--navy)' ?>">
            <?= $stats['movimientos_proceso'] ?>
        </div>
        <div class="stat-sub">activos</div>
    </div>

</div>

<!-- Movimientos recientes -->
<div class="card">
    <div class="card-header">
        <span class="card-title">Movimientos Recientes</span>
        <a href="/TMS/modulos/movimientos/index.php" class="btn btn-outline btn-sm">Ver todos</a>
    </div>

    <?php if (mysqli_num_rows($movimientos_recientes) === 0): ?>
        <p style="color:var(--text-muted);font-size:14px;text-align:center;padding:24px 0;">
            No hay movimientos registrados aún.
        </p>
    <?php else: ?>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Origen → Destino</th>
                    <th class="hide-mobile">Agente</th>
                    <th class="hide-mobile">Operador</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php while ($mov = mysqli_fetch_assoc($movimientos_recientes)): ?>
                <tr>
                    <td><?= date('d/m/y', strtotime($mov['fecha'])) ?></td>
                    <td>
                        <strong style="font-size:13px;"><?= htmlspecialchars($mov['origen']) ?></strong>
                        <span style="color:var(--text-muted);"> → </span>
                        <strong style="font-size:13px;"><?= htmlspecialchars($mov['destino']) ?></strong>
                        <?php if ($mov['num_caja']): ?>
                            <br><span style="font-size:11px;color:var(--text-muted);">Caja: <?= htmlspecialchars($mov['num_caja']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="hide-mobile"><?= htmlspecialchars($mov['agente_nombre'] ?? '—') ?></td>
                    <td class="hide-mobile"><?= htmlspecialchars($mov['operador_nombre'] ?? '—') ?></td>
                    <td>
                        <span class="badge <?= $badge_status[$mov['status']] ?? 'badge-secondary' ?>">
                            <?= $label_status[$mov['status']] ?? $mov['status'] ?>
                        </span>
                    </td>
                    <td>
                        <a href="/TMS/modulos/movimientos/form.php?id=<?= $mov['id'] ?>" class="btn btn-outline btn-sm btn-icon" title="Editar">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- FAB móvil -->
<button class="fab" onclick="window.location='/TMS/modulos/movimientos/form.php'" title="Nuevo movimiento">
    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
</button>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
