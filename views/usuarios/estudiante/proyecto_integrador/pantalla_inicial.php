<?php
session_start();

// Detectar si se está usando "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (ajusta el número según tu BD, aquí se asume 1)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título y estilos adicionales
$title = "Pantalla Inicial - Proyectos Integradores";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/pantalla_inicial_diseño.css"
];

// Incluir conexión a la base de datos
require_once __DIR__ . '/../../../../config/db.php';

// --------------------------------------------------------------------------------
// Obtener todos los proyectos donde:
//   1) El estudiante actual sea líder (proyectos.id_alumno_lider = :est_id)
//   2) O forme parte (estudiantes_proyectos.id_estudiante = :est_id)
// Se hace un UNION de ambas consultas para traer un solo conjunto de resultados
// --------------------------------------------------------------------------------

$query = "
    SELECT 
        p.id_proyecto,
        p.nombre_proyecto,
        CONCAT(u_lider.nombres, ' ', u_lider.apellidos) AS lider_nombre,
        e_lider.matricula AS matricula,
        e_lider.semestre  AS cuatrimestre,
        cp.nombre_categoria AS tipo_proyecto,
        CONCAT(u_asesor.nombres, ' ', u_asesor.apellidos) AS asesor_lider,
        c.nombre_carrera AS carrera,
        p.ciclo_escolar AS ciclo_escolar
    FROM proyectos p
    INNER JOIN estudiantes e_lider
        ON p.id_alumno_lider = e_lider.id_estudiante
    INNER JOIN usuarios u_lider
        ON e_lider.id_estudiante = u_lider.id_usuario
    INNER JOIN carreras c
        ON e_lider.id_carrera = c.id_carrera
    LEFT JOIN categorias_proyecto cp
        ON p.id_categoria = cp.id_categoria
    LEFT JOIN asesores asr
        ON p.id_asesor = asr.id_asesor
    LEFT JOIN usuarios u_asesor
        ON asr.id_asesor = u_asesor.id_usuario
    WHERE p.id_alumno_lider = :est_id AND p.id_categoria IN (1, 2, 3)

    UNION

    SELECT
        p.id_proyecto,
        p.nombre_proyecto,
        CONCAT(u_lider.nombres, ' ', u_lider.apellidos) AS lider_nombre,
        e_lider.matricula AS matricula,
        e_lider.semestre  AS cuatrimestre,
        cp.nombre_categoria AS tipo_proyecto,
        CONCAT(u_asesor.nombres, ' ', u_asesor.apellidos) AS asesor_lider,
        c.nombre_carrera AS carrera,
        p.ciclo_escolar AS ciclo_escolar
    FROM proyectos p
    INNER JOIN estudiantes_proyectos ep
        ON p.id_proyecto = ep.id_proyecto
    INNER JOIN estudiantes e_lider
        ON p.id_alumno_lider = e_lider.id_estudiante
    INNER JOIN usuarios u_lider
        ON e_lider.id_estudiante = u_lider.id_usuario
    INNER JOIN carreras c
        ON e_lider.id_carrera = c.id_carrera
    LEFT JOIN categorias_proyecto cp
        ON p.id_categoria = cp.id_categoria
    LEFT JOIN asesores asr
        ON p.id_asesor = asr.id_asesor
    LEFT JOIN usuarios u_asesor
        ON asr.id_asesor = u_asesor.id_usuario
    WHERE ep.id_estudiante = :est_id2 AND p.id_categoria IN (1, 2, 3)
";

$stmt = $db->prepare($query);
$stmt->execute([
    ':est_id'  => $_SESSION['id_usuario'],
    ':est_id2' => $_SESSION['id_usuario']
]);
$proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Iniciar buffer para el layout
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
                <li class="breadcrumb-item active">Lista de proyectos</li>
            </ol>
        </nav>
    </div>

    <div class="project-section">
        <div class="project-table">
            <h3>Proyectos</h3>
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Líder</th>
                        <th>Matrícula</th>
                        <th>Cuatrimestre</th>
                        <th>Tipo</th>
                        <th>Asesor líder</th>
                        <th>Carrera</th>
                        <th>Ciclo</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($proyectos as $proyecto): ?>
                    <tr>
                        <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td>
                        <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td>
                        <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
                        <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td>
                        <td><?= htmlspecialchars($proyecto['tipo_proyecto']); ?></td>
                        <td><?= htmlspecialchars($proyecto['asesor_lider'] ?? 'No asignado'); ?></td>
                        <td><?= htmlspecialchars($proyecto['carrera']); ?></td>
                        <!-- Mostrar año y cuatrimestre como un texto combinado (por ejemplo, 2025-1) -->
                        <?php
                        list($anio, $periodo) = explode(' ', $proyecto['ciclo_escolar']);
                        ?>
                        <td><?= htmlspecialchars($anio . "-" . $periodo); ?></td>

                        <td>
                            <!-- Ejemplo: Enlace para ver los detalles del proyecto -->
                            <a href="<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=<?= $proyecto['id_proyecto']; ?>"
                               >
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="add-project-container">
            <button class="add-project-btn" onclick="openModal()">Agregar proyecto</button>
        </div>
    </div>
</div>

<!-- Modal de agregar proyecto -->
<div id="projectModal" class="modal" style="display: none;">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h2>Agregar nuevo proyecto</h2>
        <div class="horizontal-divider"></div>
        <div class="modal-options">
            <!-- Opción 1: Ingresar código para unirse a proyecto existente -->
            <div class="modal-option">
                <form method="POST"
                      action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/pantalla_inicial_manejador.php">
                    <p>Ingresa el código que te proporcionó el líder de proyecto:</p>
                    <label for="codigo">Código</label>
                    <input type="text" id="codigo" name="codigo" required>
                    <button type="submit" class="add-btn">Unirme</button>
                </form>
            </div>
            <div class="vertical-divider"></div>
            <!-- Opción 2: Crear un proyecto nuevo -->
            <div class="modal-option">
                <p>Crea un nuevo proyecto desde cero:</p>
                <!-- Ajusta la ruta al formulario correcto, por ejemplo si primero pasa por datos_alumno.php -->
                <button class="create-btn"
                        onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/datos_alumno.php'">
                    Crear proyecto
                </button>
            </div>
        </div>
    </div>
</div>

<!-- JS de interactividad -->
<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_estadia/pantalla_inicial_interactividad.js"></script>
<?php
// Obtenemos el contenido y lo guardamos en $content
$content = ob_get_clean();

// Incluimos tu layout secundario (ajusta la ruta si es necesario)
include __DIR__ . '/../../../layouts/secundario.php';
