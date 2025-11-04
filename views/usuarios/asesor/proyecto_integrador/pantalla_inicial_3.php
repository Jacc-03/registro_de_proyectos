<?php
/*********************************************************************
 *  VISTA 3 – Lista de proyectos FINALIZADOS (Aprobados / Reprobados)
 *            • Visible a asesor líder y asesores colaboradores
 *            • Solo lectura
 *********************************************************************/
session_start();

/*----------- baseURL & rol ----------------------------------------*/
$isBuiltInServer = isset($_SERVER['SERVER_SOFTWARE']) &&
                   str_contains($_SERVER['SERVER_SOFTWARE'],'Development Server');
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

require_once __DIR__ . '/../../../../config/db.php';

$idAsesor = $_SESSION['id_usuario'];

/* 1) Proyectos cerrados (4-Reprobado | 5-Aprobado) donde el asesor
      fue líder o figura en la tabla asesores_proyectos              */
$sql = "
  SELECT DISTINCT
         p.id_proyecto,
         p.nombre_proyecto,
         CONCAT(u.nombres,' ',u.apellidos) AS lider_nombre,
         e.semestre                        AS cuatrimestre,
         c.nombre_carrera                  AS carrera,
         CONCAT(p.ciclo_escolar,'-',p.periodo)      AS ciclo_escolar,
         p.id_estado
  FROM   proyectos p
  JOIN   estudiantes e            ON e.id_estudiante = p.id_alumno_lider
  JOIN   usuarios    u            ON u.id_usuario    = e.id_estudiante
  JOIN   carreras    c            ON c.id_carrera    = e.id_carrera
  LEFT JOIN asesores_proyectos ap ON ap.id_proyecto  = p.id_proyecto
  WHERE  p.id_estado IN (4,5)          /* cerrados   */
    AND (p.id_asesor = :asesor         /* líder      */
         OR ap.id_asesor = :asesor)    /* colaborador*/
  ORDER BY p.ciclo_escolar DESC, p.periodo DESC, p.nombre_proyecto
";
$stmt = $db->prepare($sql);
$stmt->execute([':asesor'=>$idAsesor]);
$proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*----------- Render ------------------------------------------------*/
$title = "Histórico de Proyectos";
$additional_styles = [
  "$baseURL/public/css/usuarios/asesor/proyecto_integrador/pantalla_inicial_diseño-3.css"
];
ob_start();
?>
<div class="estudiante-dashboard">
  <div class="push-down"></div>

  <div class="pagetitle">
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item">
          <a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a>
        </li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item">Histórico de Proyectos</li>
      </ol>
    </nav>
  </div>

  <div class="project-section">
    <h3>Proyectos finalizados (Aprobados / Reprobados)</h3>

    <div class="project-table">
      <table>
        <thead>
          <tr>
            <th>Nombre</th>
            <th>Líder</th>
            <th>Cuatr.</th>
            <th>Carrera</th>
            <th>Ciclo</th>
            <th>Estado</th>
            <th>Detalles</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$proyectos): ?>
          <tr><td colspan="7">No hay proyectos finalizados donde participes.</td></tr>
        <?php endif; ?>

        <?php foreach ($proyectos as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['nombre_proyecto']); ?></td>
            <td><?= htmlspecialchars($p['lider_nombre']); ?></td>
            <td><?= htmlspecialchars($p['cuatrimestre']); ?></td>
            <td><?= htmlspecialchars($p['carrera']); ?></td>
            <td><?= htmlspecialchars($p['ciclo_escolar']); ?></td>
            <td class="<?= $p['id_estado']==5?'aprobado':'reprobado'; ?>">
                <?= $p['id_estado']==5 ? 'Aprobado' : 'Reprobado'; ?>
            </td>
            <td class="acciones">
              <a class="view-icon"
                 href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_3.php?id=<?= $p['id_proyecto']; ?>">
                 <i class="fas fa-eye"></i>
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
  const BASE_URL = "<?= $baseURL; ?>";
</script>
<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/pantalla_inicial_3_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__.'/../../../layouts/secundario.php';
