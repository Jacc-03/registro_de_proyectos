<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

$title = "Agregar Nueva Materia - Administrador";
ob_start();

// Obtener planes de estudio para el select
$sql_planes = "SELECT id_plan_estudios, nombre_plan FROM plan_estudios";
$planes = $db->query($sql_planes);
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Registro de Nueva Materia</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error_materia'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error_materia'] ?></div>
                        <?php unset($_SESSION['error_materia']); ?>
                    <?php endif; ?>

                    <form id="formMateria" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/guardar_materia.php" method="POST" novalidate>
                        <div class="row g-3">
                            <!-- Información Básica -->
                            <div class="col-md-6">
                                <label for="nombre_materia" class="form-label">Nombre de la Materia *</label>
                                <input type="text" id="nombre_materia" name="nombre_materia" class="form-control" required>
                                <div class="invalid-feedback">Por favor ingrese el nombre de la materia</div>
                            </div>

                            <div class="col-md-6">
                                <label for="cuatrimestre" class="form-label">Cuatrimestre *</label>
                                <select id="cuatrimestre" name="cuatrimestre" class="form-select" required>
                                    <option value="" selected disabled>Seleccione...</option>
                                    <option value="1">1er Cuatrimestre</option>
                                    <option value="2">2do Cuatrimestre</option>
                                    <option value="3">3er Cuatrimestre</option>
                                    <option value="4">4to Cuatrimestre</option>
                                    <option value="5">5to Cuatrimestre</option>
                                    <option value="6">6to Cuatrimestre</option>
                                    <option value="7">7mo Cuatrimestre</option>
                                    <option value="8">8vo Cuatrimestre</option>
                                    <option value="9">9no Cuatrimestre</option>
                                </select>
                                <div class="invalid-feedback">Seleccione el cuatrimestre</div>
                            </div>

                            <!-- Plan de Estudios -->
                            <div class="col-md-6">
                                <label for="id_plan_estudio" class="form-label">Plan de Estudios *</label>
                                <select id="id_plan_estudio" name="id_plan_estudio" class="form-select" required>
                                    <option value="" selected disabled>Seleccione un plan...</option>
                                    <?php while ($plan = $planes->fetch()): ?>
                                        <option value="<?= $plan['id_plan_estudios'] ?>"><?= htmlspecialchars($plan['nombre_plan']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione un plan de estudios</div>
                            </div>

                            <!-- Descripción -->
                            <div class="col-12">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="3"></textarea>
                                <div class="form-text">Opcional. Máximo 255 caracteres.</div>
                            </div>

                            <!-- Botones -->
                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/materias.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Guardar Materia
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
    
    const form = document.getElementById('formMateria');
    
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