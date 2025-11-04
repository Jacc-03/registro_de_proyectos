<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

$title = "Agregar Coordinador - Administrador";

// Obtener las áreas desde la base de datos
$sql = "SELECT id_area, nombre_area FROM areas";
$stmt = $db->query($sql);
$areas = $stmt->fetchAll(PDO::FETCH_ASSOC);

ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Registro de Nuevo Coordinador</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                        <?php unset($_SESSION['error']); ?>
                    <?php endif; ?>

                    <form id="formCoordinador" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/guardar_coordinador.php" method="POST" enctype="multipart/form-data" novalidate>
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

                            <!-- Área de Coordinación -->
                            <div class="col-md-6">
                                <label for="area" class="form-label">Área *</label>
                                <select id="area" name="area" class="form-select" required>
                                    <option value="" disabled selected>Seleccione un área</option>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?= $area['id_area'] ?>"><?= htmlspecialchars($area['nombre_area']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione un área válida</div>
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

                            <!-- Botones -->
                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/coordinadores.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Regresar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Registrar Coordinador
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
    
    const form = document.getElementById('formCoordinador');
    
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
