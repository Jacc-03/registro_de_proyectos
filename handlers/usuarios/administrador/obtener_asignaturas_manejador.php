<?php
session_start();
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

$carrera_id   = isset($_GET['carrera_id']) ? intval($_GET['carrera_id']) : 0;
$cuatrimestre = isset($_GET['cuatrimestre']) ? intval($_GET['cuatrimestre']) : 0;

header('Content-Type: application/json');

$stmt = $db->prepare("
    SELECT id, nombre
      FROM asignaturas
     WHERE carrera_id = :cid
       AND cuatrimestre = :cuatri
  ORDER BY nombre
");
$stmt->execute([
    ':cid'   => $carrera_id,
    ':cuatri'=> $cuatrimestre
]);
$asignaturas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($asignaturas);
