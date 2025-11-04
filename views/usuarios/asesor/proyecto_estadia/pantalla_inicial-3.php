<?php
session_start();

// Detectar si se está usando "php -S localhost:8000"
// Si se está usando, $baseURL = '' 
// En caso contrario (por ejemplo XAMPP en http://localhost/registro_de_proyectos), $baseURL = '/registro_de_proyectos'
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Asesor (3)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título y estilos adicionales
$title = "Lista de Solicitudes";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_estadia/pantalla_inicial_diseño-3.css"
];

// Incluir conexión a la base de datos
require_once __DIR__ . '/../../../../config/db.php';

$query = "SELECT p.id_proyecto, p.nombre_proyecto, CONCAT(u_lider.nombres, ' ', u_lider.apellidos) AS lider_nombre, e_lider.semestre AS cuatrimestre, c.nombre_carrera AS carrera, p.ciclo_escolar, e_lider.matricula AS matricula FROM proyectos p INNER JOIN estudiantes e_lider ON p.id_alumno_lider = e_lider.id_estudiante INNER JOIN usuarios u_lider ON e_lider.id_estudiante = u_lider.id_usuario INNER JOIN carreras c ON e_lider.id_carrera = c.id_carrera";

$stmt = $db->prepare($query);
$stmt->execute();
$proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

ob_start();
?>
<div class="estudiante-dashboard">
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
                <li class="breadcrumb-item active">Lista de proyectos</li>
            </ol>
        </nav>
    </div>

    <div class="project-section"> 
        <div class="project-table">
            <h3>Solicitudes</h3>
            <table>
                <thead>
                    <tr>
                    <th>Nombre del proyecto</th>
                    <th>Líder del proyecto</th>
                    <th>Integrantes</th>
                    <th>Carrera</th>
                    <th>Calificación</th>
                    <th>Comentarios</th>
                    <th>Constancias</th>
                    <th>Acciones</th>
                    </tr>
                </thead>
            <tbody>
            <?php foreach ($proyectos as $proyecto): ?>
                <tr>
                    <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td>
                    <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td>
                    <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td>
                    <td><?= htmlspecialchars($proyecto['carrera']); ?></td>
                    <td><?= htmlspecialchars($proyecto['ciclo_escolar']); ?></td>
                    <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
                    <td>
                        <a href="#" class="view-icon"><i class="fas fa-download"></i>
                    </td>
                    <td>
                        <a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/detalles_proyecto_estadia-3.php?id=<?= $proyecto['id_proyecto']; ?>" class="view-icon">
                            <i class="fas fa-eye"></i>
                        </a>
                        
                    </td>
            
                    
                </tr>
            <?php endforeach; ?>
            </tbody>
            </table>
        </div> 
                <!-- Paginación -->
        <div class="pagination">
            <a href="#" class="prev">&larr; Anterior</a>
            <a href="#" class="page active">1</a>
            <a href="#" class="page">2</a>
            <a href="#" class="page">3</a>
            <span>...</span>
            <a href="#" class="page">67</a>
            <a href="#" class="page">68</a>
            <a href="#" class="next">Siguiente &rarr;</a>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
?>