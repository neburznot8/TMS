<?php
// /TMS/index.php  —  Login
require_once __DIR__ . '/config/db.php';

$error = '';

// Si ya hay sesión activa
if (isset($_SESSION['usuario_id'])) {
    if (isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'operador') {
        session_destroy();

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $error = 'Acceso denegado. Este portal es solo para administradores. '
               . 'Usa <a href="/tms-movil/" style="color:var(--navy-mid);font-weight:600;">TMS Móvil</a> para operadores.';
    } else {
        header('Location: /TMS/dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = clean($conn, $_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario && $password) {
        $sql = "SELECT id, nombre, password, rol 
                FROM usuarios
                WHERE usuario = '$usuario' 
                  AND activo = 1 
                LIMIT 1";

        $result = mysqli_query($conn, $sql);

        if ($result && $row = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $row['password'])) {

                // Bloquear operadores antes de crear sesión válida
                if ($row['rol'] === 'operador') {
                    $error = 'Acceso denegado. Este portal es solo para administradores. '
                           . 'Usa <a href="/tms-movil/" style="color:var(--navy-mid);font-weight:600;">TMS Móvil</a> para operadores.';
                } else {
                    $_SESSION['usuario_id']     = $row['id'];
                    $_SESSION['usuario_nombre'] = $row['nombre'];
                    $_SESSION['usuario_rol']    = $row['rol'];

                    // Cargar permisos en sesión
                    cargarPermisos($conn, $row['id']);

                    // Registrar último login y bitácora
                    mysqli_query($conn, "UPDATE usuarios SET ultimo_login = NOW() WHERE id = {$row['id']}");

                    require_once __DIR__ . '/includes/bitacora.php';

                    registrarBitacora(
                        $conn,
                        'sistema',
                        'login',
                        'usuarios',
                        $row['id'],
                        "Inicio de sesión: {$row['nombre']}"
                    );

                    header('Location: /TMS/dashboard.php');
                    exit;
                }
            } else {
                $error = 'Usuario o contraseña incorrectos.';
            }
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    } else {
        $error = 'Por favor ingresa usuario y contraseña.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TMS — Iniciar Sesión</title>
    <link rel="stylesheet" href="/TMS/assets/css/theme.css">
    <style>
        body {
            background: var(--navy);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .login-wrap {
            width: 100%;
            max-width: 400px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 28px;
        }

        .login-logo {
            text-align: center;
        }
        .logo-img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .login-logo-icon {
            width: 400px;
            height: 220px;
            background: white;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
        }

        .login-brand {
            font-size: 32px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 4px;
        }

        .login-sub {
            font-size: 12px;
            color: #85B7EB;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .login-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 30px 28px;
            width: 100%;
            box-shadow: 0 8px 32px rgba(0,0,0,0.25);
        }

        .login-card h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--navy);
            margin-bottom: 5px;
        }

        .login-card p {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 24px;
        }

        .input-icon-wrap {
            position: relative;
        }

        .input-icon-wrap svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        .input-icon-wrap input {
            padding-left: 40px;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            background: var(--accent);
            color: var(--navy);
            border: none;
            border-radius: var(--radius-sm);
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            font-family: var(--font);
            margin-top: 6px;
            transition: background 0.15s;
        }

        .btn-login:hover {
            background: var(--accent-dark);
            color: #fff;
        }

        .login-footer {
            font-size: 11px;
            color: #85B7EB;
            text-align: center;
        }

        .error-msg {
            background: var(--danger-bg);
            color: var(--danger);
            border: 1px solid #F7C1C1;
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .error-msg a {
            color: var(--navy-mid);
            font-weight: 600;
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="login-wrap">

    <div class="login-logo">
        <div class="login-logo-icon">
            <img src="assets/logo.png" alt="TMS Logo" class="logo-img">
        </div>

        <div class="login-brand">TMS</div>
        <div class="login-sub">Transport Management System</div>
    </div>

    <div class="login-card">
        <h2>Iniciar Sesión</h2>
        <p>Accede con tu usuario y contraseña</p>

        <?php if ($error): ?>
            <div class="error-msg">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <span><?= $error ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group" style="margin-bottom:14px;">
                <label for="usuario">Usuario</label>
                <div class="input-icon-wrap">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>

                    <input type="text"
                           id="usuario"
                           name="usuario"
                           placeholder="tu.usuario"
                           value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>"
                           autocomplete="username"
                           required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label for="password">Contraseña</label>
                <div class="input-icon-wrap">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2">
                        <rect x="3" y="11" width="18" height="11" rx="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>

                    <input type="password"
                           id="password"
                           name="password"
                           placeholder="••••••••"
                           autocomplete="current-password"
                           required>
                </div>
            </div>

            <button type="submit" class="btn-login">Entrar al Sistema</button>
        </form>
    </div>

    <div class="login-footer">
        TMS v1.0 &nbsp;•&nbsp; Sesión segura &nbsp;•&nbsp; <?= date('Y') ?>
    </div>

</div>

</body>
</html>