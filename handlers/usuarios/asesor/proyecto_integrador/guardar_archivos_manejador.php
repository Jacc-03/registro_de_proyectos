<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['user_id']) || $_SESSION['rol_id'] != 4) {
    header("Location: $baseURL/views/auth/login.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proyecto_id = isset($_POST['proyecto_id']) ? intval($_POST['proyecto_id']) : 0;
    if ($proyecto_id <= 0) {
        echo "ID de proyecto inválido.";
        exit();
    }

    // For storing
    $stmtProj = $db->prepare("SELECT nombre FROM proyectos WHERE id = :pid");
    $stmtProj->execute([':pid' => $proyecto_id]);
    $proj = $stmtProj->fetch(PDO::FETCH_ASSOC);
    if (!$proj) {
        echo "Proyecto no existe.";
        exit();
    }

    // Create folder e.g. /registro_de_proyectos/public/uploads/{id}_{nombre}/
    // Adjust your path
    $folderName = $proyecto_id . '_' . preg_replace('/[^A-Za-z0-9_\-]/','_', $proj['nombre']);
    $uploadDir  = __DIR__ . "/../../../../../public/uploads/$folderName";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Allowed types example
    $allowedExtensions = [
        'Cronograma'       => ['pdf'],
        'Documentación'    => ['pdf'],
        'Código de sistema'=> ['zip','rar','7z'],
        'Premio o distinción' => ['pdf']
    ];

    // Each $_FILES['archivos']['name'] is keyed by "Cronograma", "Documentación"...
    foreach ($_FILES['archivos']['name'] as $tipo => $filename) {
        if ($filename) {
            // There's a file
            $tmpPath   = $_FILES['archivos']['tmp_name'][$tipo];
            $ext       = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            // Validate extension
            if (in_array($ext, $allowedExtensions[$tipo] ?? [])) {
                $uniqueName = $tipo . '_' . time() . '.' . $ext;
                $destPath   = $uploadDir . '/' . $uniqueName;

                if (move_uploaded_file($tmpPath, $destPath)) {
                    // Insert or update
                    $relPath = "$baseURL/public/uploads/$folderName/$uniqueName";

                    // Check if record exists
                    $stCheck = $db->prepare("
                        SELECT id, archivo
                          FROM proyecto_archivos
                         WHERE proyecto_id = :pid
                           AND tipo = :tipo
                         LIMIT 1
                    ");
                    $stCheck->execute([
                        ':pid' => $proyecto_id,
                        ':tipo'=> $tipo
                    ]);
                    $oldRow = $stCheck->fetch(PDO::FETCH_ASSOC);

                    if ($oldRow) {
                        // Remove old file if you want
                        $oldFile = __DIR__ . '/../../../../../' . ltrim($oldRow['archivo'],'/');
                        if (file_exists($oldFile)) {
                            unlink($oldFile);
                        }

                        // Update
                        $upd = $db->prepare("
                            UPDATE proyecto_archivos
                               SET archivo = :archivo
                             WHERE id = :id
                        ");
                        $upd->execute([
                            ':archivo' => $relPath,
                            ':id'      => $oldRow['id']
                        ]);

                    } else {
                        // Insert
                        $ins = $db->prepare("
                            INSERT INTO proyecto_archivos (proyecto_id, tipo, archivo)
                            VALUES (:pid, :tipo, :archivo)
                        ");
                        $ins->execute([
                            ':pid'     => $proyecto_id,
                            ':tipo'    => $tipo,
                            ':archivo' => $relPath
                        ]);
                    }
                }
                else {
                    echo "Error subiendo el archivo para $tipo <br>";
                }
            } else {
                echo "Extensión no permitida para $tipo <br>";
            }
        }
    }

    // Return
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
    exit();

} else {
    // Not POST
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
    exit();
}
