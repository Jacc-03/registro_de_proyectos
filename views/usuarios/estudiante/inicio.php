<?php
session_start();

// Detectar si se usa "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) 
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título de la página
$title = "Inicio - Estudiante";

// CSS extra para esta vista
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/inicio_diseño.css"
];

// Iniciamos buffer
ob_start();
?>


<div class="estudiante-dashboard">
    <main id="main" class="main">
        <div class="pagetitle">
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a>
                    </li>
                    <li class="breadcrumb-item"><span>/</span></li>
                    <li class="breadcrumb-item active">Estudiante</li>
                </ol>
            </nav>
        </div>

        <!-- Encabezado de bienvenida -->
        <header class="welcome-header text-center">
            <img src="<?= $baseURL; ?>/public/img/R.jpg" 
                 alt="Banner de Bienvenida" class="welcome-banner">
        </header>

        <section class="welcome-section text-center py-4">
            <h1 class="welcome-title">¡Bienvenido!</h1>
            <p class="welcome-text">
                Al Sistema de Registro de Proyectos de Ingeniería de la Universidad Politécnica de Bacalar,
                diseñado para gestionar los procesos de Proyectos integradores y Estadía 
                de los estudiantes.
            </p>
        </section>

        <!-- Línea divisoria -->
        <hr class="section-divider">

        <!-- Categoría de proyectos -->
<section class="projects-category py-5">
    <div class="container text-center">
        <h2 class="projects-title">Categoría de los proyectos</h2>
        <div class="row justify-content-center">

            <!-- Proyecto integrador -->
            <a href="<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php">
                <div class="card project-card">
                    <div class="card-body">
                        <img src="<?= $baseURL; ?>/public/img/fondos/inte.jpeg" alt="Proyecto Integrador" style="width: 100%; border-radius: 8px; margin-bottom: 1rem;">
                        <h3 class="card-title">Proyecto Integrador</h3>
                        <p class="card-text">
                            Una oportunidad para crear, diseñar y aplicar todo lo aprendido en un solo proyecto multidisciplinario.
                            Ideal para mostrar tu talento ante el mundo.
                        </p>
                    </div>
                </div>
            </a>

            <!-- Estadía -->
            <a href="<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_estadia/pantalla_inicial.php">
                <div class="card project-card">
                    <div class="card-body">
                        <img src="<?= $baseURL; ?>/public/img/fondos/esta.jpeg" alt="Estadía" style="width: 100%; border-radius: 8px; margin-bottom: 1rem;">
                        <h3  class="card-title">Estadía I Y II</h3>
                        <p class="card-text">
                            Inmersión real en el mundo profesional. Participa en proyectos empresariales reales y fortalece tu perfil profesional antes de egresar.
                        </p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</section>



</div>
<?php
// Guardamos el contenido
$content = ob_get_clean();

// Incluir el layout secundario
include __DIR__ . '/../../layouts/secundario.php';


