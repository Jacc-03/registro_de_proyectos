<?php
session_start();

// Detectar $baseURL automáticamente
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Verificar rol Estudiante
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $proyecto_id = isset($_POST['proyecto_id']) ? intval($_POST['proyecto_id']) : 0;
    if ($proyecto_id <= 0) {
        echo "ID de proyecto inválido.";
        exit;
    }

    // Validar que haya algo en $_FILES['archivos']
    if (!isset($_FILES['archivos']) || !is_array($_FILES['archivos']['name'])) {
        // No hay archivos subidos
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
        exit;
    }

    // Carpeta de destino para almacenar físicamente los archivos
    // Importante: ajustar la ruta según tu estructura real
    $targetDir = __DIR__ . '/../../../../public/documentos/archivos';

    // Si no existe la carpeta, intentar crearla
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    // Recorrer cada "subtipo" de archivo: "Cronograma", "Documentación", etc.
    foreach ($_FILES['archivos']['name'] as $subtipo => $filename) {
        // Revisar si se subió un archivo en este subtipo
        $error = $_FILES['archivos']['error'][$subtipo];
        if ($error === UPLOAD_ERR_OK) {
            $tmpPath   = $_FILES['archivos']['tmp_name'][$subtipo];
            $origName  = $_FILES['archivos']['name'][$subtipo];
            $extension = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            // Validar extensión
            $extPermitidas = ['pdf','zip','rar','7z'];
            if (!in_array($extension, $extPermitidas)) {
                echo "<script>alert('Extensión no permitida: $extension');</script>";
                echo "<script>window.location='$baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id';</script>";
                exit;
            }

            // Generar un nombre único para evitar colisiones
            // Ejemplo: 1680717200_641f2a12345ab.pdf
            $uniqueName = time() . '_' . uniqid() . '.' . $extension;

            // Ruta física final (en el servidor)
            $fullPath = $targetDir . '/' . $uniqueName;

            // Mover el archivo subido a la carpeta destino
            if (!move_uploaded_file($tmpPath, $fullPath)) {
                echo "<script>alert('Error al mover el archivo al servidor.');</script>";
                echo "<script>window.location='$baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id';</script>";
                exit;
            }

            // Construimos la ruta (URL) que se guardará en la BD
            // para que el usuario pueda descargarlo. Nota que
            // aquí usamos $baseURL para construir la ruta pública.
            $fileUrl = "$baseURL/public/documentos/archivos/$uniqueName";

            // Buscar id_categoria (según la extensión) en categorias_archivos
            $stCat = $db->prepare("
                SELECT id_categoria_archivo
                  FROM categorias_archivos
                 WHERE tipo = :tipo
                 LIMIT 1
            ");
            $stCat->execute([':tipo' => $extension]);
            $rowCat = $stCat->fetch(PDO::FETCH_ASSOC);

            if (!$rowCat) {
                // Si no existe en tu BD, podrías crearlo o rechazar
                echo "<script>alert('No existe registro en categorias_archivos para la extensión: $extension');</script>";
                echo "<script>window.location='$baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id';</script>";
                exit;
            }
            $id_categoria = $rowCat['id_categoria_archivo'];

            // 1) Eliminar registro anterior si ya había uno para este subtipo
            $stDel = $db->prepare("
                DELETE FROM info_proyecto
                 WHERE proyecto_id = :pid
                   AND archivo = :subtipo
                 LIMIT 1
            ");
            $stDel->execute([
                ':pid'     => $proyecto_id,
                ':subtipo' => $subtipo
            ]);

            // 2) Insertar el nuevo registro con la ruta del archivo
            $stIns = $db->prepare("
                INSERT INTO info_proyecto (proyecto_id, id_categoria, url, archivo)
                VALUES (:pid, :cat, :url, :subtipo)
            ");
            $stIns->execute([
                ':pid'     => $proyecto_id,
                ':cat'     => $id_categoria,
                ':url'     => $fileUrl,
                ':subtipo' => $subtipo
            ]);
        }
    }

    // Al terminar, redirigir
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador.php?id=$proyecto_id");
    exit;

} else {
    // No es POST
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
    exit();
}
