<?php
session_start();

// Detectar baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Asesor (2)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título y estilos (ajusta la ruta del CSS si cambia en tu proyecto)
$title = "Lista de Solicitudes - Proyectos Pendientes";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_integrador/pantalla_inicial_diseño.css"
];

// Conexión a BD
require_once __DIR__ . '/../../../../config/db.php';

// ID del asesor logueado (asegúrate de que coincida con el proyecto en la BD)
$id_asesor = $_SESSION['id_usuario'];

/**
 * Mostrar todos los proyectos que tengan:
 * - id_estado = 1 (Pendiente)
 * - id_asesor = :id_asesor (el asesor logueado)
 */
$query = "
    SELECT 
        p.id_proyecto,
        p.nombre_proyecto,
        CONCAT(u_lider.nombres, ' ', u_lider.apellidos) AS lider_nombre,
        e_lider.semestre AS cuatrimestre,
        c.nombre_carrera AS carrera,
        CONCAT(p.ciclo_escolar) AS ciclo_escolar,
        e_lider.matricula
    FROM proyectos p
    INNER JOIN estudiantes e_lider
        ON p.id_alumno_lider = e_lider.id_estudiante
    INNER JOIN usuarios u_lider
        ON e_lider.id_estudiante = u_lider.id_usuario
    INNER JOIN carreras c
        ON e_lider.id_carrera = c.id_carrera
    WHERE p.id_estado = 1
      AND p.id_asesor = :id_asesor
";

$stmt = $db->prepare($query);
$stmt->execute([':id_asesor' => $id_asesor]);
$proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Iniciamos un buffer para luego mostrarlo en tu layout
ob_start();
?>
<div class="asesor-dashboard">
    <div class="push-down"></div>
    <div class="pagetitle">
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a>
                </li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item">Proyecto Integrador</li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item active">Lista de solicitudes pendientes</li>
            </ol>
        </nav>
    </div>

    <div class="project-section"> 
        <div class="project-table">
            <h3>Proyectos Pendientes (Estado = 1)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Nombre del proyecto</th>
                        <th>Líder de proyecto</th>
                        <th>Cuatrimestre</th>
                        <th>Carrera</th>
                        <th>Ciclo escolar</th>
                        <th>Matrícula</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($proyectos)): ?>
                    <?php foreach ($proyectos as $proyecto): ?>
                    <tr>
                        <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td>
                        <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td>
                        <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td>
                        <td><?= htmlspecialchars($proyecto['carrera']); ?></td>
                        <td><?= htmlspecialchars($proyecto['ciclo_escolar']); ?></td>
                        <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
                        <td>
                            <!-- Link a la vista de detalles (ajusta la ruta si existe) -->
                            <a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador.php?id=<?= $proyecto['id_proyecto']; ?>"
                               class="view-icon">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7">No hay proyectos pendientes para mostrar.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div> 
    </div>
</div>

<!-- Script para la interactividad -->
<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/pantalla_inicial_interactividad.js"></script>
<?php
$content = ob_get_clean();

// Incluye tu layout (por ejemplo "secundario.php") 
include __DIR__ . '/../../../layouts/secundario.php';
?>
