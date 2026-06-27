<?php
// /TMS/includes/layout.php
// Uso: include al inicio de cada módulo
// Variables esperadas: $pageTitle, $activeModule

require_once $_SERVER['DOCUMENT_ROOT'] . '/TMS/config/db.php';
verificarSesion();

$usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Usuario';
$usuario_rol    = $_SESSION['usuario_rol']    ?? 'operador';
$iniciales      = strtoupper(substr($usuario_nombre, 0, 1) .
                  (strpos($usuario_nombre, ' ') !== false
                    ? substr(strrchr($usuario_nombre, ' '), 1, 1)
                    : ''));
$pageTitle      = $pageTitle ?? 'TMS';
$activeModule   = $activeModule ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> — TMS</title>
    <script>
    // Aplica el tema guardado ANTES de pintar, para evitar parpadeo del tema por defecto.
    (function () {
        try {
            var t = localStorage.getItem('tms_theme');
            if (t === 'dark' || t === 'green' || t === 'orange' || t === 'neptune') {
                document.documentElement.setAttribute('data-theme', t);
            }
        } catch (e) {}
    })();
    </script>
    <link rel="stylesheet" href="/TMS/assets/css/theme.css">
</head>
<body data-module="<?= $activeModule ?>">

<!-- ─ OVERLAY MÓVIL ─────────────────────────────────────── -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ─ SIDEBAR ───────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        
            <div class="sidebar-logo-icon">
                <img src="<?= BASE_URL ?>/assets/logo.png" alt="TMS Logo" class="sidebar-logo-img">
            </div>
           
        <div class="sidebar-sub">Transport Mgmt System</div>
    </div>

    <div style="padding: 12px 20px; border-bottom: 1px solid rgba(255,255,255,0.08);">
        <div class="sidebar-user-name"><?= htmlspecialchars($usuario_nombre) ?></div>
        <div class="sidebar-user-role"><?= ucfirst($usuario_rol) ?></div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section">Principal</div>
        <?php if (puedo('dashboard')): ?>
        <a href="/TMS/dashboard.php" class="nav-link" data-module="dashboard">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>
        <?php endif; ?>
        <?php if (puedo('movimientos')): ?>
        <a href="/TMS/modulos/movimientos/index.php" class="nav-link" data-module="movimientos">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Movimientos
        </a>
        <?php endif; ?>
        <?php if (puedo('facturas')): ?>
        <a href="/TMS/modulos/facturas/index.php" class="nav-link" data-module="facturas">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          
         Facturas
        </a>
        <?php endif; ?>
        <?php if (puedo('reportes')): ?>
        <a href="/TMS/modulos/reportes/index.php" class="nav-link" data-module="reportes">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            Reportes
        </a>
        <?php endif; ?>

        <?php if (puedo('unidades') || puedo('operadores') || puedo('agentes') || puedo('bodegas')): ?>
   


        <div class="nav-section">Catálogos</div>
        <?php endif; ?>
        <?php if (puedo('unidades')): ?>
        <a href="/TMS/modulos/unidades/index.php" class="nav-link" data-module="unidades">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Unidades
        </a>
        <?php endif; ?>
        <?php if (puedo('operadores')): ?>
        <a href="/TMS/modulos/operadores/index.php" class="nav-link" data-module="operadores">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Operadores
        </a>
        <?php endif; ?>
        <?php if (puedo('agentes')): ?>
        <a href="/TMS/modulos/agentes/index.php" class="nav-link" data-module="agentes">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            Agentes
        </a>
        <?php endif; ?>
        <?php if (puedo('bodegas')): ?>
        <a href="/TMS/modulos/bodegas/index.php" class="nav-link" data-module="bodegas">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            Bodegas
        </a>
        <?php endif; ?>

        <?php if (puedo('compania')): ?>
        <div class="nav-section">Empresa</div>
        <a href="/TMS/modulos/compania/index.php" class="nav-link" data-module="compania">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
            Mi Compañía
        </a>
        <?php endif; ?>

        <div class="nav-section">Mi Cuenta</div>
        <a href="/TMS/modulos/perfil/index.php" class="nav-link" data-module="perfil">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
            Mi Perfil
        </a>

        <?php if ($usuario_rol === 'admin'): ?>
        <div class="nav-section">Sistema</div>
        <a href="/TMS/modulos/usuarios/index.php" class="nav-link" data-module="usuarios">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Usuarios
        </a>
        <a href="/TMS/modulos/permisos/index.php" class="nav-link" data-module="permisos">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            Permisos
        </a>
        <a href="/TMS/modulos/bitacora/index.php" class="nav-link" data-module="bitacora">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="16" y1="21" x2="8" y2="21"/></svg>
            Bitácora
        </a>
        <?php endif; ?>
    </nav>
    </nav>

    <div class="sidebar-footer">
        <a href="/TMS/auth/logout.php" class="btn-logout">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Cerrar Sesión
        </a>
    </div>
</aside>

<!-- ─ CONTENIDO PRINCIPAL ───────────────────────────────── -->
<div class="main-content">
    <header class="topbar">
        <div class="topbar-left">
            <button class="btn-hamburger" id="btnHamburger" aria-label="Menú">
                <span></span><span></span><span></span>
            </button>
            <div class="page-breadcrumb">
                TMS &rsaquo; <strong><?= htmlspecialchars($pageTitle) ?></strong>
            </div>
        </div>
        <div class="topbar-right">
            <a href="/TMS/modulos/perfil/index.php"
               title="Mi Perfil — <?= htmlspecialchars($usuario_nombre) ?>"
               style="text-decoration:none;">
                <div class="topbar-avatar"><?= $iniciales ?></div>
            </a>
        </div>
    </header>

    <div class="page-body">
        <!-- Modal de Confirmación Global -->
        <div class="modal-backdrop" id="modalConfirm">
            <div class="modal" style="max-width:380px;">
                <div class="modal-header">
                    <span class="modal-title">Confirmar eliminación</span>
                    <button class="modal-close" onclick="closeModal('modalConfirm')">&times;</button>
                </div>
                <div class="modal-body">
                    <p style="color:var(--text-muted);font-size:14px;">¿Estás seguro de que deseas eliminar <strong id="confirm-nombre"></strong>? Esta acción puede revertirse.</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline" onclick="closeModal('modalConfirm')">Cancelar</button>
                    <button class="btn btn-danger" id="confirm-btn">Sí, eliminar</button>
                </div>
            </div>
        </div>

        <!-- Contenido de la página (abierto — se cierra en cada módulo) -->
