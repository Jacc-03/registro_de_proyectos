<?php
session_start();

/**
 * Detectar si se corre con "php -S localhost:8000"
 * => $baseURL = ''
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

/**
 * Generar token aleatorio.
 */
function generateToken($length = 32) {
    return strtoupper(substr(bin2hex(random_bytes($length)), 0, $length));
}

/**
 * Valida la extensión de imagen.
 */
function validarImagen($file_ext) {
    $extensiones_validas = ['jpg', 'jpeg', 'png', 'gif'];
    return in_array(strtolower($file_ext), $extensiones_validas);
}

/**
 * Envía el correo de verificación.
 */
function enviarCorreoVerificacion($correo, $token, $baseURLCompleto) {
    $mail = new PHPMailer(true);
    try {
        // Configuración SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->CharSet    = "UTF-8";
        // Ajusta tu correo y contraseña SMTP (remitente)
        $mail->Username   = 'registrodeproyectos.upb@gmail.com'; 
        $mail->Password   = 'EBEW COJO XVQG IGFX';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Remitente
        $mail->setFrom('soporte.sippa.upb@gmail.com', 'Registro de Proyectos');
        // Destinatario
        $mail->addAddress($correo);

        $mail->isHTML(true);
        $mail->Subject = 'Verificación de cuenta';

        // Construir enlace de verificación
        $link = $baseURLCompleto . "/handlers/auth/verificar_correo_manejador.php?token={$token}";
        $mail->Body = "Gracias por registrarte. Para completar tu registro, da clic en el siguiente enlace:<br>
                       <a href='{$link}'>Verificar cuenta</a>";
        $mail->send();
    } catch (Exception $e) {
        error_log("Error al enviar el correo: " . $mail->ErrorInfo);
    }
}

/**
 * Control de intentos de registro (máx 10 por hora).
 */
function controlarIntentosRegistro() {
    if (!isset($_SESSION['register_attempts'])) {
        $_SESSION['register_attempts'] = [];
    }
    $now = time();
    // Filtra los intentos de la última hora
    $_SESSION['register_attempts'] = array_filter($_SESSION['register_attempts'], function($ts) use ($now) {
        return ($now - $ts) < 3600;
    });
    if (count($_SESSION['register_attempts']) >= 10) {
        return false;
    }
    $_SESSION['register_attempts'][] = $now;
    return true;
}

$errors    = [];
$old_input = $_POST;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Método no válido.";
    exit;
}

// Verificar token CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    $errors['csrf'] = "Token CSRF inválido.";
}

// Control de intentos
if (!controlarIntentosRegistro()) {
    $errors['general'] = "Demasiados intentos de registro. Intenta más tarde.";
}

// Campos del formulario
$nombres       = trim($_POST['nombres']       ?? '');
$apellidos     = trim($_POST['apellidos']     ?? '');
$matricula     = trim($_POST['matricula']     ?? '');
$semestre      = trim($_POST['semestre']      ?? '');
$carrera_id    = trim($_POST['carrera']       ?? '');
$correo        = trim($_POST['correo']        ?? '');
$password      = $_POST['contrasena']         ?? '';
$confirm_pass  = $_POST['confirmar_contrasena'] ?? '';

// Validaciones
if ($nombres === '') {
    $errors['nombres'] = "El nombre es obligatorio.";
}
if ($apellidos === '') {
    $errors['apellidos'] = "Los apellidos son obligatorios.";
}
if ($matricula === '') {
    $errors['matricula'] = "La matrícula es obligatoria.";
}
if ($semestre === '' || !ctype_digit($semestre) || $semestre < 1 || $semestre > 10) {
    $errors['semestre'] = "El semestre debe ser un número entre 1 y 10.";
}
if ($carrera_id === '') {
    $errors['carrera'] = "Debes seleccionar una carrera.";
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errors['correo'] = "El correo electrónico no es válido.";
}
if (strlen($password) < 8) {
    $errors['contrasena'] = "La contraseña debe tener al menos 8 caracteres.";
}
if ($password !== $confirm_pass) {
    $errors['confirmar_contrasena'] = "Las contraseñas no coinciden.";
}

// Verificar si el correo ya existe en usuarios
if (empty($errors['correo'])) {
    $checkEmail = $db->prepare("SELECT COUNT(*) FROM usuarios WHERE correo = :correo");
    $checkEmail->bindParam(':correo', $correo);
    $checkEmail->execute();
    $count = $checkEmail->fetchColumn();
    if ($count > 0) {
        $errors['correo'] = "Este correo ya está en uso.";
    }
}

// Si hay errores, regresar
if (!empty($errors)) {
    $_SESSION['errors']    = $errors;
    $_SESSION['old_input'] = $old_input;
    header("Location: {$baseURL}/views/auth/registrar_estudiante.php");
    exit;
}

try {
    $db->beginTransaction();

    // 1. Insertar en usuarios
    $hashedPass = password_hash($password, PASSWORD_BCRYPT);
    $rol_id     = 1;  // 1 = Estudiante
    $foto_relPath = 'public/img/fotos_default_perfil/default_foto.png';  // Ruta por defecto

    $stmtUsuario = $db->prepare("
        INSERT INTO usuarios (
            nombres,
            apellidos,
            correo,
            contrasena,
            rol_usuario,
            verificado,
            foto
        ) VALUES (
            :nombres, :apellidos, :correo, :contrasena, :rol_id, 0, :foto
        )
    ");
    $stmtUsuario->execute([
        ':nombres'     => $nombres,
        ':apellidos'   => $apellidos,
        ':correo'      => $correo,
        ':contrasena'  => $hashedPass,
        ':rol_id'      => $rol_id,
        ':foto'        => $foto_relPath
    ]);
    $id_usuario = $db->lastInsertId();

    // 2. Insertar en estudiantes (usamos plan de estudio = 1 por defecto)
    $stmtEstudiante = $db->prepare("
        INSERT INTO estudiantes (
            id_estudiante,
            id_carrera,
            semestre,
            `plan_de_estudio`,
            matricula
        ) VALUES (
            :id_estudiante, 
            :carrera_id, 
            :semestre, 
            1, 
            :matricula
        )
    ");
    $stmtEstudiante->execute([
        ':id_estudiante' => $id_usuario,
        ':carrera_id'    => $carrera_id,
        ':semestre'      => $semestre,
        ':matricula'     => $matricula
    ]);

    // 3. Manejar foto de perfil (actualizar usuarios si se sube)
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $file_tmp  = $_FILES['profile_photo']['tmp_name'];
        $file_name = $_FILES['profile_photo']['name'];
        $file_ext  = pathinfo($file_name, PATHINFO_EXTENSION);

        if (validarImagen($file_ext)) {
            // Crear carpeta única para este usuario
            $folderName = $id_usuario . '_' . str_replace(' ', '_', $nombres . '_' . $apellidos);
            $uploadDir  = __DIR__ . '/../../public/uploads/docs/usuarios/' . $folderName . '/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $uniqueName   = uniqid() . '.' . $file_ext;
            $targetPath   = $uploadDir . $uniqueName;
            $foto_relPath = 'public/uploads/docs/usuarios/' . $folderName . '/' . $uniqueName;

            move_uploaded_file($file_tmp, $targetPath);

            // Actualizar la foto en usuarios
            $updateFoto = $db->prepare("UPDATE usuarios SET foto = :foto WHERE id_usuario = :id");
            $updateFoto->execute([':foto' => $foto_relPath, ':id' => $id_usuario]);
        }
    }

    // 4. Generar token y enviar correo
    $token = generateToken(32);
    $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $insertToken = $db->prepare("
        INSERT INTO personal_acceso_tokens (estudiante_id, token, expiracion)
        VALUES (:estudiante_id, :token, :expiracion)
    ");
    $insertToken->execute([
        ':estudiante_id' => $id_usuario,
        ':token'         => $token,
        ':expiracion'    => $expiration
    ]);

    // Construir URL base
    $host = 'localhost';
    $port = $isBuiltInServer ? ':8000' : '';
    $protocol = 'http://';
    $fullBaseURL = $protocol . $host . $port . $baseURL;

    // Enviar correo
    enviarCorreoVerificacion($correo, $token, $fullBaseURL);

    // Confirmar transacción
    $db->commit();

    // Redirigir a aviso de verificación
    header("Location: {$baseURL}/views/auth/aviso_verificacion.php?correo=" . urlencode($correo));
    exit;

} catch (Exception $ex) {
    $db->rollBack();
    error_log("Error de DB: " . $ex->getMessage());
    $_SESSION['errors'] = ['general' => 'Error al registrar: ' . $ex->getMessage()];
    $_SESSION['old_input'] = $_POST;
    header("Location: {$baseURL}/views/auth/registrar_estudiante.php");
    exit;
}
