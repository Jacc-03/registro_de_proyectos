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

require_once __DIR__ . '/../../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Podrías guardar algo más si lo necesitas
    // Luego redirigir al siguiente paso (datos_proyecto_estadia.php)
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_proyecto_estadia.php");
    exit();
} else {
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_alumno_estadia.php");
    exit();
}
