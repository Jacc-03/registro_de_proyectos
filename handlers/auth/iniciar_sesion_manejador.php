<?php
session_start();

/**
 * Detectar si se usa "php -S localhost:8000" => $baseURL = ''
 * De lo contrario => $baseURL = '/registro_de_proyectos' (ajusta al nombre de tu carpeta).
 */
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) 
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Incluir la conexión a la base de datos
include_once __DIR__ . '/../../config/db.php';

// Procesar solo si es método POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recibir datos
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // Array para errores
    $errors = [
        'email' => '',
        'password' => '',
    ];

    // Verificar token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $_SESSION['errors']['csrf'] = 'Token CSRF inválido.';
        // Guardar lo que el usuario escribió en email
        $_SESSION['old_input']['email'] = $email;
        header("Location: $baseURL/views/auth/iniciar_sesion.php");
        exit;
    }

    // Manejo de login attempts (intentos fallidos)
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = 0;
    }
    // Si se exceden 5 intentos, se bloquea temporalmente
    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['error'] = "Demasiados intentos fallidos. Intenta nuevamente más tarde.";
        header("Location: $baseURL/views/auth/iniciar_sesion.php");
        exit;
    }

    try {
        // Buscar en la tabla usuarios (donde está la info central):
        $stmt = $db->prepare("
            SELECT 
                id_usuario,
                nombres,
                apellidos,
                correo,
                contrasena AS password,
                rol_usuario,
                verificado,
                foto
            FROM usuarios
            WHERE correo = :email
            LIMIT 1
        ");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch();

        if ($user) {
            // Verificar contraseña
            if (password_verify($password, $user['password'])) {
                // Reiniciar la sesión
                session_regenerate_id(true);
                // Resetear intentos fallidos
                $_SESSION['login_attempts'] = 0;

                // Checar verificado
                if (isset($user['verificado']) && $user['verificado'] == 0) {
                    // No está verificado, redirige a aviso_verificacion
                    header("Location: $baseURL/views/auth/aviso_verificacion.php?correo=" . urlencode($email));
                    exit;
                }

                // Guardar datos en sesión
                $_SESSION['id_usuario']  = $user['id_usuario'];
                $_SESSION['user_name']   = $user['nombres'] . ' ' . $user['apellidos'];
                $_SESSION['rol_usuario'] = $user['rol_usuario'] ?? null;

                // Manejar foto de perfil
                if (!empty($user['foto'])) {
                    $_SESSION['user_photo'] = $user['foto'];  // <--- Usar user_photo unificado
                } else {
                    $_SESSION['user_photo'] = 'public/img/fotos_default_perfil/default_foto.png';
                }

                // Redirigir según rol
                switch ($_SESSION['rol_usuario']) {
                    case 4: // Administrador
                        header("Location: $baseURL/views/usuarios/administrador/inicio.php");
                        break;
                    case 3: // Coordinador
                        header("Location: $baseURL/views/usuarios/coordinador/inicio.php");
                        break;
                    case 2: // Asesor
                        header("Location: $baseURL/views/usuarios/asesor/inicio.php");
                        break;
                    case 1: // Estudiante
                        header("Location: $baseURL/views/usuarios/estudiante/inicio.php");
                        break;
                    default:
                        header("Location: $baseURL/views/auth/error_verificacion.php?error=db_error");
                        break;
                }
                exit;
            } else {
                // Contraseña incorrecta
                $_SESSION['login_attempts']++;
                $errors['password'] = "Contraseña incorrecta*";
                $_SESSION['errors'] = $errors;
                $_SESSION['old_input']['email'] = $email;
                header("Location: $baseURL/views/auth/iniciar_sesion.php");
                exit;
            }
        } else {
            // No se encontró el usuario
            $_SESSION['login_attempts']++;
            $errors['email'] = "Correo no registrado*";
            $_SESSION['errors'] = $errors;
            $_SESSION['old_input']['email'] = $email;
            header("Location: $baseURL/views/auth/iniciar_sesion.php");
            exit;
        }
    } catch (PDOException $e) {
        // Manejar error de base de datos
        error_log("Error en la consulta de iniciar sesión: " . $e->getMessage());
        $_SESSION['errors']['general'] = "Ocurrió un error en el servidor. Intenta más tarde.";
        header("Location: $baseURL/views/auth/iniciar_sesion.php");
        exit;
    }
} else {
    // Si no es POST, redirigir
    header("Location: $baseURL/views/auth/iniciar_sesion.php");
    exit;
}
