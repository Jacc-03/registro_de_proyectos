<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

$sql = "SELECT 
    materias.id_materia,
    materias.id_plan_estudio,
    materias.cuatrimestre,
    materias.nombre_materia,
    materias.descripcion, 
    plan_estudios.nombre_plan 
    FROM materias
    INNER JOIN plan_estudios ON materias.id_plan_estudio = plan_estudios.id_plan_estudios";

$resultado = $db->query($sql);

$title = "Materias - Administrador";
ob_start();
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Gestión de Materias</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalConfirmarAgregar">Agregar Materia</button>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Cuatrimestre</th>
                    <th>Descripción</th>
                    <th>Plan de Estudio</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($resultado && $resultado->rowCount() > 0): ?>
                <?php while ($fila = $resultado->fetch()): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['id_materia']) ?></td>
                            <td><?= htmlspecialchars($fila['nombre_materia']) ?></td>
                            <td><?= htmlspecialchars($fila['cuatrimestre']) ?></td>
                            <td><?= htmlspecialchars($fila['descripcion']) ?></td>
                            <td><?= htmlspecialchars($fila['nombre_plan']) ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm me-1" onclick="editarMateria(<?= $fila['id_materia'] ?>)">Editar</button>
                                <button class="btn btn-danger btn-sm" onclick="eliminarMateria(<?= $fila['id_materia'] ?>)">Eliminar</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No hay materias registradas.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Confirmación -->
<div class="modal fade" id="modalConfirmarAgregar" tabindex="-1" aria-labelledby="modalConfirmarAgregarLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalConfirmarAgregarLabel">Agregar Nueva Materia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                ¿Deseas ir al formulario para agregar una nueva materia?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <a href="/registro_de_proyectos/views/usuarios/administrador/agregar-materias.php" class="btn btn-primary">Continuar</a>
            </div>
        </div>
    </div>
</div>

<script>
    function editarMateria(id) {
        window.location.href = `/registro_de_proyectos/views/usuarios/administrador/editar-materias.php?id=${id}`;
    }

    function eliminarMateria(id) {
        if (confirm("¿Estás seguro que deseas eliminar esta materia?")) {
            window.location.href = `/registro_de_proyectos/handlers/usuarios/administrador/eliminar_datos/eliminar_materia.php?id=${id}`;
        }
    }
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>