<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

// Validar que sea rol Estudiante
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recopilar campos
    $nombre_proyecto  = trim($_POST['nombre_proyecto']  ?? '');
    $tipo_proyecto    = trim($_POST['tipo_proyecto']    ?? ''); // id_categoria
    $anio             = trim($_POST['anio']             ?? '');
    $periodo          = trim($_POST['periodo']          ?? '');
    $descripcion      = trim($_POST['descripcion']      ?? '');
    $justificacion    = trim($_POST['justificacion']    ?? '');
    $objetivos        = trim($_POST['objetivos']        ?? '');
    $indicadores      = $_POST['indicadores']           ?? [];
    $palabras_clave_s = trim($_POST['palabras_clave']   ?? '');

    // Validaciones básicas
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

    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_proyecto_estadia.php");
        exit();
    }

    try {
        $db->beginTransaction();

        // Generar un código de 6 dígitos
        $codigo = rand(100000, 999999);

        // Convertir indicadores a string "1,2,5"
        $indicadores_str = implode(',', $indicadores);

        // Insertar en proyectos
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

        // Ajustar valores fijos o lógicos
        $stmt->execute([
            ':nombre'       => $nombre_proyecto,
            ':descripcion'  => $descripcion,
            ':justificacion'=> $justificacion,
            ':objetivos'    => $objetivos,
            ':inds'         => $indicadores_str,
            ':palabras'     => $palabras_clave_s,
            ':anio'         => $anio,
            ':periodo'      => $periodo,
            ':estado'       => 3,  // Por ejemplo, 3 => 'Proceso'
            ':asesor'       => 21, // Ajusta al asesor real si corresponde
            ':categoria'    => $tipo_proyecto, // 4 o 5 => 'Estadía'
            ':area'         => 1,  // Ej. 1 => “Coordinación de Ingenierías”
            ':lider'        => $_SESSION['id_usuario'],
            ':codigo'       => $codigo
        ]);

        $proyecto_id = $db->lastInsertId();

        // Insertar en proyectos_indicadores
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

        // Guardamos en sesión para usar luego (por ejemplo, en datos_empresa_estadia.php)
        $_SESSION['proyecto_id'] = $proyecto_id;

        // Ir a la pantalla de datos de empresa
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_empresa_estadia.php");
        exit();
    } catch (PDOException $e) {
        $db->rollBack();
        echo "Error al guardar proyecto: " . $e->getMessage();
        exit();
    }
} else {
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_proyecto_estadia.php");
    exit();
}
