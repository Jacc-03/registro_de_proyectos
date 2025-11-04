<?php
session_start();

/**
 * Detectar si se usa "php -S localhost:8000"
 * Si no, se asume que estamos en "/registro_de_proyectos".
 */
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) 
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

/**
 * Cerrar sesión
 */
session_destroy(); // Destruir la sesión

// Redirigir al formulario de inicio de sesión
header("Location: $baseURL/views/auth/iniciar_sesion.php");
exit;
