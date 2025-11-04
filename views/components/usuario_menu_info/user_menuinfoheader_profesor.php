<?php
/**
 * Header/menú para el profesor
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

$username  = $_SESSION['user_name']  ?? 'Profesor';
$userphoto = $_SESSION['user_photo'] ?? 'public/img/fotos_default_perfil/default_foto.png';
$photo_path = $baseURL . '/' . htmlspecialchars($userphoto);
?>

<link rel="stylesheet" href="<?= $baseURL; ?>/public/css/components/user_menuinfoheader_diseño-profesor.css">

<header class="user-info-header">
    <div class="header-left">
        <img src="<?= $baseURL; ?>/public/img/logos/logo_institucion.png" alt="Logo Institución" class="logo">
        <button class="menu-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <span class="system-title">Sistema de Registro de Proyectos - Profesor</span>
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
                <a href="<?= $baseURL; ?>/views/usuarios/asesor/detalles_perfil.php">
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
                <a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </li>
            <hr>
            <li>
                <a href="#">
                    <i class="fas fa-bell"></i> Notificación
                </a>
            </li>
            <li>
                <a href="#" class="menu-item" onclick="toggleSubMenu('integradorSubMenu')">
                    <i class="fas fa-pencil-alt"></i> Proyecto Integrador <i class="fas fa-chevron-down"></i>
                </a>
                <ul id="integradorSubMenu" class="submenu">
                    <li><a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/pantalla_inicial.php"><i class="fas fa-circle text-blue"></i> Solicitud de proyectos</a></li>
                    <li><a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_2.php"><i class="fas fa-circle text-yellow"></i> Proyectos en proceso</a></li>
                    <li><a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_3.php"><i class="fas fa-circle text-red"></i> Proyecto finalizado</a></li>
                </ul>
            </li>
            <li>
                <a href="#" class="menu-item" onclick="toggleSubMenu('estadiaSubMenu')">
                    <i class="fas fa-pencil-alt"></i> Estadía <i class="fas fa-chevron-down"></i>
                </a>
                <ul id="estadiaSubMenu" class="submenu">
                    <li><a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/pantalla_inicial.php"><i class="fas fa-circle text-blue"></i> Solicitud de proyectos</a></li>
                    <li><a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/pantalla_inicial-2.php"><i class="fas fa-circle text-yellow"></i> Proyectos en proceso</a></li>
                    <li><a href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_estadia/pantalla_inicial-3.php"><i class="fas fa-circle text-red"></i> Proyecto finalizado</a></li>
                </ul>
            </li>

            <!-- etc. -->
        </ul>
    </nav>
</aside>



<script>
function toggleDropdown() {
    document.getElementById('dropdownMenu').classList.toggle('active');
}

function toggleSubMenu(id) {
    var submenu = document.getElementById(id);
    submenu.classList.toggle('active');
}
</script>
