<?php
session_start();

$title = "Restablecer Contraseña - Registro de Proyectos";
$diseño_archivos_principal = "../../public/css/auth/restablecer_contraseña_diseño.css";

// Obtener el token
$token = $_GET['token'] ?? null;
if (!$token) {
    // Si no hay token, redirigir a un error (puedes ajustar la ruta de error)
    header("Location: ../../views/auth/error_verificacion.php?error=missing_token");
    exit;
}

// Cargar errores de la sesión
$password_error = $_SESSION['password_error'] ?? '';
$password_confirmation_error = $_SESSION['password_confirmation_error'] ?? '';

// Limpiar
unset($_SESSION['password_error'], $_SESSION['password_confirmation_error']);

// Iniciar buffer
ob_start();
?>
<div class="reset-password-container">
    <div class="reset-password-box">
        <h2>Restablecer contraseña</h2>
        <form method="POST" action="../../handlers/auth/restablecer_contraseña_manejador.php">
            <!-- Enviar el token oculto -->
            <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">

            <div class="form-group">
                <label for="password">Nueva contraseña:</label>
                <input type="password" id="password" name="password" placeholder="Ingrese nueva contraseña" required>
                <?php if (!empty($password_error)): ?>
                    <div class="error-message"><?= htmlspecialchars($password_error); ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirmar contraseña:</label>
                <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Confirme nueva contraseña" required>
                <?php if (!empty($password_confirmation_error)): ?>
                    <div class="error-message"><?= htmlspecialchars($password_confirmation_error); ?></div>
                <?php endif; ?>
            </div>

            <div class="reset-password-btn-container">
                <button class="btn-submit" type="submit">Restablecer contraseña</button>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/principal.php';
