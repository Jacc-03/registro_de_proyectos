<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4) {
    header("Location: $baseURL/views/auth/login.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

$proyecto_id = isset($_GET['proyecto_id']) ? intval($_GET['proyecto_id']) : 0;
$tipo        = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';

if ($proyecto_id <= 0 || $tipo === '') {
    echo "Datos inválidos.";
    exit();
}

// Buscar el registro
$stmt = $db->prepare("
    SELECT id, archivo
      FROM proyecto_archivos
     WHERE proyecto_id = :pid
       AND tipo = :tipo
     LIMIT 1
");
$stmt->execute([
    ':pid'  => $proyecto_id,
    ':tipo' => $tipo
]);
$fileRow = $stmt->fetch(PDO::FETCH_ASSOC);

if ($fileRow) {
    // Eliminar el archivo
    $filePath = __DIR__ . '/../../../../../' . ltrim($fileRow['archivo'], '/');
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    // Eliminar el registro
    $del = $db->prepare("DELETE FROM proyecto_archivos WHERE id = :id");
    $del->execute([':id' => $fileRow['id']]);
}

// Redirigir a detalles
header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
exit();
