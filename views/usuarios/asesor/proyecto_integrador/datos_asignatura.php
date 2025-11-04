<?php
/********************************************************************
 *  VISTA – Datos de asignaturas  (Asesor)
 ********************************************************************/
session_start();

/*----------- baseURL & seguridad ------------------------------*/
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    str_contains($_SERVER['SERVER_SOFTWARE'], 'Development Server')
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 2) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

/*----------- ID de proyecto (GET) -----------------------------*/
$proyecto_id = isset($_GET['proyecto']) ? intval($_GET['proyecto']) : 0;
if ($proyecto_id <= 0) {
    echo "ID de proyecto inválido.";
    exit;
}

/*----------- Planes de estudio --------------------------------*/
require_once __DIR__ . '/../../../../config/db.php';
$planes = $db->query("
    SELECT id_plan_estudios AS id, nombre_plan
    FROM plan_estudios
    ORDER BY nombre_plan
")->fetchAll(PDO::FETCH_ASSOC);

/*----------- Render -------------------------------------------*/
$title = "Datos de Asignaturas";
$additional_styles = [
    "$baseURL/public/css/usuarios/asesor/proyecto_integrador/datos_asignatura_diseño.css"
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
        <li class="breadcrumb-item">Proyecto Integrador</li>
        <li class="breadcrumb-item"><span>/</span></li>
        <li class="breadcrumb-item active">Datos de asignaturas</li>
      </ol>
    </nav>
  </div>

  <div class="datos-asignatura-container">
    <div class="datos-form-header">
      <h2>Datos de asignaturas</h2>
      <div class="datos-progress-container">
        <span>80%</span>
        <div class="datos-progress-bar"><div class="datos-progress" style="width: 80%;"></div></div>
        <p>Progreso</p>
      </div>
    </div>

    <form id="datos-asignatura-form">
      <!-- FILA 1 : Plan & Cuatrimestre -->
      <div class="form-row">
        <div class="form-group">
          <label for="plan_estudio">Mapa curricular</label>
          <select id="plan_estudio" name="plan_estudio" required>
            <option value="">Seleccione un plan</option>
            <?php foreach ($planes as $p): ?>
              <option value="<?= $p['id']; ?>"><?= htmlspecialchars($p['nombre_plan']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="cuatrimestre">Cuatrimestre</label>
          <select id="cuatrimestre" name="cuatrimestre" disabled required>
            <option value="">Seleccione un cuatrimestre</option>
          </select>
        </div>
      </div>

      <!-- FILA 2 : Profesor & Asignatura -->
      <div class="form-row">
        <div class="form-group">
          <label for="profesor">Profesor</label>
          <select id="profesor" name="profesor" disabled required>
            <option value="">Seleccione un profesor</option>
          </select>
        </div>

        <div class="form-group">
          <label for="asignatura">Asignatura</label>
          <select id="asignatura" name="asignatura" disabled required>
            <option value="">Seleccione una asignatura</option>
          </select>
        </div>
      </div>

      <div class="button-row">
        <button type="button" class="agregar-btn" id="btnAgregar" disabled>Agregar</button>
      </div>
    </form>

    <!-- Tabla de resultados -->
    <div class="materias-relacionadas">
      <h3>Asignaturas relacionadas</h3>
      <table id="asignaturas-table">
        <thead>
          <tr>
            <th>Asignatura</th>
            <th>Cuatrimestre</th>
            <th>Profesor</th>
            <th>Cargo</th>
            <th>Tipo de asesor</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <div class="button-row" style="margin-top:20px;">
      <button type="button" class="guardar-btn" id="btnGuardar">Guardar</button>
    </div>
  </div>
</div>

<script>
  const BASE_URL   = "<?= $baseURL; ?>";
  const PROJECT_ID = <?= $proyecto_id; ?>;
</script>
<script src="<?= $baseURL; ?>/public/js/usuarios/asesor/proyecto_integrador/datos_asignatura_interactividad.js"></script>
<?php
$content = ob_get_clean();
include __DIR__.'/../../../layouts/secundario.php';
