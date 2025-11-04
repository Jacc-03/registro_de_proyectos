<?php
session_start();

// Ojo: si se requiere rol 4, lo pones, o no. 
// Por ejemplo, no es obligatorio si cualquiera puede obtener la data.
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

// Tomar carrera_id
$carrera_id = isset($_GET['carrera_id']) ? intval($_GET['carrera_id']) : 0;

header('Content-Type: application/json');

// Buscar en la tabla "asignaturas" (o "cuatrimestres", si deseas)
$stmt = $db->prepare("
    SELECT DISTINCT cuatrimestre
      FROM asignaturas
     WHERE carrera_id = :cid
  ORDER BY cuatrimestre
");
$stmt->execute([':cid' => $carrera_id]);
$rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode($rows);
