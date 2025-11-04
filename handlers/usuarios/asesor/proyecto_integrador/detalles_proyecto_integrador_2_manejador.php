<?php
/*********************************************************************
 *  HANDLER – aprobar / reprobar – guardar comentario general
 *  · Solo el asesor líder puede finalizar o editar el comentario
 *********************************************************************/
session_start();

/*-------------- Seguridad ------------------------------------------*/
$isBuiltInServer = isset($_SERVER['SERVER_SOFTWARE']) &&
                   str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server');
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    http_response_code(403);
    echo json_encode(['msg' => 'No autorizado']); exit;
}

/*-------------- Datos de entrada ----------------------------------*/
$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['proyecto'], $data['accion'])) {
    http_response_code(422);
    echo json_encode(['msg' => 'Parámetros incompletos']); exit;
}

$idProyecto = intval($data['proyecto']);
$accion     = $data['accion'];
$idAsesor   = $_SESSION['id_usuario'];

require_once __DIR__ . '/../../../../config/db.php';

try {
    /* Verificar quién es el asesor líder */
    $stmt = $db->prepare("SELECT id_asesor FROM proyectos WHERE id_proyecto = :p LIMIT 1");
    $stmt->execute([':p' => $idProyecto]);
    $asesorLider = $stmt->fetchColumn();

    /*----------------------------------------------------------
      1) Aprobar / Reprobar – solo líder
     ----------------------------------------------------------*/
    if (in_array($accion, ['aprobar', 'reprobar'], true)) {
        if ($asesorLider != $idAsesor) {
            http_response_code(403);
            echo json_encode(['msg' => 'Solo el asesor líder puede finalizar el proyecto']); exit;
        }

        $nuevoEstado = ($accion === 'aprobar') ? 5 : 4; // 5 = Aprobado, 4 = Reprobado
        $upd = $db->prepare("UPDATE proyectos SET id_estado = :e WHERE id_proyecto = :p");
        $upd->execute([':e' => $nuevoEstado, ':p' => $idProyecto]);

        echo json_encode(['ok' => true]); exit;
    }

    /*----------------------------------------------------------
      2) Guardar comentario general – solo líder
     ----------------------------------------------------------*/
    if ($accion === 'comentario') {
        if ($asesorLider != $idAsesor) {
            http_response_code(403);
            echo json_encode(['msg' => 'Solo el asesor líder puede cambiar el comentario']); exit;
        }

        $comentario = trim($data['comentario'] ?? '');
        $upd = $db->prepare("UPDATE proyectos SET comentario_general = :c WHERE id_proyecto = :p");
        $upd->execute([':c' => $comentario, ':p' => $idProyecto]);

        echo json_encode(['ok' => true]); exit;
    }

    /*----------------------------------------------------------
      3) Acción desconocida
     ----------------------------------------------------------*/
    echo json_encode(['msg' => 'Acción no reconocida']);

} catch (Throwable $t) {
    http_response_code(500);
    echo json_encode(['msg' => 'Error interno del servidor']);
}
