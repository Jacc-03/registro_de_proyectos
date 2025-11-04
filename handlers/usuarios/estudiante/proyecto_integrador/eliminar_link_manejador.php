<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

$proyecto_id = isset($_GET['proyecto_id']) ? intval($_GET['proyecto_id']) : 0;
$tipo        = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';

if ($proyecto_id <= 0 || $tipo === '') {
    echo "Datos inválidos para eliminar el enlace.";
    exit();
}

// ✅ Eliminar el registro sin validar la columna 'tipo'
$stmt = $db->prepare("
    DELETE FROM info_proyecto
     WHERE proyecto_id = :pid
       AND archivo = :subtipo
");
$stmt->execute([
    ':pid'     => $proyecto_id,
    ':subtipo' => $tipo
]);

header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
exit();
