<?php
session_start();

// Detectar si se usa "php -S localhost:8000" => $baseURL = ''
// De lo contrario => $baseURL = '/registro_de_proyectos'
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verificar rol estudiante y proyecto en sesión
if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4 || !isset($_SESSION['proyecto_id'])) {
    header("Location: $baseURL/views/auth/login.php?error=unauthorized");
    exit();
}

$title = "Datos de Asignaturas";

// Incluir CSS adicional
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/datos_asignatura_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

// Obtener las carreras para el select
$stmt = $db->query("SELECT id, nombre FROM carreras");
$carreras = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Iniciar el buffer de salida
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
                <li class="breadcrumb-item active">Datos de Asignaturas</li>
            </ol>
        </nav>
    </div>

    <div class="datos-asignatura-container">
        <div class="datos-form-header">
            <h2>Datos de asignaturas</h2>
            <div class="datos-progress-container">
                <span>80%</span>
                <div class="datos-progress-bar">
                    <div class="datos-progress" style="width: 80%;"></div>
                </div>
                <p>Progreso</p>
            </div>
        </div>

        <!-- Formulario principal (usaremos fetch con JS) -->
        <form id="datos-asignatura-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="mapa_curricular">Mapa curricular</label>
                    <select id="mapa_curricular" name="mapa_curricular" required>
                        <option value="">Seleccione una carrera</option>
                        <?php foreach ($carreras as $c): ?>
                            <option value="<?= $c['id']; ?>"><?= htmlspecialchars($c['nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="cuatrimestre">Cuatrimestre</label>
                    <select id="cuatrimestre" name="cuatrimestre" required>
                        <option value="">Seleccione un cuatrimestre</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="asignatura">Asignatura</label>
                    <select id="asignatura" name="asignatura" required>
                        <option value="">Seleccione una asignatura</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="profesor">Profesor</label>
                    <select id="profesor" name="profesor" required>
                        <option value="">Seleccione un profesor</option>
                    </select>
                </div>
            </div>

            <div class="form-group small-width">
                <label for="cargo">
                    Cargo 
                    <span class="info-icon" onclick="mostrarInfo()">
                        <i class="fas fa-question-circle"></i>
                    </span>
                </label>
                <select id="cargo" name="cargo" required>
                    <option value="">Seleccione un cargo</option>
                    <option value="asesor">Asesor</option>
                    <option value="profesor">Profesor</option>
                </select>
            </div>

            <div class="button-row">
                <button type="button" class="agregar-btn" onclick="agregarAsignatura()">Agregar</button>
            </div>
        </form>

        <!-- Tabla de asignaturas relacionadas -->
        <div class="materias-relacionadas">
            <h3>Asignaturas relacionadas</h3>
            <table id="asignaturas-table">
                <thead>
                    <tr>
                        <th>Asignatura</th>
                        <th>Cuatrimestre</th>
                        <th>Nombre</th>
                        <th>Cargo</th>
                        <th>Turno</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>

        <div class="button-row" style="margin-top: 20px;">
            <button type="button" class="guardar-btn" onclick="guardarAsignaturas()">Guardar</button>
        </div>
    </div>
</div>

<!-- Modal de info cargo -->
<div id="infoModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <p><strong>El asesor:</strong> Valida el progreso del estudiante, etc...</p>
        <p><strong>Los profesores:</strong> Apoyan en distintas áreas del proyecto, etc...</p>
    </div>
</div>

<!-- Modal de confirmación -->
<div id="confirmModal" class="modal">
    <div class="modal-content">
        <span class="close-btn" onclick="closeConfirmModal()">&times;</span>
        <h3>¡Formulario enviado con éxito!</h3>
        <p>¡Felicidades! Has completado y enviado el formulario de proyecto integrador.</p>
        <button class="modal-btn"
                onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php'">
            Aceptar
        </button>
    </div>
</div>

<!-- Variable baseURL para el JS -->
<script>
  const BASE_URL = "<?= $baseURL; ?>";
</script>

<!-- JS con las funciones de interactividad -->
<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_integrador/datos_asignatura_interactividad.js"></script>

<?php
// Final del buffer
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
