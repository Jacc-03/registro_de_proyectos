<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Verificar que se recibe el ID de la materia
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: /registro_de_proyectos/views/usuarios/administrador/materias.php?error=no_id");
    exit();
}

$id_materia = intval($_GET['id']);

// Obtener datos de la materia
$sql_materia = "SELECT id_materia, nombre_materia, cuatrimestre, id_plan_estudio, descripcion 
                FROM materias 
                WHERE id_materia = :id_materia";
$stmt_materia = $db->prepare($sql_materia);
$stmt_materia->bindParam(':id_materia', $id_materia, PDO::PARAM_INT);
$stmt_materia->execute();
$materia = $stmt_materia->fetch(PDO::FETCH_ASSOC);

// Si no se encuentra la materia
if (!$materia) {
    header("Location: /registro_de_proyectos/views/usuarios/administrador/materias.php?error=materia_no_encontrada");
    exit();
}

// Obtener planes de estudio para el select
$sql_planes = "SELECT id_plan_estudios, nombre_plan FROM plan_estudios";
$planes = $db->query($sql_planes);

$title = "Editar Materia - Administrador";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Editar Materia</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error_materia'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error_materia'] ?></div>
                        <?php unset($_SESSION['error_materia']); ?>
                    <?php endif; ?>

                    <form id="formEditarMateria" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/actualizar_materia.php" method="POST" novalidate>
                        <input type="hidden" name="id_materia" value="<?= $materia['id_materia'] ?>">

                        <div class="row g-3">
                            <!-- Información Básica -->
                            <div class="col-md-6">
                                <label for="nombre_materia" class="form-label">Nombre de la Materia *</label>
                                <input type="text" id="nombre_materia" name="nombre_materia" class="form-control" 
                                       value="<?= htmlspecialchars($materia['nombre_materia']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese el nombre de la materia</div>
                            </div>

                            <div class="col-md-6">
                                <label for="cuatrimestre" class="form-label">Cuatrimestre *</label>
                                <select id="cuatrimestre" name="cuatrimestre" class="form-select" required>
                                    <option value="" disabled>Seleccione...</option>
                                    <?php for ($i = 1; $i <= 9; $i++): ?>
                                        <option value="<?= $i ?>" <?= $i == $materia['cuatrimestre'] ? 'selected' : '' ?>>
                                            <?= $i ?>° Cuatrimestre
                                        </option>
                                    <?php endfor; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione el cuatrimestre</div>
                            </div>

                            <!-- Plan de Estudios -->
                            <div class="col-md-6">
                                <label for="id_plan_estudio" class="form-label">Plan de Estudios *</label>
                                <select id="id_plan_estudio" name="id_plan_estudio" class="form-select" required>
                                    <option value="" disabled>Seleccione un plan...</option>
                                    <?php while ($plan = $planes->fetch(PDO::FETCH_ASSOC)): ?>
                                        <option value="<?= $plan['id_plan_estudios'] ?>" 
                                            <?= $plan['id_plan_estudios'] == $materia['id_plan_estudio'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($plan['nombre_plan']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione un plan de estudios</div>
                            </div>

                            <!-- Descripción -->
                            <div class="col-12">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="3"><?= htmlspecialchars($materia['descripcion']) ?></textarea>
                                <div class="form-text">Opcional. Máximo 255 caracteres.</div>
                            </div>

                            <!-- Botones -->
                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/materias.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Guardar Cambios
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
    
    const form = document.getElementById('formEditarMateria');
    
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