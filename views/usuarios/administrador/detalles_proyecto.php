<?php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: /registro_de_proyectos/views/auth/login.php?error=unauthorized");
    exit();
}

require __DIR__ . '/../../../config/db.php';

// Obtener todos los proyectos con información relacionada
$sql = "SELECT p.*,
            ep.nombre_estado,
            a.nombres as nombre_asesor,
            c.nombre_categoria,
            ar.nombre_area,
            CONCAT(al.nombres, ' ', al.apellidos) as nombre_lider
        FROM proyectos p
        LEFT JOIN estado_proyectos ep ON p.id_estado = ep.id_estado
        LEFT JOIN asesores a ON p.id_asesor = a.id_asesor
        LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
        LEFT JOIN areas ar ON p.id_area = ar.id_area
        LEFT JOIN alumnos al ON p.id_alumno_lider = al.id_alumno
        ORDER BY p.id_proyecto DESC";
$proyectos = $db->query($sql);

$title = "Explorador de Proyectos";
ob_start();
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="display-5 fw-bold text-primary">Explorador de Proyectos</h1>
        <a href="/registro_de_proyectos/views/proyectos/crear.php" class="btn btn-primary btn-lg">
            <i class="fas fa-plus-circle me-2"></i> Nuevo Proyecto
        </a>
    </div>

    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="filtro-categoria" class="form-label">Categoría</label>
                    <select id="filtro-categoria" class="form-select">
                        <option value="">Todas</option>
                        <?php
                        $categorias = $db->query("SELECT * FROM categorias");
                        while ($cat = $categorias->fetch()) : ?>
                            <option value="<?= $cat['nombre_categoria'] ?>"><?= $cat['nombre_categoria'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filtro-area" class="form-label">Área</label>
                    <select id="filtro-area" class="form-select">
                        <option value="">Todas</option>
                        <?php
                        $areas = $db->query("SELECT * FROM areas");
                        while ($area = $areas->fetch()) : ?>
                            <option value="<?= $area['nombre_area'] ?>"><?= $area['nombre_area'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filtro-estado" class="form-label">Estado</label>
                    <select id="filtro-estado" class="form-select">
                        <option value="">Todos</option>
                        <?php
                        $estados = $db->query("SELECT * FROM estado_proyectos"); // Aquí se corrigió el nombre de la tabla
                        while ($est = $estados->fetch()) : ?>
                            <option value="<?= $est['nombre_estado'] ?>"><?= $est['nombre_estado'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4" id="contenedor-proyectos">
        <?php if ($proyectos && $proyectos->rowCount() > 0) : ?>
            <?php while ($proyecto = $proyectos->fetch(PDO::FETCH_ASSOC)) : ?>
                <div class="col-lg-4 col-md-6 proyecto-item" data-categoria="<?= htmlspecialchars($proyecto['nombre_categoria']) ?>" data-area="<?= htmlspecialchars($proyecto['nombre_area']) ?>" data-estado="<?= htmlspecialchars($proyecto['nombre_estado']) ?>">
                    <div class="card h-100 shadow-sm border-0 hover-effect">
                        <div class="card-header bg-primary text-white py-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?= htmlspecialchars($proyecto['nombre_proyecto']) ?></h5>
                                <span class="badge bg-light text-dark"><?= htmlspecialchars($proyecto['codigo']) ?></span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <p class="text-muted small mb-1">Descripción</p>
                                <p class="card-text line-clamp-3"><?= htmlspecialchars(substr($proyecto['descripcion'], 0, 150)) ?>...</p>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <p class="text-muted small mb-1">Estado</p>
                                    <span class="badge <?= $proyecto['nombre_estado'] == 'Aprobado' ? 'bg-success' : ($proyecto['nombre_estado'] == 'Rechazado' ? 'bg-danger' : 'bg-warning') ?>">
                                        <?= htmlspecialchars($proyecto['nombre_estado']) ?>
                                    </span>
                                </div>
                                <div class="col-6">
                                    <p class="text-muted small mb-1">Ciclo Escolar</p>
                                    <span><?= htmlspecialchars($proyecto['ciclo_escolar']) ?></span>
                                </div>
                                <div class="col-6">
                                    <p class="text-muted small mb-1">Categoría</p>
                                    <span><?= htmlspecialchars($proyecto['nombre_categoria']) ?></span>
                                </div>
                                <div class="col-6">
                                    <p class="text-muted small mb-1">Área</p>
                                    <span><?= htmlspecialchars($proyecto['nombre_area']) ?></span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-user-tie text-primary"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted small mb-0">Asesor</p>
                                    <p class="mb-0"><?= htmlspecialchars($proyecto['nombre_asesor']) ?></p>
                                </div>
                            </div>

                            <div class="d-flex align-items-center">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-user-graduate text-success"></i>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-muted small mb-0">Líder del Proyecto</p>
                                    <p class="mb-0"><?= htmlspecialchars($proyecto['nombre_lider']) ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent border-top-0">
                            <div class="d-flex justify-content-between">
                                <a href="/registro_de_proyectos/views/proyectos/detalle.php?id=<?= $proyecto['id_proyecto'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i> Ver Detalles
                                </a>
                                <?php if ($_SESSION['rol_usuario'] == 4 || $_SESSION['id_usuario'] == $proyecto['id_asesor']) : ?>
                                    <a href="/registro_de_proyectos/views/proyectos/editar.php?id=<?= $proyecto['id_proyecto'] ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-edit me-1"></i> Editar
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else : ?>
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-project-diagram fa-4x text-muted mb-4"></i>
                        <h3 class="text-muted">No hay proyectos registrados</h3>
                        <p class="text-muted">Comienza creando un nuevo proyecto</p>
                        <a href="/registro_de_proyectos/views/proyectos/crear.php" class="btn btn-primary mt-3">
                            <i class="fas fa-plus-circle me-1"></i> Crear Proyecto
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalProyecto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalProyectoTitulo"></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="modalProyectoContenido">
                </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                <a href="#" class="btn btn-primary" id="modalProyectoLink">Ver Detalles Completos</a>
            </div>
        </div>
    </div>
</div>

<style>
    .hover-effect {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .hover-effect:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .badge {
        font-size: 0.8rem;
        font-weight: 500;
    }
</style>

<script>
    // Filtrado de proyectos
    document.addEventListener('DOMContentLoaded', function() {
        const filtroCategoria = document.getElementById('filtro-categoria');
        const filtroArea = document.getElementById('filtro-area');
        const filtroEstado = document.getElementById('filtro-estado');
        const proyectos = document.querySelectorAll('.proyecto-item');

        function filtrarProyectos() {
            const categoria = filtroCategoria.value.toLowerCase();
            const area = filtroArea.value.toLowerCase();
            const estado = filtroEstado.value.toLowerCase();

            proyectos.forEach(proyecto => {
                const catProyecto = proyecto.dataset.categoria.toLowerCase();
                const areaProyecto = proyecto.dataset.area.toLowerCase();
                const estadoProyecto = proyecto.dataset.estado.toLowerCase();

                const coincideCategoria = categoria === '' || catProyecto.includes(categoria);
                const coincideArea = area === '' || areaProyecto.includes(area);
                const coincideEstado = estado === '' || estadoProyecto.includes(estado);

                if (coincideCategoria && coincideArea && coincideEstado) {
                    proyecto.style.display = 'block';
                } else {
                    proyecto.style.display = 'none';
                }
            });
        }

        filtroCategoria.addEventListener('change', filtrarProyectos);
        filtroArea.addEventListener('change', filtrarProyectos);
        filtroEstado.addEventListener('change', filtrarProyectos);
    });

    // Vista rápida con modal (opcional)
    function verProyectoRapido(id) {
        fetch(`/registro_de_proyectos/handlers/proyectos/obtener_info.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('modalProyectoTitulo').textContent = data.nombre_proyecto;
                document.getElementById('modalProyectoLink').href = `/registro_de_proyectos/views/proyectos/detalle.php?id=${id}`;

                let contenido = `
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="text-muted small mb-1">Descripción</p>
                            <p>${data.descripcion}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="text-muted small mb-1">Justificación</p>
                            <p>${data.justificacion}</p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <p class="text-muted small mb-1">Estado</p>
                            <span class="badge ${data.nombre_estado === 'Aprobado' ? 'bg-success' : data.nombre_estado === 'Rechazado' ? 'bg-danger' : 'bg-warning'}">
                                ${data.nombre_estado}
                            </span>
                        </div>
                        <div class="col-md-4">
                            <p class="text-muted small mb-1">Categoría</p>
                            <p>${data.nombre_categoria}</p>
                        </div>
                        <div class="col-md-4">
                            <p class="text-muted small mb-1">Área</p>
                            <p>${data.nombre_area}</p>
                        </div>
                    </div>
                `;

                document.getElementById('modalProyectoContenido').innerHTML = contenido;
                new bootstrap.Modal(document.getElementById('modalProyecto')).show();
            });
    }
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/secundarioBootstrap.php';
?>