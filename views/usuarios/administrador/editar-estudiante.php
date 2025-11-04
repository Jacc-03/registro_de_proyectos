<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: /registro_de_proyectos/views/administrador/estudiantes/lista.php?error=Faltan_datos");
    exit();
}

$id_estudiante = intval($_GET['id']);

$sql = "SELECT 
            usuarios.nombres, 
            usuarios.apellidos, 
            usuarios.correo, 
            estudiantes.id_carrera, 
            estudiantes.semestre, 
            estudiantes.plan_de_estudio, 
            estudiantes.matricula 
        FROM usuarios 
        INNER JOIN estudiantes ON usuarios.id_usuario = estudiantes.id_estudiante
        WHERE usuarios.id_usuario = :id_estudiante";

$stmt = $db->prepare($sql);
$stmt->bindParam(':id_estudiante', $id_estudiante, PDO::PARAM_INT);
$stmt->execute();
$estudiante = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$estudiante) {
    header("Location: /registro_de_proyectos/views/administrador/estudiantes/lista.php?error=No_se_encontro_estudiante");
    exit();
}

$title = "Editar Estudiante";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Editar Estudiante</h3>
                </div>
                <div class="card-body">
                    <form id="formEditarEstudiante" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/actualizar_estudiante.php" method="POST" novalidate>
                        <input type="hidden" name="id_estudiante" value="<?= $id_estudiante ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nombres" class="form-label">Nombres *</label>
                                <input type="text" name="nombres" id="nombres" class="form-control" value="<?= htmlspecialchars($estudiante['nombres']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese los nombres</div>
                            </div>

                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos *</label>
                                <input type="text" name="apellidos" id="apellidos" class="form-control" value="<?= htmlspecialchars($estudiante['apellidos']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese los apellidos</div>
                            </div>

                            <div class="col-md-6">
                                <label for="correo" class="form-label">Correo *</label>
                                <input type="email" name="correo" id="correo" class="form-control" value="<?= htmlspecialchars($estudiante['correo']) ?>" required>
                                <div class="invalid-feedback">Ingrese un correo válido</div>
                            </div>

                            <div class="col-md-6">
                                <label for="id_carrera" class="form-label">ID Carrera *</label>
                                <input type="number" name="id_carrera" id="id_carrera" class="form-control" value="<?= htmlspecialchars($estudiante['id_carrera']) ?>" required>
                                <div class="invalid-feedback">Ingrese el ID de la carrera</div>
                            </div>

                            <div class="col-md-6">
                                <label for="semestre" class="form-label">Semestre *</label>
                                <input type="number" name="semestre" id="semestre" class="form-control" value="<?= htmlspecialchars($estudiante['semestre']) ?>" min="1" max="12" required>
                                <div class="invalid-feedback">Ingrese un semestre válido (1-12)</div>
                            </div>

                            <div class="col-md-6">
                                <label for="plan_de_estudio" class="form-label">Plan de Estudios *</label>
                                <input type="number" name="plan_de_estudio" id="plan_de_estudio" class="form-control" value="<?= htmlspecialchars($estudiante['plan_de_estudio']) ?>" required>
                                <div class="invalid-feedback">Ingrese el ID del plan de estudio</div>
                            </div>

                            <div class="col-md-12">
                                <label for="matricula" class="form-label">Matrícula *</label>
                                <input type="text" name="matricula" id="matricula" class="form-control" value="<?= htmlspecialchars($estudiante['matricula']) ?>" pattern="[A-Za-z0-9]{8,12}" required>
                                <div class="invalid-feedback">Formato de matrícula inválido</div>
                            </div>

                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/administrador/estudiantes/lista.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i> Actualizar Estudiante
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
// Validación Bootstrap
(() => {
    'use strict';
    const form = document.getElementById('formEditarEstudiante');
    form.addEventListener('submit', function (event) {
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
