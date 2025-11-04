<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Verificar que se recibe el ID de la carrera
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: /registro_de_proyectos/views/usuarios/administrador/carreras.php?error=Faltan_datos");
    exit();
}

$id_carrera = intval($_GET['id']);

// Obtener datos de la carrera
$sql = "SELECT id_carrera, nombre_carrera, modalidad, departamento, descripcion, cuatrimestres 
        FROM carreras 
        WHERE id_carrera = :id_carrera";

$stmt = $db->prepare($sql);
$stmt->bindParam(':id_carrera', $id_carrera, PDO::PARAM_INT);
$stmt->execute();
$carrera = $stmt->fetch(PDO::FETCH_ASSOC);

// Si no se encuentra la carrera
if (!$carrera) {
    header("Location: /registro_de_proyectos/views/usuarios/administrador/carreras.php?error=Carrera_no_encontrada");
    exit();
}

$title = "Editar Carrera - Administrador";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Editar Carrera</h3>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error_carrera'])): ?>
                        <div class="alert alert-danger"><?= $_SESSION['error_carrera'] ?></div>
                        <?php unset($_SESSION['error_carrera']); ?>
                    <?php endif; ?>

                    <form id="formEditarCarrera" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/actualizar_carrera.php" method="POST" novalidate>
                        <input type="hidden" name="id_carrera" value="<?= $carrera['id_carrera'] ?>">

                        <div class="row g-3">
                            <!-- Información Básica -->
                            <div class="col-md-12">
                                <label for="nombre" class="form-label">Nombre de la Carrera *</label>
                                <input type="text" id="nombre" name="nombre" class="form-control" 
                                       value="<?= htmlspecialchars($carrera['nombre_carrera']) ?>" required maxlength="100">
                                <div class="invalid-feedback">Por favor ingrese el nombre de la carrera</div>
                            </div>

                            <div class="col-md-6">
                                <label for="modalidad" class="form-label">Modalidad *</label>
                                <select id="modalidad" name="modalidad" class="form-select" required>
                                    <option value="">Seleccione...</option>
                                    <option value="Presencial" <?= $carrera['modalidad'] === 'Presencial' ? 'selected' : '' ?>>Presencial</option>
                                    <option value="En línea" <?= $carrera['modalidad'] === 'En línea' ? 'selected' : '' ?>>En línea</option>
                                    <option value="Híbrida" <?= $carrera['modalidad'] === 'Híbrida' ? 'selected' : '' ?>>Híbrida</option>
                                </select>
                                <div class="invalid-feedback">Seleccione la modalidad</div>
                            </div>

                            <div class="col-md-6">
                                <label for="departamento" class="form-label">Departamento *</label>
                                <select id="departamento" name="departamento" class="form-select" required>
                                    <option value="">Seleccione...</option>
                                    <option value="Ingenierías" <?= $carrera['departamento'] === 'Ingenierías' ? 'selected' : '' ?>>Ingenierías</option>
                                    <option value="Ciencias Sociales" <?= $carrera['departamento'] === 'Ciencias Sociales' ? 'selected' : '' ?>>Ciencias Sociales</option>
                                    <option value="Ciencias Naturales" <?= $carrera['departamento'] === 'Ciencias Naturales' ? 'selected' : '' ?>>Ciencias Naturales</option>
                                    <option value="Artes y Humanidades" <?= $carrera['departamento'] === 'Artes y Humanidades' ? 'selected' : '' ?>>Artes y Humanidades</option>
                                    <option value="Ciencias de la Salud" <?= $carrera['departamento'] === 'Ciencias de la Salud' ? 'selected' : '' ?>>Ciencias de la Salud</option>
                                </select>
                                <div class="invalid-feedback">Seleccione el departamento</div>
                            </div>

                            <!-- Descripción -->
                            <div class="col-12">
                                <label for="descripcion" class="form-label">Descripción *</label>
                                <textarea id="descripcion" name="descripcion" class="form-control" rows="3" required maxlength="255"><?= htmlspecialchars($carrera['descripcion']) ?></textarea>
                                <div class="invalid-feedback">Por favor ingrese una descripción</div>
                                <div class="form-text">Máximo 255 caracteres.</div>
                            </div>

                            <!-- Duración -->
                            <div class="col-md-6">
                                <label for="cuatrimestres" class="form-label">Cuatrimestres *</label>
                                <input type="number" id="cuatrimestres" name="cuatrimestres" class="form-control" 
                                       value="<?= htmlspecialchars($carrera['cuatrimestres']) ?>" min="1" max="10" required>
                                <div class="invalid-feedback">Ingrese una duración válida (1-10 cuatrimestres)</div>
                            </div>

                            <!-- Botones -->
                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/carreras.php" class="btn btn-outline-secondary">
                                    Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    Guardar Cambios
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
(() => {
    'use strict';
    const form = document.getElementById('formEditarCarrera');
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