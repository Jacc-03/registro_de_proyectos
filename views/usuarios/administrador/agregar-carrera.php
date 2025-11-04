<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

$title = "Agregar Nueva Carrera - Administrador";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Registro de Nueva Carrera</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error_carrera'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error_carrera'] ?></div>
                        <?php unset($_SESSION['error_carrera']); ?>
                    <?php endif; ?>

                    <form id="formCarrera" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/guardar_carrera.php" method="POST" enctype="multipart/form-data" novalidate>
                        <div class="row g-3">
                            <!-- Información Básica -->
                            <div class="col-md-12">
                                <label for="nombre" class="form-label">Nombre de la Carrera *</label>
                                <input type="text" id="nombre" name="nombre" class="form-control" required maxlength="100">
                                <div class="invalid-feedback">Por favor ingrese el nombre de la carrera</div>
                            </div>

                            <div class="col-md-6">
                                <label for="modalidad" class="form-label">Modalidad *</label>
                                <select id="modalidad" name="modalidad" class="form-select" required>
                                    <option value="" selected disabled>Seleccione...</option>
                                    <option value="Presencial">Presencial</option>
                                    <option value="En línea">En línea</option>
                                    <option value="Híbrida">Híbrida</option>
                                </select>
                                <div class="invalid-feedback">Seleccione la modalidad</div>
                            </div>

                            <div class="col-md-6">
                                <label for="departamento" class="form-label">Departamento *</label>
                                <select id="departamento" name="departamento" class="form-select" required>
                                    <option value="" selected disabled>Seleccione...</option>
                                    <option value="Ingenierías">Ingenierías</option>
                                    <option value="Ciencias Sociales">Ciencias Sociales</option>
                                    <option value="Ciencias Naturales">Ciencias Naturales</option>
                                    <option value="Artes y Humanidades">Artes y Humanidades</option>
                                    <option value="Ciencias de la Salud">Ciencias de la Salud</option>
                                </select>
                                <div class="invalid-feedback">Seleccione el departamento</div>
                            </div>

                            <!-- Descripción -->
                            <div class="col-12">
                                <label for="descripcion" class="form-label">Descripción *</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="3" required maxlength="255"></textarea>
                                <div class="invalid-feedback">Por favor ingrese una descripción</div>
                                <div class="form-text">Máximo 255 caracteres.</div>
                            </div>

                            <!-- Duración y créditos -->
                            <div class="col-md-6">
                                <label for="cuatrimestres" class="form-label">Cuatrimestres </label>
                                <input type="number" id="cuatrimestres" name="cuatrimestres" class="form-control" min="1" max="10" required>
                                <div class="invalid-feedback">Ingrese una duración válida (1-10 semestres)</div>
                            </div>


                            <!-- Botones -->
                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/carreras.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Guardar Carrera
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
    
    const form = document.getElementById('formCarrera');
    
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        form.classList.add('was-validated');
    }, false);
})();
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>