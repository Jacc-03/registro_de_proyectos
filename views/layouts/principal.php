<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Registro de Proyectos'; ?></title>
    
    <!-- CSS principal para este layout -->
    <link rel="stylesheet" href="../../public/css/layouts/principal_diseño.css">
    
    <!-- CSS del footer -->
    <link rel="stylesheet" href="../../public/css/components/footer_diseño.css">

    <?php if (isset($diseño_archivos_principal)): ?>
        <!-- Si existe una hoja de estilo específica, se incluye aquí -->
        <link rel="stylesheet" href="<?= $diseño_archivos_principal; ?>">
    <?php endif; ?>
    
    <link rel="icon" type="image/x-icon" href="../../public/img/favicon/logo_favicon.png">

    <!-- Iconos de FontAwesome -->
    <script src="https://kit.fontawesome.com/66e8fb8f24.js" crossorigin="anonymous"></script>
</head>
<body>
    <main>
        <!-- Contenido dinámico de la página -->
        <?php echo $content ?? ''; ?>
    </main>

    <!-- Incluir el footer (obligatorio en todas las páginas) -->
    <?php include __DIR__ . '/../components/footer.php'; ?>

    <!-- JS opcional para tu proyecto -->
    <script src="../../public/js/app.js"></script>
</body>
</html>
