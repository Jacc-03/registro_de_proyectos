<?php
session_start();
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

$profesor_id = isset($_GET['profesor_id']) ? intval($_GET['profesor_id']) : 0;

header('Content-Type: application/json');

$stmt = $db->prepare("
    SELECT tipo_profesor
      FROM asesores
     WHERE id = :pid
");
$stmt->execute([':pid' => $profesor_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['turno' => 'Sin datos']);
    exit;
}

$tipo = $row['tipo_profesor'];
// Lógica
$turno = ($tipo === 'Profesor de asignatura') ? 'Matutino' : 'Vespertino';
echo json_encode(['turno' => $turno]);
