<?php
/**
 * Header/menú para el estudiante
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

// Variables de sesión para el nombre y la fotografía
$username  = $_SESSION['user_name']  ?? 'Estudiante';
$userphoto = $_SESSION['user_photo'] ?? 'public/img/fotos_default_perfil/default_foto.png';

// Construir ruta absoluta para la foto
$photo_path = $baseURL . '/' . htmlspecialchars($userphoto);
?>

<!-- CSS específico para el menú/encabezado -->
<link rel="stylesheet" href="<?= $baseURL; ?>/public/css/components/user_menuinfoheader_diseño.css">

<header class="user-info-header">
    <div class="header-left">
        <img src="<?= $baseURL; ?>/public/img/logos/logo_institucion.png" alt="Logo Institución" class="logo">
        <button class="menu-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="system-title">Sistema de Registro de Proyectos de Ingenierías</span>
    </div>
    
    <div class="header-right">
        <!-- Opcional: search box
        <div class="search-box">
            <input type="text" placeholder="Buscar...">
            <button class="search-button"><i class="fas fa-search"></i></button>
        </div> -->
        <div class="user-profile">
            <img src="<?= $photo_path; ?>" alt="Foto Perfil" class="user-icon">
            <span class="username" onclick="toggleDropdown()">
                <?= htmlspecialchars($username); ?> <i class="fas fa-caret-down"></i>
            </span>
            <div class="dropdown-menu" id="dropdownMenu">
                <a href="<?= $baseURL; ?>/views/usuarios/estudiante/detalles_perfil.php">
                    <i class="fas fa-user"></i> Mi perfil
                </a>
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
                <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </li>
            <hr>
            <li>
                <a href="<?= $baseURL; ?>/views/usuarios/estudiante/notificacion.php">
                    <i class="fas fa-bell"></i> Notificación
                </a>
            </li>
          
            <li>
                <a href="<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php">
                    <i class="fas fa-pencil-alt"></i> Proyecto Integrador
                </a>
            </li>
            <li>
                <a href="<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_estadia/pantalla_inicial.php">
                    <i class="fas fa-pencil-alt"></i> Estadía I Y II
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
