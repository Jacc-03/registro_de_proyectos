<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (ajusta el número si en tu BD es 4)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Detalles del Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

// ID del proyecto recibido por GET
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) {
    echo "ID de proyecto inválido.";
    exit;
}

/**
 * 1. OBTENER DATOS DEL PROYECTO
 *    - anio, periodo
 *    - resto de columnas: nombre, descripción, justificación, objetivos...
 */
$stmt = $db->prepare("
    SELECT
        p.id_proyecto,
        p.id_alumno_lider,
        p.id_asesor,
        p.nombre_proyecto AS nombre,
        p.descripcion,
        p.justificacion,
        p.objetivos,
        p.indicadores_proyecto,
        p.palabras_clave,
        p.ciclo_escolar AS ciclo_escolar,
        e.semestre AS periodo,
        p.codigo,
        c.nombre_categoria AS tipo_proyecto,

        -- Info líder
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
 * 2. OBTENER ASESOR LÍDER (si existe).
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
 * 3. OBTENER INTEGRANTES DEL PROYECTO:
 *    (Líder + los que aparecen en estudiantes_proyectos).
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
 * 4. (Opcional) Verificar si el actual user es integrante.
 *    Lo omitimos, o forzamos $esIntegrante = true para permitir ver.
 */
$esIntegrante = true;

/**
 * 5. OBTENER “Indicadores del Proyecto”
 */
$stmtInd = $db->prepare("
   SELECT i.nombre
    FROM proyectos_indicadores pi
    INNER JOIN indicadores i ON pi.id_indicador = i.id
    WHERE pi.id_proyecto = :pid
");
$stmtInd->execute([':pid' => $proyecto_id]);
$indicadores = $stmtInd->fetchAll(PDO::FETCH_COLUMN);

/**
 * 6. Palabras clave (p.palabras_clave en proyectos).
 */
$palabras_clave = explode(',', $proyecto['palabras_clave'] ?? '');

/**
 * 7. Código del proyecto en p.codigo
 */
$codigo_proyecto = $proyecto['codigo'];

/**
 * 8. (Ejemplo) Tabla proyecto_links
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
    $enlaces = [];
}

/**
 * 9. (Ejemplo) Tabla proyecto_archivos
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
 * 10. OBTENER ASIGNATURAS (proyectos_materia, materias)
 */
$stmtAsig = $db->prepare("
    SELECT 
       m.nombre_materia      AS asignatura_nombre,
       m.semestre            AS cuatrimestre,
       'Profesor Desconocido' AS profesor_nombre,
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

// Iniciar buffer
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
                <li class="breadcrumb-item">Proyecto Integrador</li>
                <li class="breadcrumb-item"><span>/</span></li>
                <li class="breadcrumb-item active">Detalles</li>
            </ol>
        </nav>
    </div>

    <!-- Datos del Proyecto -->
    <div class="project-section">
        <h3>Datos del proyecto</h3>
        <table>
            <thead>
                <tr>
                    <th>Nombre del proyecto</th>
                    <th>Líder de proyecto</th>
                    <th>Matrícula</th>
                    <th>Cuatrimestre</th>
                    <th>Tipo</th>
                    <th>Asesor líder</th>
                    <th>Carrera</th>
                    <th>Ciclo escolar</th>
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
                    <td><?= htmlspecialchars($proyecto['carrera']); ?></td>
                    <!-- Mostramos año y periodo combinados -->
                    <td><?= htmlspecialchars($proyecto['anio'] . '-' . $proyecto['periodo']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Datos de Integrantes -->
    <div class="project-section">
        <h3>Datos de integrantes</h3>
        <table>
            <thead>
                <tr>
                    <th>Nombre del proyecto</th>
                    <th>Integrante</th>
                    <th>Matrícula</th>
                    <th>Cuatrimestre</th>
                    <th>Tipo</th>
                    <th>Carrera</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($integrantes as $i): ?>
                <tr>
                    <td><?= htmlspecialchars($proyecto['nombre']); ?></td>
                    <td><?= htmlspecialchars($i['nombre_completo']); ?></td>
                    <td><?= htmlspecialchars($i['matricula']); ?></td>
                    <td><?= htmlspecialchars($i['cuatrimestre']); ?></td>
                    <td><?= htmlspecialchars($proyecto['tipo_proyecto']); ?></td>
                    <td><?= htmlspecialchars($i['carrera']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Descripción del Proyecto -->
    <div class="project-section">
        <h3>Descripción de proyecto</h3>
        <table class="description-table">
            <tr>
                <th>Palabras claves</th>
                <td><?= htmlspecialchars($proyecto['palabras_clave']); ?></td>
            </tr>
            <tr>
                <th>Indicadores</th><td><?= htmlspecialchars(implode(', ', $indicadores)); ?></td>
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

    <!-- Código para compartir -->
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
                <!-- Compartir por correo -->
                <a href="mailto:?subject=Proyecto%20Integrador&body=Únete%20con%20este%20código:%20<?= urlencode($codigo_proyecto ?? ''); ?>">
                   <i class="fas fa-envelope"></i>
                </a>
            </div>
        </div>

        <!-- QR y descarga -->
        <div class="qr-section">
            <h3>QR:</h3>
            <img src="<?= $dataUri; ?>" alt="QR Code" class="qr-image">
            <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/descargar_qr_manejador.php?proyecto_id=<?= $proyecto_id; ?>">
                <i class="fas fa-download"></i>
            </a>
        </div>
    </div>

    <!-- Links de proyecto -->
    <div class="project-links">
        <div class="links-section">
            <h3>Links de proyecto</h3>
            <form method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_links_manejador.php">
                <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">
                <ul>
                    <?php
                    // Ejemplo de tipos de links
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

        <!-- Archivos solicitados -->
        <div class="files-section">
            <h3>Archivos solicitados</h3>
            <form method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_archivo_manejador.php"
                  enctype="multipart/form-data">
                <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">
                <ul>
                    <?php
                    $tipos_archivos = ['Cronograma','Documentación','Código de sistema','Premio o distinción'];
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

    <!-- Asignaturas Relacionadas al Proyecto -->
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
