<?php
/*********************************************************************
 *  HANDLER: Guarda / actualiza calificación
 *********************************************************************/
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    http_response_code(403);
    echo json_encode(['msg'=>'No autorizado']); exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['proyecto'],$input['estudiante'],$input['materia'],$input['calificacion'])) {
    http_response_code(422);
    echo json_encode(['msg'=>'Datos incompletos']); exit;
}

require_once __DIR__ . '/../../../../config/db.php';

try{
  $db->beginTransaction();

  /* ¿Existe ya? */
  $stmt = $db->prepare("
    SELECT id_evaluacion
    FROM evaluaciones
    WHERE id_proyecto = :pr AND id_estudiante = :est
      AND id_materia = :mat AND id_asesor = :as
    LIMIT 1
  ");
  $stmt->execute([
    ':pr' => intval($input['proyecto']),
    ':est'=> intval($input['estudiante']),
    ':mat'=> intval($input['materia']),
    ':as' => $_SESSION['id_usuario']
  ]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($row){ // update
    $upd = $db->prepare("
      UPDATE evaluaciones
      SET calificacion = :cal, comentarios = :com, fecha_evaluacion = CURDATE()
      WHERE id_evaluacion = :id
    ");
    $upd->execute([
      ':cal'=> intval($input['calificacion']),
      ':com'=> trim($input['comentarios'] ?? ''),
      ':id' => $row['id_evaluacion']
    ]);
  }else{      // insert
    $ins = $db->prepare("
      INSERT INTO evaluaciones
        (id_proyecto,id_estudiante,id_materia,id_asesor,
         calificacion,comentarios,fecha_evaluacion)
      VALUES
        (:pr,:est,:mat,:as,:cal,:com,CURDATE())
    ");
    $ins->execute([
      ':pr' => intval($input['proyecto']),
      ':est'=> intval($input['estudiante']),
      ':mat'=> intval($input['materia']),
      ':as' => $_SESSION['id_usuario'],
      ':cal'=> intval($input['calificacion']),
      ':com'=> trim($input['comentarios'] ?? '')
    ]);
  }

  $db->commit();
  echo json_encode(['ok'=>true]);

}catch(Throwable $t){
  $db->rollBack();
  http_response_code(500);
  echo json_encode(['msg'=>'Error al guardar en la base de datos']);
}
