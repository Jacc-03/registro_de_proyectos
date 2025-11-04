<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 4) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}


$title = "Inicio - Administrador";
ob_start();

echo "Bienvenido : " . ($_SESSION['user_name'] ?? '');

?>




<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Estudiantes</title>
    <link rel="stylesheet" href="/registro_de_proyectos/public/css/usuarios/administrador/inicio-copy.css">
</head>
<body>
    <div class="container">
  
    


  
</body>
</html>





<?php
$content = ob_get_clean();

include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>

