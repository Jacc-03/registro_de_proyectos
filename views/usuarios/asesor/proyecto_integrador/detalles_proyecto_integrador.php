<?php
/*********************************************************************
 *  VISTA 1 – Validación de proyecto (aceptar / rechazar)
 *********************************************************************/
session_start();

/*----------- baseURL & seguridad ----------------------------------*/
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server')
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*----------- BD ----------------------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';

/*----------- ID proyecto ------------------------------------------*/
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) { echo "ID inválido"; exit; }

/*----------- Datos del proyecto -----------------------------------*/
$stmt = $db->prepare("
    SELECT p.*, CONCAT(u.nombres,' ',u.apellidos) AS lider_nombre,
           e.semestre AS cuatrimestre, e.matricula,
           c.nombre_carrera
    FROM proyectos p
    JOIN estudiantes e ON p.id_alumno_lider = e.id_estudiante
    JOIN usuarios    u ON e.id_estudiante   = u.id_usuario
    JOIN carreras    c ON e.id_carrera      = c.id_carrera
    WHERE p.id_proyecto = :id
      AND p.id_asesor   = :asesor
    LIMIT 1
");
$stmt->execute([':id'=>$proyecto_id, ':asesor'=>$_SESSION['id_usuario']]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$proyecto){ echo "Proyecto no encontrado"; exit; }

/*----------- Indicadores ------------------------------------------*/
$indicadores = '—';
if ($proyecto['indicadores_proyecto']) {
    $ids = array_map('intval', explode(',', $proyecto['indicadores_proyecto']));
    $place = implode(',', array_fill(0,count($ids),'?'));
    $stInd = $db->prepare("SELECT nombre FROM indicadores WHERE id IN ($place)");
    $stInd->execute($ids);
    $indicadores = implode(', ', $stInd->fetchAll(PDO::FETCH_COLUMN));
}

/*----------- Render ------------------------------------------------*/
$title = "Detalles del Proyecto Integrador";
$additional_styles = [
  "$baseURL/public/css/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_diseño.css"
];
ob_start();
?>
<div class="estudiante-dashboard">
  <div class="push-down"></div>

  <div class="pagetitle">
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= $baseURL;?>/views/usuarios/asesor/inicio.php">Inicio</a></li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item">Proyecto Integrador</li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item active">Validar</li>
      </ol>
    </nav>
  </div>

  <!-- ===== Datos generales ===== -->
  <div class="project-section">
    <h3>Datos del proyecto</h3>
    <table class="project-table">
      <tr><th>Proyecto</th><td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td></tr>
      <tr><th>Líder</th>   <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td></tr>
      <tr><th>Carrera</th> <td><?= htmlspecialchars($proyecto['nombre_carrera']); ?></td></tr>
      <tr><th>Cuatr.</th>  <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td></tr>
      <tr><th>Matrícula</th><td><?= htmlspecialchars($proyecto['matricula']); ?></td></tr>
    </table>
  </div>

  <!-- ===== Descripción breve ===== -->
  <div class="project-section">
    <h3>Descripción</h3>
    <table class="description-table">
      <tr><th>Palabras clave</th><td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td></tr>
      <tr><th>Indicadores</th><td><?= htmlspecialchars($indicadores); ?></td></tr>
      <tr><th>Descripción</th><td><?= nl2br(htmlspecialchars($proyecto['descripcion'])); ?></td></tr>
      <tr><th>Objetivos</th><td><?= nl2br(htmlspecialchars($proyecto['objetivos'])); ?></td></tr>
    </table>
  </div>

  <!-- ===== Formulario de validación ===== -->
  <form method="POST"
        action="<?= $baseURL; ?>/handlers/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_manejador.php"
        class="comment-section">
      <input type="hidden" name="id_proyecto" value="<?= $proyecto_id; ?>">
      <label for="comentario">Comentario de validación *</label>
      <textarea id="comentario" name="comentario" required
                placeholder="Añade un comentario..."><?= htmlspecialchars($proyecto['comentario_validacion'] ?? ''); ?></textarea>

      <div class="action-buttons">
        <button type="submit" class="reject" name="action" value="rechazar">Rechazar</button>
        <button type="submit" class="accept" name="action" value="aceptar">Aceptar</button>
      </div>
  </form>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__.'/../../../layouts/secundario.php';
