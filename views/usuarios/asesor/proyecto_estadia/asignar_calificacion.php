<?php
session_start();

// Detectar si se usa el servidor integrado de PHP
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título y estilos
$title = "Editar Calificación";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_estadia/asignar_calificacion.css"
];

// Incluir la DB
require_once __DIR__ . '/../../../../config/db.php';

// Obtener datos del alumno y calificación (dummy para ejemplo)
$nombreAlumno = "Lilia Jazmin Euan Poot";
$calificacion = "8";

ob_start();
?>
<div class="calificacion-container">

    <div class="breadcrumb">
        <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a> /
        Proyecto integrador / Proyectos en proceso / <span class="active">Editar calificación</span>
    </div>
    <div class="calificacion-card">
        <h3>Editar</h3>
        <div class="form-group">
            <label>Alumno</label>
            <p><?= htmlspecialchars($nombreAlumno); ?></p>
        </div>
        <div class="form-group">
            <label>Calificación</label>
            <input type="text" name="calificacion" value="<?= htmlspecialchars($calificacion); ?>">
        </div>
        <div class="button-group">
            <button class="cancelar"               onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/pantalla_inicial-2.php'">Cancelar</button>
            <button class="guardar"               onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/detalles_proyecto_integrador_diseño-2.php'">Guardar</button>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
