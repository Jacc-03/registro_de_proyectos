<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

// Verificar si estudiante
if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo'] ?? '');

    if (empty($codigo)) {
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?error=emptycode");
        exit();
    }

    // Buscar proyecto con ese código
    $stmt = $db->prepare("SELECT proyecto_id FROM proyecto_codigos WHERE codigo = :codigo");
    $stmt->execute([':codigo' => $codigo]);
    $proyecto_id = $stmt->fetchColumn();

    if (!$proyecto_id) {
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?error=invalidcode");
        exit();
    }

    // Verificar si ya es integrante
    $stmt = $db->prepare("
        SELECT 1
          FROM proyecto_integrantes
         WHERE proyecto_id = :proyecto_id
           AND estudiante_id = :estudiante_id
    ");
    $stmt->execute([
        ':proyecto_id' => $proyecto_id,
        ':estudiante_id' => $_SESSION['user_id']
    ]);
    if ($stmt->fetch()) {
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?error=already_member");
        exit();
    }

    // Insertar como integrante
    $stmt = $db->prepare("
        INSERT INTO proyecto_integrantes (proyecto_id, estudiante_id)
        VALUES (:proyecto_id, :estudiante_id)
    ");
    $stmt->execute([
        ':proyecto_id' => $proyecto_id,
        ':estudiante_id' => $_SESSION['user_id']
    ]);

    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?success=joined");
    exit();
} else {
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
    exit();
}
