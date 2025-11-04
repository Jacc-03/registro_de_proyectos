<?php
session_start();

// Detectar si se está usando "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verificar que sea Estudiante (rol = 1)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Registro Exitoso";
// Si tienes alguna hoja CSS específica, la puedes agregar aquí.
// Por ejemplo: $additional_styles = ["$baseURL/public/css/..."];

ob_start();
?>
<div class="estudiante-dashboard">
    <h2>Registro Exitoso</h2>
    <p>¡Felicidades! Tu proyecto se ha registrado correctamente.</p>
    <p>Ahora, tu proyecto pasará a revisión por parte del asesor. Mantente pendiente.</p>
    <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Volver al inicio</a>
</div>
<?php
$content = ob_get_clean();

// Si tu “layout” secundario se llama secundario.php y está en /views/layouts/:
include __DIR__ . '/../../../layouts/secundario.php';
