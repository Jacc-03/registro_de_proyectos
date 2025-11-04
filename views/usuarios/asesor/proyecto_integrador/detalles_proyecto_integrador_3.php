<?php
/*********************************************************************
 *  VISTA 3 – Detalles del Proyecto Integrador (solo lectura)
 *********************************************************************/
session_start();

/*----------- baseURL & seguridad ----------------------------------*/
$isBuiltInServer = isset($_SERVER['SERVER_SOFTWARE']) &&
                   str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server');
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*----------- Conexión DB y variables ------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) { echo "ID de proyecto inválido."; exit; }

$idAsesor = $_SESSION['id_usuario'];

/*----------- 1) Proyecto + líder ----------------------------------*/
$stmt = $db->prepare("
  SELECT p.*,
         cp.nombre_categoria                           AS tipo_proyecto,
         CONCAT(u.nombres,' ',u.apellidos)             AS lider_nombre,
         e.semestre                                    AS cuatrimestre,
         e.matricula,
         c.nombre_carrera                              AS carrera,
         ep.estado
  FROM   proyectos p
  JOIN   estudiantes         e  ON e.id_estudiante = p.id_alumno_lider
  JOIN   usuarios            u  ON u.id_usuario    = e.id_estudiante
  JOIN   carreras            c  ON c.id_carrera    = e.id_carrera
  JOIN   categorias_proyecto cp ON cp.id_categoria  = p.id_categoria
  JOIN   estado_proyectos    ep ON ep.id_estado     = p.id_estado
  WHERE  p.id_proyecto = :pid
    AND  p.id_estado   IN (4,5)      /* solo cerrados */
  LIMIT 1
");
$stmt->execute([':pid'=>$proyecto_id]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$proyecto) { echo "Proyecto no encontrado o no está finalizado."; exit; }

/*----------- 2) Verificar que el asesor participó ------------------*/
$check = $db->prepare("
  SELECT 1
  FROM   (SELECT id_asesor FROM proyectos WHERE id_proyecto = :p
          UNION SELECT id_asesor FROM asesores_proyectos WHERE id_proyecto = :p) t
  WHERE  id_asesor = :a
  LIMIT 1
");
$check->execute([':p'=>$proyecto_id, ':a'=>$idAsesor]);
if (!$check->fetchColumn()) {
    echo "No tienes permisos para ver este proyecto."; exit;
}

/*----------- 3) Integrantes ---------------------------------------*/
$stmtInt = $db->prepare("
  SELECT  e.id_estudiante,
          CONCAT(u.nombres,' ',u.apellidos) AS nombre_completo,
          e.matricula,
          e.semestre                        AS cuatrimestre,
          c.nombre_carrera                  AS carrera
  FROM    estudiantes e
  JOIN    usuarios    u ON u.id_usuario = e.id_estudiante
  JOIN    carreras    c ON c.id_carrera = e.id_carrera
  WHERE   e.id_estudiante = :lider
  UNION ALL
  SELECT  e2.id_estudiante,
          CONCAT(u2.nombres,' ',u2.apellidos),
          e2.matricula,
          e2.semestre,
          c2.nombre_carrera
  FROM    estudiantes_proyectos ep
  JOIN    estudiantes e2 ON e2.id_estudiante = ep.id_estudiante
  JOIN    usuarios    u2 ON u2.id_usuario    = e2.id_estudiante
  JOIN    carreras    c2 ON c2.id_carrera    = e2.id_carrera
  WHERE   ep.id_proyecto = :pid
");
$stmtInt->execute([':lider'=>$proyecto['id_alumno_lider'], ':pid'=>$proyecto_id]);
$integrantes = $stmtInt->fetchAll(PDO::FETCH_ASSOC);

/*----------- 4) Indicadores ---------------------------------------*/
$indicadoresTexto = '—';
$ids = array_filter(array_map('intval', explode(',', $proyecto['indicadores_proyecto'])));
if ($ids) {
  $ph = implode(',', array_fill(0,count($ids),'?'));
  $stmtInd = $db->prepare("SELECT nombre FROM indicadores WHERE id IN ($ph)");
  $stmtInd->execute($ids);
  $indicadoresTexto = implode(', ', $stmtInd->fetchAll(PDO::FETCH_COLUMN));
}

/*----------- 5) Links / Archivos ----------------------------------*/
$linkMap = $fileMap = [];
$stmtInfo = $db->prepare("SELECT id_categoria,url,archivo FROM info_proyecto WHERE proyecto_id=:p");
$stmtInfo->execute([':p'=>$proyecto_id]);
foreach ($stmtInfo->fetchAll(PDO::FETCH_ASSOC) as $r) {
  if ($r['id_categoria']==5) $linkMap[$r['archivo']] = $r['url'];
  else                       $fileMap[$r['archivo']] = $r['url'];
}

/*----------- 6) Materias impartidas por ESTE asesor ---------------*/
$stmtMat = $db->prepare("
  SELECT DISTINCT m.id_materia, m.nombre_materia, m.cuatrimestre,
         CONCAT(u.nombres,' ',u.apellidos) AS maestro_nombre
  FROM   proyectos_materia pm
  JOIN   materias          m  ON m.id_materia = pm.id_materia
  JOIN   asesores_materias am ON am.id_materia = m.id_materia
  JOIN   asesores          a  ON a.id_asesor   = am.id_asesor
  JOIN   asesores_proyectos ap ON ap.id_asesor  = a.id_asesor
                                 AND ap.id_proyecto = pm.id_proyectos
  JOIN   usuarios          u   ON u.id_usuario = a.id_asesor
  WHERE  pm.id_proyectos = :p
    AND  a.id_asesor     = :as
");
$stmtMat->execute([':p'=>$proyecto_id, ':as'=>$idAsesor]);
$materiasAsesor = $stmtMat->fetchAll(PDO::FETCH_ASSOC);

/*----------- 7) Calificaciones dadas por ESTE asesor --------------*/
$evalMap = [];
$stmtEval = $db->prepare("
  SELECT id_estudiante,id_materia,calificacion
  FROM   evaluaciones
  WHERE  id_proyecto=:p AND id_asesor=:a
");
$stmtEval->execute([':p'=>$proyecto_id, ':a'=>$idAsesor]);
foreach ($stmtEval->fetchAll(PDO::FETCH_ASSOC) as $e) {
  $evalMap[$e['id_estudiante'].'_'.$e['id_materia']] = $e['calificacion'];
}

/*----------- 8) QR ------------------------------------------------*/
require_once __DIR__.'/../../../../vendor/autoload.php';
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
$qrUri = (new PngWriter())->write(
           QrCode::create($proyecto['codigo'] ?: 'SIN-CODIGO')
                 ->setSize(150)->setMargin(10)
         )->getDataUri();

/*----------- Render ----------------------------------------------*/
$title = "Detalles (Histórico)";
$additional_styles = [
  "$baseURL/public/css/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_diseño-2.css"
];
ob_start();
?>
<div class="estudiante-dashboard">
  <div class="push-down"></div>

  <div class="pagetitle">
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a></li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item">Histórico</li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item active">Detalles</li>
      </ol>
    </nav>
  </div>

  <!-- ===== Datos generales ===== -->
  <div class="project-section">
    <h3>Datos del proyecto</h3>
    <table>
      <tr><th>Nombre</th>        <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td></tr>
      <tr><th>Líder</th>         <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td></tr>
      <tr><th>Cuatrimestre</th>  <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td></tr>
      <tr><th>Tipo</th>          <td><?= htmlspecialchars($proyecto['tipo_proyecto']); ?></td></tr>
      <tr><th>Estado</th>        <td><?= htmlspecialchars($proyecto['estado']); ?></td></tr>
      <tr><th>Carrera</th>       <td><?= htmlspecialchars($proyecto['carrera']); ?></td></tr>
      <tr><th>Ciclo</th>         <td><?= htmlspecialchars($proyecto['anio'].'-'.$proyecto['periodo']); ?></td></tr>
      <tr><th>Matrícula líder</th><td><?= htmlspecialchars($proyecto['matricula']); ?></td></tr>
    </table>
  </div>

  <!-- ===== Integrantes ===== -->
  <div class="project-section">
    <h3>Integrantes</h3>
    <table>
      <thead><tr><th>Nombre</th><th>Matrícula</th><th>Cuatr.</th><th>Carrera</th></tr></thead>
      <tbody>
      <?php foreach ($integrantes as $i): ?>
        <tr>
          <td><?= htmlspecialchars($i['nombre_completo']); ?></td>
          <td><?= htmlspecialchars($i['matricula']); ?></td>
          <td><?= htmlspecialchars($i['cuatrimestre']); ?></td>
          <td><?= htmlspecialchars($i['carrera']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- ===== Descripción ===== -->
  <div class="project-section">
    <h3>Descripción</h3>
    <table class="description-table">
      <tr><th>Palabras clave</th><td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td></tr>
      <tr><th>Indicadores</th>  <td><?= htmlspecialchars($indicadoresTexto); ?></td></tr>
      <tr><th>Descripción</th>  <td><?= nl2br(htmlspecialchars($proyecto['descripcion'])); ?></td></tr>
      <tr><th>Justificación</th><td><?= nl2br(htmlspecialchars($proyecto['justificacion'])); ?></td></tr>
      <tr><th>Objetivos</th>    <td><?= nl2br(htmlspecialchars($proyecto['objetivos'])); ?></td></tr>
    </table>
  </div>

  <!-- ===== Links / Archivos ===== -->
  <div class="project-links">
    <div class="links-section">
      <h3>Links</h3>
      <ul>
        <?php foreach(['Video / Portafolio','Prototipo','Presentación','Reels'] as $t): ?>
        <li>
          <label><?= $t; ?>:</label>
          <div class="link-container">
            <input type="url" class="link-input" value="<?= htmlspecialchars($linkMap[$t] ?? ''); ?>" readonly>
            <button class="copy-button" onclick="copiarCodigo('<?= htmlspecialchars($linkMap[$t] ?? ''); ?>')">
              <i class="fas fa-copy"></i>
            </button>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="files-section">
      <h3>Archivos</h3>
      <ul>
        <?php foreach(['Cronograma','Documentación','Código de sistema','Premio o distinción'] as $t): ?>
        <li>
          <label><?= $t; ?>:</label>
          <div class="file-container">
            <span><?= isset($fileMap[$t]) ? htmlspecialchars(basename($fileMap[$t])) : '—'; ?></span>
            <?php if(isset($fileMap[$t])): ?>
              <a href="<?= htmlspecialchars($fileMap[$t]); ?>" download><i class="fas fa-download"></i></a>
            <?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <!-- ===== Asignaturas / Calificaciones ===== -->
  <div class="project-section">
    <h3>Asignaturas (tu participación)</h3>
    <?php if(!$materiasAsesor): ?><p>No impartiste asignaturas en este proyecto.</p><?php endif; ?>

    <?php foreach($materiasAsesor as $m): ?>
      <div>
        <h4><?= htmlspecialchars($m['nombre_materia']); ?></h4>
        <table>
          <thead><tr><th>Alumno</th><th>Matrícula</th><th>Cuatr.</th><th>Maestro(a)</th><th>Calificación</th></tr></thead>
          <tbody>
            <?php foreach($integrantes as $i):
                    $key=$i['id_estudiante'].'_'.$m['id_materia'];
                    $cal=$evalMap[$key]??null; ?>
            <tr>
              <td><?= htmlspecialchars($i['nombre_completo']); ?></td>
              <td><?= htmlspecialchars($i['matricula']); ?></td>
              <td><?= htmlspecialchars($i['cuatrimestre']); ?></td>
              <td><?= htmlspecialchars($m['maestro_nombre']); ?></td>
              <td><?= $cal!==null ? htmlspecialchars($cal) : '—'; ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- ===== Comentario general + QR ===== -->
  <div class="qr-comment-section">
    <div class="comment-container">
      <label for="txtComentario">Comentario general</label>
      <textarea id="txtComentario" rows="4" readonly disabled><?= htmlspecialchars($proyecto['comentario_general'] ?? ''); ?></textarea>
    </div>
    <div class="qr-code-container">
      <h3>QR</h3>
      <img src="<?= $qrUri; ?>" alt="QR" class="qr-image">
    </div>
  </div>

  <div class="save-button-container">
    <button class="cancelar"
            onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_3.php'">
      Volver
    </button>
  </div>
</div>

<script>
  const BASE_URL = "<?= $baseURL; ?>";
</script>
<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_3_interactividad.js"></script>
<script>
function copiarCodigo(t){
  if(!t){alert('Sin enlace');return;}
  navigator.clipboard.writeText(t).then(()=>alert('Copiado'));
}
</script>
<?php
$content = ob_get_clean();
include __DIR__.'/../../../layouts/secundario.php';
