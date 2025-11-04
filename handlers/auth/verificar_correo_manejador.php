<?php
session_start();

/**
 * Detectar si se corre con "php -S localhost:8000"
 * => $baseURL = ''
 * Si no => $baseURL = '/registro_de_proyectos'
 */
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE'])
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

include_once __DIR__ . '/../../config/db.php';

if (!isset($_GET['token'])) {
    // Redirige o muestra error si no viene token
    header("Location: {$baseURL}/views/auth/aviso_verificacion.php?error=no_token");
    exit;
}

$token = $_GET['token'];

try {
    // Verificar si el token existe, no ha expirado y no ha sido usado
    $sql = "
        SELECT estudiante_id, token
        FROM personal_acceso_tokens
        WHERE token = :token
          AND expiracion > NOW()
          AND usado = 0
        LIMIT 1
    ";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$result) {
        // Token no válido o expirado
        header("Location: {$baseURL}/views/auth/aviso_verificacion.php?error=token_expired");
        exit;
    }

    $usuarioID = $result['estudiante_id'];

    // Marcar verificado en 'usuarios'
    $upd = $db->prepare("UPDATE usuarios SET verificado = 1 WHERE id_usuario = :id_usuario");
    $upd->bindParam(':id_usuario', $usuarioID);
    $upd->execute();

    // Obtener datos del usuario para la sesión
    $stmtUser = $db->prepare("
        SELECT 
            id_usuario, 
            nombres, 
            apellidos, 
            rol_usuario, 
            foto,
            verificado
        FROM usuarios
        WHERE id_usuario = :id_usuario
        LIMIT 1
    ");
    $stmtUser->bindParam(':id_usuario', $usuarioID);
    $stmtUser->execute();
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Si por alguna razón no encontramos al usuario
        header("Location: {$baseURL}/views/auth/aviso_verificacion.php?error=no_token");
        exit;
    }

    // Guardar datos en sesión
    $_SESSION['user_id']    = $user['id_usuario'];
    $_SESSION['user_name']  = $user['nombres'] . ' ' . $user['apellidos'];
    $_SESSION['rol_id']     = $user['rol_usuario'];
    $_SESSION['user_photo'] = $user['foto'] ?: 'public/img/fotos_default_perfil/default_foto.png';
    $_SESSION['verificado'] = $user['verificado'];

    // Marcar tokens como usados
    $markUsed = $db->prepare("
        UPDATE personal_acceso_tokens
        SET usado = 1
        WHERE estudiante_id = :id_usuario
    ");
    $markUsed->bindParam(':id_usuario', $usuarioID);
    $markUsed->execute();

    // (Opcional) Eliminar definitivamente los tokens de ese usuario
    // $delTk = $db->prepare("
    //     DELETE FROM personal_acceso_tokens
    //     WHERE estudiante_id = :id_usuario
    // ");
    // $delTk->bindParam(':id_usuario', $usuarioID);
    // $delTk->execute();

    // Redirigir según rol
    switch ($_SESSION['rol_id']) {
        case 1: // estudiante
            header("Location: {$baseURL}/views/usuarios/estudiante/inicio.php");
            break;
        case 2: // asesor
            header("Location: {$baseURL}/views/usuarios/asesor/inicio.php");
            break;
        case 3: // coordinador
            header("Location: {$baseURL}/views/usuarios/coordinador/inicio.php");
            break;
        case 4: // administrador
            header("Location: {$baseURL}/views/usuarios/administrador/inicio.php");
            break;
        default:
            // Si no coincide ningún rol
            header("Location: {$baseURL}/views/auth/aviso_verificacion.php?error=already_verified");
            break;
    }
    exit;

} catch (Exception $e) {
    error_log("Error al verificar: " . $e->getMessage());
    header("Location: {$baseURL}/views/auth/aviso_verificacion.php?error=token_expired");
    exit;
}
