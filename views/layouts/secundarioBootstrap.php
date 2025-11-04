<?php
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/66e8fb8f24.js" crossorigin="anonymous"></script>
    <link rel="icon" type="image/x-icon" href="<?= $baseURL; ?>/public/img/favicon/logo_favicon.png">
    
    <?php if (isset($additional_styles) && is_array($additional_styles)): ?>
        <?php foreach ($additional_styles as $stylePath): ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($stylePath); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['id_usuario'])) {
        header("Location: $baseURL/views/auth/index.php");
        exit();
    }

    // Incluir el menú según el rol
    switch ($_SESSION['rol_usuario'] ?? 0) {
        case 4: // Administrador
            include __DIR__ . '/../components/usuario_menu_info/user_menuinfoheader_administradorBootstrap.php';
            break;
        // otros casos...
    }
    ?>

    <div class="container mt-4">
        <main>
            <?= $content ?? ''; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= $baseURL; ?>/public/js/app.js"></script>
</body>
</html>