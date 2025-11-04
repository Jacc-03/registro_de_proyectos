<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recopilar campos
    $nombre_proyecto  = trim($_POST['nombre_proyecto']  ?? '');
    $tipo_proyecto    = trim($_POST['tipo_proyecto']    ?? ''); // Esto lo usaremos para id_categoria
    $ciclo_escolar    = trim($_POST['ciclo_escolar']    ?? '');
    $descripcion      = trim($_POST['descripcion']      ?? '');
    $justificacion    = trim($_POST['justificacion']    ?? '');
    $objetivos        = trim($_POST['objetivos']        ?? '');
    $indicadores      = $_POST['indicadores']           ?? [];  // Array de IDs
    $palabras_clave_s = trim($_POST['palabras_clave']   ?? '');

    // Validar
    $errors = [];
    if ($nombre_proyecto === '') {
        $errors[] = "El nombre del proyecto es obligatorio.";
    }
    if ($tipo_proyecto === '') {
        $errors[] = "El tipo de proyecto (categoría) es obligatorio.";
    }
    if ($ciclo_escolar === '') {
        $errors[] = "El ciclo escolar es obligatorio.";
    }
    if ($descripcion === '') {
        $errors[] = "La descripción es obligatoria.";
    }
    if ($justificacion === '') {
        $errors[] = "La justificación es obligatoria.";
    }
    if ($objetivos === '') {
        $errors[] = "Los objetivos son obligatorios.";
    }

    // Si hubo errores, retornamos
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador.php");
        exit();
    }

    // Preparar datos para insertar en "proyectos"
    // La tabla "proyectos" tiene estas columnas:
    //  - nombre_proyecto
    //  - descripcion
    //  - justificacion
    //  - objetivos
    //  - indicadores_proyecto
    //  - palabras_clave
    //  - ciclo_escolar
    //  - id_estado
    //  - id_asesor
    //  - id_categoria
    //  - id_area
    //  - id_alumno_lider
    //  - codigo
    //
    // Ejemplo: guardamos por defecto:
    //   id_estado = 1  (activo)
    //   id_asesor = 22 (según tu BD, si quieres asignar 22 por defecto)
    //   id_categoria = $tipo_proyecto (1 => "proyecto integrador 1")
    //   id_area = 1 (Coordinación de Ingeniería) o lo que necesites
    //   id_alumno_lider = $_SESSION['user_id']
    //   codigo = generarlo o setearlo
    //
    // También "indicadores_proyecto" (columna TEXT) puede guardar un string con IDs marcados (ej. "1,2,3").
    // Por otro lado, se guardan indicadores en la tabla pivote "proyectos_indicadores".
    try {
        $db->beginTransaction();

        // Generar un código de proyecto único (ejemplo simple).
        // Puedes cambiar por un random o un incremental distinto.
        $codigo = rand(100000, 999999);

        // Convertir el array de indicadores a una cadena (ej: "1,2,5")
        $indicadores_str = implode(',', $indicadores);

        // Insertar en "proyectos"
        $stmt = $db->prepare("
            INSERT INTO proyectos (
                nombre_proyecto, 
                descripcion, 
                justificacion, 
                objetivos, 
                indicadores_proyecto, 
                palabras_clave, 
                ciclo_escolar, 
                id_estado, 
                id_asesor,
                id_categoria,
                id_area,
                id_alumno_lider,
                codigo
            ) VALUES (
                :nombre,
                :descripcion,
                :justificacion,
                :objetivos,
                :inds,
                :palabras,
                :ciclo,
                :estado,
                :asesor,
                :categoria,
                :area,
                :lider,
                :codigo
            )
        ");

        $stmt->execute([
            ':nombre'       => $nombre_proyecto,
            ':descripcion'  => $descripcion,
            ':justificacion'=> $justificacion,
            ':objetivos'    => $objetivos,
            ':inds'         => $indicadores_str,    // guardado en la columna "indicadores_proyecto" como texto
            ':palabras'     => $palabras_clave_s,   // guardado en la columna "palabras_clave"
            ':ciclo'        => $ciclo_escolar,
            ':estado'       => 3,                   // por ejemplo, "activo"
            ':asesor'       => 21,                  // ajusta según tu lógica (22 = "esdras" en tu BD)
            ':categoria'    => $tipo_proyecto,      // 1 => "proyecto integrador 1"
            ':area'         => 1,                   // 1 => "Coordinación de Ingeniería"
            ':lider'        => $_SESSION['id_usuario'],// ID del alumno líder
            ':codigo'       => $codigo
        ]);

        // id_proyecto recién insertado
        $proyecto_id = $db->lastInsertId();

        // Insertar indicadores en la tabla pivote "proyectos_indicadores"
        // (si deseas almacenar esa relación de manera estructurada)
        if (!empty($indicadores)) {
            $sqlInd = "
                INSERT INTO proyectos_indicadores (id_proyecto, id_indicador)
                VALUES (:pid, :iid)
            ";
            $stmtInd = $db->prepare($sqlInd);
            foreach ($indicadores as $indId) {
                $stmtInd->execute([
                    ':pid' => $proyecto_id,
                    ':iid' => $indId
                ]);
            }
        }

        $db->commit();

        // Podrías guardar en sesión para usar en la siguiente vista
        $_SESSION['proyecto_id'] = $proyecto_id;

        // Redirigir a la siguiente pantalla (por ejemplo, "datos_asignatura_registro.php")
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php");
        exit();

    } catch (PDOException $e) {
        $db->rollBack();
        echo "Error al guardar proyecto: " . $e->getMessage();
        exit();
    }
} else {
    // Si no es POST, redirigir al formulario
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador.php");
    exit();
}
