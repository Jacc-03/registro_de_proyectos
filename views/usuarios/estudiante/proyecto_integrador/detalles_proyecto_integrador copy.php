<?php
session_start();

// Detectar $baseURL automáticamente:
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar que sea rol Estudiante (rol_usuario = 1)
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Detalles del Proyecto Integrador";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_integrador/detalles_proyecto_integrador_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

// ID del proyecto por GET
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) {
    echo "ID de proyecto inválido.";
    exit;
}

/**
 * 1. OBTENER DATOS DEL PROYECTO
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
 * 2. OBTENER ASESOR LÍDER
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
 * 3. OBTENER INTEGRANTES DEL PROYECTO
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
    WHERE e.id_estudiante = :lider_id
    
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
 * 5. OBTENER INDICADORES DEL PROYECTO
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
 * 6. Palabras clave
 */
$palabras_clave = explode(',', $proyecto['palabras_clave'] ?? '');

/**
 * 7. Código del proyecto
 */
$codigo_proyecto = $proyecto['codigo'];

/**
 * 8. OBTENER ENTRADAS DE LA TABLA info_proyecto
 *    - Aquí se guardarán tanto links como archivos (en base64).
 */
$stmtInfo = $db->prepare("
    SELECT ip.id_categoria, ip.url, ca.tipo
      FROM info_proyecto ip
      INNER JOIN categorias_archivos ca
        ON ip.id_categoria = ca.id_categoria_archivo
     WHERE ip.proyecto_id = :pid
");
$stmtInfo->execute([':pid' => $proyecto_id]);
$infoRows = $stmtInfo->fetchAll(PDO::FETCH_ASSOC);

/**
 * Separar links y archivos según su 'tipo' en categorias_archivos:
 * Ejemplo: (1='pdf', 2='zip', 3='rar', 4='7z', 5='link')
 */
$archivos = []; // Para pdf, zip, rar, 7z, etc.
$enlaces  = []; // Para link

foreach ($infoRows as $row) {
    if ($row['tipo'] === 'link') {
        // Es un link
        $enlaces[] = [
            'id_categoria' => $row['id_categoria'],
            'url'          => $row['url']
        ];
    } else {
        // Es un archivo (pdf, zip, rar, 7z...)
        $archivos[] = [
            'id_categoria' => $row['id_categoria'],
            'tipo'         => $row['tipo'],  // 'pdf', 'zip', etc.
            'url'          => $row['url']    // data URI
        ];
    }
}

// Generar un QR del código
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
                <th>Indicadores</th>
                <td><?= htmlspecialchars(implode(', ', $indicadores)); ?></td>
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
            <!-- Aquí si deseas un botón para descargar la imagen QR, podrías generar un endpoint para ello -->
        </div>
    </div>

    <!-- Formulario para subir links -->
    <div class="project-links">
        <div class="links-section">
            <h3>Links de proyecto</h3>
            <!-- Ejemplo: se guardarán en BD con categoria_archivos = 'link' (id=5) -->
            <form method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_links_manejador.php">
                <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">

                <!-- Se muestran los que ya existen -->
                <?php if (!empty($enlaces)): ?>
                    <ul>
                    <?php foreach ($enlaces as $link): ?>
                        <li>
                            <span>Link guardado:</span>
                            <a href="<?= htmlspecialchars($link['url']); ?>" target="_blank">
                                <?= htmlspecialchars($link['url']); ?>
                            </a>
                            <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/eliminar_archivo_manejador.php?proyecto_id=<?= $proyecto_id; ?>&id_categoria=<?= $link['id_categoria']; ?>"
                               class="btn-delete-link">
                               <i class="fas fa-trash-alt"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div>
                    <label for="nuevo_link">Nuevo link:</label>
                    <input type="url" name="nuevo_link" id="nuevo_link" placeholder="https://...">
                </div>
                <button type="submit">Agregar link</button>
            </form>
        </div>
    </div>

    <!-- Archivos solicitados -->
    <div class="files-section">
        <h3>Archivos</h3>
        <p>(Actualmente se permite subir <strong>pdf, zip, rar, 7z</strong> en base64 a la BD)</p>

        <!-- Mostrar archivos ya existentes -->
        <ul>
        <?php foreach ($archivos as $archivo): ?>
            <li>
                <strong><?= htmlspecialchars($archivo['tipo']); ?></strong> 
                <!-- En archivo['url'] está el data URI -->
                <a href="<?= $archivo['url']; ?>" download="archivo.<?= htmlspecialchars($archivo['tipo']); ?>">
                    Descargar
                </a>
                <!-- Eliminar -->
                <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/eliminar_archivo_manejador.php?proyecto_id=<?= $proyecto_id; ?>&id_categoria=<?= $archivo['id_categoria']; ?>">
                    <i class="fas fa-trash-alt"></i>
                </a>
            </li>
        <?php endforeach; ?>
        </ul>

        <form method="POST"
              action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_integrador/guardar_archivos_manejador.php"
              enctype="multipart/form-data">
            <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">

            <!-- Selección del tipo (pdf, zip, rar, 7z) -->
            <label for="tipo_archivo">Tipo de archivo:</label>
            <select name="tipo_archivo" id="tipo_archivo" required>
                <option value="">-- Selecciona --</option>
                <option value="pdf">PDF</option>
                <option value="zip">ZIP</option>
                <option value="rar">RAR</option>
                <option value="7z">7Z</option>
            </select>

            <label for="archivo_subir">Archivo:</label>
            <input type="file" name="archivo_subir" id="archivo_subir" required>

            <button type="submit">Subir archivo</button>
        </form>
    </div>

    <div class="save-button-container">
        <button class="save-button"
                onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_integrador/pantalla_inicial.php'">
            Regresar
        </button>
    </div>
</div>

<!-- JS -->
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

// Si usas un layout, inclúyelo
// include __DIR__ . '/../../../layouts/secundario.php';
// O en caso de que no uses layout, simplemente:



// Incluir layout
include __DIR__ . '/../../../layouts/secundario.php';