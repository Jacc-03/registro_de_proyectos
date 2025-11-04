<?php
/*********************************************************************
 *  VISTA 2 – Detalles del Proyecto Integrador (edición / calificaciones)
 *  – El comentario general solo es editable por el asesor líder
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

/*----------- Conexión a la BD -------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';

/*----------- ID de proyecto ---------------------------------------*/
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) { echo "ID de proyecto inválido."; exit; }

/*------------------------------------------------------------
  1)  Datos principales del proyecto
  ------------------------------------------------------------*/
$stmt = $db->prepare("
    SELECT  p.*,
            cp.nombre_categoria                           AS tipo_proyecto,
            CONCAT(u_lider.nombres,' ',u_lider.apellidos) AS lider_nombre,
            e_lider.matricula,
            e_lider.semestre                              AS cuatrimestre,
            c.nombre_carrera                              AS carrera
    FROM   proyectos           p
    JOIN   estudiantes         e_lider  ON p.id_alumno_lider = e_lider.id_estudiante
    JOIN   usuarios            u_lider  ON u_lider.id_usuario = e_lider.id_estudiante
    JOIN   carreras            c        ON c.id_carrera       = e_lider.id_carrera
    JOIN   categorias_proyecto cp       ON cp.id_categoria    = p.id_categoria
    WHERE  p.id_proyecto = :pid
    LIMIT  1
");
$stmt->execute([':pid' => $proyecto_id]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$proyecto) { echo "Proyecto no encontrado."; exit; }

$idAsesor = $_SESSION['id_usuario'];
$isLeader = ($idAsesor == $proyecto['id_asesor']);

/*------------------------------------------------------------
  2)  Nombre completo del asesor líder
  ------------------------------------------------------------*/
$stmtAsesor = $db->prepare("
    SELECT CONCAT(u.nombres,' ',u.apellidos) AS nombre
    FROM   asesores a
    JOIN   usuarios u ON u.id_usuario = a.id_asesor
    WHERE  a.id_asesor = :id
    LIMIT 1
");
$stmtAsesor->execute([':id' => $proyecto['id_asesor']]);
$asesorLider = $stmtAsesor->fetch(PDO::FETCH_ASSOC) ?: ['nombre' => '—'];

/*------------------------------------------------------------
  3)  Integrantes (líder + miembros)
  ------------------------------------------------------------*/
$stmtInt = $db->prepare("
    /* líder */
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
    /* resto */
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
$stmtInt->execute([':lider' => $proyecto['id_alumno_lider'], ':pid' => $proyecto_id]);
$integrantes = $stmtInt->fetchAll(PDO::FETCH_ASSOC);

/*------------------------------------------------------------
  4)  Indicadores → texto
  ------------------------------------------------------------*/
$indicadoresTexto = '—';
$ids = array_filter(array_map('intval', explode(',', $proyecto['indicadores_proyecto'])));
if ($ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmtInd = $db->prepare("SELECT nombre FROM indicadores WHERE id IN ($ph)");
    $stmtInd->execute($ids);
    $indicadoresTexto = implode(', ', $stmtInd->fetchAll(PDO::FETCH_COLUMN));
}

/*------------------------------------------------------------
  5)  Links y archivos adjuntos
  ------------------------------------------------------------*/
$stmtInfo = $db->prepare("SELECT id_categoria, url, archivo FROM info_proyecto WHERE proyecto_id = :p");
$stmtInfo->execute([':p' => $proyecto_id]);
$linkMap = $fileMap = [];
foreach ($stmtInfo->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if ($row['id_categoria'] == 5) {            // links
        $linkMap[$row['archivo']] = $row['url'];
    } else {                                    // archivos
        $fileMap[$row['archivo']] = $row['url'];
    }
}

/*------------------------------------------------------------
  6)  Materias del asesor log-in en este proyecto
  ------------------------------------------------------------*/
$stmtMat = $db->prepare("
    SELECT DISTINCT
           m.id_materia,
           m.nombre_materia,
           m.cuatrimestre,
           CONCAT(u.nombres,' ',u.apellidos) AS maestro_nombre
    FROM   proyectos_materia pm
    JOIN   materias          m  ON m.id_materia = pm.id_materia
    JOIN   asesores_materias am ON am.id_materia = m.id_materia
    JOIN   asesores          a  ON a.id_asesor   = am.id_asesor
    JOIN   asesores_proyectos ap ON ap.id_asesor = a.id_asesor
                                   AND ap.id_proyecto = pm.id_proyectos
    JOIN   usuarios          u   ON u.id_usuario = a.id_asesor
    WHERE  pm.id_proyectos = :p
      AND  a.id_asesor     = :as
");
$stmtMat->execute([':p' => $proyecto_id, ':as' => $idAsesor]);
$materiasAsesor = $stmtMat->fetchAll(PDO::FETCH_ASSOC);

/*------------------------------------------------------------
  7)  Calificaciones anteriores de este asesor
  ------------------------------------------------------------*/
$stmtEval = $db->prepare("
    SELECT id_estudiante, id_materia, calificacion
    FROM   evaluaciones
    WHERE  id_proyecto = :p AND id_asesor = :a
");
$stmtEval->execute([':p' => $proyecto_id, ':a' => $idAsesor]);
$evalMap = [];
foreach ($stmtEval->fetchAll(PDO::FETCH_ASSOC) as $e) {
    $evalMap[$e['id_estudiante'].'_'.$e['id_materia']] = $e['calificacion'];
}

/*------------------------------------------------------------
  8)  Código QR del proyecto
  ------------------------------------------------------------*/
require_once __DIR__.'/../../../../vendor/autoload.php';
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

$qrUri = (new PngWriter())->write(
            QrCode::create($proyecto['codigo'] ?: 'SIN-CODIGO')
                  ->setSize(150)->setMargin(10)
         )->getDataUri();

/*------------------------------------------------------------
  RENDER
  ------------------------------------------------------------*/
$title = "Detalles del Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_diseño-2.css"
];
ob_start();
?>
<div class="estudiante-dashboard">
  <div class="push-down"></div>

  <!-- Breadcrumb -->
  <div class="pagetitle">
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a></li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item">Proyecto Integrador</li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item active">Detalles</li>
      </ol>
    </nav>
  </div>

  <!-- Datos generales -->
  <div class="project-section">
    <h3>Datos del proyecto</h3>
    <table>
      <tr><th>Nombre</th>         <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td></tr>
      <tr><th>Líder</th>          <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td></tr>
      <tr><th>Cuatrimestre</th>   <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td></tr>
      <tr><th>Tipo</th>           <td><?= htmlspecialchars($proyecto['tipo_proyecto']); ?></td></tr>
      <tr><th>Asesor líder</th>   <td><?= htmlspecialchars($asesorLider['nombre']); ?></td></tr>
      <tr><th>Carrera</th>        <td><?= htmlspecialchars($proyecto['carrera']); ?></td></tr>
      <tr><th>Ciclo</th>          <td><?= htmlspecialchars($proyecto['anio'].'-'.$proyecto['periodo']); ?></td></tr>
      <tr><th>Matrícula líder</th><td><?= htmlspecialchars($proyecto['matricula']); ?></td></tr>
    </table>
  </div>

  <!-- Integrantes -->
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

  <!-- Descripción -->
  <div class="project-section">
    <h3>Descripción</h3>
    <table class="description-table">
      <tr><th>Palabras clave</th><td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td></tr>
      <tr><th>Indicadores</th>   <td><?= htmlspecialchars($indicadoresTexto); ?></td></tr>
      <tr><th>Descripción</th>   <td><?= nl2br(htmlspecialchars($proyecto['descripcion'])); ?></td></tr>
      <tr><th>Justificación</th> <td><?= nl2br(htmlspecialchars($proyecto['justificacion'])); ?></td></tr>
      <tr><th>Objetivos</th>     <td><?= nl2br(htmlspecialchars($proyecto['objetivos'])); ?></td></tr>
    </table>
  </div>

  <!-- Links y Archivos -->
  <div class="project-links">
    <div class="links-section">
      <h3>Links</h3>
      <ul>
        <?php foreach (['Video / Portafolio','Prototipo','Presentación','Reels'] as $t): ?>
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
        <?php foreach (['Cronograma','Documentación','Código de sistema','Premio o distinción'] as $t): ?>
        <li>
          <label><?= $t; ?>:</label>
          <div class="file-container">
            <span><?= isset($fileMap[$t]) ? htmlspecialchars(basename($fileMap[$t])) : '—'; ?></span>
            <?php if (isset($fileMap[$t])): ?>
              <a href="<?= htmlspecialchars($fileMap[$t]); ?>" download><i class="fas fa-download"></i></a>
            <?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <!-- Asignaturas / Calificaciones -->
  <div class="project-section">
    <h3>Asignaturas</h3>
    <?php if (!$materiasAsesor): ?>
      <p>No tienes asignaturas asociadas a este proyecto.</p>
    <?php endif; ?>

    <?php foreach ($materiasAsesor as $m): ?>
      <div>
        <h4><?= htmlspecialchars($m['nombre_materia']); ?></h4>
        <table>
          <thead>
            <tr><th>Alumno</th><th>Matrícula</th><th>Cuatr.</th><th>Maestro(a)</th><th>Calificación</th></tr>
          </thead>
          <tbody>
          <?php foreach ($integrantes as $i):
                $k   = $i['id_estudiante'].'_'.$m['id_materia'];
                $cal = $evalMap[$k] ?? null; ?>
            <tr>
              <td><?= htmlspecialchars($i['nombre_completo']); ?></td>
              <td><?= htmlspecialchars($i['matricula']); ?></td>
              <td><?= htmlspecialchars($i['cuatrimestre']); ?></td>
              <td><?= htmlspecialchars($m['maestro_nombre']); ?></td>
              <td>
                <?= $cal !== null ? htmlspecialchars($cal) : '—'; ?>
                <a class="add-icon" title="Editar calificación"
                   href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/asignar_calificacion.php
?proyecto=<?= $proyecto_id; ?>&estudiante=<?= $i['id_estudiante']; ?>&materia=<?= $m['id_materia']; ?>&return=<?= urlencode($_SERVER['REQUEST_URI']); ?>">
                  <i class="fas fa-edit"></i>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Comentario general + QR -->
  <div class="qr-comment-section">
    <div class="comment-container">
      <label for="txtComentario">Comentario general</label>
      <textarea id="txtComentario" rows="4"
                <?= $isLeader ? '' : 'readonly disabled'; ?>
                placeholder="Escribe un comentario…"><?= htmlspecialchars($proyecto['comentario_general'] ?? ''); ?></textarea>
      <?php if ($isLeader): ?>
        <button id="btn-save-comment" class="guardar">Guardar comentario</button>
      <?php endif; ?>
    </div>
    <div class="qr-code-container">
      <h3>QR</h3>
      <img src="<?= $qrUri; ?>" alt="QR" class="qr-image">
    </div>
  </div>

  <!-- Botones inferiores -->
  <div class="save-button-container">
    <?php if ($isLeader): ?>
      <button id="btn-finalizar" class="cancelar">Finalizar</button>
    <?php endif; ?>
    <button class="cancelar"
            onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/pantalla_inicial_2.php'">
      Volver
    </button>
  </div>
</div>

<!-- Modal Finalizar (solo líder) -->
<?php if ($isLeader): ?>
<div id="modalFinalizar" class="modal-finalizar">
  <div class="modal-finalizar-content">
    <span id="modalClose" class="close-btn">&times;</span>
    <h2>Finalizar proyecto</h2>
    <p>Selecciona la opción correspondiente:</p>
    <div class="modal-finalizar-btns">
      <button id="btn-aprobar"  class="modal-ok">Aprobar</button>
      <button id="btn-reprobar" class="modal-cancel">Reprobar</button>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
  const BASE_URL    = "<?= $baseURL; ?>";
  const PROYECTO_ID = <?= $proyecto_id; ?>;
  const IS_LEADER   = <?= $isLeader ? 'true' : 'false'; ?>;
</script>
<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_2_interactividad.js"></script>
<script>
function copiarCodigo(t){
  if(!t){ alert("No hay enlace para copiar"); return; }
  navigator.clipboard.writeText(t).then(()=>alert("Copiado"));
}
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
