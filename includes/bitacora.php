<?php
// ============================================================
//  TMS — includes/bitacora.php
//  Helper global de auditoría. Incluir donde se necesite.
//  Uso:
//    registrarBitacora($conn, 'unidades', 'crear', 'unidades', $id, 'Unidad T-001 creada', null, $nuevo);
//    registrarBitacora($conn, 'movimientos', 'editar', 'movimientos', $id, 'Cambio de status', $antes, $despues);
// ============================================================

function registrarBitacora(
    $conn,
    string $modulo,
    string $accion,
    ?string $tabla       = null,
    ?int    $registro_id = null,
    ?string $descripcion = null,
    ?array  $antes       = null,
    ?array  $despues     = null
) {
    $usuario_id     = $_SESSION['usuario_id']     ?? null;
    $usuario_nombre = $_SESSION['usuario_nombre'] ?? 'Sistema';
    $ip             = $_SERVER['HTTP_X_FORWARDED_FOR']
                        ?? $_SERVER['REMOTE_ADDR']
                        ?? null;
    $ua             = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $uid  = $usuario_id ? intval($usuario_id) : 'NULL';
    $unm  = mysqli_real_escape_string($conn, $usuario_nombre);
    $mod  = mysqli_real_escape_string($conn, $modulo);
    $acc  = mysqli_real_escape_string($conn, $accion);
    $tbl  = $tabla       ? "'" . mysqli_real_escape_string($conn, $tabla)  . "'" : 'NULL';
    $rid  = $registro_id ? intval($registro_id)                                  : 'NULL';
    $des  = $descripcion ? "'" . mysqli_real_escape_string($conn, $descripcion) . "'" : 'NULL';
    $ja   = $antes       ? "'" . mysqli_real_escape_string($conn, json_encode($antes,   JSON_UNESCAPED_UNICODE)) . "'" : 'NULL';
    $jd   = $despues     ? "'" . mysqli_real_escape_string($conn, json_encode($despues, JSON_UNESCAPED_UNICODE)) . "'" : 'NULL';
    $ip_s = $ip          ? "'" . mysqli_real_escape_string($conn, substr($ip, 0, 45)) . "'" : 'NULL';
    $ua_s = $ua          ? "'" . mysqli_real_escape_string($conn, substr($ua, 0, 500)) . "'" : 'NULL';

    mysqli_query($conn,
        "INSERT INTO bitacora
            (usuario_id, usuario_nombre, modulo, accion, tabla, registro_id, descripcion, json_antes, json_despues, ip, user_agent)
         VALUES
            ($uid, '$unm', '$mod', '$acc', $tbl, $rid, $des, $ja, $jd, $ip_s, $ua_s)"
    );
}

// ─── Obtener registro actual para guardar "antes" ─────────────
function obtenerAntes($conn, $tabla, $id) {
    $tbl = mysqli_real_escape_string($conn, $tabla);
    $id  = intval($id);
    $r   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM $tbl WHERE id=$id"));
    return $r ?: null;
}

// ─── Generar descripción de cambios entre antes y después ─────
function describirCambios(array $antes, array $despues, array $ignorar = ['updated_at','activo','deleted_at','deleted_by']): string {
    $cambios = [];
    foreach ($despues as $campo => $valor_nuevo) {
        if (in_array($campo, $ignorar)) continue;
        $valor_viejo = $antes[$campo] ?? null;
        if ((string)$valor_viejo !== (string)$valor_nuevo) {
            $cambios[] = "$campo: «" . ($valor_viejo ?? 'vacío') . "» → «" . ($valor_nuevo ?? 'vacío') . "»";
        }
    }
    return $cambios ? implode(', ', $cambios) : 'Sin cambios detectados';
}
