<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (ajusta si tu rol de estudiante no es 1)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo'] ?? '');
    
    if ($codigo === '') {
        // Código vacío
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?error=empty_code");
        exit();
    }

    // Buscar en "proyectos" por ese código
    $stmt = $db->prepare("SELECT id_proyecto FROM proyectos WHERE codigo = :cod LIMIT 1");
    $stmt->execute([':cod' => $codigo]);
    $proyecto_id = $stmt->fetchColumn();
    
    if (!$proyecto_id) {
        // No se encontró el proyecto con ese código
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?error=invalid_code");
        exit();
    }

    // Verificar si el estudiante ya es integrante de ese proyecto
    $stmt2 = $db->prepare("
        SELECT 1
        FROM estudiantes_proyectos
        WHERE id_proyecto = :pid
          AND id_estudiante = :uid
        LIMIT 1
    ");
    $stmt2->execute([
        ':pid' => $proyecto_id,
        ':uid' => $_SESSION['id_usuario']
    ]);
    $ya_es_integrante = $stmt2->fetch();

    if ($ya_es_integrante) {
        // Ya pertenece a este proyecto
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?error=already_member");
        exit();
    }

    // Insertar en la tabla pivote "estudiantes_proyectos"
    $stmt3 = $db->prepare("
        INSERT INTO estudiantes_proyectos (id_estudiante, id_proyecto)
        VALUES (:uid, :pid)
    ");
    $stmt3->execute([
        ':uid' => $_SESSION['id_usuario'],
        ':pid' => $proyecto_id
    ]);

    // Redirigir con éxito
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?success=joined");
    exit();
} else {
    // Si se accede por GET, redirigir a la pantalla_inicial
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
    exit();
}
