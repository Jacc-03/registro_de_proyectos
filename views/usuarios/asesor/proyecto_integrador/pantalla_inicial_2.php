<?php
/*********************************************************************
 *  VISTA: Lista de Proyectos Activos (Asesor) – sin cambios visibles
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

/*----------- BD ----------------------------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';
$idAsesor = $_SESSION['id_usuario'];

/* ¿Líder o colaborador? */
$infoAsesor = $db->prepare("SELECT id_lider FROM asesores WHERE id_asesor = :id LIMIT 1");
$infoAsesor->execute([':id' => $idAsesor]);
$isLeader   = ($infoAsesor->fetchColumn() == 1);

/* Proyectos ACTIVO (id_estado = 3) */
$sql = "
  SELECT DISTINCT
      p.id_proyecto,
      p.nombre_proyecto,
      CONCAT(u_lider.nombres,' ',u_lider.apellidos) AS lider_nombre,
      e_lider.semestre                              AS cuatrimestre,
      c.nombre_carrera                              AS carrera,
      CONCAT<p['ciclo_escolar']>         AS ciclo_escolar,
      e_lider.matricula
  FROM proyectos p
  INNER JOIN estudiantes e_lider ON p.id_alumno_lider = e_lider.id_estudiante
  INNER JOIN usuarios   u_lider ON e_lider.id_estudiante = u_lider.id_usuario
  INNER JOIN carreras   c       ON e_lider.id_carrera    = c.id_carrera
  LEFT  JOIN asesores   a_lead  ON p.id_asesor = a_lead.id_asesor
  LEFT  JOIN asesores_proyectos ap ON ap.id_proyecto = p.id_proyecto
  WHERE p.id_estado = 3
    AND (a_lead.id_asesor = :id OR ap.id_asesor = :id)
  ORDER BY p.id_proyecto DESC
";
$stmt = $db->prepare($sql);
$stmt->execute([':id' => $idAsesor]);
$proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*----------- Render ------------------------------------------------*/
$title = "Lista de Proyectos Activos";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_integrador/pantalla_inicial_diseño-2.css"
];
ob_start();
?>
<div class="asesor-dashboard">
  <div class="push-down"></div>

  <div class="pagetitle">
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= $baseURL; ?>/views/usuarios/asesor/inicio.php">Inicio</a></li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item active">Proyectos activos</li>
      </ol>
    </nav>
  </div>

  <div class="project-section">
    <div class="project-table">
      <h3>Proyectos activos asignados</h3>
      <table>
        <thead>
          <tr>
            <th>Nombre del proyecto</th>
            <th>Líder de proyecto</th>
            <th>Cuatrimestre</th>
            <th>Carrera</th>
            <th>Ciclo escolar</th>
            <th>Matrícula</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($proyectos): ?>
          <?php foreach ($proyectos as $p): ?>
          <tr>
            <td><?= htmlspecialchars($p['nombre_proyecto']); ?></td>
            <td><?= htmlspecialchars($p['lider_nombre']);   ?></td>
            <td><?= htmlspecialchars($p['cuatrimestre']);   ?></td>
            <td><?= htmlspecialchars($p['carrera']);        ?></td>
            <td><?= htmlspecialchars($p['ciclo_escolar']);  ?></td>
            <td><?= htmlspecialchars($p['matricula']);      ?></td>
            <td class="action-cell">
              <a class="view-icon" title="Detalles"
                 href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/detalles_proyecto_integrador_2.php?id=<?= $p['id_proyecto']; ?>">
                <i class="fas fa-eye"></i>
              </a>
              <?php if ($isLeader): ?>
              <a class="add-icon" title="Agregar asignatura"
                 href="<?= $baseURL; ?>/views/usuarios/asesor/proyecto_integrador/datos_asignatura.php?proyecto=<?= $p['id_proyecto']; ?>">
                <i class="fas fa-file-medical"></i>
              </a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="7">No hay proyectos activos para mostrar.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/pantalla_inicial_2_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
