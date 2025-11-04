<?php
/*********************************************************************
 *  VISTA: Registro de Proyecto Integrador (Estudiante)
 *********************************************************************/

session_start();

/*--------------------------------------------------*
 |  Detectar $baseURL                               |
 *--------------------------------------------------*/
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

/*--------------------------------------------------*
 |  Validar sesión y rol (1 = Estudiante)           |
 *--------------------------------------------------*/
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*--------------------------------------------------*
 |  Configuración de página                         |
 *--------------------------------------------------*/
$title = "Datos de Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador_diseño.css"
];

/*--------------------------------------------------*
 |  Conexión a la Base de Datos                     |
 *--------------------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';

/*--------------------------------------------------*
 |  Obtener indicadores                             |
 *--------------------------------------------------*/
$indicadores = [
    ['id'=>1,'nombre'=>'Compromiso con la responsabilidad social'],
    ['id'=>2,'nombre'=>'Equidad social y de género'],
    ['id'=>3,'nombre'=>'Inclusión'],
    ['id'=>4,'nombre'=>'Innovación social'],
    ['id'=>5,'nombre'=>'Interculturalidad'],
    ['id'=>6,'nombre'=>'Vanguardia'],
    ['id'=>7,'nombre'=>'Excelencia']
];


/*--------------------------------------------------*
 |  Errores en sesión                               |
 *--------------------------------------------------*/
$errors = $_SESSION['errors'] ?? [];
unset($_SESSION['errors']);

/*--------------------------------------------------*
 |  Buffer de salida                                |
 *--------------------------------------------------*/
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
                <h2>Datos de Proyecto Integrador</h2>
            </div>

            <!-- Errores -->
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

                <!-- Nombre -->
                <div class="datos-form-group">
                    <label for="nombre_proyecto">Nombre del proyecto</label>
                    <input type="text" id="nombre_proyecto" name="nombre_proyecto" required>
                </div>

                <!-- Fila: Tipo - Año - Periodo -->
                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="tipo_proyecto">Tipo de proyecto (Categoría)</label>
                        <select id="tipo_proyecto" name="tipo_proyecto" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="1">Proyecto Integrador 1</option>
                            <option value="2">Proyecto Integrador 2</option>
                            <option value="3">Proyecto Integrador 3</option>
                            <option value="4">Estadía 1</option>
                            <option value="5">Estadía 2</option>
                        </select>
                    </div>

                    <div class="datos-form-group">
                        <label for="anio">Año</label>
                        <select id="anio" name="anio" required>
                            <option value="">Seleccionar año</option>
                            <option value="2025">2025</option>
                            <option value="2026">2026</option>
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

                <!-- Descripción / Justificación / Objetivos -->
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

                <!-- Indicadores -->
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

                <!-- Palabras clave -->
                <div class="datos-form-group">
                    <label for="palabras_clave">Palabras clave (separadas por comas)</label>
                    <input type="text" id="palabras_clave" name="palabras_clave"
                           placeholder="Ej: sostenibilidad, tecnología, ...">
                </div>

                <button type="submit" class="datos-submit-btn">Aceptar</button>
            </form>
        </div>
    </div>
</div>

<!-- Modal información indicadores -->
<div id="infoModal" class="modal" style="display:none;">
    <div class="modal-content" id="modalContent">
        <span class="close-btn" onclick="closeModal()">&times;</span>
        <h3>Descripción de Indicadores</h3>
        <p><strong>Compromiso con la responsabilidad social:</strong> Sostenibilidad ambiental y desarrollo social interconectados.</p>
        <p><strong>Equidad social y de género:</strong> Erradicación de la discriminación y promoción de la igualdad.</p>
        <p><strong>Inclusión:</strong> Participación y educación en derechos humanos.</p>
        <p><strong>Innovación social:</strong> Soluciones creativas a problemas sociales.</p>
        <p><strong>Interculturalidad:</strong> Respeto a la diversidad cultural.</p>
        <p><strong>Vanguardia:</strong> Uso de tecnologías de última generación.</p>
        <p><strong>Excelencia:</strong> Mejora continua y altos estándares.</p>
    </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador_interactividad.js"></script>
<?php
$content = ob_get_clean();

/*--------------------------------------------------*
 |  Layout secundario                               |
 *--------------------------------------------------*/
include __DIR__ . '/../../../layouts/secundario.php';
