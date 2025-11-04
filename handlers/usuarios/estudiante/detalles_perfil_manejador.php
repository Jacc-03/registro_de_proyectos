<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

// Aquí se manejarían acciones específicas, como actualizaciones
header("Location: /registro_de_proyectos/views/usuarios/estudiante/detalles_perfil.php");
