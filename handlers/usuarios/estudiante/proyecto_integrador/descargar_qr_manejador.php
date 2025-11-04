<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verify role
if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4) {
    header("Location: $baseURL/views/auth/login.php?error=unauthorized");
    exit();
}

// DB
require_once __DIR__ . '/../../../../config/db.php';

// Also require composer autoload to use QrCode
require_once __DIR__ . '/../../../../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

$proyecto_id = isset($_GET['proyecto_id']) ? intval($_GET['proyecto_id']) : 0;
if ($proyecto_id <= 0) {
    echo "Proyecto inválido.";
    exit();
}

// Get code from DB
$stmt = $db->prepare("SELECT codigo FROM proyecto_codigos WHERE proyecto_id = :pid LIMIT 1");
$stmt->execute([':pid' => $proyecto_id]);
$codigo = $stmt->fetchColumn();

if (!$codigo) {
    // If no code, handle gracefully
    $codigo = 'SIN-CODIGO';
}

// Generate QR
$qrCode = QrCode::create($codigo)->setSize(300)->setMargin(10);
$writer = new PngWriter();
$result = $writer->write($qrCode);

// Set headers for download
header('Content-Type: '.$result->getMimeType());
header('Content-Disposition: attachment; filename="qr_proyecto_'.$proyecto_id.'.png"');
echo $result->getString();
exit();
