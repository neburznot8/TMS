<?php
// ============================================================
//  TMS - RESET DE EMERGENCIA
//  USO: Subir a /TMS/reset_emergencia.php
//       Abrir en el navegador UNA SOLA VEZ
//       BORRAR inmediatamente después de usarlo
// ============================================================

// ── CONFIGURAR AQUÍ ANTES DE SUBIR ──────────────────────────
$nuevo_usuario  = 'admin';           // Usuario que quieres resetear
$nueva_password = 'NuevaPass2024!';  // Contraseña nueva que quieres poner
// ────────────────────────────────────────────────────────────

$servername = "localhost";
$username   = "mysqluser";
$password   = "3xpr3558*G";
$database   = "TMS";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("<p style='color:red;font-family:sans-serif;'>❌ No se pudo conectar a la base de datos: " . mysqli_connect_error() . "</p>");
}

$hash = password_hash($nueva_password, PASSWORD_DEFAULT);
$usuario_limpio = mysqli_real_escape_string($conn, $nuevo_usuario);

$result = mysqli_query($conn,
    "UPDATE usuarios SET password='$hash', activo=1 WHERE usuario='$usuario_limpio'"
);

$afectados = mysqli_affected_rows($conn);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>TMS — Reset de Emergencia</title>
<style>
  body { font-family: sans-serif; max-width: 500px; margin: 60px auto; padding: 20px; }
  .ok  { background:#EAF3DE; border:1px solid #C0DD97; border-radius:8px; padding:20px; }
  .err { background:#FCEBEB; border:1px solid #F7C1C1; border-radius:8px; padding:20px; }
  h2   { margin-top:0; }
  .warn{ background:#FAEEDA; border:1px solid #FAC775; border-radius:8px; padding:16px; margin-top:16px; font-size:14px; }
  code { background:#f0f0f0; padding:2px 6px; border-radius:4px; font-size:15px; }
</style>
</head>
<body>

<?php if ($afectados > 0): ?>
<div class="ok">
    <h2>✅ Contraseña restablecida</h2>
    <p>El usuario <strong><?= htmlspecialchars($nuevo_usuario) ?></strong> ahora puede entrar con:</p>
    <p>Contraseña: <code><?= htmlspecialchars($nueva_password) ?></code></p>
    <p><a href="/TMS/index.php">→ Ir al login</a></p>
</div>
<div class="warn">
    ⚠️ <strong>IMPORTANTE:</strong> Borra este archivo del servidor inmediatamente.<br>
    Ruta: <code>/TMS/reset_emergencia.php</code><br><br>
    Cualquier persona con acceso al servidor podría usarlo para entrar al sistema.
</div>
<?php elseif ($afectados === 0): ?>
<div class="err">
    <h2>⚠️ Usuario no encontrado</h2>
    <p>No existe el usuario <strong><?= htmlspecialchars($nuevo_usuario) ?></strong> en la base de datos.</p>
    <p>Verifica el nombre en la línea <code>$nuevo_usuario</code> de este archivo.</p>
</div>
<?php else: ?>
<div class="err">
    <h2>❌ Error</h2>
    <p>No se pudo actualizar: <?= mysqli_error($conn) ?></p>
</div>
<?php endif; ?>

</body>
</html>
