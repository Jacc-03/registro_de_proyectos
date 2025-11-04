<?php
session_start();
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

$asignatura_id = isset($_GET['asignatura_id']) ? intval($_GET['asignatura_id']) : 0;

header('Content-Type: application/json');

$stmt = $db->prepare("
    SELECT a.id,
           CONCAT(a.nombres, ' ', a.apellidos) AS nombre_completo
      FROM asignatura_profesor ap
      INNER JOIN asesores a ON ap.asesor_id = a.id
     WHERE ap.asignatura_id = :aid
");
$stmt->execute([':aid' => $asignatura_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($rows);
