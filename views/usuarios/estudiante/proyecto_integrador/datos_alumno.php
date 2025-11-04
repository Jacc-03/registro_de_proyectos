<?php
session_start();

// Detectar si se está usando "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
// Si es el servidor embebido, $baseURL = ''
// Caso contrario (XAMPP, etc.), $baseURL = '/registro_de_proyectos'
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Datos - Alumno";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/datos_alumno_diseño.css"
];

// Incluir la conexión a la base de datos
require_once __DIR__ . '/../../../../config/db.php';

// Obtener datos del estudiante haciendo JOIN con 'usuarios' y 'carreras'
try {
    $stmt = $db->prepare("
        SELECT 
            u.nombres,
            u.apellidos,
            e.matricula,
            e.semestre,
            c.nombre_carrera AS carrera
        FROM estudiantes e
        INNER JOIN usuarios u 
            ON e.id_estudiante = u.id_usuario
        INNER JOIN carreras c
            ON e.id_carrera = c.id_carrera
        WHERE e.id_estudiante = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $_SESSION['id_usuario']]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        echo "No se encontró el estudiante en la base de datos.";
        exit;
    }
} catch (PDOException $e) {
    echo "Error al acceder a los datos: " . $e->getMessage();
    exit;
}

// Iniciamos un buffer para luego incrustar en tu layout
ob_start();
?>
<div class="estudiante-dashboard">
    <div class="pagetitle">
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a>
                </li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item">Proyecto Integrador</li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item active">Registro de Proyectos</li>
            </ol>
        </nav>
    </div>

    <div class="datos-alumno-container">
        <div class="datos-form-header">
            <h2>Datos de alumno</h2>
          
        </div>

        <form class="datos-alumno-form"
              method="POST"
              action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/datos_alumno_manejador.php">
            <div class="datos-form-group">
                <label for="nombre">Nombre</label>
                <input type="text"
                       id="nombre"
                       name="nombre"
                       value="<?= htmlspecialchars($student['nombres']); ?>"
                       readonly>
            </div>
            <div class="datos-form-group">
                <label for="apellidos">Apellidos</label>
                <input type="text"
                       id="apellidos"
                       name="apellidos"
                       value="<?= htmlspecialchars($student['apellidos']); ?>"
                       readonly>
            </div>
            <div class="datos-form-group">
                <label for="matricula">Matrícula</label>
                <input type="text"
                       id="matricula"
                       name="matricula"
                       value="<?= htmlspecialchars($student['matricula']); ?>"
                       readonly>
            </div>
            <div class="datos-form-group">
                <label for="semestre">Semestre</label>
                <input type="text"
                       id="semestre"
                       name="semestre"
                       value="<?= htmlspecialchars($student['semestre']); ?>"
                       readonly>
            </div>
            <div class="datos-form-group">
                <label for="carrera">Carrera</label>
                <input type="text"
                       id="carrera"
                       name="carrera"
                       value="<?= htmlspecialchars($student['carrera']); ?>"
                       readonly>
            </div>
            <button type="submit" class="datos-submit-btn2">Siguiente</button>
        </form>
    </div>
</div>

<!-- Archivo JS para interactividad -->
<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_integrador/datos_alumno_interactividad.js"></script>

<?php
$content = ob_get_clean();

// Incluir el layout (por ejemplo, tu layout secundario)
include __DIR__ . '/../../../layouts/secundario.php';
