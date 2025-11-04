<?php
session_start();

$title = "Error de Verificación - Registro de Proyectos";
$diseño_archivos_principal = "../../public/css/auth/error_verificacion_diseño.css";
ob_start();

$error_message = "Ocurrió un error inesperado. Serás redirigido al inicio de sesión en 10 segundos...";
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'missing_token':
            $error_message = "No se ha proporcionado ningún token de verificación.";
            break;
        case 'invalid_or_expired':
            $error_message = "El token de verificación es inválido o ha expirado. Solicita un nuevo correo de verificación.";
            break;
        case 'db_error':
            $error_message = "Ocurrió un error en la base de datos. Por favor, intenta nuevamente.";
            break;
    }
}
?>

<div class="error-verificacion-container">
    <div class="error-verificacion-box">
        <h2>Error de verificación</h2>
        <p><?= htmlspecialchars($error_message); ?></p>
    </div>
</div>

<script src="../../public/js/auth/error_verificacion_interactividad.js"></script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/principal.php';
