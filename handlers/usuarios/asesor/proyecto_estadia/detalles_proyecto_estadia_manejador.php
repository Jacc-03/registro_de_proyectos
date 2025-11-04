<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verificar rol
if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4) {
    header("Location: $baseURL/views/auth/login.php?error=unauthorized");
    exit();
}

// Incluir DB
require_once __DIR__ . '/../../../../config/db.php';

// Aquí podrías procesar algo. Por ahora, redirigimos de nuevo
header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php");
exit();
