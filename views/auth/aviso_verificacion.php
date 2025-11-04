<?php
session_start();

// Título y ruta de CSS
$title = "Correo de Verificación Enviado - Registro de Proyectos";
$diseño_archivos_principal = "../../public/css/auth/aviso_verificacion_diseño.css";

ob_start();
?>
<div class="aviso-verificacion-container">
    <div class="aviso-verificacion-box">
        <?php if (isset($_GET['error'])): ?>
            <!-- Si hay error en el proceso de verificación -->
            <?php if ($_GET['error'] === 'no_token'): ?>
                <h2>Error: Token No Encontrado</h2>
                <p>No se pudo encontrar un token válido para este correo.</p>
                <p>Serás redirigido al inicio de sesión en 10 segundos...</p>
            <?php elseif ($_GET['error'] === 'already_verified'): ?>
                <h2>Cuenta Ya Verificada</h2>
                <p>Tu cuenta ya ha sido verificada anteriormente.</p>
                <p>Serás redirigido al inicio de sesión en 10 segundos...</p>
            <?php elseif ($_GET['error'] === 'token_expired'): ?>
                <h2>Token Expirado</h2>
                <p>Tu token ha expirado o no es válido.</p>
                <p>Serás redirigido al inicio de sesión en 10 segundos...</p>
            <?php endif; ?>
        <?php else: ?>
            <!-- Caso normal: correo enviado -->
            <h2>Correo de verificación enviado</h2>
            <p>
                Hemos enviado un correo a 
                <strong><?= htmlspecialchars($_GET['correo'] ?? 'tu dirección de correo'); ?></strong> 
                con un enlace para verificar tu cuenta.
            </p>
            <p>
                Si no recibes el correo, revisa tu carpeta de spam o intenta reenviar el token.
            </p>

            <form id="resend-form" method="POST" action="../../handlers/auth/reenviar_verificacion_manejador.php">
                <input 
                    type="hidden" 
                    name="correo" 
                    value="<?= htmlspecialchars($_GET['correo'] ?? ''); ?>"
                >
                <button class="btn-primary" id="resend-button" disabled>
                    Reenviar token en <span id="timer">1:00</span>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="../../public/js/auth/aviso_verificacion_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/principal.php';
