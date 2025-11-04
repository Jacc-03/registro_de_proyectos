<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

$sql = "
SELECT 
    usuarios.id_usuario,
    usuarios.nombres, 
    usuarios.apellidos, 
    usuarios.correo,  
    estudiantes.id_carrera, 
    carreras.nombre_carrera, 
    estudiantes.semestre, 
    estudiantes.plan_de_estudio
FROM usuarios
INNER JOIN estudiantes ON usuarios.id_usuario = estudiantes.id_estudiante
INNER JOIN carreras ON estudiantes.id_carrera = carreras.id_carrera
WHERE usuarios.rol_usuario = 1;
";

$resultado = $db->query($sql);

$title = "Estudiantes - Administrador";
ob_start();
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Gestión de Estudiantes</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalEstudiante">
            Nuevo Estudiante
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombres</th>
                    <th>Apellidos</th>
                    <th>Cuatrimestre</th>
                    <th>Carrera</th>
                    <th>Correo</th>
                    <th>Contraseña</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado && $resultado->rowCount() > 0): ?>
                    <?php while ($fila = $resultado->fetch()): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['nombres']) ?></td>
                            <td><?= htmlspecialchars($fila['apellidos']) ?></td>
                            <td><?= htmlspecialchars($fila['semestre']) ?></td>
                            <td><?= htmlspecialchars($fila['nombre_carrera']) ?></td>
                            <td><?= htmlspecialchars($fila['correo']) ?></td>
                            <td>*****</td>
                            <td>
                                <button class="btn btn-sm btn-warning me-1" onclick="editarEstudiante(<?= $fila['id_usuario'] ?>)">
                                    Editar
                                </button>
                                <button class="btn btn-sm btn-danger" onclick="eliminarEstudiante(<?= $fila['id_usuario'] ?>)">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">No hay estudiantes registrados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal de Confirmación -->
<div class="modal fade" id="modalEstudiante" tabindex="-1" aria-labelledby="modalEstudianteLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar Nuevo Estudiante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                ¿Estás seguro que deseas agregar un nuevo estudiante?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="continue">Continuar</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById("continue").addEventListener("click", () => {
        window.location.href = "/registro_de_proyectos/views/usuarios/administrador/agregar-estudiante.php";
    });

    function editarEstudiante(id) {
        window.location.href = `/registro_de_proyectos/views/usuarios/administrador/editar-estudiante.php?id=${id}`;
    }

    function eliminarEstudiante(id) {
        if (confirm("¿Estás seguro que deseas eliminar este estudiante?")) {
            window.location.href = `/registro_de_proyectos/handlers/usuarios/administrador/eliminar_datos/eliminar_estudiante.php?id=${id}`;
        }
    }
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>