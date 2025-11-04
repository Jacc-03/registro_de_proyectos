<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

$sql = "SELECT id_carrera, nombre_carrera, modalidad, departamento, descripcion, cuatrimestres FROM carreras";
$resultado = $db->query($sql);

$title = "Carreras - Administrador";
ob_start();
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Gestión de Carreras</h1>
        <button class="btn btn-primary" onclick="agregarCarrera()">Agregar Carrera</button>
    </div>

    <?php if (isset($_SESSION['success_carrera'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success_carrera'] ?></div>
        <?php unset($_SESSION['success_carrera']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_carrera'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error_carrera'] ?></div>
        <?php unset($_SESSION['error_carrera']); ?>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Modalidad</th>
                    <th>Departamento</th>
                    <th>Descripción</th>
                    <th>Cuatrimestres</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado && $resultado->rowCount() > 0): ?>
                    <?php while ($fila = $resultado->fetch(PDO::FETCH_ASSOC)): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['id_carrera']) ?></td>
                            <td><?= htmlspecialchars($fila['nombre_carrera']) ?></td>
                            <td><?= htmlspecialchars($fila['modalidad']) ?></td>
                            <td><?= htmlspecialchars($fila['departamento']) ?></td>
                            <td><?= htmlspecialchars($fila['descripcion']) ?></td>
                            <td><?= htmlspecialchars($fila['cuatrimestres']) ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm me-1" onclick="editarCarrera(<?= $fila['id_carrera'] ?>)">Editar</button>
                                <button class="btn btn-danger btn-sm me-1" onclick="eliminarCarrera(<?= $fila['id_carrera'] ?>)">Eliminar</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No hay carreras registradas.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function agregarCarrera() {
        window.location.href = "/registro_de_proyectos/views/usuarios/administrador/agregar-carrera.php";
    }

    function editarCarrera(id) {
        window.location.href = `/registro_de_proyectos/views/usuarios/administrador/editar-carrera.php?id=${id}`;
    }

    function eliminarCarrera(id) {
        if (confirm("¿Estás seguro que deseas eliminar esta carrera?")) {
            window.location.href = `/registro_de_proyectos/handlers/usuarios/administrador/eliminar_datos/eliminar_carreras.php?id=${id}`;
        }
    }

   
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>