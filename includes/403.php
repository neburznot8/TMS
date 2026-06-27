<?php
// /TMS/includes/403.php — Página de acceso denegado
// Se incluye desde verificarPermiso() cuando el usuario no tiene acceso
$pageTitle    = 'Acceso Denegado';
$activeModule = '';
if (!isset($conn)) require_once $_SERVER['DOCUMENT_ROOT'].'/TMS/config/db.php';
include $_SERVER['DOCUMENT_ROOT'].'/TMS/includes/layout.php';
?>
<div style="text-align:center;padding:60px 20px;">
    <div style="width:72px;height:72px;border-radius:20px;background:var(--danger-bg);
        display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--danger)" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"/>
            <line x1="15" y1="9" x2="9" y2="15"/>
            <line x1="9" y1="9" x2="15" y2="15"/>
        </svg>
    </div>
    <div style="font-size:22px;font-weight:600;color:var(--navy);margin-bottom:10px;">
        Acceso Denegado
    </div>
    <p style="color:var(--text-muted);font-size:15px;max-width:380px;margin:0 auto 28px;">
        No tienes permiso para ver este módulo.<br>
        Contacta al administrador si crees que es un error.
    </p>
    <a href="/TMS/dashboard.php" class="btn btn-primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="15 18 9 12 15 6"/>
        </svg>
        Ir al Dashboard
    </a>
</div>
<?php include $_SERVER['DOCUMENT_ROOT'].'/TMS/includes/layout_end.php'; ?>
