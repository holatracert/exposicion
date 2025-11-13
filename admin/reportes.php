<?php
/**
 * Reportes y Estadísticas
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Verificar permisos
$permisosHelper = new PermisosHelper();
if (!$permisosHelper->tienePermiso('reportes', 'read')) {
    flash('error', 'No tienes permisos para acceder a los reportes', 'danger');
    redirect(APP_URL . '/admin/index.php');
}

$page_title = 'Reportes y Estadísticas';
$current_page = 'reportes';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Filtros de fecha
$fecha_desde = $_GET['fecha_desde'] ?? date('Y-m-01'); // Primer día del mes actual
$fecha_hasta = $_GET['fecha_hasta'] ?? date('Y-m-d'); // Hoy

// Estadísticas generales
$stats_generales = $db->fetchOne("
    SELECT 
        COUNT(DISTINCT p.id) as total_presentaciones,
        COUNT(DISTINCT pa.id) as total_participantes,
        COUNT(DISTINCT s.id) as total_slides,
        COUNT(DISTINCT e.id) as total_evaluaciones,
        AVG(ff.calificacion_general) as calificacion_promedio
    FROM presentaciones p
    LEFT JOIN participantes pa ON p.id = pa.presentacion_id
    LEFT JOIN slides s ON p.id = s.presentacion_id
    LEFT JOIN evaluaciones e ON p.id = e.presentacion_id
    LEFT JOIN formulario_final ff ON p.id = ff.presentacion_id
    WHERE p.grupo_id = ?
", [$grupo_id]);

// Estadísticas por período
$stats_periodo = $db->fetchOne("
    SELECT 
        COUNT(DISTINCT p.id) as presentaciones_periodo,
        COUNT(DISTINCT pa.id) as participantes_periodo,
        SUM(pa.tiempo_total_minutos) as tiempo_total_minutos,
        AVG(ff.calificacion_general) as calificacion_promedio_periodo
    FROM presentaciones p
    LEFT JOIN participantes pa ON p.id = pa.presentacion_id
    LEFT JOIN formulario_final ff ON p.id = ff.presentacion_id
    WHERE p.grupo_id = ? 
    AND p.created_at >= ? 
    AND p.created_at <= ?
", [$grupo_id, $fecha_desde, $fecha_hasta . ' 23:59:59']);

// Top 5 presentaciones más populares
$top_presentaciones = $db->fetchAll("
    SELECT 
        p.id,
        p.titulo,
        p.estado,
        COUNT(DISTINCT pa.id) as total_participantes,
        AVG(ff.calificacion_general) as calificacion_promedio,
        p.created_at
    FROM presentaciones p
    LEFT JOIN participantes pa ON p.id = pa.presentacion_id
    LEFT JOIN formulario_final ff ON p.id = ff.presentacion_id
    WHERE p.grupo_id = ?
    GROUP BY p.id
    ORDER BY total_participantes DESC
    LIMIT 5
", [$grupo_id]);

// Estadísticas de evaluaciones
$stats_evaluaciones = $db->fetchAll("
    SELECT 
        e.titulo,
        COUNT(DISTINCT prog.id) as evaluaciones_completadas,
        AVG(prog.porcentaje) as promedio_porcentaje,
        COUNT(DISTINCT CASE WHEN prog.estado = 'aprobada' THEN prog.id END) as aprobadas
    FROM evaluaciones e
    LEFT JOIN progreso_participantes prog ON e.id = prog.evaluacion_id
    WHERE e.presentacion_id IN (
        SELECT id FROM presentaciones WHERE grupo_id = ?
    )
    GROUP BY e.id
    ORDER BY evaluaciones_completadas DESC
    LIMIT 10
", [$grupo_id]);

// Participantes más activos
$participantes_activos = $db->fetchAll("
    SELECT 
        pa.nombre,
        pa.email,
        pa.pais_nombre,
        COUNT(DISTINCT pa.presentacion_id) as presentaciones_asistidas,
        SUM(pa.tiempo_total_minutos) as tiempo_total_minutos,
        AVG(ff.calificacion_general) as calificacion_promedio
    FROM participantes pa
    LEFT JOIN formulario_final ff ON pa.presentacion_id = ff.presentacion_id
    WHERE pa.presentacion_id IN (
        SELECT id FROM presentaciones WHERE grupo_id = ?
    )
    GROUP BY pa.email, pa.nombre, pa.pais_nombre
    ORDER BY presentaciones_asistidas DESC, tiempo_total_minutos DESC
    LIMIT 10
", [$grupo_id]);

// Estadísticas por mes (últimos 12 meses)
$stats_mensuales = $db->fetchAll("
    SELECT 
        DATE_FORMAT(p.created_at, '%Y-%m') as mes,
        COUNT(DISTINCT p.id) as presentaciones,
        COUNT(DISTINCT pa.id) as participantes,
        AVG(ff.calificacion_general) as calificacion_promedio
    FROM presentaciones p
    LEFT JOIN participantes pa ON p.id = pa.presentacion_id
    LEFT JOIN formulario_final ff ON p.id = ff.presentacion_id
    WHERE p.grupo_id = ?
    AND p.created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(p.created_at, '%Y-%m')
    ORDER BY mes DESC
", [$grupo_id]);

// Distribución geográfica de participantes
$distribucion_geografica = $db->fetchAll("
    SELECT 
        pa.pais_nombre,
        COUNT(*) as total_participantes,
        COUNT(DISTINCT pa.email) as participantes_unicos
    FROM participantes pa
    WHERE pa.presentacion_id IN (
        SELECT id FROM presentaciones WHERE grupo_id = ?
    )
    AND pa.pais_nombre IS NOT NULL
    GROUP BY pa.pais_nombre
    ORDER BY total_participantes DESC
    LIMIT 10
", [$grupo_id]);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-chart-bar"></i> Reportes y Estadísticas</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Reportes</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Filtros de Fecha -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-calendar"></i> Filtros de Período</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Fecha Desde</label>
                                    <input type="date" name="fecha_desde" class="form-control" value="<?= e($fecha_desde) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Fecha Hasta</label>
                                    <input type="date" name="fecha_hasta" class="form-control" value="<?= e($fecha_hasta) ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fas fa-filter"></i> Aplicar Filtros
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Estadísticas Generales -->
                <div class="row">
                    <div class="col-lg-2 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?= $stats_generales['total_presentaciones'] ?></h3>
                                <p>Total Presentaciones</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= $stats_generales['total_participantes'] ?></h3>
                                <p>Total Participantes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= $stats_generales['total_slides'] ?></h3>
                                <p>Total Slides</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-images"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-6">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3><?= $stats_generales['total_evaluaciones'] ?></h3>
                                <p>Total Evaluaciones</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3><?= $stats_periodo['presentaciones_periodo'] ?></h3>
                                <p>En Período</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-calendar-week"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-2 col-6">
                        <div class="small-box bg-secondary">
                            <div class="inner">
                                <h3><?= number_format($stats_generales['calificacion_promedio'] ?? 0, 1) ?></h3>
                                <p>Calificación Promedio</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Gráficos -->
                <div class="row">
                    <!-- Gráfico de Actividad Mensual -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Actividad Mensual</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="graficoMensual" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Distribución Geográfica -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Distribución Geográfica</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="graficoGeografico" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tablas de Datos -->
                <div class="row">
                    <!-- Top Presentaciones -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Top 5 Presentaciones Más Populares</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Presentación</th>
                                            <th class="text-right">Participantes</th>
                                            <th class="text-right">Calificación</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_presentaciones as $pres): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($pres['titulo']) ?></strong><br>
                                                <small class="text-muted">
                                                    <?= ucfirst($pres['estado']) ?> - 
                                                    <?= formatearFecha($pres['created_at'], 'd/m/Y') ?>
                                                </small>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge-primary"><?= $pres['total_participantes'] ?></span>
                                            </td>
                                            <td class="text-right">
                                                <?php if ($pres['calificacion_promedio']): ?>
                                                    <span class="badge badge-success">
                                                        <?= number_format($pres['calificacion_promedio'], 1) ?>/5
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">Sin calificaciones</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Participantes Más Activos -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Participantes Más Activos</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Participante</th>
                                            <th class="text-right">Presentaciones</th>
                                            <th class="text-right">Tiempo (min)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($participantes_activos as $part): ?>
                                        <tr>
                                            <td>
                                                <strong><?= e($part['nombre']) ?></strong><br>
                                                <small class="text-muted"><?= e($part['email']) ?></small>
                                                <?php if ($part['pais_nombre']): ?>
                                                <br><small class="text-info"><?= e($part['pais_nombre']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge-info"><?= $part['presentaciones_asistidas'] ?></span>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge-success"><?= number_format($part['tiempo_total_minutos']) ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Estadísticas de Evaluaciones -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Estadísticas de Evaluaciones</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Evaluación</th>
                                            <th class="text-right">Completadas</th>
                                            <th class="text-right">Promedio %</th>
                                            <th class="text-right">Aprobadas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($stats_evaluaciones as $eval): ?>
                                        <tr>
                                            <td><strong><?= e($eval['titulo']) ?></strong></td>
                                            <td class="text-right">
                                                <span class="badge badge-primary"><?= $eval['evaluaciones_completadas'] ?></span>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge-info">
                                                    <?= number_format($eval['promedio_porcentaje'] ?? 0, 1) ?>%
                                                </span>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge-success"><?= $eval['aprobadas'] ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Acciones de Exportación -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Exportar Reportes</h3>
                            </div>
                            <div class="card-body">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-success dropdown-toggle" data-toggle="dropdown">
                                        <i class="fas fa-file-excel"></i> Exportar Excel
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="#" onclick="exportarReporte('excel', 'general')">
                                            <i class="fas fa-chart-bar"></i> Reporte General
                                        </a>
                                        <a class="dropdown-item" href="#" onclick="exportarReporte('excel', 'presentaciones')">
                                            <i class="fas fa-chalkboard-teacher"></i> Presentaciones
                                        </a>
                                        <a class="dropdown-item" href="#" onclick="exportarReporte('excel', 'participantes')">
                                            <i class="fas fa-users"></i> Participantes
                                        </a>
                                        <a class="dropdown-item" href="#" onclick="exportarReporte('excel', 'evaluaciones')">
                                            <i class="fas fa-clipboard-check"></i> Evaluaciones
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="btn-group ml-2">
                                    <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown">
                                        <i class="fas fa-file-pdf"></i> Exportar PDF
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="#" onclick="exportarReporte('pdf', 'general')">
                                            <i class="fas fa-file-pdf"></i> Reporte General
                                        </a>
                                        <a class="dropdown-item" href="#" onclick="exportarReporte('pdf', 'presentaciones')">
                                            <i class="fas fa-file-pdf"></i> Presentaciones
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    // Datos para gráficos
    const datosMensuales = " . json_encode($stats_mensuales) . ";
    const datosGeograficos = " . json_encode($distribucion_geografica) . ";
    
    // Gráfico de actividad mensual
    const ctxMensual = document.getElementById('graficoMensual').getContext('2d');
    new Chart(ctxMensual, {
        type: 'line',
        data: {
            labels: datosMensuales.map(d => d.mes),
            datasets: [{
                label: 'Presentaciones',
                data: datosMensuales.map(d => d.presentaciones),
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.1
            }, {
                label: 'Participantes',
                data: datosMensuales.map(d => d.participantes),
                borderColor: 'rgb(255, 99, 132)',
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    
    // Gráfico de distribución geográfica
    const ctxGeo = document.getElementById('graficoGeografico').getContext('2d');
    new Chart(ctxGeo, {
        type: 'doughnut',
        data: {
            labels: datosGeograficos.map(d => d.pais_nombre),
            datasets: [{
                data: datosGeograficos.map(d => d.total_participantes),
                backgroundColor: [
                    '#FF6384',
                    '#36A2EB',
                    '#FFCE56',
                    '#4BC0C0',
                    '#9966FF',
                    '#FF9F40',
                    '#FF6384',
                    '#C9CBCF',
                    '#4BC0C0',
                    '#FF6384'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
    
    function exportarReporte(formato, tipo) {
        const params = new URLSearchParams(window.location.search);
        params.set('formato', formato);
        params.set('tipo', tipo);
        window.location.href = 'ajax/exportar-reportes.php?' + params.toString();
    }
</script>
";

include 'includes/footer.php';
?>
