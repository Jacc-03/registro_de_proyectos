<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Datos de Proyecto de Estadía";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_estadia/datos_proyecto_estadia_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

// Obtener indicadores desde la tabla `indicadores` (opcional)
try {
    $stmt = $db->query("SELECT id, nombre FROM indicadores");
    $indicadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al obtener indicadores: " . $e->getMessage();
    exit;
}

// Cargar errores si existen
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);

// Iniciar buffer
ob_start();
?>
<div class="estudiante-dashboard">
    <div class="push-down"></div>
    <div class="proyecto-dashboard">
        <div class="pagetitle">
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a>
                    </li>
                    <li class="breadcrumb-item"><span>/</span></li>
                    <li class="breadcrumb-item">Estadía</li>
                    <li class="breadcrumb-item"><span>/</span></li>
                    <li class="breadcrumb-item active">Registro de proyectos</li>
                </ol>
            </nav>
        </div>
        
        <div class="datos-proyecto-container">
            <div class="datos-form-header">
                <h2>Datos de proyecto de Estadía</h2>
                
            </div>
            
            <!-- Mostrar errores si hay -->
            <?php if (!empty($errors)): ?>
                <div class="error-messages">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="datos-proyecto-form"
                  method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/datos_proyecto_estadia_manejador.php">
                
                <div class="datos-form-group">
                    <label for="nombre_proyecto">Nombre del proyecto</label>
                    <input type="text"
                           id="nombre_proyecto"
                           name="nombre_proyecto"
                           required>
                </div>

                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="tipo_proyecto">Tipo de proyecto (Estadía)</label>
                        <select id="tipo_proyecto" name="tipo_proyecto" required>
                            <option value="">Seleccionar tipo</option>
                            <!-- Ajusta a los IDs de estadía en tu tabla categorias_proyecto -->
                            <option value="4">Estadía_1</option>
                            <option value="5">Estadía_2</option>
                        </select>
                    </div>

                    <div class="datos-form-group">
                        <label for="anio">Año</label>
                        <select id="anio" name="anio" required>
                            <option value="">Seleccionar año</option>
                            <option value="2025">2025</option>
                            
                        </select>
                    </div>

                    <div class="datos-form-group">
                        <label for="periodo">Periodo</label>
                        <select id="periodo" name="periodo" required>
                            <option value="">Seleccionar periodo</option>
                            <option value="1">Periodo 1</option>
                            <option value="2">Periodo 2</option>
                            <option value="3">Periodo 3</option>
                        </select>
                    </div>
                </div>

                <div class="datos-form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" required></textarea>
                </div>
                <div class="datos-form-group">
                    <label for="justificacion">Justificación</label>
                    <textarea id="justificacion" name="justificacion" required></textarea>
                </div>
                <div class="datos-form-group">
                    <label for="objetivos">Objetivos</label>
                    <textarea id="objetivos" name="objetivos" required></textarea>
                </div>
                
                <div class="datos-form-group">
                    <label for="indicadores">
                        Indicadores del proyecto
                        <span class="info-icon" onclick="mostrarInfo()">
                            <i class="fas fa-question-circle"></i>
                        </span>
                    </label>
                    <div class="indicadores-toggle">
                        <?php foreach ($indicadores as $ind): ?>
                            <label class="toggle-button">
                                <input type="checkbox" name="indicadores[]" value="<?= $ind['id']; ?>">
                                <span><?= htmlspecialchars($ind['nombre']); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="datos-form-group">
                    <label for="palabras_clave">Palabras clave (separadas por comas)</label>
                    <input type="text"
                           id="palabras_clave"
                           name="palabras_clave"
                           placeholder="Ej: sostenibilidad, tecnología, etc.">
                </div>

                <button type="submit" class="datos-submit-btn">Siguiente</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal para info indicadores (opcional) -->
<div id="infoModal" class="modal" style="display:none;">
    <div class="modal-content" id="modalContent">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3>Descripción de indicadores</h3>
        <p><strong>Compromiso con la responsabilidad social:</strong> La sostenibilidad ambiental y el desarrollo social están interconectados para un futuro mejor. Gobernanza responsable y derechos humanos son clave para la justicia y la equidad.</p>
        <!-- Resto de las descripciones -->
        <p><strong>Equidad social y de género:</strong> La violencia estructural y la discriminación afectan a grupos vulnerables y vulnerabilizan sus derechos humanos. La equidad de género, empoderamiento y erradicación de la pobreza son clave para una sociedad justa.</p>
        <p><strong>Inclusión:</strong> Derechos humanos, democracia y participación social para una sociedad más justa. Erradicación de la discriminación, protección de grupos vulnerables y educación en derechos humanos.</p>
        <p><strong>Excelencia:</strong> Desarrollo de herramientas para pensamiento crítico y resolución de problemas. Estudios sobre liderazgo, globalización, ética global y habilidades socioemocionales.</p>
        <p><strong>Vanguardia:</strong> Conocimiento y tecnología para el bienestar social. Innovación, políticas públicas y habilidades digitales para una sociedad más justa y conectada.</p>
        <p><strong>Innovación social:</strong> Gobernanza local inclusiva y emprendimiento social para comunidades sostenibles. Innovación social y ciencia para mejorar calidad de vida, inclusión y participación ciudadana.</p>
        <p><strong>Interculturalidad:</strong> Enfoques teóricos y prácticas inclusivas. Bilingüismo, multilingüismo y aprendizaje para una sociedad diversa y equitativa.</p> 
    </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_estadia/datos_proyecto_estadia_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
