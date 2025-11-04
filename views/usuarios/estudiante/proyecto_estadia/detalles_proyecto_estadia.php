<?php
session_start();

// Detectar $baseURL
$isBuiltInServer = (
    isset($_SERVER['SERVER_SOFTWARE']) &&
    strpos($_SERVER['SERVER_SOFTWARE'], 'Development Server') !== false
);
$baseURL = $isBuiltInServer ? '' : '/registro_de_proyectos';

// Validar rol
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol_usuario'] != 1) {
    header("Location: $baseURL/views/auth/iniciar_sesion.php?error=unauthorized");
    exit();
}

$title = "Detalles del Proyecto de Estadía";
$additional_styles = [
    "$baseURL/public/css/usuarios/estudiante/proyecto_estadia/detalles_proyecto_estadia_diseño.css"
];

require_once __DIR__ . '/../../../../config/db.php';

// ID del proyecto
$proyecto_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($proyecto_id <= 0) {
    echo "ID de proyecto inválido.";
    exit;
}

/**
 * 1. OBTENER DATOS PRINCIPALES DEL PROYECTO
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
        p.anio,
        p.codigo,
        cp.nombre_categoria AS tipo_proyecto,
        CONCAT(u.nombres, ' ', u.apellidos) AS lider_nombre,
        e.matricula,
        e.semestre AS cuatrimestre,
        ca.nombre_carrera AS carrera,
        em.nombre_empresa,
        em.direccion,
        em.telefono
    FROM proyectos p
    INNER JOIN estudiantes e
        ON p.id_alumno_lider = e.id_estudiante
    INNER JOIN usuarios u
        ON e.id_estudiante = u.id_usuario
    INNER JOIN carreras ca
        ON e.id_carrera = ca.id_carrera
    INNER JOIN categorias_proyecto cp
        ON p.id_categoria = cp.id_categoria
    LEFT JOIN empresas em
        ON p.id_empresa = em.id_empresa
    WHERE p.id_proyecto = :pid
    LIMIT 1
");

$stmt->execute([':pid' => $proyecto_id]);
$proyecto = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$proyecto) {
    echo "Proyecto no encontrado.";
    exit;
}

/**
 * 2. OBTENER ASESOR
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
 * 3. INTEGRANTES (Líder + tabla pivote)
 */
$stmtInt = $db->prepare("
    SELECT 
        CONCAT(u.nombres, ' ', u.apellidos) AS nombre_completo,
        e.matricula,
        e.semestre AS cuatrimestre,
        c.nombre_carrera AS carrera
    FROM estudiantes e
    INNER JOIN usuarios u
        ON e.id_estudiante = u.id_usuario
    INNER JOIN carreras c
        ON e.id_carrera = c.id_carrera
    WHERE e.id_estudiante = :lider_id
    
    UNION
    
    SELECT
        CONCAT(u2.nombres, ' ', u2.apellidos) AS nombre_completo,
        e2.matricula,
        e2.semestre AS cuatrimestre,
        c2.nombre_carrera AS carrera
    FROM estudiantes_proyectos ep
    INNER JOIN estudiantes e2
        ON ep.id_estudiante = e2.id_estudiante
    INNER JOIN usuarios u2
        ON e2.id_estudiante = u2.id_usuario
    INNER JOIN carreras c2
        ON e2.id_carrera = c2.id_carrera
    WHERE ep.id_proyecto = :proy_id
");
$stmtInt->execute([
    ':lider_id' => $proyecto['id_alumno_lider'],
    ':proy_id'  => $proyecto_id
]);
$integrantes = $stmtInt->fetchAll(PDO::FETCH_ASSOC);

/**
 * 4. Palabras clave
 */
$palabras_clave = explode(',', $proyecto['palabras_clave'] ?? '');

/**
 * 5. Código de proyecto
 */
$codigo_proyecto = $proyecto['codigo'];

/**
 * 6. DATOS DE EMPRESA (tabla datos_empresa)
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
        p.anio,
        p.codigo,
        cp.nombre_categoria AS tipo_proyecto,
        CONCAT(u.nombres, ' ', u.apellidos) AS lider_nombre,
        e.matricula,
        e.semestre AS cuatrimestre,
        ca.nombre_carrera AS carrera,
        em.nombre_empresa,
        em.direccion,
        em.telefono
    FROM proyectos p
    INNER JOIN estudiantes e
        ON p.id_alumno_lider = e.id_estudiante
    INNER JOIN usuarios u
        ON e.id_estudiante = u.id_usuario
    INNER JOIN carreras ca
        ON e.id_carrera = ca.id_carrera
    INNER JOIN categorias_proyecto cp
        ON p.id_categoria = cp.id_categoria
    LEFT JOIN empresas em
        ON p.id_empresa = em.id_empresa
    WHERE p.id_proyecto = :pid
    LIMIT 1
");

$stmtEmp->execute([':pid' => $proyecto_id]);
$datos_empresa = $stmtEmp->fetch(PDO::FETCH_ASSOC);

/**
 * 7. OBTENER info_proyecto para links / archivos
 */
$stmtInfo = $db->prepare("
    SELECT ip.id_categoria, ip.url, ip.archivo, ca.tipo
      FROM info_proyecto ip
      INNER JOIN categorias_archivos ca
        ON ip.id_categoria = ca.id_categoria_archivo
     WHERE ip.proyecto_id = :pid
");
$stmtInfo->execute([':pid' => $proyecto_id]);
$infoRows = $stmtInfo->fetchAll(PDO::FETCH_ASSOC);

$enlaces = [];
$archivos = [];

foreach ($infoRows as $row) {
    if ($row['tipo'] === 'link') {
        $subtipoLink = $row['archivo']; 
        $enlaces[$subtipoLink] = $row['url'];
    } else {
        $subtipoArchivo = $row['archivo'];
        $archivos[$subtipoArchivo] = [
            'id_categoria' => $row['id_categoria'],
            'tipo'         => $row['tipo'],
            'url'          => $row['url']
        ];
    }
}

/**
 * 8. Generar QR
 */
require_once __DIR__ . '/../../../../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

$qrCodeText = $codigo_proyecto ?: 'SIN-CODIGO';
$qrCode = QrCode::create($qrCodeText)->setSize(150)->setMargin(10);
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
                <li class="breadcrumb-item">Estadía</li>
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
                    <td><?= htmlspecialchars($proyecto['anio']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Integrantes -->
    <div class="project-section">
        <h3>Integrantes</h3>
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

    <!-- Descripción, Justificación, Objetivos -->
    <div class="project-section">
        <h3>Descripción general</h3>
        <table class="description-table">
            <tr>
                <th>Palabras clave</th>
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
                <th>Objetivos</th>
                <td><?= htmlspecialchars($proyecto['objetivos']); ?></td>
            </tr>
        </table>
    </div>

    <!-- Datos de la empresa -->
<div class="project-section">
    <h3>Datos de la empresa</h3>
    <?php if (empty($proyecto['nombre_empresa'])): ?>
        <p>No se han capturado los datos de empresa.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Nombre de la empresa</th>
                    <th>Dirección</th>
                    <th>Teléfono</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?= htmlspecialchars($proyecto['nombre_empresa']); ?></td>
                    <td><?= htmlspecialchars($proyecto['direccion']); ?></td>
                    <td><?= htmlspecialchars($proyecto['telefono']); ?></td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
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
                <a href="https://api.whatsapp.com/send?text=Únete%20con%20este%20código:%20<?= urlencode($codigo_proyecto ?? ''); ?>"
                   target="_blank">
                   <i class="fas fa-share-alt"></i>
                </a>
                <a href="mailto:?subject=Proyecto%20Estadía&body=Únete%20con%20este%20código:%20<?= urlencode($codigo_proyecto ?? ''); ?>">
                   <i class="fas fa-envelope"></i>
                </a>
            </div>
        </div>
        <!-- QR -->
        <div class="qr-section">
            <h3>QR:</h3>
            <img src="<?= $dataUri; ?>" alt="QR Code" class="qr-image">
            <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/descargar_qr_manejador.php?proyecto_id=<?= $proyecto_id; ?>">
                <i class="fas fa-download"></i>
            </a>
        </div>
    </div>

    <!-- Links de proyecto -->
    <div class="project-links">
        <div class="links-section">
            <h3>Links de proyecto</h3>
            <form method="POST"
                  action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/guardar_links_manejador.php">
                <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">

                <ul>
                <?php
                $tipos_links = [
                    'Video / Portafolio',
                    'Prototipo',
                    'Presentación',
                    'Reels',
                    'Código de sistema'
                ];
                foreach ($tipos_links as $tipo_link):
                    $linkUrl = isset($enlaces[$tipo_link]) ? $enlaces[$tipo_link] : '';
                ?>
                    <li>
                        <label><?= $tipo_link; ?>:</label>
                        <input type="url" 
                               name="links[<?= $tipo_link; ?>]" 
                               value="<?= htmlspecialchars($linkUrl); ?>"
                               placeholder="https://...">
                        <?php if (!empty($linkUrl)): ?>
                            <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/eliminar_link_manejador.php?proyecto_id=<?= $proyecto_id; ?>&tipo=<?= urlencode($tipo_link); ?>"
                               onclick="return confirm('¿Eliminar este link?');">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                </ul>

                <button type="submit">Guardar enlaces</button>
            </form>
        </div>
    </div>

    <!-- Archivos de proyecto -->
    <div class="files-section">
        <h3>Archivos solicitados</h3>
        <form method="POST"
              action="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/guardar_archivos_manejador.php"
              enctype="multipart/form-data">
            <input type="hidden" name="proyecto_id" value="<?= $proyecto_id; ?>">
            <ul>
                <?php
                $tipos_archivos = [
                    'Carta de transferencia de derechos',
                    'Cronograma',
                    'Documentación',
                    'Premio o distinción'
                ];
                foreach ($tipos_archivos as $tArch):
                    $archivoInfo = $archivos[$tArch] ?? null;
                    $archivoExist = ($archivoInfo !== null);
                    $archivoPath  = $archivoExist ? $archivoInfo['url'] : '';
                ?>
                <li>
                    <label><?= $tArch; ?>:</label>
                    <div class="file-item">
                        <?php if ($archivoExist): ?>
                            <span><?= $tArch; ?> (<?= htmlspecialchars($archivoInfo['tipo']); ?>)</span>
                            <a href="<?= htmlspecialchars($archivoPath); ?>" download>
                                <i class="fas fa-download"></i>
                            </a>
                            <a href="<?= $baseURL; ?>/handlers/usuarios/estudiante/proyecto_estadia/eliminar_archivo_manejador.php?proyecto_id=<?= $proyecto_id; ?>&tipo=<?= urlencode($tArch); ?>"
                               onclick="return confirm('¿Eliminar este archivo?');">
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

    <div class="save-button-container">
        <button class="save-button"
                onclick="window.location.href='<?= $baseURL; ?>/views/usuarios/estudiante/proyecto_estadia/pantalla_inicial.php'">
            Regresar
        </button>
    </div>
</div>

<script src="<?= $baseURL; ?>/public/js/usuarios/estudiante/proyecto_estadia/detalles_proyecto_estadia_interactividad.js"></script>
<script>
function copiarCodigo(codigo) {
    if (!codigo) {
        alert("No hay código para copiar");
        return;
    }
    navigator.clipboard.writeText(codigo).then(
      function() { alert("Código copiado"); },
      function() { alert("Error al copiar"); }
    );
}
</script>
<?php
$content = ob_get_clean();
include __DIR__ . '/../../../layouts/secundario.php';
