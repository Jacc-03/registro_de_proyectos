<?php
session_start();

// Título de la página
$title = "Recuperar Contraseña - Registro de Proyectos";

// CSS para esta página
$diseño_archivos_principal = "../../public/css/auth/olvido_contraseña_diseño.css";

// Cargar errores
$errors = ['email' => ''];
if (!empty($_SESSION['errors'])) {
    $errors = array_merge($errors, $_SESSION['errors']);
    unset($_SESSION['errors']);
}

// Cargar old_input
$old_input = [];
if (!empty($_SESSION['old_input'])) {
    $old_input = $_SESSION['old_input'];
    unset($_SESSION['old_input']);
}

// Generar token CSRF si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Iniciar buffer
ob_start();
?>
<div class="forgot-password-container">
    <div class="forgot-password-box">
        <h2>Recuperar contraseña</h2>
        <p>¿Olvidaste tu contraseña? Ingresa tu correo y te ayudaremos a recuperarla.</p>

        <form id="forgot-form" method="POST" action="../../handlers/auth/olvido_contraseña_manejador.php">
            <!-- Token CSRF -->
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

            <div class="form-group">
                <label for="email">Correo electrónico:</label>
                <div class="input-icon-wrapper">
                    <span class="icon"><i class="fas fa-envelope"></i></span>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        class="form-input"
                        placeholder="Ingresa tu correo"
                        required
                        autofocus
                        value="<?= htmlspecialchars($old_input['email'] ?? '') ?>"
                    />
                </div>

                <!-- Mostrar error de email si existe -->
                <?php if (!empty($errors['email'])): ?>
                    <div class="error-message" id="error-email">
                        <?= htmlspecialchars($errors['email']); ?>
                    </div>
                <?php else: ?>
                    <div class="error-message" id="error-email"></div>
                <?php endif; ?>
            </div>

            <div class="forgot-button-container">
                <button class="btn-submit" id="forgot-button" type="submit">
                    Enviar solicitud de recuperación
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../../public/js/auth/olvido_contraseña_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/principal.php';
