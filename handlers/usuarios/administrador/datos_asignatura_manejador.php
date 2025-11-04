<?php
session_start();
header('Content-Type: application/json');

// Detectar si se usa "php -S localhost:8000" => $baseURL = ''
// De lo contrario => $baseURL = '/registro_de_proyectos'
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Verificar sesión => rol=4, proyecto_id
if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4 || !isset($_SESSION['proyecto_id'])) {
    echo json_encode(['success' => false, 'message' => 'Sin autorización o sin proyecto.']);
    exit;
}

require_once __DIR__ . '/../../../../config/db.php';

// Leer JSON del body
$body = json_decode(file_get_contents('php://input'), true);
$asignaturas = $body['asignaturas'] ?? [];

$proyecto_id = $_SESSION['proyecto_id'];

try {
    // Verificar si existe un código para este proyecto
    $stmt = $db->prepare("SELECT codigo FROM proyecto_codigos WHERE proyecto_id = :pid");
    $stmt->execute([':pid' => $proyecto_id]);
    $codigoExistente = $stmt->fetchColumn();

    if (!$codigoExistente) {
        // Generar nuevo código
        do {
            $codigo = bin2hex(random_bytes(4)); // 8 chars
            $check = $db->prepare("SELECT COUNT(*) FROM proyecto_codigos WHERE codigo = :c");
            $check->execute([':c' => $codigo]);
            $existe = $check->fetchColumn();
        } while ($existe);

        // Insertar en proyecto_codigos
        $ins = $db->prepare("INSERT INTO proyecto_codigos (proyecto_id, codigo) VALUES (:pid, :cod)");
        $ins->execute([
            ':pid' => $proyecto_id,
            ':cod' => $codigo
        ]);
    } else {
        $codigo = $codigoExistente;
    }

    // Insertar las asignaturas en la tabla "proyecto_asignatura_profesor"
    $ins2 = $db->prepare("
        INSERT INTO proyecto_asignatura_profesor
        (proyecto_id, asignatura_id, asesor_id, cargo, turno)
        VALUES
        (:pid, :asig, :asesor, :cargo, :turno)
    ");

    foreach ($asignaturas as $a) {
        $ins2->execute([
            ':pid'    => $proyecto_id,
            ':asig'   => $a['asignatura_id'],
            ':asesor' => $a['profesor_id'],
            ':cargo'  => $a['cargo'],
            ':turno'  => $a['turno']
        ]);
    }

    echo json_encode([
        'success' => true,
        'codigo'  => $codigo
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
