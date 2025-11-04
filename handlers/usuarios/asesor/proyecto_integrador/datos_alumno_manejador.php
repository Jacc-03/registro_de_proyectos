<?php
session_start();

// Detectar si se está usando "php -S localhost:8000"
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
require_once __DIR__ . '/../../../../config/db.php';

// Procesar el POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Aquí podrías procesar más datos si lo requieres
    // y luego redirigir a la siguiente pantalla (datos_proyecto_registro.php)
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador.php");
    exit();
} else {
    // Si accede por GET, redirigimos de nuevo a datos_alumno_registro.php
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_alumno_registro.php");
    exit();
}
