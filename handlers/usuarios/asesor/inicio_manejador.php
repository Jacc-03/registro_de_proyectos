<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: /registro_de_proyectos/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Redirigir al inicio del estudiante
header("Location: /registro_de_proyectos/views/usuarios/asesor/inicio.php");
