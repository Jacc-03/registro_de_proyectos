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
require __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/** Genera token */
function generateToken($length = 32) {
    return strtoupper(substr(bin2hex(random_bytes($length)), 0, $length));
}

/** Envía el correo de verificación */
function enviarCorreoVerificacion($correo, $token, $fullBaseURL) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->CharSet    = "UTF-8";
        $mail->Username   = 'registrodeproyectos.upb@gmail.com';
        $mail->Password   = 'EBEW COJO XVQG IGFX';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('soporte.sippa.upb@gmail.com', 'Registro de Proyectos');
        $mail->addAddress($correo);

        $mail->isHTML(true);
        $mail->Subject = 'Reenviar verificación de cuenta';

        $link = $fullBaseURL . "/handlers/auth/verificar_correo_manejador.php?token={$token}";
        $mail->Body = "Verifica tu cuenta usando el siguiente enlace:<br>
                       <a href='{$link}'>Verificar cuenta</a>";
        $mail->send();
    } catch (Exception $e) {
        error_log("Error al enviar correo: " . $mail->ErrorInfo);
    }
}

/** Controlar intentos de reenvío (máx 3 por hora) */
function controlarIntentosReenvio() {
    if (!isset($_SESSION['resend_attempts'])) {
        $_SESSION['resend_attempts'] = [];
    }
    $now = time();
    $_SESSION['resend_attempts'] = array_filter($_SESSION['resend_attempts'], function($ts) use ($now) {
        return ($now - $ts) < 3600;
    });
    if (count($_SESSION['resend_attempts']) >= 3) {
        return false;
    }
    $_SESSION['resend_attempts'][] = $now;
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = $_POST['correo'] ?? '';

    // Control de reenvíos
    if (!controlarIntentosReenvio()) {
        echo json_encode(['success' => false, 'message' => 'Demasiados intentos de reenvío. Intenta más tarde.']);
        exit;
    }

    try {
        // Buscar al usuario por correo
        $stmt = $db->prepare("
            SELECT 
                u.id_usuario, 
                u.verificado
            FROM usuarios u
            WHERE u.correo = :correo
            LIMIT 1
        ");
        $stmt->bindParam(':correo', $correo);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            // ¿Ya verificado?
            if ($row['verificado'] == 1) {
                echo json_encode(['success' => false, 'message' => 'Este usuario ya está verificado.']);
                exit;
            }

            // Invalidar tokens previos
            $invalidate = $db->prepare("
                UPDATE personal_acceso_tokens
                SET usado = 1
                WHERE estudiante_id = :id_usuario
                  AND usado = 0
            ");
            $invalidate->bindParam(':id_usuario', $row['id_usuario']);
            $invalidate->execute();

            // Generar nuevo token
            $newToken   = generateToken(32);
            $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Insertar nuevo token
            $insertTkn = $db->prepare("
                INSERT INTO personal_acceso_tokens (estudiante_id, token, expiracion)
                VALUES (:id_usuario, :token, :expiracion)
            ");
            $insertTkn->bindParam(':id_usuario',  $row['id_usuario']);
            $insertTkn->bindParam(':token',       $newToken);
            $insertTkn->bindParam(':expiracion',  $expiration);
            $insertTkn->execute();

            // Construir la URL base
            $host = 'localhost';
            $port = $isBuiltInServer ? ':8000' : '';
            $protocol = 'http://';
            $fullBaseURL = $protocol . $host . $port . $baseURL;

            // Enviar correo
            enviarCorreoVerificacion($correo, $newToken, $fullBaseURL);

            echo json_encode(['success' => true, 'message' => 'El token se ha reenviado exitosamente.']);
            exit;
        }

        // Si no se encontró el usuario
        echo json_encode(['success' => false, 'message' => 'No se encontró ese correo.']);
    } catch (PDOException $ex) {
        error_log("DB error: " . $ex->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al reenviar el correo.']);
    }
} else {
    header("Location: {$baseURL}/views/auth/iniciar_sesion.php");
    exit;
}
 