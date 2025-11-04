<?php
session_start();

// Título para el layout
$title = "Registro de Estudiante";

// Incluir la conexión a la base de datos
require_once __DIR__ . '/../../config/db.php';

// Obtener las carreras desde la base de datos
try {
    $stmt = $db->query("SELECT id_carrera, nombre_carrera FROM carreras");
    $carreras = $stmt->fetchAll();
} catch (PDOException $e) {
    echo "Error al obtener las carreras: " . $e->getMessage();
    exit;
}

// Generar token CSRF si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Recoger errores y valores antiguos
$errors = $_SESSION['errors'] ?? [];
$old_input = $_SESSION['old_input'] ?? [];

// Incluir el CSS de registro (ajusta la ruta si es necesario)
echo '<link rel="stylesheet" href="../../public/css/auth/registrar_estudiante_diseño.css">';

// Iniciar el buffer para inyectar en el layout principal
ob_start();
?>
<div class="register-container">
    <div class="register-box">
        <div class="register-logo">
            <img src="../../public/img/logos/logo_institucion.png" alt="Logo Universidad">
        </div>
        <h2>Registro de Estudiante</h2>
        <form method="POST" action="../../handlers/auth/registrar_estudiante_manejador.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
            <div class="row-with-photo">
                <div class="photo-container-right">
                    <label for="profile_photo" class="profile-photo-label">
                        <div class="profile-photo-circle">
                            <img id="photo-preview" src="../../public/img/fotos_default_perfil/default_foto.png" alt="Foto de perfil">
                        </div>
                    </label>
                    <span class="profile-photo-text">Foto de perfil</span>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*" style="display:none;" onchange="previewPhoto()">
                </div>
                <div class="left-fields">
                    <div class="input-group">
                        <label for="nombres">Nombre(s)</label>
                        <input 
                            type="text" 
                            id="nombres" 
                            name="nombres" 
                            placeholder="Nombre(s)" 
                            required 
                            value="<?= htmlspecialchars($old_input['nombres'] ?? '') ?>"
                        >
                        <?php if (!empty($errors['nombres'])): ?>
                            <p class="error-message"><?= htmlspecialchars($errors['nombres']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="input-group">
                        <label for="apellidos">Apellidos</label>
                        <input 
                            type="text" 
                            id="apellidos" 
                            name="apellidos" 
                            placeholder="Apellidos" 
                            required 
                            value="<?= htmlspecialchars($old_input['apellidos'] ?? '') ?>"
                        >
                        <?php if (!empty($errors['apellidos'])): ?>
                            <p class="error-message"><?= htmlspecialchars($errors['apellidos']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="input-group">
                    <label for="matricula">Matrícula</label>
                    <input 
                        type="text" 
                        id="matricula" 
                        name="matricula" 
                        placeholder="Matrícula" 
                        required 
                        value="<?= htmlspecialchars($old_input['matricula'] ?? '') ?>"
                    >
                    <?php if (!empty($errors['matricula'])): ?>
                        <p class="error-message"><?= htmlspecialchars($errors['matricula']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="input-group">
                    <label for="semestre">Semestre</label>
                    <input 
                        type="number" 
                        id="semestre" 
                        name="semestre" 
                        placeholder="1-10" 
                        required 
                        value="<?= htmlspecialchars($old_input['semestre'] ?? '') ?>" 
                        min="1" 
                        max="10"
                    >
                    <?php if (!empty($errors['semestre'])): ?>
                        <p class="error-message"><?= htmlspecialchars($errors['semestre']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-row">
                <div class="input-group">
                    <label for="carrera">Carrera</label>
                    <select id="carrera" name="carrera" required>
                        <option value="">Seleccionar carrera</option>
                        <?php foreach ($carreras as $c): ?>
                            <option 
                                value="<?= htmlspecialchars($c['id_carrera']); ?>" 
                                <?= (isset($old_input['carrera']) && (int)$old_input['carrera'] === (int)$c['id_carrera']) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($c['nombre_carrera']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['carrera'])): ?>
                        <p class="error-message"><?= htmlspecialchars($errors['carrera']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="input-group">
                    <label for="correo">Correo electrónico</label>
                    <input 
                        type="email" 
                        id="correo" 
                        name="correo" 
                        placeholder="Correo electrónico" 
                        required 
                        value="<?= htmlspecialchars($old_input['correo'] ?? '') ?>"
                    >
                    <?php if (!empty($errors['correo'])): ?>
                        <p class="error-message"><?= htmlspecialchars($errors['correo']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-row">
                <div class="input-group">
                    <label for="contrasena">Contraseña</label>
                    <input 
                        type="password" 
                        id="contrasena" 
                        name="contrasena" 
                        placeholder="Contraseña" 
                        required
                    >
                    <?php if (!empty($errors['contrasena'])): ?>
                        <p class="error-message"><?= htmlspecialchars($errors['contrasena']); ?></p>
                    <?php endif; ?>
                </div>
                <div class="input-group">
                    <label for="confirmar_contrasena">Confirmar contraseña</label>
                    <input 
                        type="password" 
                        id="confirmar_contrasena" 
                        name="confirmar_contrasena" 
                        placeholder="Confirmar contraseña" 
                        required
                    >
                </div>
            </div>
            <div class="register-button">
                <button type="submit">Registrarse</button>
            </div>
        </form>
    </div>
</div>

<script src="../../public/js/auth/registrar_estudiante_interactividad.js"></script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/principal2.php';
unset($_SESSION['errors'], $_SESSION['old_input']);
?>
