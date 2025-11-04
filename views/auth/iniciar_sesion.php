<?php
session_start();

// Título de la página
$title = "Iniciar Sesión";

// Generar token CSRF si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Recoger errores de sesión, si existen
$errors = $_SESSION['errors'] ?? [];

// Incluir el CSS específico de "iniciar sesión"
$diseño_archivos_principal = "../../public/css/auth/iniciar_sesion_diseño.css";

// Iniciamos buffer
ob_start();
?>
<div class="login-container">
    <div class="login-box">
        <!-- Logo -->
        <div class="login-logo">
            <img src="../../public/img/logos/logo_institucion.png" alt="Logo Universidad">
        </div>

        <!-- Formulario de Login -->
        <form method="POST" action="../../handlers/auth/iniciar_sesion_manejador.php">
            <!-- Token CSRF -->
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

            <!-- Email -->
            <div class="input-group">
                <label for="email" class="form-label">Correo electrónico</label>
                <div class="input-field">
                    <i class="fas fa-user"></i>
                    <input id="email" type="email" name="email" placeholder="Correo electrónico" required autofocus>
                </div>
                <!-- Mostrar error de email si existe -->
                <?php if (!empty($errors['email'])): ?>
                    <p class="error-message"><?= htmlspecialchars($errors['email']); ?></p>
                <?php endif; ?>
            </div>

            <!-- Contraseña -->
            <div class="input-group mt-4">
                <label for="password" class="form-label">Contraseña</label>
                <div class="input-field">
                    <i class="fas fa-lock"></i>
                    <input id="password" type="password" name="password" placeholder="Contraseña" required>
                </div>
                <!-- Mostrar error de contraseña si existe -->
                <?php if (!empty($errors['password'])): ?>
                    <p class="error-message"><?= htmlspecialchars($errors['password']); ?></p>
                <?php endif; ?>
            </div>

            <!-- Botón de Login -->
            <div class="login-button">
                <button type="submit" class="btn-primary">Iniciar sesión</button>
            </div>

            <!-- Opciones -->
            <div class="login-options">
                <a href="olvido_contraseña.php" class="underline-link">¿Perdiste tu contraseña?</a>
                <span class="no-account-text">¿No tienes cuenta? <a href="registrar_estudiante.php" class="underline-link">Regístrate</a></span>
            </div>
        </form>
    </div>
</div>
<?php
// Capturar el contenido en la variable $content
$content = ob_get_clean();

// Incluir el layout principal
include __DIR__ . '/../layouts/principal.php';

// Limpiar errores de la sesión
unset($_SESSION['errors']);
?>
