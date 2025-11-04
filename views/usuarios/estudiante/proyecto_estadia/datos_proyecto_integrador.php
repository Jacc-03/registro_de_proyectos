<?php
session_start();

// Detectar si se usa "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título y estilos
$title = "Datos de Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador_diseño.css"
];

// Incluir la DB
require_once __DIR__ . '/../../../../config/db.php';

// Obtener indicadores desde tu tabla `indicadores`
try {
    $stmt = $db->query("SELECT id, nombre FROM indicadores");
    $indicadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al obtener indicadores: " . $e->getMessage();
    exit;
}

// Si hay errores guardados en sesión, los cargamos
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
                    <li class="breadcrumb-item">Proyecto Integrador</li>
                    <li class="breadcrumb-item"><span>/</span></li>
                    <li class="breadcrumb-item active">Registro de proyectos</li>
                </ol>
            </nav>
        </div>
        
        <div class="datos-proyecto-container">
            <div class="datos-form-header">
                <h2>Datos de proyecto integrador</h2>
                <div class="datos-progress-container">
                    <span>30%</span>
                    <div class="datos-progress-bar">
                        <div class="datos-progress" style="width: 30%;"></div>
                    </div>
                    <p>Progreso</p>
                </div>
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
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador_manejador.php">
                
                <div class="datos-form-group">
                    <label for="nombre_proyecto">Nombre del proyecto</label>
                    <input type="text"
                           id="nombre_proyecto"
                           name="nombre_proyecto"
                           required>
                </div>

                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="tipo_proyecto">Tipo de proyecto (Categoría)</label>
                        <select id="tipo_proyecto" name="tipo_proyecto" required>
                            <option value="">Seleccionar tipo</option>
                            <!-- Podrías relacionar estas opciones con la tabla categorias_proyecto -->
                            <option value="1">Proyecto integrador 1</option>
                            <!-- Si requieres más, agrégalos en la tabla o ajusta el SELECT -->
                        </select>
                    </div>
                    <div class="datos-form-group">
                        <label for="ciclo_escolar">Ciclo escolar</label>
                        <select id="ciclo_escolar" name="ciclo_escolar" required>
                            <option value="">Seleccionar ciclo</option>
                            <option value="2024-1">2024-1</option>
                            <option value="2024-2">2024-2</option>
                            <option value="2025">2025</option>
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
        <p>Texto para explicar indicadores, etc.</p>
    </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
