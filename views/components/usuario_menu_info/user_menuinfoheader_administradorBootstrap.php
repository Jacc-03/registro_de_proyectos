<?php
$username = $_SESSION['user_name'] ?? 'Administrador';
$userphoto = $_SESSION['user_photo'] ?? '';

if (strpos($userphoto, 'data:image') === 0) {
    $photo_path = $userphoto;
} else {
    $photo_path = $baseURL . '/' . htmlspecialchars($userphoto);
}
?>

<header class="navbar navbar-dark bg-primary px-3">
    <div class="container-fluid">
        <div class="d-flex align-items-center">
            <img src="<?= $baseURL; ?>public/img/fotos_default_perfil/default_foto.png" alt="Logo Institución" class="me-2" style="height: 40px;">
            <span class="text-white fs-5">Sistema de Registro de Proyectos - Administrador</span>
        </div>
        <div class="dropdown">
            <a class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?= $photo_path; ?>" alt="Foto Perfil" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                <span><?= htmlspecialchars($username); ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuLink">
                <li><a class="dropdown-item" href="<?= $baseURL; ?>/views/usuarios/administrador/detalles_perfil_administrador.php"><i class="fas fa-user me-2"></i>Mi perfil</a></li>
                <li><a class="dropdown-item" href="<?= $baseURL; ?>/views/auth/iniciar_sesion.php"><i class="fas fa-sign-out-alt me-2"></i>Salir</a></li>
            </ul>
        </div>
    </div>
</header>

<div class="d-flex">
    <nav class="bg-light border-end p-3" style="width: 250px; height: calc(100vh - 56px);">
        <ul class="nav flex-column">
            <li class="nav-item"><a class="nav-link text-primary" href="<?= $baseURL; ?>/views/usuarios/administrador/inicio.php"><i class="fas fa-home me-2"></i>Inicio</a></li>
            <li class="nav-item"><a class="nav-link text-primary active" href="<?= $baseURL; ?>/views/usuarios/administrador/estudiante.php"><i class="fas fa-users me-2"></i>Estudiantes</a></li>
            <li class="nav-item"><a class="nav-link text-primary" href="<?= $baseURL; ?>/views/usuarios/administrador/asesores.php"><i class="fas fa-users me-2"></i>Asesores</a></li>
            <li class="nav-item"><a class="nav-link text-primary" href="<?= $baseURL; ?>/views/usuarios/administrador/coordinadores.php"><i class="fas fa-users me-2"></i>Coordinadores</a></li>
            <li class="nav-item"><a class="nav-link text-primary" href="<?= $baseURL; ?>/views/usuarios/administrador/carreras.php"><i class="fas fa-graduation-cap me-2"></i>Carreras</a></li>
            <li class="nav-item"><a class="nav-link text-primary" href="<?= $baseURL; ?>/views/usuarios/administrador/materias.php"><i class="fas fa-book me-2"></i>Materias</a></li>
            <li class="nav-item"><a class="nav-link text-primary" href="<?= $baseURL; ?>/views/usuarios/administrador/proyectos.php"><i class="fas fa-cogs me-2"></i>Proyectos</a></li>
        </ul>
    </nav>
    
    <main class="p-4" style="flex-grow: 1;">
        <!-- El contenido se insertará aquí -->