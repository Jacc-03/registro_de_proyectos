<?php
session_start();

/**
 * Detectar si se usa "php -S localhost:8000" => $baseURL = ''
 * De lo contrario => $baseURL = '/registro_de_proyectos'
 */
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE'])
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

include_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: {$baseURL}/views/auth/error_verificacion.php?error=missing_token");
    exit;
}

// Obtener datos
$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$password_confirmation = $_POST['password_confirmation'] ?? '';

// Validar
if (empty($password)) {
    $_SESSION['password_error'] = "La nueva contraseña no puede estar vacía.";
}
if (empty($password_confirmation)) {
    $_SESSION['password_confirmation_error'] = "La confirmación no puede estar vacía.";
}
if ($password !== $password_confirmation) {
    $_SESSION['password_confirmation_error'] = "Las contraseñas no coinciden.";
}

// Si hay errores, redirigir
if (isset($_SESSION['password_error']) || isset($_SESSION['password_confirmation_error'])) {
    header("Location: {$baseURL}/views/auth/restablecer_contraseña.php?token=" . urlencode($token));
    exit;
}

try {
    // Buscar el token en reset_password_tokens
    $stmt = $db->prepare("
        SELECT 
            id,
            estudiante_id,
            asesor_id,
            coordinador_id,
            administrador_id,
            expiracion,
            usado
        FROM reset_password_tokens
        WHERE token = :token
        LIMIT 1
    ");
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar si existe el token, no ha expirado y no se ha usado
    if (!$row) {
        header("Location: {$baseURL}/views/auth/error_verificacion.php?error=invalid_or_expired");
        exit;
    }
    // Checamos expiración y usado
    if ($row['usado'] == 1 || (strtotime($row['expiracion']) < time())) {
        // Token inválido/expirado
        header("Location: {$baseURL}/views/auth/error_verificacion.php?error=invalid_or_expired");
        exit;
    }

    // Preparar la nueva contraseña hasheada
    $hashedPass = password_hash($password, PASSWORD_BCRYPT);

    // Determinar el ID de usuario a actualizar según columna
    // Recordemos que en la BD, estudiante_id = usuarios.id_usuario (rol=1), etc.
    $usuarioId = null;
    if (!empty($row['estudiante_id'])) {
        $usuarioId = $row['estudiante_id'];
    } elseif (!empty($row['asesor_id'])) {
        $usuarioId = $row['asesor_id'];
    } elseif (!empty($row['coordinador_id'])) {
        $usuarioId = $row['coordinador_id'];
    } elseif (!empty($row['administrador_id'])) {
        $usuarioId = $row['administrador_id'];
    }

    if (!$usuarioId) {
        // No se encontró usuario en ninguna columna
        header("Location: {$baseURL}/views/auth/error_verificacion.php?error=db_error");
        exit;
    }

    // Actualizar la contraseña en la tabla usuarios
    $upd = $db->prepare("UPDATE usuarios SET contrasena = :pwd WHERE id_usuario = :uid");
    $upd->execute([
        ':pwd' => $hashedPass,
        ':uid' => $usuarioId
    ]);

    // Marcar token como usado
    $stmt = $db->prepare("
        UPDATE reset_password_tokens
        SET usado = 1
        WHERE id = :token_id
    ");
    $stmt->execute([':token_id' => $row['id']]);

    // Mensaje de éxito
    $_SESSION['message'] = "Tu contraseña ha sido actualizada correctamente.";
    header("Location: {$baseURL}/views/auth/iniciar_sesion.php");
    exit;

} catch (\PDOException $e) {
    error_log("Error al restablecer la contraseña: " . $e->getMessage());
    header("Location: {$baseURL}/views/auth/error_verificacion.php?error=db_error");
    exit;
}
