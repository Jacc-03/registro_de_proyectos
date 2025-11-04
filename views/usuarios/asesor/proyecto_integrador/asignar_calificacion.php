<?php
/*********************************************************************
 *  VISTA: Asignar / Editar calificación
 *********************************************************************/
session_start();

/*----------- baseURL & seguridad ----------------------------------*/
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*----------- Parámetros GET ---------------------------------------*/
$proyecto_id  = isset($_GET['proyecto'])  ? intval($_GET['proyecto'])  : 0;
$estudiante_id= isset($_GET['estudiante'])? intval($_GET['estudiante']): 0;
$materia_id   = isset($_GET['materia'])   ? intval($_GET['materia'])   : 0;
$returnUrl    = $_GET['return'] ?? "$baseURL/views/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_2.php?id=$proyecto_id";

if ($proyecto_id<=0 || $estudiante_id<=0 || $materia_id<=0){
  echo "Parámetros incompletos."; exit;
}

require_once __DIR__ . '/../../../../config/db.php';

/* Datos alumno + materia (solo para mostrar) */
$stmt = $db->prepare("
  SELECT CONCAT(u.nombres,' ',u.apellidos) AS alumno,
         e.matricula,
         m.nombre_materia
  FROM estudiantes e
  INNER JOIN usuarios  u ON e.id_estudiante = u.id_usuario
  INNER JOIN materias  m ON m.id_materia   = :mat
  WHERE e.id_estudiante = :est
  LIMIT 1
");
$stmt->execute([':est'=>$estudiante_id, ':mat'=>$materia_id]);
$info = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$info){ echo "Datos no encontrados."; exit; }

/* Calificación (si existe) */
$stmtC = $db->prepare("
  SELECT calificacion, comentarios
  FROM evaluaciones
  WHERE id_proyecto = :pr AND id_estudiante = :est
        AND id_materia = :mat AND id_asesor = :as
  LIMIT 1
");
$stmtC->execute([
  ':pr'=>$proyecto_id, ':est'=>$estudiante_id,
  ':mat'=>$materia_id, ':as'=>$_SESSION['id_usuario']
]);
$eval = $stmtC->fetch(PDO::FETCH_ASSOC);
$calif = $eval['calificacion'] ?? '';
$coment = $eval['comentarios'] ?? '';

/*----------- Render ------------------------------------------------*/
$title = "Editar Calificación";
$additional_styles = [
  "$baseURL/public/css/usuarios/asesor/proyecto_integrador/asignar_calificacion.css"
];
ob_start();
?>
<div class="calificacion-container">
  <div class="breadcrumb">
    <a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a> /
    Proyecto integrador / Detalles / <span class="active">Editar calificación</span>
  </div>

  <div class="calificacion-card">
    <h3>Editar calificación</h3>

    <form id="form-calif">
      <input type="hidden" name="proyecto"  value="<?= $proyecto_id; ?>">
      <input type="hidden" name="estudiante"value="<?= $estudiante_id; ?>">
      <input type="hidden" name="materia"   value="<?= $materia_id; ?>">

      <div class="form-group">
        <label>Alumno</label>
        <p><?= htmlspecialchars($info['alumno']); ?></p>
      </div>

      <div class="form-group">
        <label>Materia</label>
        <p><?= htmlspecialchars($info['nombre_materia']); ?></p>
      </div>

      <div class="form-group">
        <label>Calificación (0-10)</label>
        <input type="number" name="calificacion" min="0" max="10"
               value="<?= htmlspecialchars($calif); ?>" required>
      </div>

      <div class="form-group">
        <label>Comentarios</label>
        <textarea name="comentarios"
                  placeholder="Opcional"><?= htmlspecialchars($coment); ?></textarea>
      </div>

      <div class="button-group">
        <button type="button" class="cancelar"
                onclick="window.location.href='<?= htmlspecialchars($returnUrl); ?>'">
          Cancelar
        </button>
        <button type="submit" class="guardar">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
  const BASE_URL = "<?= $baseURL; ?>";
  const RETURN_URL = "<?= htmlspecialchars($returnUrl); ?>";
</script>
<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/asignar_calificacion_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
