<?php
/**
 * Layout "secundario.php"
 * 
 * Este layout utiliza la variable $baseURL para unificar
 * las rutas de CSS, JS e includes.
 */

// Definir $isBuiltInServer y $baseURL si no están definidos previamente
if (!isset($isBuiltInServer)) {
    $isBuiltInServer = (
        isset($_SERVER['SERVER_SOFTWARE']) 
        && strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
    );
}
if (!isset($baseURL)) {
    $baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Registro de Proyectos'); ?></title>

    <!-- CSS principal de este layout -->
    <link rel="stylesheet" href="<?= $baseURL; ?>/public/css/layouts/secundario_diseño.css">

    <!-- Vincular FontAwesome -->
    <script src="https://kit.fontawesome.com/66e8fb8f24.js" crossorigin="anonymous"></script>

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= $baseURL; ?>/public/img/favicon/logo_favicon.png">
    
    <!-- CSS opcionales para la vista actual (array en la variable $additional_styles) -->
    <?php if (isset($additional_styles) && is_array($additional_styles)): ?>
        <?php foreach ($additional_styles as $stylePath): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($stylePath); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
<?php
// Asegurar que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario inició sesión
if (!isset($_SESSION['id_usuario'])) {
    header("Location: $baseURL/views/auth/login.php");
    exit();
}

// Incluir el header/menú según el rol
switch ($_SESSION['rol_usuario'] ?? 0) {
    case 4: // Administrador
        include __DIR__ . '/../components/usuario_menu_info/user_menuinfoheader_administrador.php';
        break;
    case 3: // Coordinador
        include __DIR__ . '/../components/usuario_menu_info/user_menuinfoheader_coordinador.php';
        break;
    case 2: // Profesor
        include __DIR__ . '/../components/usuario_menu_info/user_menuinfoheader_profesor.php';
        break;
    case 1: // Estudiante
        include __DIR__ . '/../components/usuario_menu_info/user_menuinfoheader_estudiante.php';
        break;
    default:
        header("Location: $baseURL/views/auth/login.php?error=unauthorized");
        exit();
}
?>

<div class="container">
    <main>
        <!-- Aquí se inyectará el contenido de cada vista -->
        <?= $content ?? ''; ?>
    </main>
</div>

<!-- Scripts -->
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (sidebar) {
        sidebar.classList.toggle('active');
    }
}
</script>
<script src="<?= $baseURL; ?>/public/js/app.js"></script>
</body>
</html>
