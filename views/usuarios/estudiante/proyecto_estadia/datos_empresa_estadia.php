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

$title = "Datos de Empresa para Estadía";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_estadia/datos_empresa_estadia_diseño.css"
];

// Revisar que exista un proyecto_id en sesión
if (!isset($_SESSION['proyecto_id'])) {
    // Significa que no hemos creado el proyecto
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/pantalla_inicial_estadia.php");
    exit();
}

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
                    <li class="breadcrumb-item active">Datos de empresa</li>
                </ol>
            </nav>
        </div>

        <div class="datos-proyecto-container">
            <div class="datos-form-header">
                <h2>Datos de la Empresa</h2>
                
            </div>

            <form class="datos-empresa-form"
                  method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/datos_empresa_estadia_manejador.php">
                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="asesor_tecnico">Asesor técnico (Cliente):</label>
                        <input type="text" id="asesor_tecnico" name="asesor_tecnico" required>
                    </div>
                    <div class="datos-form-group">
                        <label for="puesto">Puesto:</label>
                        <input type="text" id="puesto" name="puesto" required>
                    </div>
                </div>

                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="telefono">Teléfono de la institución:</label>
                        <input type="text" id="telefono" name="telefono" required>
                    </div>
                    <div class="datos-form-group">
                        <label for="correo">Correo de la institución:</label>
                        <input type="email" id="correo" name="correo" required>
                    </div>
                </div>

                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="responsable">Responsable o propietario:</label>
                        <input type="text" id="responsable" name="responsable" required>
                    </div>
                    <div class="datos-form-group">
                        <label for="localidad">Localidad:</label>
                        <input type="text" id="localidad" name="localidad" required>
                    </div>
                </div>

                <div class="datos-form-group-row">
                    <div class="datos-form-group">
                        <label for="direccion">Dirección:</label>
                        <input type="text" id="direccion" name="direccion" required>
                    </div>
                    <div class="datos-form-group">
                        <label for="pagina_web">Página Web:</label>
                        <input type="text" id="pagina_web" name="pagina_web">
                    </div>
                </div>

                <div class="datos-form-group">
                    <label for="actividad">Actividad(es) de la Institución o Empresa:</label>
                    <textarea id="actividad" name="actividad" required></textarea>
                </div>

                <div class="datos-form-group">
                    <label for="tipo_convenio">Tipo de convenio:</label>
                    <select id="tipo_convenio" name="tipo_convenio" required>
                        <option value="">Seleccionar</option>
                        <option value="Carta de compromiso">Carta de compromiso</option>
                        <option value="Institucional">Institucional</option>
                    </select>
                </div>

                <button type="submit" class="datos-submit-btn">Adeptar</button>
            </form>
        </div>
    </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_estadia/datos_empresa_estadia_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
