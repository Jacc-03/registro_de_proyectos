<?php
session_start();

// Detectar si se usa "php -S localhost:8000"
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) 
    && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Título de la página
$title = "Inicio - Asesor";

// CSS extra para esta vista
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/inicio_diseño.css"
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
                        <a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a>
                    </li>
                    <li class="breadcrumb-item"><span>/</span></li>
                    <li class="breadcrumb-item active">Profesor</li>
                </ol>
            </nav>
        </div>

        <!-- Encabezado de bienvenida -->
        <header class="welcome-header text-center">
            <img src="<?= $baseURL; ?>/public/img/slader.jpeg" 
                 alt="Banner de Bienvenida" class="welcome-banner">
        </header>

        <section class="welcome-section text-center py-4">
            <h1 class="welcome-title">¡Bienvenido!</h1>
            <p class="welcome-text">
                Al Sistema de Registro de Proyectos de Ingeniería de la Universidad Politécnica de Bacalar,
                diseñado para gestionar los procesos de estancia, estadía y proyectos integradores 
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
                    <div class="card project-card">
                        <div class="card-body">
                            <h3 class="card-title">Proyecto Integrador</h3>
                            <p class="card-text">
                                Permite a los estudiantes aplicar los conocimientos adquiridos 
                                en su carrera para resolver problemas reales.
                            </p>
                        </div>
                    </div>
                    <!-- Estancia -->
                    <div class="card project-card">
                        <div class="card-body">
                            <h3 class="card-title">Estancia</h3>
                            <p class="card-text">
                                Periodo corto de prácticas donde los estudiantes aplican conocimientos 
                                en un entorno laboral real.
                            </p>
                        </div>
                    </div>
                    <!-- Estadía -->
                    <div class="card project-card">
                        <div class="card-body">
                            <h3 class="card-title">Estadía</h3>
                            <p class="card-text">
                                Prácticas profesionales más largas, donde el estudiante participa 
                                activamente en proyectos dentro de una empresa.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
<?php
// Guardamos el contenido
$content = ob_get_clean();

// Incluir el layout secundario
include __DIR__ . '/../../layouts/secundario.php';
