<?php
/*********************************************************************
 *  HANDLER vacío – redirige a la lista de proyectos
 *********************************************************************/
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

header("Location: $baseURL/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_2.php");
exit();
