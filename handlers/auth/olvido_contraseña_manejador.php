<?php
session_start();

// Respuesta en formato JSON
header('Content-Type: application/json; charset=UTF-8');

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
require __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido (solo POST).'
    ]);
    exit;
}

// Verificar CSRF
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    echo json_encode([
        'success' => false,
        'message' => 'Token CSRF inválido. Recarga la página e inténtalo de nuevo.'
    ]);
    exit;
}

// Tomar el correo
$email = trim($_POST['email'] ?? '');
if (empty($email)) {
    echo json_encode([
        'success' => false,
        'message' => 'El correo electrónico es obligatorio.'
    ]);
    exit;
}

// Verificar formato
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'El correo electrónico no es válido.'
    ]);
    exit;
}

try {
    // Buscar al usuario en la tabla "usuarios" (donde se almacena la contraseña)
    $stmt = $db->prepare("
        SELECT 
            id_usuario,
            rol_usuario
        FROM usuarios
        WHERE correo = :correo
        LIMIT 1
    ");
    $stmt->bindParam(':correo', $email);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si no existe
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'No encontramos una cuenta con ese correo.'
        ]);
        exit;
    }

    $userId = $user['id_usuario'];
    $userRol= $user['rol_usuario'];

    // Determinar en qué columna de reset_password_tokens guardamos el ID
    // según sea rol=1 (estudiante), 2(asesor), 3(coordinador), 4(administrador)
    $colEstudiante   = null;
    $colAsesor       = null;
    $colCoordinador  = null;
    $colAdministrador= null;

    switch($userRol) {
        case 1: // estudiante
            $colEstudiante = $userId;
            break;
        case 2: // asesor
            $colAsesor = $userId;
            break;
        case 3: // coordinador
            $colCoordinador = $userId;
            break;
        case 4: // administrador
            $colAdministrador = $userId;
            break;
    }

    // Invalidar tokens previos de este usuario
    // (marcar como usados)
    $upd = $db->prepare("
        UPDATE reset_password_tokens
        SET usado = 1
        WHERE (estudiante_id = :uid 
               OR asesor_id = :uid
               OR coordinador_id = :uid
               OR administrador_id = :uid)
          AND usado = 0
    ");
    $upd->execute([ ':uid' => $userId ]);

    // Generar nuevo token
    $token = bin2hex(random_bytes(32));
    $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Insertar en reset_password_tokens
    $sql = "
        INSERT INTO reset_password_tokens (
          estudiante_id,
          asesor_id,
          coordinador_id,
          administrador_id,
          token,
          expiracion
        )
        VALUES (
          :estudiante_id,
          :asesor_id,
          :coordinador_id,
          :administrador_id,
          :token,
          :expiracion
        )
    ";
    $insert = $db->prepare($sql);
    $insert->execute([
        ':estudiante_id'    => $colEstudiante,
        ':asesor_id'        => $colAsesor,
        ':coordinador_id'   => $colCoordinador,
        ':administrador_id' => $colAdministrador,
        ':token'            => $token,
        ':expiracion'       => $expiration
    ]);

    // Enviar correo de recuperación
    enviarCorreoRecuperacion($email, $token, $isBuiltInServer, $baseURL);

    echo json_encode([
        'success' => true,
        'message' => 'Se ha enviado un correo con instrucciones para recuperar tu contraseña.'
    ]);
    exit;

} catch (\Exception $e) {
    error_log("Error en olvido_contraseña_manejador: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Ocurrió un error inesperado. Inténtalo más tarde.'
    ]);
    exit;
}

/**
 * Envía el correo de recuperación
 */
function enviarCorreoRecuperacion($email, $token, $isBuiltInServer, $baseURL) {
    $protocol = 'http://';
    $host = 'localhost';
    $port = $isBuiltInServer ? ':8000' : '';
    $fullBaseURL = $protocol . $host . $port . $baseURL;

    $resetLink = $fullBaseURL . "/views/auth/restablecer_contraseña.php?token={$token}";

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host     = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->CharSet  = "UTF-8";
        // Ajusta tus credenciales
        $mail->Username = 'registrodeproyectos.upb@gmail.com';
        $mail->Password = 'EBEW COJO XVQG IGFX';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port     = 587;

        $mail->setFrom('soporte.sippa.upb@gmail.com', 'Registro de Proyectos');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Recuperación de Contraseña';
        $mail->Body    = "
            <p>Hemos recibido una solicitud para restablecer tu contraseña.</p>
            <p>Para continuar, da clic en el siguiente enlace:</p>
            <p><a href='{$resetLink}'>Restablecer contraseña</a></p>
            <br>
            <p>Si no reconoces esta solicitud, ignora este mensaje.</p>
        ";

        $mail->send();

    } catch (Exception $ex) {
        error_log("Error al enviar correo: " . $mail->ErrorInfo);
    }
}
