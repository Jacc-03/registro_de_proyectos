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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proyecto_id = isset($_POST['proyecto_id']) ? intval($_POST['proyecto_id']) : 0;
    if ($proyecto_id <= 0) {
        echo "ID de proyecto inválido.";
        exit;
    }

    $links = isset($_POST['links']) ? $_POST['links'] : [];

    // Buscar la categoría 'link' en categorias_archivos
    $stmtCat = $db->prepare("SELECT id_categoria_archivo FROM categorias_archivos WHERE tipo = 'link' LIMIT 1");
    $stmtCat->execute();
    $rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC);

    if (!$rowCat) {
        echo "No existe la categoría 'link' en la tabla categorias_archivos.";
        exit;
    }
    $idCategoriaLink = $rowCat['id_categoria_archivo'];

    // Recorremos cada subtipo de link
    foreach ($links as $subtipoLink => $urlLink) {
        $urlLink = trim($urlLink);

        // Primero, borramos cualquier registro previo para ese subtipo
        $del = $db->prepare("
            DELETE FROM info_proyecto
             WHERE proyecto_id = :pid
               AND id_categoria = :cat
               AND archivo = :subtipo
        ");
        $del->execute([
            ':pid'     => $proyecto_id,
            ':cat'     => $idCategoriaLink,
            ':subtipo' => $subtipoLink
        ]);

        // Si el link NO está vacío, insertamos de nuevo
        if ($urlLink !== '') {
            $ins = $db->prepare("
                INSERT INTO info_proyecto (proyecto_id, id_categoria, url, archivo)
                VALUES (:pid, :cat, :urlLink, :subtipo)
            ");
            $ins->execute([
                ':pid'     => $proyecto_id,
                ':cat'     => $idCategoriaLink,
                ':urlLink' => $urlLink,
                ':subtipo' => $subtipoLink
            ]);
        }
    }

    // Redirigir
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
    exit;

} else {
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
    exit;
}
