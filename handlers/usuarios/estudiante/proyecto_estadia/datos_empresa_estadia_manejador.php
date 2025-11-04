<?php
session_start();

$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

require_once __DIR__ . '/../../../../config/db.php';

// Validar rol de estudiante
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

// Verificar que tengamos un id_proyecto en sesión
if (!isset($_SESSION['proyecto_id'])) {
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/pantalla_inicial.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recopilar datos
    $id_proyecto        = $_SESSION['proyecto_id'];
    $asesor_tecnico     = trim($_POST['asesor_tecnico'] ?? '');
    $puesto             = trim($_POST['puesto'] ?? '');
    $telefono_instit    = trim($_POST['telefono'] ?? '');
    $correo_instit      = trim($_POST['correo'] ?? '');
    $responsable        = trim($_POST['responsable'] ?? '');
    $localidad          = trim($_POST['localidad'] ?? '');
    $direccion          = trim($_POST['direccion'] ?? '');
    $pagina_web         = trim($_POST['pagina_web'] ?? '');
    $actividad          = trim($_POST['actividad'] ?? '');
    $tipo_convenio      = trim($_POST['tipo_convenio'] ?? '');

    // Validar si se desea
    if ($asesor_tecnico === '' || $puesto === '' || $telefono_instit === '' ||
        $correo_instit === '' || $responsable === '' || $localidad === '' ||
        $direccion === '' || $actividad === '' || $tipo_convenio === '') 
    {
        // Podrías mostrar mensaje de error
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_empresa_estadia.php?error=missing_fields");
        exit();
    }

    try {
        // Insertar o actualizar en la tabla datos_empresa
        // 1) Revisar si ya existe un registro para este proyecto
        $stmtCheck = $db->prepare("
            SELECT id_datos_empresa
              FROM datos_empresa
             WHERE id_proyecto = :pid
             LIMIT 1
        ");
        $stmtCheck->execute([':pid' => $id_proyecto]);
        $existe = $stmtCheck->fetchColumn();

        if ($existe) {
            // Actualizar
            $stmtUpd = $db->prepare("
                UPDATE datos_empresa
                   SET asesor_tecnico = :asesor,
                       puesto = :puesto,
                       telefono_institucion = :tel,
                       correo_institucion = :correo,
                       responsable_propietario = :resp,
                       localidad = :localidad,
                       direccion = :dir,
                       pagina_web = :pag,
                       actividades = :act,
                       tipo_convenio = :conv
                 WHERE id_proyecto = :pid
            ");
            $stmtUpd->execute([
                ':asesor'  => $asesor_tecnico,
                ':puesto'  => $puesto,
                ':tel'     => $telefono_instit,
                ':correo'  => $correo_instit,
                ':resp'    => $responsable,
                ':localidad' => $localidad,
                ':dir'     => $direccion,
                ':pag'     => $pagina_web,
                ':act'     => $actividad,
                ':conv'    => $tipo_convenio,
                ':pid'     => $id_proyecto
            ]);
        } else {
            // Insertar
            $stmtIns = $db->prepare("
                INSERT INTO datos_empresa (
                    id_proyecto,
                    asesor_tecnico,
                    puesto,
                    telefono_institucion,
                    correo_institucion,
                    responsable_propietario,
                    localidad,
                    direccion,
                    pagina_web,
                    actividades,
                    tipo_convenio
                ) VALUES (
                    :pid,
                    :asesor,
                    :puesto,
                    :tel,
                    :correo,
                    :resp,
                    :localidad,
                    :dir,
                    :pag,
                    :act,
                    :conv
                )
            ");
            $stmtIns->execute([
                ':pid'     => $id_proyecto,
                ':asesor'  => $asesor_tecnico,
                ':puesto'  => $puesto,
                ':tel'     => $telefono_instit,
                ':correo'  => $correo_instit,
                ':resp'    => $responsable,
                ':localidad'=> $localidad,
                ':dir'     => $direccion,
                ':pag'     => $pagina_web,
                ':act'     => $actividad,
                ':conv'    => $tipo_convenio
            ]);
        }

        // Redirigir a la pantalla de detalles del proyecto
        // Nota: el ID del proyecto se usará en GET
        header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/detalles_proyecto_estadia.php?id=$id_proyecto");
        exit();
    } catch (PDOException $e) {
        echo "Error al guardar datos de empresa: " . $e->getMessage();
        exit();
    }
} else {
    header("Location: $baseURL/views/usuarios/estudiante/proyecto_estadia/datos_empresa_estadia.php");
    exit();
}
