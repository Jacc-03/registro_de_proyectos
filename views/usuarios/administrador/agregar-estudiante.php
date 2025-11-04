<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Obtener carreras junto con sus planes de estudio
try {
    $sql = "SELECT 
                c.id_carrera, 
                c.nombre_carrera, 
                pe.id_plan_estudios, 
                pe.nombre_plan 
            FROM carreras c
            INNER JOIN plan_estudios pe ON c.id_carrera = pe.id_carrera";
    
    $stmt = $db->query($sql);
    $datos_carreras = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Error al obtener los datos: " . $e->getMessage();
    header("Location: /registro_de_proyectos/views/usuarios/administrador/estudiante.php");
    exit;
}

$title = "Agregar Estudiante - Administrador";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Registro de Nuevo Estudiante</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <form id="formEstudiante" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/guardar_estudiante.php" method="POST" enctype="multipart/form-data" novalidate>
                        <div class="row g-3">
                            <!-- Datos Personales -->
                            <div class="col-md-6">
                                <label for="nombres" class="form-label">Nombres *</label>
                                <input type="text" id="nombres" name="nombres" class="form-control" required>
                                <div class="invalid-feedback">Por favor ingrese los nombres</div>
                            </div>

                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos *</label>
                                <input type="text" id="apellidos" name="apellidos" class="form-control" required>
                                <div class="invalid-feedback">Por favor ingrese los apellidos</div>
                            </div>

                            <!-- Credenciales -->
                            <div class="col-md-6">
                                <label for="correo" class="form-label">Correo Institucional *</label>
                                <input type="email" id="correo" name="correo" class="form-control" required>
                                <div class="invalid-feedback">Ingrese un correo válido</div>
                            </div>

                            <div class="col-md-6">
                                <label for="contraseña" class="form-label">Contraseña *</label>
                                <input type="password" id="contraseña" name="contraseña" class="form-control" minlength="8" required>
                                <div class="invalid-feedback">Mínimo 8 caracteres</div>
                            </div>

                            <!-- Datos Académicos -->
                            <div class="col-md-6">
                                <label for="id_carrera" class="form-label">Carrera *</label>
                                <select id="id_carrera" name="id_carrera" class="form-select" required>
                                    <option value="" selected disabled>Seleccione una carrera</option>
                                    <?php foreach ($datos_carreras as $dato): ?>
                                        <option value="<?= $dato['id_carrera'] ?>" data-plan-id="<?= $dato['id_plan_estudios'] ?>">
                                            <?= htmlspecialchars($dato['nombre_carrera']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione una carrera</div>
                            </div>

                            <div class="col-md-6">
                                <label for="id_plan_estudio" class="form-label">Plan de Estudios *</label>
                                <select id="id_plan_estudio" name="id_plan_estudio" class="form-select" required disabled>
                                    <option value="" selected disabled>Primero seleccione una carrera</option>
                                    <?php foreach ($datos_carreras as $dato): ?>
                                        <option value="<?= $dato['id_plan_estudios'] ?>" class="plan-option plan-carrera-<?= $dato['id_carrera'] ?>" style="display: none;">
                                            <?= htmlspecialchars($dato['nombre_plan']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione un plan de estudios</div>
                            </div>

                            <div class="col-md-6">
                                <label for="semestre" class="form-label">Semestre *</label>
                                <input type="number" id="semestre" name="semestre" class="form-control" min="1" max="12" required>
                                <div class="invalid-feedback">Ingrese un semestre válido (1-12)</div>
                            </div>

                            <div class="col-md-6">
                                <label for="matricula" class="form-label">Matrícula *</label>
                                <input type="text" id="matricula" name="matricula" class="form-control" pattern="[A-Za-z0-9]{8,12}" required>
                                <div class="invalid-feedback">Formato de matrícula inválido</div>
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
                                <a href="/registro_de_proyectos/views/usuarios/administrador/estudiante.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Regresar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Registrar Estudiante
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
    
    const form = document.getElementById('formEstudiante');
    
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        form.classList.add('was-validated');
    }, false);

    // Manejo de planes de estudio
    document.getElementById("id_carrera").addEventListener("change", function() {
        const idCarrera = this.value;
        const planSelect = document.getElementById("id_plan_estudio");
        
        // Resetear selección
        planSelect.value = "";
        planSelect.disabled = !idCarrera;
        
        // Mostrar solo planes relacionados
        document.querySelectorAll(".plan-option").forEach(opt => {
            opt.style.display = "none";
        });
        
        if (idCarrera) {
            const relatedPlans = document.querySelectorAll(`.plan-carrera-${idCarrera}`);
            relatedPlans.forEach(opt => {
                opt.style.display = "block";
            });
            
            // Auto-seleccionar si solo hay uno
            if (relatedPlans.length === 1) {
                planSelect.value = relatedPlans[0].value;
            }
        }
    });
    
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