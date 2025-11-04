<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

$title = "Agregar Asesor - Administrador";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Registro de Nuevo Asesor</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <form id="formAsesor" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/guardar_asesor.php" method="POST" enctype="multipart/form-data" novalidate>
                        <div class="row g-3">
                            <!-- Datos Personales -->
                            <div class="col-md-6">
                                <label for="nombres" class="form-label">Nombres *</label>
                                <input type="text" id="nombres" name="nombres" class="form-control" required>
                                <div class="invalid-feedback">Ingrese los nombres</div>
                            </div>

                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos *</label>
                                <input type="text" id="apellidos" name="apellidos" class="form-control" required>
                                <div class="invalid-feedback">Ingrese los apellidos</div>
                            </div>

                            <!-- Credenciales -->
                            <div class="col-md-6">
                                <label for="correo" class="form-label">Correo *</label>
                                <input type="email" id="correo" name="correo" class="form-control" required>
                                <div class="invalid-feedback">Ingrese un correo válido</div>
                            </div>

                            <div class="col-md-6">
                                <label for="contraseña" class="form-label">Contraseña *</label>
                                <input type="password" id="contraseña" name="contraseña" class="form-control" minlength="8" required>
                                <div class="invalid-feedback">Mínimo 8 caracteres</div>
                            </div>

                            <div class="col-md-6">
                                <label for="tipo" class="form-label">Tipo *</label>
                                <input type="text" id="tipo" name="tipo" class="form-control" required>
                                <div class="invalid-feedback">Ingrese el tipo</div>
                            </div>

                            <!-- Foto de perfil -->
                            <div class="col-12">
                                <label for="foto" class="form-label">Foto de Perfil *</label>
                                <input type="file" id="foto" name="foto" class="form-control" accept="image/jpeg, image/png" required>
                                <div class="form-text">Formatos aceptados: JPG, PNG (Máx. 2MB)</div>
                                <div class="invalid-feedback">Seleccione una imagen válida</div>
                            </div>

                            <!-- Botones -->
                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/asesor.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Regresar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Registrar Asesor
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Validación del formulario
(function() {
    'use strict';
    const form = document.getElementById('formAsesor');
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    }, false);

    // Validación de archivo de imagen
    document.getElementById('foto').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const feedback = this.nextElementSibling.nextElementSibling;
        if (file) {
            const validTypes = ['image/jpeg', 'image/png'];
            const maxSize = 2 * 1024 * 1024; // 2MB
            if (!validTypes.includes(file.type)) {
                this.setCustomValidity('Solo se aceptan imágenes JPG o PNG');
                feedback.textContent = 'Solo se aceptan imágenes JPG o PNG';
                this.value = '';
            } else if (file.size > maxSize) {
                this.setCustomValidity('La imagen no debe exceder 2MB');
                feedback.textContent = 'La imagen no debe exceder 2MB';
                this.value = '';
            } else {
                this.setCustomValidity('');
                feedback.textContent = '';
            }
        }
    });
})();
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>
