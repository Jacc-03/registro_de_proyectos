<?php
session_start();
header('Content-Type: application/json');

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $body = json_decode(file_get_contents('php://input'), true);
        $asignaturas = $body['asignaturas'] ?? [];
        $proyecto_id = $_SESSION['proyecto_id'] ?? null;

        if (!$proyecto_id) {
            echo json_encode(['success' => false, 'message' => 'No se ha especificado proyecto.']);
            exit;
        }

        // Verificar si existe un código
        $stmt = $db->prepare("SELECT codigo FROM proyecto_codigos WHERE proyecto_id = :pid");
        $stmt->execute([':pid' => $proyecto_id]);
        $codigo_existente = $stmt->fetchColumn();

        if (!$codigo_existente) {
            // Generar
            do {
                $codigo = bin2hex(random_bytes(4));
                $check = $db->prepare("SELECT COUNT(*) FROM proyecto_codigos WHERE codigo = :c");
                $check->execute([':c' => $codigo]);
                $existe = $check->fetchColumn();
            } while ($existe);

            // Insert
            $ins = $db->prepare("INSERT INTO proyecto_codigos (proyecto_id, codigo) VALUES (:pid, :cod)");
            $ins->execute([':pid' => $proyecto_id, ':cod' => $codigo]);
        } else {
            $codigo = $codigo_existente;
        }

        // Insertar en proyecto_asignatura_profesor
        $ins2 = $db->prepare("
            INSERT INTO proyecto_asignatura_profesor 
            (proyecto_id, asignatura_id, asesor_id, cargo, turno)
            VALUES
            (:pid, :asig, :asesor, :cargo, :turno)
        ");
        foreach ($asignaturas as $a) {
            $ins2->execute([
                ':pid'   => $proyecto_id,
                ':asig'  => $a['asignatura_id'],
                ':asesor'=> $a['profesor_id'],
                ':cargo' => $a['cargo'],
                ':turno' => $a['turno']
            ]);
        }

        echo json_encode(['success' => true, 'codigo' => $codigo]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
