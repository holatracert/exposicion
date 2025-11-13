<?php
/**
 * Dashboard del panel de administración
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

// Requerir autenticación
PermisosHelper::requiereEmailVerificado();

$page_title = 'Dashboard';
$current_page = 'dashboard';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$permisosHelper = new PermisosHelper();

// Obtener datos del grupo actual
$grupo = $grupoHelper->getGrupoActual();
$grupo_id = $grupoHelper->getGrupoId();

// Estadísticas generales
$estadisticas = [
    'presentaciones_total' => $db->count('presentaciones', 'grupo_id = ?', [$grupo_id]),
    'presentaciones_activas' => $db->count('presentaciones', 'grupo_id = ? AND estado = ?', [$grupo_id, 'en_vivo']),
    'participantes_total' => $db->fetchColumn(
        "SELECT COUNT(DISTINCT email) FROM participantes pa
         JOIN presentaciones pr ON pa.presentacion_id = pr.id
         WHERE pr.grupo_id = ?",
        [$grupo_id]
    ),
    'participantes_conectados' => $db->fetchColumn(
        "SELECT COUNT(DISTINCT pa.id) FROM participantes pa
         JOIN presentaciones pr ON pa.presentacion_id = pr.id
         WHERE pr.grupo_id = ? AND pa.esta_conectado = 1",
        [$grupo_id]
    ),
    'evaluaciones_total' => $db->fetchColumn(
        "SELECT COUNT(*) FROM evaluaciones e
         JOIN presentaciones pr ON e.presentacion_id = pr.id
         WHERE pr.grupo_id = ?",
        [$grupo_id]
    )
];

// Límites de uso
$limites = $grupoHelper->verificarLimite('presentaciones');
$limites_almacenamiento = $grupoHelper->verificarLimite('almacenamiento');

// Últimas presentaciones
$ultimas_presentaciones = $db->fetchAll(
    "SELECT p.*, u.nombre as creador_nombre,
            COUNT(DISTINCT pa.id) as total_participantes
     FROM presentaciones p
     LEFT JOIN usuarios u ON p.usuario_id = u.id
     LEFT JOIN participantes pa ON p.id = pa.presentacion_id
     WHERE p.grupo_id = ?
     GROUP BY p.id
     ORDER BY p.created_at DESC
     LIMIT 5",
    [$grupo_id]
);

// Presentaciones activas
$presentaciones_activas = $db->fetchAll(
    "SELECT p.*, u.nombre as creador_nombre,
            COUNT(DISTINCT pa.id) as total_participantes,
            COUNT(DISTINCT CASE WHEN pa.esta_conectado = 1 THEN pa.id END) as participantes_conectados
     FROM presentaciones p
     LEFT JOIN usuarios u ON p.usuario_id = u.id
     LEFT JOIN participantes pa ON p.id = pa.presentacion_id
     WHERE p.grupo_id = ? AND p.estado = 'en_vivo'
     GROUP BY p.id
     ORDER BY p.fecha_programada DESC",
    [$grupo_id]
);

// Datos para gráficos - Presentaciones por estado
$presentaciones_por_estado = $db->fetchAll(
    "SELECT estado, COUNT(*) as total
     FROM presentaciones
     WHERE grupo_id = ?
     GROUP BY estado",
    [$grupo_id]
);

// Participantes por día (últimos 7 días)
$participantes_por_dia = $db->fetchAll(
    "SELECT DATE(pa.created_at) as fecha, COUNT(DISTINCT pa.email) as total
     FROM participantes pa
     JOIN presentaciones pr ON pa.presentacion_id = pr.id
     WHERE pr.grupo_id = ? AND pa.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
     GROUP BY DATE(pa.created_at)
     ORDER BY fecha ASC",
    [$grupo_id]
);

// Países de los participantes
$paises_participantes = $db->fetchAll(
    "SELECT pa.pais_nombre, pa.pais_codigo, COUNT(DISTINCT pa.email) as total
     FROM participantes pa
     JOIN presentaciones pr ON pa.presentacion_id = pr.id
     WHERE pr.grupo_id = ? AND pa.pais_nombre IS NOT NULL
     GROUP BY pa.pais_nombre, pa.pais_codigo
     ORDER BY total DESC
     LIMIT 10",
    [$grupo_id]
);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Dashboard</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item active">Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        <!-- /.content-header -->

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Alertas de límites -->
                <?php if (!$limites['permitido']): ?>
                    <div class="alert alert-warning alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <h5><i class="icon fas fa-exclamation-triangle"></i> Límite Alcanzado</h5>
                        <?= e($limites['mensaje']) ?>
                        <a href="planes.php" class="alert-link">Ver planes disponibles</a>
                    </div>
                <?php elseif ($limites['porcentaje'] > 80): ?>
                    <div class="alert alert-info alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <h5><i class="icon fas fa-info-circle"></i> Aviso</h5>
                        Está utilizando el <?= number_format($limites['porcentaje'], 0) ?>% de sus presentaciones disponibles.
                    </div>
                <?php endif; ?>

                <!-- Cards de estadísticas -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?= $estadisticas['presentaciones_total'] ?></h3>
                                <p>Presentaciones Totales</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                            <a href="presentaciones.php" class="small-box-footer">
                                Ver más <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= $estadisticas['presentaciones_activas'] ?></h3>
                                <p>Presentaciones en Vivo</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-broadcast-tower"></i>
                            </div>
                            <a href="presentaciones.php?estado=en_vivo" class="small-box-footer">
                                Ver más <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= $estadisticas['participantes_total'] ?></h3>
                                <p>Participantes Totales</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <a href="participantes.php" class="small-box-footer">
                                Ver más <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3><?= $estadisticas['participantes_conectados'] ?></h3>
                                <p>Conectados Ahora</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-circle" style="color: #00ff00;"></i>
                            </div>
                            <a href="participantes.php?conectados=1" class="small-box-footer">
                                Ver más <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Presentaciones activas -->
                <?php if (count($presentaciones_activas) > 0): ?>
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-danger">
                                <h3 class="card-title"><i class="fas fa-broadcast-tower"></i> Presentaciones en Vivo</h3>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Presentación</th>
                                            <th>Creador</th>
                                            <th>Participantes</th>
                                            <th>Conectados</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($presentaciones_activas as $pres): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($pres['titulo']) ?></strong><br>
                                                <small class="text-muted">Slide actual: <?= $pres['slide_actual'] ?></small>
                                            </td>
                                            <td><?= e($pres['creador_nombre']) ?></td>
                                            <td><?= $pres['total_participantes'] ?></td>
                                            <td>
                                                <span class="badge badge-success">
                                                    <i class="fas fa-circle"></i> <?= $pres['participantes_conectados'] ?>
                                                </span>
                                            </td>
                                            <td>
                        <a href="../presentacion-oyentes.php?id=<?= $pres['id'] ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-tv"></i> Ver Presentación
                        </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Gráficos y tablas -->
                <div class="row">
                    <!-- Gráfico de presentaciones por estado -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-chart-pie"></i> Presentaciones por Estado</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="chartEstados" height="250"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfico de participantes por día -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-chart-line"></i> Participantes (Últimos 7 días)</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="chartParticipantes" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Últimas presentaciones -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-list"></i> Últimas Presentaciones</h3>
                                <div class="card-tools">
                                    <a href="presentacion-crear.php" class="btn btn-sm btn-gradient">
                                        <i class="fas fa-plus"></i> Nueva Presentación
                                    </a>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Título</th>
                                            <th>Estado</th>
                                            <th>Creador</th>
                                            <th>Participantes</th>
                                            <th>Fecha</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($ultimas_presentaciones) > 0): ?>
                                            <?php foreach ($ultimas_presentaciones as $pres): ?>
                                            <tr>
                                                <td><?= e(truncar($pres['titulo'], 40)) ?></td>
                                                <td>
                                                    <span class="badge badge-<?= getBadgeClase($pres['estado']) ?>">
                                                        <?= ucfirst($pres['estado']) ?>
                                                    </span>
                                                </td>
                                                <td><?= e($pres['creador_nombre']) ?></td>
                                                <td><?= $pres['total_participantes'] ?></td>
                                                <td><?= formatearFecha($pres['created_at'], 'd/m/Y') ?></td>
                                                <td>
                                                    <a href="presentacion-ver.php?id=<?= $pres['id'] ?>" class="btn btn-sm btn-info" title="Ver">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">
                                                    No hay presentaciones creadas aún.
                                                    <a href="presentacion-crear.php">Crear la primera presentación</a>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Países de participantes -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-globe"></i> Participantes por País</h3>
                            </div>
                            <div class="card-body p-0">
                                <?php if (count($paises_participantes) > 0): ?>
                                    <ul class="list-group list-group-flush">
                                        <?php 
                                        $geoHelper = new GeolocationHelper();
                                        foreach ($paises_participantes as $pais): 
                                        ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span>
                                                <img src="<?= $geoHelper->getBanderaUrl($pais['pais_codigo']) ?>" 
                                                     alt="<?= e($pais['pais_nombre']) ?>"
                                                     style="width: 24px; margin-right: 8px;">
                                                <?= e($pais['pais_nombre']) ?>
                                            </span>
                                            <span class="badge badge-primary badge-pill"><?= $pais['total'] ?></span>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="p-3 text-center text-muted">
                                        No hay datos disponibles
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Información del plan -->
                        <div class="card">
                            <div class="card-header bg-gradient-purple">
                                <h3 class="card-title"><i class="fas fa-box"></i> Plan Actual</h3>
                            </div>
                            <div class="card-body">
                                <h4 class="text-center"><?= e($grupo['plan_nombre'] ?? 'Sin Plan') ?></h4>
                                <hr>
                                <div class="mb-2">
                                    <strong>Presentaciones:</strong>
                                    <span class="float-right">
                                        <?= $limites['usado'] ?> / <?= $limites['maximo'] == -1 ? '∞' : $limites['maximo'] ?>
                                    </span>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-<?= getPorcentajeColor($limites['porcentaje'] ?? 0) ?>" 
                                         style="width: <?= min($limites['porcentaje'] ?? 0, 100) ?>%"></div>
                                </div>
                                <div class="mb-2">
                                    <strong>Almacenamiento:</strong>
                                    <span class="float-right">
                                        <?= formatearTamano($limites_almacenamiento['usado'] * 1024 * 1024) ?> / 
                                        <?= formatearTamano($limites_almacenamiento['maximo'] * 1024 * 1024) ?>
                                    </span>
                                </div>
                                <div class="progress mb-3">
                                    <div class="progress-bar bg-<?= getPorcentajeColor($limites_almacenamiento['porcentaje'] ?? 0) ?>" 
                                         style="width: <?= min($limites_almacenamiento['porcentaje'] ?? 0, 100) ?>%"></div>
                                </div>
                                <?php if ($grupo['plan_nombre'] === 'Gratuito'): ?>
                                <a href="planes.php" class="btn btn-gradient btn-block">
                                    <i class="fas fa-arrow-up"></i> Mejorar Plan
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
        <!-- /.content -->

<?php
$extra_js = "
<script>
    // Gráfico de presentaciones por estado
    const ctxEstados = document.getElementById('chartEstados').getContext('2d');
    new Chart(ctxEstados, {
        type: 'doughnut',
        data: {
            labels: " . json_encode(array_column($presentaciones_por_estado, 'estado')) . ",
            datasets: [{
                data: " . json_encode(array_column($presentaciones_por_estado, 'total')) . ",
                backgroundColor: [
                    '#28a745', // publicada
                    '#17a2b8', // borrador
                    '#dc3545', // en_vivo
                    '#6c757d', // finalizada
                    '#343a40'  // archivada
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Gráfico de participantes por día
    const ctxParticipantes = document.getElementById('chartParticipantes').getContext('2d');
    new Chart(ctxParticipantes, {
        type: 'line',
        data: {
            labels: " . json_encode(array_column($participantes_por_dia, 'fecha')) . ",
            datasets: [{
                label: 'Participantes',
                data: " . json_encode(array_column($participantes_por_dia, 'total')) . ",
                borderColor: '#667eea',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
</script>
";

include 'includes/footer.php';
?>

