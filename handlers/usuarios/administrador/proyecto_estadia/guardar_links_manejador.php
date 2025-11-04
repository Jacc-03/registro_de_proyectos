<?php
session_start();

// Detect $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verify user role
if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4) {
    header("Location: $baseURL/views/auth/login.php?error=unauthorized");
    exit();
}

// DB
require_once __DIR__ . '/../../../../config/db.php';

// Process only if POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proyecto_id = isset($_POST['proyecto_id']) ? intval($_POST['proyecto_id']) : 0;
    if ($proyecto_id <= 0) {
        echo "ID de proyecto inválido.";
        exit();
    }

    // Links array
    $links = $_POST['links'] ?? []; // e.g. [ "Video / Portafolio" => "...", "Prototipo" => "...", ... ]

    try {
        // Delete old links
        $del = $db->prepare("DELETE FROM proyecto_links WHERE proyecto_id = :pid");
        $del->execute([':pid' => $proyecto_id]);

        // Insert new if not empty
        $ins = $db->prepare("
            INSERT INTO proyecto_links (proyecto_id, tipo, url)
            VALUES (:pid, :tipo, :url)
        ");

        foreach ($links as $tipo => $url) {
            $url = trim($url);
            if (!empty($url)) {
                $ins->execute([
                    ':pid'  => $proyecto_id,
                    ':tipo' => $tipo,
                    ':url'  => $url
                ]);
            }
        }

        // Redirect back to details
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
        exit();

    } catch (Exception $e) {
        echo "Error al guardar los links: " . $e->getMessage();
    }

} else {
    // Not POST, redirect
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
    exit();
}
