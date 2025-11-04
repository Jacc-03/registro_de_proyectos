<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Verificar que se recibe el ID del coordinador
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: /registro_de_proyectos/views/usuarios/administrador/coordinadores.php?error=Faltan_datos");
    exit();
}

$id_coordinador = intval($_GET['id']);

// Obtener datos del coordinador
$sql = "SELECT 
            u.id_usuario,
            u.nombres, 
            u.apellidos, 
            u.correo,
            c.id_area,
            a.nombre_area
        FROM usuarios u
        INNER JOIN coordinadores c ON u.id_usuario = c.id_coordinador
        LEFT JOIN areas a ON c.id_area = a.id_area
        WHERE u.id_usuario = :id_coordinador";

$stmt = $db->prepare($sql);
$stmt->bindParam(':id_coordinador', $id_coordinador, PDO::PARAM_INT);
$stmt->execute();
$coordinador = $stmt->fetch(PDO::FETCH_ASSOC);

// Si no se encuentra el coordinador
if (!$coordinador) {
    header("Location: /registro_de_proyectos/views/usuarios/administrador/coordinadores.php?error=No_se_encontro_coordinador");
    exit();
}

// Obtener todas las áreas para el select
$sql_areas = "SELECT id_area, nombre_area FROM areas";
$areas = $db->query($sql_areas)->fetchAll(PDO::FETCH_ASSOC);

$title = "Editar Coordinador";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Editar Coordinador</h3>
                </div>
                <div class="card-body">
                <form id="formEditarEstudiante" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/actualizar_coordinador.php" method="POST" novalidate>
                <input type="hidden" name="id_usuario" value="<?= $coordinador['id_usuario'] ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nombres" class="form-label">Nombres *</label>
                                <input type="text" name="nombres" id="nombres" class="form-control" 
                                       value="<?= htmlspecialchars($coordinador['nombres']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese los nombres</div>
                            </div>

                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos *</label>
                                <input type="text" name="apellidos" id="apellidos" class="form-control" 
                                       value="<?= htmlspecialchars($coordinador['apellidos']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese los apellidos</div>
                            </div>

                            <div class="col-md-6">
                                <label for="correo" class="form-label">Correo *</label>
                                <input type="email" name="correo" id="correo" class="form-control" 
                                       value="<?= htmlspecialchars($coordinador['correo']) ?>" required>
                                <div class="invalid-feedback">Ingrese un correo válido</div>
                            </div>

                            <div class="col-md-6">
                                <label for="area" class="form-label">Área *</label>
                                <select name="area" id="area" class="form-select" required>
                                    <option value="">Seleccione un área</option>
                                    <?php foreach ($areas as $area): ?>
                                        <option value="<?= $area['id_area'] ?>" 
                                            <?= $area['id_area'] == $coordinador['id_area'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($area['nombre_area']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Seleccione el área del coordinador</div>
                            </div>

                            <div class="col-md-6">
                                <label for="contraseña" class="form-label">Contraseña (dejar en blanco para no cambiar)</label>
                                <input type="password" name="contraseña" id="contraseña" class="form-control">
                                <div class="invalid-feedback">La contraseña debe tener al menos 6 caracteres</div>
                            </div>

                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/usuarios/administrador/coordinadores.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i> Actualizar Coordinador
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
    const form = document.getElementById('formEditarCoordinador');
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