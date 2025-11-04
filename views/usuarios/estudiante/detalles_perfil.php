<?php
session_start();

// Detectar si se usa "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) 
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título de la página
$title = "Detalles de perfil";

// CSS y JS
$additional_styles = ["$baseURL/public/css/usuarios/estudiante/detalles_perfil_diseño.css"];
$additional_scripts = ["$baseURL/public/js/usuarios/estudiante/detalles_perfil_interactividad.js"];

// Iniciamos buffer
ob_start();
?>
<div class="perfil-container">
    <div class="push-down"></div>
    <div class="perfil-breadcrumb">
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a>
                </li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item active">Detalles de perfil</li>
            </ol>
        </nav>
    </div>

    <div class="perfil-content">
        <div class="perfil-avatar">
            <img src="<?= $baseURL; ?>/public/img/fotos_default_perfil/default_foto.png" alt="Foto de perfil">
        </div>
        <div class="perfil-detalles">
            <div class="perfil-tabs">
                <button class="tab-button active" onclick="openTab(event, 'descripcion')">Descripción de perfil</button>
                <button class="tab-button" onclick="openTab(event, 'editar')">Editar perfil</button>
            </div>
            <div id="descripcion" class="tab-content active">
                <form class="perfil-form">
                    <h3>Detalles del perfil</h3>
                    <div class="perfil-form-group">
                        <label for="nombre">Nombre(s)</label>
                        <input type="text" id="nombre" name="nombre" value="Lilia Jazmin" readonly>
                    </div>
                    <div class="perfil-form-group">
                        <label for="apellido">Apellido(s)</label>
                        <input type="text" id="apellido" name="apellido" value="Euan Poot" readonly>
                    </div>
                    <div class="perfil-form-group">
                        <label for="carrera">Carrera</label>
                        <input type="text" id="carrera" name="carrera" value="Ingeniería Software" readonly>
                    </div>
                    <div class="perfil-form-group">
                        <label for="cuatrimestre">Cuatrimestre</label>
                        <input type="text" id="cuatrimestre" name="cuatrimestre" value="10" readonly>
                    </div>
                    <div class="perfil-form-group">
                        <label for="matricula">Matrícula</label>
                        <input type="text" id="matricula" name="matricula" value="2020102275" readonly>
                    </div>
                    <div class="perfil-form-group">
                        <label for="correo">Correo institucional</label>
                        <input type="email" id="correo" name="correo" value="2020102275@upb.edu.mx" readonly>
                    </div>
                </form>
            </div>
            <div id="editar" class="tab-content">
                <form class="perfil-form">
                    <div class="perfil-form-group">
                        <label for="foto_perfil">Foto de perfil</label>
                        <input type="file" id="foto_perfil" name="foto_perfil">
                    </div>
                    <div class="perfil-form-group">
                        <label for="nombre">Nombre(s)</label>
                        <input type="text" id="nombre" name="nombre" value="Lilia Jazmin">
                    </div>
                    <div class="perfil-form-group">
                        <label for="apellido">Apellido(s)</label>
                        <input type="text" id="apellido" name="apellido" value="Euan Poot">
                    </div>
                    <div class="perfil-form-group">
                        <label for="carrera">Carrera</label>
                        <input type="text" id="carrera" name="carrera" value="Ingeniería Software">
                    </div>
                    <div class="perfil-form-group">
                        <label for="cuatrimestre">Cuatrimestre</label>
                        <input type="text" id="cuatrimestre" name="cuatrimestre" value="10">
                    </div>
                    <div class="perfil-form-group">
                        <label for="matricula">Matrícula</label>
                        <input type="text" id="matricula" name="matricula" value="2020102275">
                    </div>
                    <div class="perfil-form-group">
                        <label for="correo">Correo institucional</label>
                        <input type="email" id="correo" name="correo" value="2020102275@upb.edu.mx">
                    </div>
                    <button type="submit" class="guardar-btn">Guardar cambios</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/detalles_perfil_interactividad.js"></script>

<?php
$content = ob_get_clean();

// Incluir el layout secundario
include __DIR__ . '/../../layouts/secundario.php';
