<?php
session_start();

// Detectar $baseURL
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

$title = "Detalles del Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_estadia/detalles_proyecto_estadia_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) {
    echo "ID de proyecto inválido.";
    exit;
}

$stmt = $db->prepare("SELECT p.nombre_proyecto, CONCAT(u.nombres, ' ', u.apellidos) AS lider_nombre, e.semestre AS cuatrimestre, c.nombre_carrera AS carrera, p.ciclo_escolar, e.matricula, p.descripcion, p.justificacion, p.objetivos, p.palabras_clave, p.indicadores_proyecto FROM proyectos p INNER JOIN estudiantes e ON p.id_alumno_lider = e.id_estudiante INNER JOIN usuarios u ON e.id_estudiante = u.id_usuario INNER JOIN carreras c ON e.id_carrera = c.id_carrera WHERE p.id_proyecto = :pid");
$stmt->execute([':pid' => $proyecto_id]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);

ob_start();
?>
<div class="estudiante-dashboard">
    <div class="push-down"></div>
    <div class="pagetitle">
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a>
                </li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item">Proyecto Integrador</li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item active">Detalles</li>
            </ol>
        </nav>
    </div>
    <div class="project-section">
    <h3>Datos del proyecto</h3>
    <table class="project-table">
        <thead>
            <tr>
                <th>Nombre del proyecto</th>
                <th>Líder de proyecto</th>
                <th>Cuatrimestre</th>
                <th>Carrera</th>
                <th>Ciclo escolar</th>
                <th>Matrícula</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td>
                <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td>
                <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td>
                <td><?= htmlspecialchars($proyecto['carrera']); ?></td>
                <td><?= htmlspecialchars($proyecto['ciclo_escolar']); ?></td>
                <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
            </tr>
        </tbody>
    </table>
</div>

<div class="project-section">
    <h3>Descripción de proyecto</h3>
    <table class="description-table">
        <tr>
            <th>Palabras claves</th>
            <td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td>
        </tr>
        <tr>
            <th>Indicadores</th>
            <td><?= htmlspecialchars($proyecto['indicadores_proyecto']); ?></td>
        </tr>
        <tr>
            <th>Descripción</th>
            <td><?= htmlspecialchars($proyecto['descripcion']); ?></td>
        </tr>
        <tr>
            <th>Justificación</th>
            <td><?= htmlspecialchars($proyecto['justificacion']); ?></td>
        </tr>
        <tr>
            <th>Objetivo</th>
            <td><?= htmlspecialchars($proyecto['objetivos']); ?></td>
        </tr>
    </table>
</div>

<!-- 1. Tabla de datos de la empresa -->
<div class="project-section">
    <h3>Datos de la empresa</h3>
    <table>
        <thead>
            <tr>
                <th>Asesor técnico</th>
                <th>Responsable o propietario (Institución o Empresa):</th>
                <th>Localidad</th>
                <th>Actividad(es) de la Institución o Empresa:</th>
                <th>Tipo de convenio</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Mtro. Julio Manuel Cen Can</td>
                <td>Dra. Ingrid Citlalli Suárez McLiberty</td>
                <td>Bacalar Q. Roo</td>
                <td>Instituto de educación superior</td>
                <td>Institucional</td>
            </tr>
        </tbody>
    </table>
</div>


<div class="comment-section">
        <label for="comentario">Comentario *</label>
        <textarea id="comentario" name="comentario" placeholder="Escribe tu comentario..."></textarea>
    </div>
    <div class="action-buttons">
        <button class="reject" onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/pantalla_inicial.php'">Rechazar</button>
        <button class="accept" onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/pantalla_inicial.php'">Aceptar</button>
    </div>
</div>    

<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
?>
