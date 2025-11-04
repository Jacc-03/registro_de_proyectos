<?php
/*********************************************************************
 *  HANDLER: Guarda un nuevo Proyecto Integrador (Estudiante)
 *********************************************************************/

session_start();

/*--------------------------------------------------*
 |  Detectar $baseURL                               |
 *--------------------------------------------------*/
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

/*--------------------------------------------------*
 |  Validar sesión/rol                              |
 *--------------------------------------------------*/
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*--------------------------------------------------*
 |  Conexión a la BD                                |
 *--------------------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /*----------- 1. Obtener campos -----------*/
    $nombre_proyecto   = trim($_POST['nombre_proyecto']  ?? '');
    $tipo_proyecto     = trim($_POST['tipo_proyecto']    ?? '');
    $anio              = trim($_POST['anio']             ?? '');
    $ciclo_escolar           = trim($_POST['ciclo_escolar']          ?? '');
    $descripcion       = trim($_POST['descripcion']      ?? '');
    $justificacion     = trim($_POST['justificacion']    ?? '');
    $objetivos         = trim($_POST['objetivos']        ?? '');
    $indicadores       = $_POST['indicadores']           ?? [];
    $palabras_clave_s  = trim($_POST['palabras_clave']   ?? '');

    /*----------- 2. Validaciones -----------*/
    $errors = [];

    if ($nombre_proyecto === '')  $errors[] = "El nombre del proyecto es obligatorio.";
    if ($tipo_proyecto   === '')  $errors[] = "La categoría es obligatoria.";
    if ($anio            === '')  $errors[] = "El año es obligatorio.";
    if ($descripcion     === '')  $errors[] = "La descripción es obligatoria.";
    if ($justificacion   === '')  $errors[] = "La justificación es obligatoria.";
    if ($objetivos       === '')  $errors[] = "Los objetivos son obligatorios.";

    /* 2.1 Buscar un asesor líder disponible */
    $stmtLider = $db->query("
        SELECT id_asesor
        FROM   asesores
        ORDER  BY id_asesor
        LIMIT  1
    ");
    $asesor_lider_id = $stmtLider->fetchColumn();

    if (!$asesor_lider_id) {
        $errors[] = "No existe un asesor líder configurado. Contacta al administrador.";
    }

    /*----------- 3. Si hay errores -----------*/
    if (!empty($errors)) {
        $_SESSION['errors'] = $errors;
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador.php");
        exit();
    }

    /*----------- 4. Guardar proyecto -----------*/
    try {
        $db->beginTransaction();

        $codigo = rand(100000, 999999);
        $indicadores_str = implode(',', $indicadores);

        $stmt = $db->prepare("
            INSERT INTO proyectos (
                nombre_proyecto,
                descripcion,
                justificacion,
                objetivos,
                indicadores_proyecto,
                palabras_clave,
                anio,
                ciclo_escolar,
                id_estado,
                id_asesor,
                id_categoria,
                id_area,
                id_alumno_lider,
                codigo
            ) VALUES (
                :nombre, :descripcion, :justificacion, :objetivos,
                :inds, :palabras, :anio, :ciclo_escolar,
                1,        -- id_estado = Pendiente
                :asesor,  -- ASESOR LÍDER ENCONTRADO
                :categoria,
                1,        -- id_area (Coordinación de Ingenierías)
                :lider,
                :codigo
            )
        ");

        $stmt->execute([
            ':nombre'       => $nombre_proyecto,
            ':descripcion'  => $descripcion,
            ':justificacion'=> $justificacion,
            ':objetivos'    => $objetivos,
            ':inds'         => $indicadores_str,
            ':palabras'     => $palabras_clave_s,
            ':anio'         => $anio,
            ':ciclo_escolar'      => $ciclo_escolar,
            ':asesor'       => $asesor_lider_id,
            ':categoria'    => $tipo_proyecto,
            ':lider'        => $_SESSION['id_usuario'],
            ':codigo'       => $codigo
        ]);

        $proyecto_id = $db->lastInsertId();

        /* 4.1 Insertar indicadores en la pivote */
        if (!empty($indicadores)) {
            $stmtInd = $db->prepare("
                INSERT INTO proyectos_indicadores (id_proyecto, id_indicador)
                VALUES (:pid, :iid)
            ");
            foreach ($indicadores as $iid) {
                $stmtInd->execute([':pid' => $proyecto_id, ':iid' => $iid]);
            }
        }

        $db->commit();

        header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php?success=created");
        exit();

    } catch (PDOException $e) {
        $db->rollBack();
        echo "Error al guardar proyecto: " . $e->getMessage();
        exit();
    }

} else {
    /*----------- Acceso no‑POST -----------*/
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_integrador/datos_proyecto_integrador.php");
    exit();
}
