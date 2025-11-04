<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';


$sql = "SELECT 
    usuarios.id_usuario,
    usuarios.nombres, 
    usuarios.apellidos, 
    usuarios.correo,
    coordinadores.id_area,
    areas.nombre_area  
    FROM usuarios
    INNER JOIN coordinadores ON usuarios.id_usuario = coordinadores.id_coordinador 
    INNER JOIN areas ON coordinadores.id_area = areas.id_area";

$resultado = $db->query($sql);

$title = "Coordinadores - Administrador";
ob_start();
?>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0">Gestión de Coordinadores</h1>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevoCoordinadorModal">Nuevo coordinador</button>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombres</th>
                    <th>Apellidos</th>
                    <th>Correo</th>
                    <th>Área</th>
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
                            <td><?= htmlspecialchars($fila['correo']) ?></td>
                            <td><?= htmlspecialchars($fila['nombre_area']) ?></td>
                            <td>*****</td>
                            <td>
                                <button class="btn btn-sm btn-warning me-1" onclick="editarCoordinador(<?= $fila['id_usuario'] ?>)">Editar</button>
                                <button class="btn btn-sm btn-danger" onclick="eliminarCoordinador(<?= $fila['id_usuario'] ?>)">Eliminar</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center">No hay coordinadores registrados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Bootstrap -->
<div class="modal fade" id="nuevoCoordinadorModal" tabindex="-1" aria-labelledby="nuevoCoordinadorLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Agregar nuevo coordinador</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                ¿Estás seguro que deseas agregar un nuevo usuario coordinador?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <a href="/registro_de_proyectos/views/usuarios/administrador/agregar-coordinador.php" class="btn btn-success">Continuar</a>
            </div>
        </div>
    </div>
</div>

<script>
    function editarCoordinador(id) {
        window.location.href = `/registro_de_proyectos/views/usuarios/administrador/editar-coordinador.php?id=${id}`;
    }

    function eliminarCoordinador(id) {
        if (confirm("¿Estás seguro que deseas eliminar este coordinador?")) {
            window.location.href = `/registro_de_proyectos/handlers/usuarios/administrador/eliminar_datos/eliminar_coordinador.php?id=${id}`;
        }
    }
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>