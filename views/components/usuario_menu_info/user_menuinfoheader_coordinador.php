<?php
/**
 * Header/menú para el administrador
 */
if (!isset($isBuiltInServer)) {
    $isBuiltInServer = (
        isset($_SERVER['SERVER_SOFTWARE']) 
        && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
    );
}
if (!isset($baseURL)) {
    $baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';
}

$username  = $_SESSION['user_name']  ?? 'Administrador';
$userphoto = $_SESSION['user_photo'] ?? 'public/img/fotos_default_perfil/default_foto.png';
$photo_path = $baseURL . '/' . htmlspecialchars($userphoto);
?>

<link rel="stylesheet" href="<?= $baseURL; ?>/public/css/components/user_menuinfoheader_diseño.css">

<header class="user-info-header">
    <div class="header-left">
        <img src="<?= $baseURL; ?>/public/img/logos/logo_institucion.png" alt="Logo Institución" class="logo">
        <button class="menu-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="system-title">Sistema de Registro de Proyectos - Administrador</span>
    </div>
    
    <div class="header-right">
        <div class="user-profile">
            <img src="<?= $photo_path; ?>" alt="Foto Perfil" class="user-icon">
            <span class="username" onclick="toggleDropdown()">
                <?= htmlspecialchars($username); ?> <i class="fas fa-caret-down"></i>
            </span>
            <div class="dropdown-menu" id="dropdownMenu">
                <a href="<?= $baseURL; ?>/views/usuarios/administrador/perfil.php">
                    <i class="fas fa-user"></i> Mi perfil
                </a>
                <!-- Aquí cambia a cerrar_sesion_manejador.php -->
                <a href="<?= $baseURL; ?>/handlers/auth/cerrar_sesion_manejador.php">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </a>
            </div>
        </div>
    </div>
</header>

<aside class="sidebar" id="sidebar">
    <nav>
        <ul>
            <li>
                <a href="<?= $baseURL; ?>/views/usuarios/administrador/inicio.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </li>
            <hr>
            <li>
                <a href="#">
                    <i class="fas fa-users"></i> Gestión de Usuarios
                </a>
            </li>
            <li>
                <a href="#">
                    <i class="fas fa-cogs"></i> Configuraciones
                </a>
            </li>
        </ul>
    </nav>
</aside>

<script>
function toggleDropdown() {
    document.getElementById('dropdownMenu').classList.toggle('active');
}
</script>
