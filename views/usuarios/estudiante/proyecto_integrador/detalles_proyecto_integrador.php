<?php
/*********************************************************************
 *  VISTA ▸ Detalles del Proyecto Integrador (rol: Estudiante)
 *  – Sección avanzada (Código / QR / Links / Archivos / Materias) visible
 *    sólo cuando el proyecto está ACTIVO (3) o APROBADO (5)
 *  – Comentario de validación siempre en modo *solo lectura*
 *  – Alert dinámico según estado
 *********************************************************************/
session_start();

/*----------- baseURL & seguridad ----------------------------------*/
$isBuiltInServer = isset($_SERVER['SERVER_SOFTWARE']) &&
                   str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server');
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*----------- Conexión ---------------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';

/*----------- ID de proyecto ---------------------------------------*/
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) { echo "ID de proyecto inválido."; exit; }

/*------------------------------------------------------------
  1)  Datos principales + estado
  ------------------------------------------------------------*/
$stmt = $db->prepare("
  SELECT p.*,
         cp.nombre_categoria                           AS tipo_proyecto,
         CONCAT(u_lider.nombres,' ',u_lider.apellidos) AS lider_nombre,
         e_lider.matricula,
         e_lider.semestre                              AS cuatrimestre,
         c.nombre_carrera                              AS carrera,
         ep.estado                                     AS estado_txt
  FROM proyectos           p
  JOIN estudiantes         e_lider ON p.id_alumno_lider = e_lider.id_estudiante
  JOIN usuarios            u_lider ON u_lider.id_usuario = e_lider.id_estudiante
  JOIN carreras            c       ON c.id_carrera       = e_lider.id_carrera
  JOIN categorias_proyecto cp      ON cp.id_categoria    = p.id_categoria
  JOIN estado_proyectos    ep      ON ep.id_estado       = p.id_estado
  WHERE p.id_proyecto = :pid
  LIMIT 1
");
$stmt->execute([':pid'=>$proyecto_id]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$proyecto){ echo "Proyecto no encontrado."; exit; }

/*----------- Flags de estado --------------------------------------*/
$showAdvancedSection = in_array($proyecto['id_estado'], [3,5]);   // Activo / Aprobado
$showMateriasSection = $showAdvancedSection;                      // mismas reglas

$studentId = $_SESSION['id_usuario'];

/*------------------------------------------------------------
  2)  Asesor líder
  ------------------------------------------------------------*/
$stmtAs = $db->prepare("
   SELECT CONCAT(u.nombres,' ',u.apellidos) AS nombre
   FROM asesores a
   JOIN usuarios u ON u.id_usuario = a.id_asesor
   WHERE a.id_asesor = :id LIMIT 1
");
$stmtAs->execute([':id'=>$proyecto['id_asesor']]);
$asesor = $stmtAs->fetch(PDO::FETCH_ASSOC);

/*------------------------------------------------------------
  3)  Integrantes (líder + miembros)
  ------------------------------------------------------------*/
$stmtInt = $db->prepare("
    /* líder */
    SELECT e.id_estudiante,
           CONCAT(u.nombres,' ',u.apellidos) AS nombre_completo,
           e.matricula,
           e.semestre                        AS cuatrimestre,
           c.nombre_carrera                  AS carrera
    FROM estudiantes e
    JOIN usuarios    u ON u.id_usuario = e.id_estudiante
    JOIN carreras    c ON c.id_carrera = e.id_carrera
    WHERE e.id_estudiante = :lider
    UNION
    /* miembros */
    SELECT e2.id_estudiante,
           CONCAT(u2.nombres,' ',u2.apellidos),
           e2.matricula,
           e2.semestre,
           c2.nombre_carrera
    FROM estudiantes_proyectos ep
    JOIN estudiantes e2 ON e2.id_estudiante = ep.id_estudiante
    JOIN usuarios    u2 ON u2.id_usuario    = e2.id_estudiante
    JOIN carreras    c2 ON c2.id_carrera    = e2.id_carrera
    WHERE ep.id_proyecto = :p
");
$stmtInt->execute([':lider'=>$proyecto['id_alumno_lider'], ':p'=>$proyecto_id]);
$integrantes = $stmtInt->fetchAll(PDO::FETCH_ASSOC);

/*------------------------------------------------------------
  4)  Indicadores (catálogo -> texto)
  ------------------------------------------------------------*/
$indicadores = [
    'Compromiso con la responsabilidad social',
    'Equidad social y de género',
    'Inclusión',
    'Innovación social',
    'Interculturalidad',
    'Vanguardia',
    'Excelencia'
];

/*------------------------------------------------------------
  5)  Links & Archivos
  ------------------------------------------------------------*/
$enlaces  = [];  // subtipo => url
$archivos = [];  // subtipo => ['url'=>..,'tipo'=>..]
$stmtInfo = $db->prepare("
   SELECT ip.id_categoria, ip.url, ip.archivo, ca.tipo
   FROM info_proyecto ip
   JOIN categorias_archivos ca ON ca.id_categoria_archivo = ip.id_categoria
   WHERE ip.proyecto_id = :p
");
$stmtInfo->execute([':p'=>$proyecto_id]);
foreach($stmtInfo->fetchAll(PDO::FETCH_ASSOC) as $r){
   if($r['tipo']=='link'){
       $enlaces[$r['archivo']] = $r['url'];  // archivo guarda subtipo (‘Video / Portafolio’, etc.)
   }else{
       $archivos[$r['archivo']] = [
           'url'  => $r['url'],
           'tipo' => $r['tipo']
       ];
   }
}

/*------------------------------------------------------------
  6)  Materias y calificaciones SOLO del alumno log-in
  ------------------------------------------------------------*/
$materias = $calMap = [];
if($showMateriasSection){
    $stmtMat = $db->prepare("
       SELECT DISTINCT
              m.id_materia,
              m.nombre_materia,
              m.cuatrimestre
       FROM proyectos_materia pm
       JOIN materias         m ON m.id_materia = pm.id_materia
       WHERE pm.id_proyectos = :p
    ");
    $stmtMat->execute([':p'=>$proyecto_id]);
    $materias = $stmtMat->fetchAll(PDO::FETCH_ASSOC);

    /* calificaciones del alumno */
    $stmtCal = $db->prepare("
       SELECT id_materia, calificacion,
              CONCAT(u.nombres,' ',u.apellidos) AS maestro
       FROM evaluaciones ev
       JOIN asesores a ON a.id_asesor = ev.id_asesor
       JOIN usuarios u ON u.id_usuario = a.id_asesor
       WHERE ev.id_proyecto = :p AND ev.id_estudiante = :e
    ");
    $stmtCal->execute([':p'=>$proyecto_id, ':e'=>$studentId]);
    foreach($stmtCal->fetchAll(PDO::FETCH_ASSOC) as $c){
       $calMap[$c['id_materia']] = [
          'cal'=>$c['calificacion'],
          'maestro'=>$c['maestro']
       ];
    }
}

/*------------------------------------------------------------
  7)  QR del código
  ------------------------------------------------------------*/
require_once __DIR__ . '/../../../../vendor/autoload.php';
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
$dataUri = (new PngWriter)->write(
             QrCode::create($proyecto['codigo'] ?: 'SIN-CODIGO')
                   ->setSize(150)->setMargin(10)
           )->getDataUri();

/*------------------------------------------------------------
  8)  Alert bootstrap-like según estado
  ------------------------------------------------------------*/
$alertClass = $alertMsg = '';
switch($proyecto['id_estado']){
   case 1: $alertClass='warning'; $alertMsg='El proyecto está siendo revisado.'; break;
   case 2: $alertClass='danger';  $alertMsg='El proyecto no cuenta como proyecto integrador o estadía.'; break;
   case 3: $alertClass='success'; $alertMsg='El proyecto fue aceptado; puedes empezar a subir la información.'; break;
   case 4: $alertClass='danger';  $alertMsg='El proyecto fue reprobado.'; break;
   case 5: $alertClass='success'; $alertMsg='El proyecto está aprobado.'; break;
}

/*------------------------------------------------------------
  RENDER
  ------------------------------------------------------------*/
$title = "Detalles del Proyecto Integrador";
$additional_styles = [
   "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador_diseño.css"
];
ob_start();
?>
<div class="estudiante-dashboard">
  <div class="push-down"></div>

  <!-- Breadcrumb -->
  <div class="pagetitle">
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= $baseURL;?>/views/usuarios/estudiante/inicio.php">Inicio</a></li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item">Proyecto Integrador</li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item active">Detalles</li>
      </ol>
    </nav>
  </div>

  <!-- ALERT dinámico -->
  <div class="alert alert-<?= $alertClass;?>" role="alert">
    <?= htmlspecialchars($alertMsg); ?>
  </div>

  <!-- Datos generales -->
  <div class="project-section">
    <h3>Datos del proyecto</h3>
    <table>
      <thead>
        <tr><th>Nombre</th><th>Líder</th><th>Matrícula</th><th>Cuatrimestre</th>
            <th>Tipo</th><th>Asesor líder</th><th>Carrera</th><th>Ciclo</th></tr>
      </thead>
      <tbody>
        <tr>
          <td><?= htmlspecialchars($proyecto['nombre_proyecto']); ?></td>
          <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td>
          <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
          <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td>
          <td><?= htmlspecialchars($proyecto['tipo_proyecto']); ?></td>
          <td><?= htmlspecialchars($asesor['nombre'] ?? 'No asignado'); ?></td>
          <td><?= htmlspecialchars($proyecto['carrera']); ?></td>
          <td><?= htmlspecialchars($proyecto['anio'].'-'.$proyecto['periodo']); ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Integrantes -->
  <div class="project-section">
    <h3>Integrantes</h3>
    <table>
      <thead><tr><th>Nombre</th><th>Matrícula</th><th>Cuatr.</th><th>Carrera</th></tr></thead>
      <tbody>
      <?php foreach($integrantes as $i): ?>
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
    <h3>Descripción de proyecto</h3>
    <table class="description-table">
      <tr><th>Palabras clave</th><td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td></tr>
      <tr><th>Indicadores</th><td><?= htmlspecialchars(implode(', ', $indicadores)); ?></td></tr>
      <tr><th>Descripción</th><td><?= nl2br(htmlspecialchars($proyecto['descripcion'])); ?></td></tr>
      <tr><th>Justificación</th><td><?= nl2br(htmlspecialchars($proyecto['justificacion'])); ?></td></tr>
      <tr><th>Objetivos</th><td><?= nl2br(htmlspecialchars($proyecto['objetivos'])); ?></td></tr>
    </table>
  </div>

  

  <!-- Sección avanzada (código / links / archivos / QR) -->
  <?php if($showAdvancedSection): ?>

    <!-- Código y QR -->
    <div class="project-info">
      <div class="code-section">
        <h3>Código para compartir</h3>
        <div class="code-container">
          <span><?= htmlspecialchars($proyecto['codigo'] ?: 'SIN-CODIGO'); ?></span>
          <a href="#" onclick="copiarCodigo('<?= htmlspecialchars($proyecto['codigo'] ?? ''); ?>')"><i class="fas fa-copy"></i></a>
          <a target="_blank"
             href="https://api.whatsapp.com/send?text=Únete%20con%20este%20código:%20<?= urlencode($proyecto['codigo'] ?? ''); ?>"><i class="fas fa-share-alt"></i></a>
          <a href="mailto:?subject=Proyecto%20Integrador&body=Únete%20con%20este%20código:%20<?= urlencode($proyecto['codigo'] ?? ''); ?>"><i class="fas fa-envelope"></i></a>
        </div>
      </div>
      <div class="qr-section">
        <h3>QR:</h3>
        <img src="<?= $dataUri;?>" alt="QR" class="qr-image">
        <a href="<?= $baseURL;?>/handlers/usuarios/estudiante/proyecto_integrador/descargar_qr_manejador.php?proyecto_id=<?= $proyecto_id;?>"><i class="fas fa-download"></i></a>
      </div>
    </div>

    <!-- Links -->
    <div class="project-links">
      <div class="links-section">
        <h3>Links de proyecto</h3>
        <form method="POST" action="<?= $baseURL;?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_links_manejador.php">
          <input type="hidden" name="proyecto_id" value="<?= $proyecto_id;?>">
          <ul>
            <?php $tipos_links=['Video / Portafolio','Prototipo','Presentación','Reels','Código de sistema'];
              foreach($tipos_links as $tipo): $url=$enlaces[$tipo]??''; ?>
              <li>
                <label><?= $tipo;?>:</label>
                <input type="url" name="links[<?= $tipo;?>]" value="<?= htmlspecialchars($url);?>" placeholder="https://...">
                <?php if($url): ?>
                  <a href="<?= $baseURL;?>/handlers/usuarios/estudiante/proyecto_integrador/eliminar_link_manejador.php?proyecto_id=<?= $proyecto_id;?>&tipo=<?= urlencode($tipo);?>" onclick="return confirm('¿Eliminar enlace?');"><i class="fas fa-trash-alt"></i></a>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
          <button type="submit">Guardar enlaces</button>
        </form>
      </div>
    </div>

    <!-- Archivos -->
    <div class="files-section">
      <h3>Archivos solicitados</h3>
      <form method="POST" enctype="multipart/form-data" action="<?= $baseURL;?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_archivos_manejador.php">
        <input type="hidden" name="proyecto_id" value="<?= $proyecto_id;?>">
        <ul>
          <?php $tipos_arch=['Cronograma','Documentación','Premio o distinción'];
            foreach($tipos_arch as $t):
              $file=$archivos[$t]??null; ?>
            <li>
              <label><?= $t;?>:</label>
              <div class="file-item">
              <?php if($file): ?>
                <span><?= $t;?> (<?= htmlspecialchars($file['tipo']);?>)</span>
                <a href="<?= htmlspecialchars($file['url']);?>" download><i class="fas fa-download"></i></a>
                <a href="<?= $baseURL;?>/handlers/usuarios/estudiante/proyecto_integrador/eliminar_archivo_manejador.php?proyecto_id=<?= $proyecto_id;?>&tipo=<?= urlencode($t);?>"><i class="fas fa-trash-alt"></i></a>
              <?php else: ?>
                <input type="file" name="archivos[<?= $t;?>]">
              <?php endif;?>
              </div>
            </li>
          <?php endforeach;?>
        </ul>
        <button type="submit">Subir archivos</button>
      </form>
    </div>

    <!-- Materias / Calificaciones -->
    <?php if($showMateriasSection): ?>
    <div class="project-section">
      <h3>Asignaturas</h3>
      <?php if(!$materias): ?>
        <p>No tienes asignaturas asociadas a este proyecto.</p>
      <?php endif; ?>
      <?php foreach($materias as $m):
              $calInfo = $calMap[$m['id_materia']] ?? null; ?>
        <div>
          <h4><?= htmlspecialchars($m['nombre_materia']);?></h4>
          <table>
            <thead><tr><th>Materia</th><th>Maestro(a)</th><th>Calificación</th></tr></thead>
            <tbody>
              <tr>
                <td><?= htmlspecialchars($m['nombre_materia']);?></td>
                <td><?= htmlspecialchars($calInfo['maestro'] ?? '—'); ?></td>
                <td><?= $calInfo ? htmlspecialchars($calInfo['cal']) : '—'; ?></td>
              </tr>
            </tbody>
          </table>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  <?php endif; ?><!-- /showAdvancedSection -->

  <!-- Comentario de validación (si existe, estados 2 ó 3) -->
  <?php if(in_array($proyecto['id_estado'], [2,3])): ?>
    <div class="project-section">
      <h3>Comentario de validación</h3>
      <?php if(trim($proyecto['comentario_validacion'])): ?>
        <p><?= nl2br(htmlspecialchars($proyecto['comentario_validacion'])); ?></p>
      <?php else: ?>
        <p class="no-comment">Sin comentarios de validación registrados.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  
  <!-- Botón regresar -->
  <div class="save-button-container">
    <button class="save-button"
            onclick="window.location.href='<?= $baseURL;?>/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php'">
      Volver
    </button>
  </div>
</div>

<script>
  const BASE_URL = "<?= $baseURL;?>";
  /* Sólo necesitamos la util de copiar */
  function copiarCodigo(c){
      if(!c){alert("Sin código");return;}
      navigator.clipboard.writeText(c).then(()=>alert("Copiado"));
  }
</script>
<script src="<?= $baseURL;?>/public/js/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__.'/../../../layouts/secundario.php';
