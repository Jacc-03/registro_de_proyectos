<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Consulta para obtener datos de la tabla `proyectos`, limitando campos largos
$sql = "SELECT 
    id_proyecto,
    nombre_proyecto,
    SUBSTRING(descripcion, 1, 100) AS descripcion_corta,
    SUBSTRING(justificacion, 1, 100) AS justificacion_corta,
    SUBSTRING(objetivos, 1, 100) AS objetivos_cortos,
    SUBSTRING(indicadores_proyecto, 1, 100) AS indicadores_cortos,
    SUBSTRING(palabras_clave, 1, 50) AS palabras_clave_cortas,
    ciclo_escolar,
    codigo
    FROM proyectos";

$resultado = $db->query($sql);

$title = "Proyectos - Administrador";
ob_start();
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Gestión de Proyectos</h1>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>Nombre del Proyecto</th>
                    <th>Descripción</th>
                    <th>Justificación</th>
                    <th>Objetivos</th>
                    <th>Indicadores</th>
                    <th>Palabras Clave</th>
                    <th>Ciclo Escolar</th>
                    <th>Código</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($resultado && $resultado->rowCount() > 0): ?>
                <?php while ($fila = $resultado->fetch()): ?>
                        <tr>
                            <td><?= htmlspecialchars($fila['nombre_proyecto']) ?></td>
                            <td><?= htmlspecialchars($fila['descripcion_corta']) ?>...</td>
                            <td><?= htmlspecialchars($fila['justificacion_corta']) ?>...</td>
                            <td><?= htmlspecialchars($fila['objetivos_cortos']) ?>...</td>
                            <td><?= htmlspecialchars($fila['indicadores_cortos']) ?>...</td>
                            <td><?= htmlspecialchars($fila['palabras_clave_cortas']) ?></td>
                            <td><?= htmlspecialchars($fila['ciclo_escolar']) ?></td>
                            <td><?= htmlspecialchars($fila['codigo']) ?></td>
                            <td>
                                <button class="btn btn-primary btn-sm me-1" onclick="editarProyecto(<?= $fila['id_proyecto'] ?>)">Ver</button>
                                <button class="btn btn-danger btn-sm" onclick="eliminarProyecto(<?= $fila['id_proyecto'] ?>)">Eliminar</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center">No hay proyectos registrados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function nuevoProyecto() {
        window.location.href = "/registro_de_proyectos/views/usuarios/administrador/nuevo_proyecto.php";
    }

    function editarProyecto(id) {
        window.location.href = `/registro_de_proyectos/views/usuarios/administrador/detalles_proyecto.php?id=${id}`;
    }

    function eliminarProyecto(id) {
        if (confirm("¿Estás seguro que deseas eliminar este proyecto?")) {
            window.location.href = `/registro_de_proyectos/handlers/usuarios/administrador/eliminar_datos/eliminar_proyecto.php?id=${id}`;
        }
    }
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>