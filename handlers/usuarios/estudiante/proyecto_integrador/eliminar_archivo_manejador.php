<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verificar rol Estudiante
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

$proyecto_id = isset($_GET['proyecto_id']) ? intval($_GET['proyecto_id']) : 0;
$tipo        = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';

if ($proyecto_id <= 0 || $tipo === '') {
    echo "Datos inválidos para la eliminación.";
    exit();
}

// 1) Obtener la ruta del archivo (url) de la BD
$stmtSelect = $db->prepare("
    SELECT url
      FROM info_proyecto
     WHERE proyecto_id = :pid
       AND archivo = :subtipo
     LIMIT 1
");
$stmtSelect->execute([
    ':pid'     => $proyecto_id,
    ':subtipo' => $tipo
]);
$fileRow = $stmtSelect->fetch(PDO::FETCH_ASSOC);

// 2) Si existe el registro, intentamos borrar el archivo físico
if ($fileRow) {
    // La columna url tendrá algo como "/registro_de_proyectos/public/documentos/archivos/xxxx.pdf"
    $fileUrl = $fileRow['url'];

    // Necesitamos la ruta física real en el servidor
    // Quitar el $baseURL y convertirlo a ruta real
    // p. ej:  C:\xampp\htdocs\registro_de_proyectos\public\documentos\archivos\xxxx.pdf
    // Esto depende de tu estructura; un modo simple sería:
    // - Sustituir $baseURL y concatenar con __DIR__ relativo
    //   o usar un str_replace si coincide. Por ejemplo:
    
    // Si $baseURL = "/registro_de_proyectos"
    // $fileUrl    = "/registro_de_proyectos/public/documentos/archivos/xxxx.pdf"
    // Lo quitamos para quedarnos con: "/public/documentos/archivos/xxxx.pdf"
    $relativePath = str_replace($baseURL, '', $fileUrl); // "/public/documentos/archivos/xxxx.pdf"

    // Luego creamos la ruta absoluta real
    $absolutePath = __DIR__ . '/../../../../' . $relativePath; 
    // Te quedaría algo como:
    // C:\xampp\htdocs\registro_de_proyectos\public\documentos\archivos\xxxx.pdf

    if (file_exists($absolutePath)) {
        unlink($absolutePath);
    }
}

// 3) Borramos el registro de info_proyecto
$stmt = $db->prepare("
    DELETE FROM info_proyecto
     WHERE proyecto_id = :pid
       AND archivo = :subtipo
");
$stmt->execute([
    ':pid'     => $proyecto_id,
    ':subtipo' => $tipo
]);

// 4) Redirigir de vuelta a detalles
header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
exit();
