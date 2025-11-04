<?php
session_start();

// Detectar baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Asesor (2)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Aquí podrías manejar aprobaciones, rechazos u otras operaciones.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ejemplo de lógica: aprobar proyecto, cambiar su estado, etc.
    // ...
    
    // Redireccionar al final
    header("Location: $baseURL/views/usuarios/asesor/proyecto_integrador/pantalla_inicial.php");
    exit();
} else {
    // Si se accede por GET, redirigir
    header("Location: $baseURL/views/usuarios/asesor/proyecto_integrador/pantalla_inicial.php");
    exit();
}
