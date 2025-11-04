<?php
/*********************************************************************
 *  HANDLER de validación (aceptar / rechazar)
 *********************************************************************/
session_start();

/*----------- baseURL ----------------------------------------------*/
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server')
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

/*----------- Seguridad --------------------------------------------*/
if(!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario']!=2){
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*----------- Datos POST -------------------------------------------*/
$id  = intval($_POST['id_proyecto'] ?? 0);
$txt = trim($_POST['comentario'] ?? '');
$act = $_POST['action'] ?? '';

if(!$id || $txt===''){ die("Datos incompletos"); }

$estado = ($act==='rechazar') ? 2 : (($act==='aceptar') ? 3 : null);
if(!$estado){ die("Acción inválida"); }

/*----------- BD ---------------------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';
$stmt = $db->prepare("
    UPDATE proyectos
    SET id_estado = :e,
        comentario_validacion = :c
    WHERE id_proyecto = :p
      AND id_asesor = :a
");
$stmt->execute([
    ':e'=>$estado,
    ':c'=>$txt,
    ':p'=>$id,
    ':a'=>$_SESSION['id_usuario']
]);

header("Location: $baseURL/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_2.php");
exit();
