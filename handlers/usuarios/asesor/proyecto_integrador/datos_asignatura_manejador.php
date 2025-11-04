<?php
/*********************************************************************
 *  AJAX / POST handler – Datos de asignaturas (Asesor)
 *********************************************************************/
session_start();

/* Seguridad básica */
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server')
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    http_response_code(403);
    echo json_encode(['msg'=>'No autorizado']);
    exit;
}

require_once __DIR__ . '/../../../../config/db.php';

/* ---------------------------- GET --------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {

    /* 1. Cuatrimestres */
    if ($_GET['action'] === 'cuatrimestres' && isset($_GET['plan'])) {
        $stmt = $db->prepare("
            SELECT DISTINCT cuatrimestre
            FROM materias
            WHERE id_plan_estudio = :plan
            ORDER BY cuatrimestre
        ");
        $stmt->execute([':plan' => intval($_GET['plan'])]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_COLUMN));
        exit;
    }

    /* 2. Profesores */
    if ($_GET['action'] === 'profesores'
        && isset($_GET['plan'], $_GET['cuatr'])) {
        $stmt = $db->prepare("
            SELECT DISTINCT a.id_asesor AS id,
                   CONCAT(u.nombres,' ',u.apellidos) AS nombre,
                   ta.tipo
            FROM asesores_materias am
            INNER JOIN materias     m  ON am.id_materia   = m.id_materia
            INNER JOIN asesores     a  ON am.id_asesor    = a.id_asesor
            INNER JOIN usuarios     u  ON a.id_asesor     = u.id_usuario
            INNER JOIN tipo_asesor  ta ON a.id_tipo_asesor= ta.id_tipo_asesor
            WHERE m.id_plan_estudio = :plan
              AND m.cuatrimestre    = :cuatr
            ORDER BY nombre
        ");
        $stmt->execute([
            ':plan'  => intval($_GET['plan']),
            ':cuatr' => intval($_GET['cuatr'])
        ]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    /* 3. Asignaturas */
    if ($_GET['action'] === 'asignaturas'
        && isset($_GET['plan'], $_GET['cuatr'], $_GET['asesor'])) {
        $stmt = $db->prepare("
            SELECT m.id_materia AS id, m.nombre_materia AS nombre
            FROM asesores_materias am
            INNER JOIN materias m ON am.id_materia = m.id_materia
            WHERE am.id_asesor      = :asesor
              AND m.id_plan_estudio = :plan
              AND m.cuatrimestre    = :cuatr
            ORDER BY nombre
        ");
        $stmt->execute([
            ':asesor' => intval($_GET['asesor']),
            ':plan'   => intval($_GET['plan']),
            ':cuatr'  => intval($_GET['cuatr'])
        ]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    http_response_code(400);
    echo json_encode(['msg'=>'Acción GET inválida']);
    exit;
}

/* ---------------------------- POST -------------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || empty($input['proyecto'])) {
        http_response_code(422);
        echo json_encode(['msg'=>'Datos POST incompletos']);
        exit;
    }

    $proyecto = intval($input['proyecto']);
    $asesores = !empty($input['asesores']) ? array_unique(array_map('intval', $input['asesores'])) : [];
    $materias = !empty($input['materias']) ? array_unique(array_map('intval', $input['materias'])) : [];

    try {
        $db->beginTransaction();

        /* --- asesores_proyectos ----------------------------------- */
        if ($asesores) {
            $stmtAP = $db->prepare("
                INSERT IGNORE INTO asesores_proyectos (id_asesor, id_proyecto)
                VALUES (:asesor, :proyecto)
            ");
            foreach ($asesores as $a) {
                $stmtAP->execute([
                    ':asesor'   => $a,
                    ':proyecto' => $proyecto
                ]);
            }
        }

        /* --- proyectos_materia ------------------------------------ */
        if ($materias) {
            $stmtPM = $db->prepare("
                INSERT IGNORE INTO proyectos_materia (id_proyectos, id_materia)
                VALUES (:proyecto, :materia)
            ");
            foreach ($materias as $m) {
                $stmtPM->execute([
                    ':proyecto' => $proyecto,
                    ':materia'  => $m
                ]);
            }
        }

        $db->commit();
        echo json_encode(['ok'=>true]);
    } catch (Throwable $t) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(['msg'=>'Error al guardar en la base de datos']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['msg'=>'Método no soportado']);
