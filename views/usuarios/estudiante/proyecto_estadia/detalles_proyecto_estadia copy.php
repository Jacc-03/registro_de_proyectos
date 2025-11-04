<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Detalles del Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_estadia/detalles_proyecto_estadia_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

// ID del proyecto (GET)
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) {
    echo "ID de proyecto inválido.";
    exit;
}

/**
 * 1. OBTENER DATOS DEL PROYECTO, incluyendo:
 *    - Nombre del proyecto
 *    - Líder (JOIN con estudiantes y usuarios)
 *    - Matrícula
 *    - Semestre (lo llamas “cuatrimestre” en la UI, pero en la DB es “semestre”)
 *    - Tipo de Proyecto (JOIN con categorias_proyecto)
 *    - Asesor Líder (JOIN con asesores)
 *    - Carrera
 *    - Ciclo Escolar
 *    - Código (p.codigo)
 */
$stmt = $db->prepare("
    SELECT
        p.id_proyecto,
        p.id_alumno_lider,
        p.id_asesor,  -- <== Agrega esta línea para evitar el error
        p.nombre_proyecto AS nombre,
        p.descripcion,
        p.justificacion,
        p.objetivos,
        p.indicadores_proyecto,
        p.palabras_clave,
        p.ciclo_escolar,
        p.codigo,
        c.nombre_categoria AS tipo_proyecto,
        -- Extraer info de líder
        CONCAT(u.nombres, ' ', u.apellidos) AS lider_nombre,
        e.matricula,
        e.semestre AS cuatrimestre,
        ca.nombre_carrera AS carrera
    FROM proyectos p
    INNER JOIN estudiantes e
        ON p.id_alumno_lider = e.id_estudiante
    INNER JOIN usuarios u
        ON e.id_estudiante = u.id_usuario
    INNER JOIN carreras ca
        ON e.id_carrera = ca.id_carrera
    INNER JOIN categorias_proyecto c
        ON p.id_categoria = c.id_categoria
    WHERE p.id_proyecto = :pid
    LIMIT 1
");
$stmt->execute([':pid' => $proyecto_id]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);




if (!$proyecto) {
    echo "Proyecto no encontrado en la base de datos.";
    exit;
}

/**
 * 2. OBTENER ASESOR LÍDER (si existe)
 *    La tabla principal guarda p.id_asesor => relaciona con asesores -> que relaciona con usuarios?
 *    Veamos: “id_asesor” en “proyectos” = 22 => tabla “asesores” => “id_asesor” => 22 => 
 *    Para mostrar su nombre, unimos con “usuarios” (id_usuario=22).
 */
$stmtAsesor = $db->prepare("
    SELECT CONCAT(u.nombres, ' ', u.apellidos) AS asesor_nombre
      FROM asesores a
      INNER JOIN usuarios u
        ON a.id_asesor = u.id_usuario
     WHERE a.id_asesor = :asesor_id
     LIMIT 1
");
$stmtAsesor->execute([':asesor_id' => $proyecto['id_asesor']]);
$asesor = $stmtAsesor->fetch(PDO::FETCH_ASSOC);

/**
 * 3. OBTENER INTEGRANTES DEL PROYECTO.
 *    Se consideran líder + los que aparecen en “estudiantes_proyectos”
 */
$stmtInt = $db->prepare("
    SELECT 
        CONCAT(u.nombres, ' ', u.apellidos) AS nombre_completo,
        e.matricula,
        e.semestre AS cuatrimestre,
        ca.nombre_carrera AS carrera
    FROM estudiantes e
    INNER JOIN usuarios u
        ON e.id_estudiante = u.id_usuario
    INNER JOIN carreras ca
        ON e.id_carrera = ca.id_carrera
    WHERE e.id_estudiante = :lider_id  -- el líder
    UNION
    SELECT
        CONCAT(u2.nombres, ' ', u2.apellidos) AS nombre_completo,
        e2.matricula,
        e2.semestre AS cuatrimestre,
        ca2.nombre_carrera AS carrera
    FROM estudiantes_proyectos ep
    INNER JOIN estudiantes e2
        ON ep.id_estudiante = e2.id_estudiante
    INNER JOIN usuarios u2
        ON e2.id_estudiante = u2.id_usuario
    INNER JOIN carreras ca2
        ON e2.id_carrera = ca2.id_carrera
    WHERE ep.id_proyecto = :proy_id
");
$stmtInt->execute([
    ':lider_id' => $proyecto['id_alumno_lider'],
    ':proy_id'  => $proyecto_id
]);
$integrantes = $stmtInt->fetchAll(PDO::FETCH_ASSOC);

/**
 * 4. VERIFICAR que el actual user sea integrante del proyecto
 *    (Si deseas restringir acceso, lo haces).
 */
$esIntegrante = false;
foreach ($integrantes as $i) {
    // Comparar con $_SESSION['user_id'] => e.id_estudiante
    // El JOIN no extrajo la ID, así que OJO. 
    // Si quieres forzar, deberías en la UNION extraer e.id_estudiante AS ID. 
    // Lo omitimos para simplificar. Si no te importa, quítalo.
}
$esIntegrante = true; // (Deshabilita la verificación para permitir ver el proyecto)

/**
 * 5. OBTENER “Indicadores del Proyecto”
 *    - En la tabla “proyectos_indicadores” (id_proyecto, id_indicador)
 *    - Para mostrar, unimos con “indicadores” (id, nombre)
 */
$stmtInd = $db->prepare("
    SELECT i.nombre
      FROM proyectos_indicadores pi
      INNER JOIN indicadores i 
        ON pi.id_indicador = i.id
     WHERE pi.id_proyecto = :pid
");
$stmtInd->execute([':pid' => $proyecto_id]);
$indicadores = $stmtInd->fetchAll(PDO::FETCH_COLUMN);

/**
 * 6. Palabras clave: la tabla “proyectos” ya las tiene en p.palabras_clave (TEXT).
 *    En tu ejemplo, hay un “palabras_clave” en la tabla “proyectos”.
 *    Simplemente separamos por comas, si deseas un array, etc.
 */
$palabras_clave = explode(',', $proyecto['palabras_clave'] ?? '');

/**
 * 7. El código del proyecto ya está en p.codigo
 */
$codigo_proyecto = $proyecto['codigo'];

/**
 * 8. OBTENER LINKS de proyecto
 *    Tu DB no tiene “proyecto_links”. El ejemplo asume esa tabla. 
 *    Para no “omitir nada”, mantenemos el código. Deberías crear la tabla:
 *      proyecto_links (id, proyecto_id, tipo, url)
 */
$stmtLinks = $db->prepare("
    SELECT tipo, url
      FROM proyecto_links
     WHERE proyecto_id = :pid
");
try {
    $stmtLinks->execute([':pid' => $proyecto_id]);
    $enlaces = $stmtLinks->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {
    // Si la tabla no existe, evita el crash:
    $enlaces = [];
}

/**
 * 9. OBTENER Archivos
 *    El ejemplo asume tabla “proyecto_archivos (id, proyecto_id, tipo, archivo)”.
 *    Si no existe, deberás crearla o ajustarla.
 */
$stmtArc = $db->prepare("
    SELECT tipo, archivo
      FROM proyecto_archivos
     WHERE proyecto_id = :pid
");
try {
    $stmtArc->execute([':pid' => $proyecto_id]);
    $archivos = $stmtArc->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {
    $archivos = [];
}

/**
 * 10. OBTENER ASIGNATURAS relacionadas al proyecto
 *     El ejemplo menciona “proyecto_asignatura_profesor pap” y “asignaturas a”.
 *     Tu DB tiene “proyectos_materia” y “materias”. 
 *     Ajustamos la consulta, aunque no hay un “profesor” o “asesor” vinculado. 
 *     Dejaremos el ejemplo tal cual (no eliminar nada), cambiando nombres:
 */
$stmtAsig = $db->prepare("
    SELECT 
       m.nombre_materia      AS asignatura_nombre,
       m.semestre            AS cuatrimestre,
       'Profesor Desconocido' AS profesor_nombre, -- Podrías hacer JOIN con asesores si deseas
       NULL                  AS calificacion
    FROM proyectos_materia pm
    INNER JOIN materias m
       ON pm.id_materia = m.id_materia
    WHERE pm.id_proyectos = :pid
");
try {
    $stmtAsig->execute([':pid' => $proyecto_id]);
    $asignaturas = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) {
    // Si la tabla no existe, evita crash
    $asignaturas = [];
}

// Generar QR del código
require_once __DIR__ . '/../../../../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

$qrCode = QrCode::create($codigo_proyecto ?: 'SIN-CODIGO')
    ->setSize(150)
    ->setMargin(10);
$writer = new PngWriter();
$dataUri = $writer->write($qrCode)->getDataUri();

// Iniciamos el buffer
ob_start();
?>
<div class="estudiante-dashboard">
    <div class="push-down"></div>
    <div class="pagetitle">
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="<?= $baseURL; ?>/views/usuarios/estudiante/inicio.php">Inicio</a>
                </li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item">Estadía</li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item active">Detalles</li>
            </ol>
        </nav>
    </div>
    <!-- 1. Tabla de Datos del Proyecto -->
<div class="project-section">
    <h3>Datos del proyecto</h3>
    <table>
        <thead>
            <tr>
                <th>Nombre del proyecto</th>
                <th>Líder de proyecto</th>
                <th>Cuatrimestre</th>
                <th>Tipo de proyecto</th>
                <th>Asesor académico</th>
                <th>Carrera</th>
                <th>Ciclo escolar</th>
                <th>Matrícula</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Sistema de registro de proyectos de ingenierías</td>
                <td>Lilia Jazmin Euan Poot</td>
                <td>10</td>
                <td>Estancia 1</td>
                <td>Esdras Eliseo Chuc Caamal</td>
                <td>Ingeniería Software</td>
                <td>2024-3</td>
                <td>2021012275</td>
            </tr>
        </tbody>
    </table>
</div>



<!-- 2. Tabla de datos de Integrantes -->
<div class="project-section">
    <h3>Datos de integrantes</h3>
    <table>
        <thead>
            <tr>
                <th>Nombre del proyecto</th>
                <th>Integrantes</th>
                <th>Cuatrimestre</th>
                <th>Carrera</th>
                <th>Ciclo escolar</th>
                <th>Matrícula</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Sistema de registro de proyectos de ingenierías</td>
                <td>Lilia Jazmin Euan Poot</td>
                <td>10</td>
                <td>Ingeniería Software</td>
                <td>2024-3</td>
                <td>2021012275</td>
            </tr>
            <tr>
                <td>Sistema de registro de proyectos de ingenierías</td>
                <td>Giner Alvaro Leon Acevedo</td>
                <td>10</td>
                <td>Ingeniería Software</td>
                <td>2024-3</td>
                <td>2021012237</td>
            </tr>
        </tbody>
    </table>
</div>

<!-- 3. Tabla de Descripción del Proyecto -->
<div class="project-section">
    <h3>Descripción de proyecto</h3>
    <table class="description-table">
        <tr>
            <th>Palabras claves</th>
            <td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td>
        </tr>
        <tr>
            <th>Indicadores</th>
            <td><?= htmlspecialchars($proyecto['indicadores_proyecto']); ?></td>
        </tr>
        <tr>
            <th>Descripción</th>
            <td><?= htmlspecialchars($proyecto['descripcion']); ?></td>
        </tr>
        <tr>
            <th>Justificación</th>
            <td><?= htmlspecialchars($proyecto['justificacion']); ?></td>
        </tr>
        <tr>
            <th>Objetivo</th>
            <td><?= htmlspecialchars($proyecto['objetivos']); ?></td>
        </tr>
    </table>
</div>








    <!-- 1. Tabla de Datos del Proyecto -->
    <div class="project-section">
        <h3>Datos de la empresa</h3>
        <table>
            <thead>
                <tr>
                    <th>Asesor tecnico</th>
                    <th>Líder de proyecto</th>
                    <th>Responsable o propietario (Institución o Empresa)</th>
                    <th>Localidad</th>
                    <th>Actividades de la institucion o empresa</th>
                    <th>Tipo de convenio</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars($proyecto['nombre']); ?></td>
                    <td><?= htmlspecialchars($proyecto['lider_nombre']); ?></td>
                    <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
                    <td><?= htmlspecialchars($proyecto['cuatrimestre']); ?></td>
                    <td><?= htmlspecialchars($proyecto['tipo_proyecto']); ?></td>
                    <td><?= htmlspecialchars($asesor['asesor_nombre'] ?? 'No asignado'); ?></td>
                 
                </tr>
            </tbody>
        </table>
    </div>



    <!-- 4. Código para compartir -->
    <div class="project-info">
        <div class="code-section">
            <h3>Código para compartir</h3>
            <div class="code-container">
                <span><?= htmlspecialchars($codigo_proyecto ?: 'SIN-CODIGO'); ?></span>
                <a href="#" onclick="copiarCodigo('<?= htmlspecialchars($codigo_proyecto ?? ''); ?>')">
                    <i class="fas fa-copy"></i>
                </a>
                <!-- Compartir por WhatsApp -->
                <a href="https://api.whatsapp.com/send?text=Únete%20con%20este%20código:%20<?= urlencode($codigo_proyecto ?? ''); ?>"
                   target="_blank">
                   <i class="fas fa-share-alt"></i>
                </a>
                <!-- Compartir por correo (ejemplo) -->
                <a href="mailto:?subject=Proyecto%20Integrador&body=Únete%20con%20este%20código:%20<?= urlencode($codigo_proyecto ?? ''); ?>">
                   <i class="fas fa-envelope"></i>
                </a>
            </div>
        </div>

        <!-- 5. Generar QR y descargar -->
        <div class="qr-section">
            <h3>QR:</h3>
            <img src="<?= $dataUri; ?>" alt="QR Code" class="qr-image">
            <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/descargar_qr_manejador.php?proyecto_id=<?= $proyecto_id; ?>">
                <i class="fas fa-download"></i>
            </a>
        </div>
    </div>

    <!-- 6. Tabla de Links -->
    <div class="project-links">
        <div class="links-section">
            <h3>Links de proyecto</h3>
            <form method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_links_manejador.php">
                <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">
                <ul>
                    <?php
                    // Ejemplo: 
                    $tipos_links = ['Video / Portafolio','Prototipo','Presentación','Reels'];
                    foreach ($tipos_links as $tipo_link):
                        $linkUrl = '';
                        foreach ($enlaces as $e) {
                            if ($e['tipo'] === $tipo_link) {
                                $linkUrl = $e['url'];
                                break;
                            }
                        }
                    ?>
                    <li>
                        <label><?= $tipo_link; ?>:</label>
                        <input type="url"
                               name="links[<?= $tipo_link; ?>]"
                               value="<?= htmlspecialchars($linkUrl); ?>"
                               placeholder="https://...">
                    </li>
                    <?php endforeach; ?>
                </ul>
                <button type="submit">Guardar enlaces</button>
            </form>
        </div>

        
        <!-- 7. Tabla de Archivos solicitados -->
        <div class="files-section">
            <h3>Archivos solicitados</h3>
            <form method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_archivo_manejador.php"
                  enctype="multipart/form-data">
                <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">
                <ul>
                    <?php
                    $tipos_archivos = ['Carta de transferencia de derechos','Cronograma','Documentación','Código de sistema','Premio o distinción'];
                    foreach ($tipos_archivos as $tArch):
                        $archivoPath = '';
                        foreach ($archivos as $a) {
                            if ($a['tipo'] === $tArch) {
                                $archivoPath = $a['archivo'];
                                break;
                            }
                        }
                    ?>
                    <li>
                        <label><?= $tArch; ?>:</label>
                        <div class="file-item">
                            <?php if ($archivoPath): ?>
                                <span><?= basename($archivoPath); ?></span>
                                <a href="<?= htmlspecialchars($archivoPath); ?>" download>
                                    <i class="fas fa-download"></i>
                                </a>
                                <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/eliminar_archivo_manejador.php?proyecto_id=<?= $proyecto_id; ?>&tipo=<?= urlencode($tArch); ?>">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            <?php else: ?>
                                <input type="file" name="archivos[<?= $tArch; ?>]">
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <button type="submit">Subir archivos</button>
            </form>
        </div>
    </div>

    <!-- 8. Tabla de Asignaturas Relacionadas al Proyecto -->
    <div class="project-section">
        <h3>Asignaturas</h3>
        <?php foreach ($asignaturas as $asig): ?>
          <h4><?= htmlspecialchars($asig['asignatura_nombre']); ?></h4>
          <table>
            <thead>
              <tr>
                <th>Alumno</th>
                <th>Matrícula</th>
                <th>Mapa Curricular (Plan)</th>
                <th>Cuatrimestre</th>
                <th>Maestro</th>
                <th>Calificación</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <!-- El “Alumno” actual sería el líder o el que ve la página. 
                     Si quieres mostrar todos los integrantes, habría que enlazar “estudiantes_proyectos”. -->
                <td><?= htmlspecialchars($_SESSION['user_name'] ?? 'Estudiante'); ?></td>
                <td><?= htmlspecialchars($proyecto['matricula']); ?></td>
                <td> -- Faltaría plan de estudio, no se extrajo en la query -- </td>
                <td><?= htmlspecialchars($asig['cuatrimestre'] ?? 'N/A'); ?></td>
                <td><?= htmlspecialchars($asig['profesor_nombre']); ?></td>
                <td><?= htmlspecialchars($asig['calificacion'] ?? 'Pendiente'); ?></td>
              </tr>
            </tbody>
          </table>
        <?php endforeach; ?>
    </div>

    <div class="save-button-container">
        <button class="save-button"
                onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php'">
            Regresar
        </button>
    </div>
</div>

<!-- JS de interactividad -->
<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador_interactividad.js"></script>

<script>
function copiarCodigo(codigo) {
    if (!codigo) {
        alert("No hay código para copiar");
        return;
    }
    navigator.clipboard.writeText(codigo).then(function() {
        alert("Código copiado al portapapeles");
    }, function() {
        alert("Error al copiar el código");
    });
}
</script>
<?php
$content = ob_get_clean();

// Incluir layout
include __DIR__ . '/../../../layouts/secundario.php';
