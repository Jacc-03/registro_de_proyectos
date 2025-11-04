<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

// Validar que sea rol Estudiante (1)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recopilar campos
    $nombre_proyecto  = trim($_POST['nombre_proyecto']  ?? '');
    $tipo_proyecto    = trim($_POST['tipo_proyecto']    ?? ''); // Esto lo usaremos para id_categoria
    $anio             = trim($_POST['anio']             ?? '');
    $periodo          = trim($_POST['periodo']          ?? '');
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
    if ($anio === '') {
        $errors[] = "El año es obligatorio.";
    }
    if ($periodo === '') {
        $errors[] = "El periodo es obligatorio.";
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

    // Si hubo errores, retornamos al formulario
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador.php");
        exit();
    }

    // Preparar datos para insertar en "proyectos"
    // La tabla "proyectos" ahora tiene:
    //  - anio
    //  - periodo
    //
    // Y el resto se mantiene igual:
    //  - nombre_proyecto, descripcion, justificacion, objetivos,
    //    indicadores_proyecto, palabras_clave, id_estado, id_asesor,
    //    id_categoria, id_area, id_alumno_lider, codigo

    try {
        $db->beginTransaction();

        // Generar un código de proyecto único (ejemplo simple).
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
                anio,
                periodo,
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
                :anio,
                :periodo,
                :estado,
                :asesor,
                :categoria,
                :area,
                :lider,
                :codigo
            )
        ");

        // Ajusta estos valores (id_estado, id_asesor, etc.) según tu lógica/BD
        $stmt->execute([
            ':nombre'       => $nombre_proyecto,
            ':descripcion'  => $descripcion,
            ':justificacion'=> $justificacion,
            ':objetivos'    => $objetivos,
            ':inds'         => $indicadores_str,    // guardado en la columna "indicadores_proyecto"
            ':palabras'     => $palabras_clave_s,   // guardado en la columna "palabras_clave"
            ':anio'         => $anio,
            ':periodo'      => $periodo,
            ':estado'       => 3,       // Ejemplo: 3 => 'Proceso'
            ':asesor'       => 21,      // Ajusta al asesor que corresponda
            ':categoria'    => $tipo_proyecto, // 1 => "proyecto integrador 1", etc.
            ':area'         => 1,       // Ejemplo: 1 => "Coordinación de Ingeniería"
            ':lider'        => $_SESSION['id_usuario'], // ID del alumno líder
            ':codigo'       => $codigo
        ]);

        // id_proyecto recién insertado
        $proyecto_id = $db->lastInsertId();

        // Insertar indicadores en la tabla pivote "proyectos_indicadores"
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

        // Guardar en sesión el ID del proyecto, si deseas usarlo más adelante
        $_SESSION['proyecto_id'] = $proyecto_id;

        // Redirigir a la siguiente pantalla (ajusta a la ruta que corresponda)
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
