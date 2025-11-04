<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Verificar que se recibe el ID del asesor
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: /registro_de_proyectos/views/administrador/asesores/lista.php?error=Faltan_datos");
    exit();
}

$id_asesor = intval($_GET['id']);

// Obtener datos del asesor
$sql = "SELECT 
            usuarios.nombres, 
            usuarios.apellidos, 
            usuarios.correo, 
            asesores.tipo 
        FROM usuarios 
        INNER JOIN asesores ON usuarios.id_usuario = asesores.id_asesor
        WHERE usuarios.id_usuario = :id_asesor";

$stmt = $db->prepare($sql);
$stmt->bindParam(':id_asesor', $id_asesor, PDO::PARAM_INT);
$stmt->execute();
$asesor = $stmt->fetch(PDO::FETCH_ASSOC);

// Si no se encuentra el asesor
if (!$asesor) {
    header("Location: /registro_de_proyectos/views/administrador/asesores/lista.php?error=No_se_encontro_asesor");
    exit();
}

$title = "Editar Asesor";
ob_start();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">Editar Asesor</h3>
                </div>
                <div class="card-body">
                    <form id="formEditarAsesor" action="/registro_de_proyectos/handlers/usuarios/administrador/agregar_datos/actualizar_asesor.php" method="POST" novalidate>
                    <input type="hidden" name="id_usuario" value="<?= $id_asesor ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nombres" class="form-label">Nombres *</label>
                                <input type="text" name="nombres" id="nombres" class="form-control" value="<?= htmlspecialchars($asesor['nombres']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese los nombres</div>
                            </div>

                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos *</label>
                                <input type="text" name="apellidos" id="apellidos" class="form-control" value="<?= htmlspecialchars($asesor['apellidos']) ?>" required>
                                <div class="invalid-feedback">Por favor ingrese los apellidos</div>
                            </div>

                            <div class="col-md-6">
                                <label for="correo" class="form-label">Correo *</label>
                                <input type="email" name="correo" id="correo" class="form-control" value="<?= htmlspecialchars($asesor['correo']) ?>" required>
                                <div class="invalid-feedback">Ingrese un correo válido</div>
                            </div>

                            <div class="col-md-6">
                                <label for="tipo" class="form-label">Tipo *</label>
                                <select name="tipo" id="tipo" class="form-select" required>
                                    <option value="">Seleccione un tipo</option>
                                    <option value="Interno" <?= $asesor['tipo'] === 'Interno' ? 'selected' : '' ?>>Interno</option>
                                    <option value="Externo" <?= $asesor['tipo'] === 'Externo' ? 'selected' : '' ?>>Externo</option>
                                </select>
                                <div class="invalid-feedback">Seleccione el tipo de asesor</div>
                            </div>

                            <div class="col-12 d-flex justify-content-between mt-4">
                                <a href="/registro_de_proyectos/views/administrador/asesores/lista.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-1"></i> Actualizar Asesor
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
    const form = document.getElementById('formEditarAsesor');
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
