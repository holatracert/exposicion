<?php
/**
 * Gestión de Evaluaciones
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Verificar permisos
$permisosHelper = new PermisosHelper();
if (!$permisosHelper->puedeLeer('evaluaciones')) {
    flash('error', 'No tienes permisos para acceder a las evaluaciones', 'danger');
    redirect(APP_URL . '/admin/index.php');
}

$page_title = 'Evaluaciones';
$current_page = 'evaluaciones';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Filtros
$filtro_presentacion = $_GET['presentacion_id'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';
$filtro_buscar = $_GET['buscar'] ?? '';

// Obtener presentaciones para el filtro
$presentaciones = $db->fetchAll("
    SELECT id, titulo 
    FROM presentaciones 
    WHERE grupo_id = ? 
    ORDER BY titulo
", [$grupo_id]);

// Construir consulta con filtros
$where = ['p.grupo_id = ?'];
$params = [$grupo_id];

if ($filtro_presentacion) {
    $where[] = 'e.presentacion_id = ?';
    $params[] = $filtro_presentacion;
}

if ($filtro_estado) {
    $where[] = 'p.estado = ?';
    $params[] = $filtro_estado;
}

if ($filtro_fecha_desde) {
    $where[] = 'e.created_at >= ?';
    $params[] = $filtro_fecha_desde;
}

if ($filtro_fecha_hasta) {
    $where[] = 'e.created_at <= ?';
    $params[] = $filtro_fecha_hasta . ' 23:59:59';
}

if ($filtro_buscar) {
    $where[] = '(e.titulo LIKE ? OR e.descripcion LIKE ?)';
    $params[] = "%$filtro_buscar%";
    $params[] = "%$filtro_buscar%";
}

$sql = "SELECT e.*, 
               p.titulo as presentacion_titulo,
               p.estado as presentacion_estado,
               COUNT(DISTINCT rp.id) as total_respuestas,
               AVG(prog.porcentaje) as puntuacion_promedio
        FROM evaluaciones e
        LEFT JOIN presentaciones p ON e.presentacion_id = p.id
        LEFT JOIN progreso_participantes prog ON e.id = prog.evaluacion_id
        LEFT JOIN respuestas_participantes rp ON e.id = rp.pregunta_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY e.id
        ORDER BY e.created_at DESC";

$evaluaciones = $db->fetchAll($sql, $params);

// Estadísticas
$stats = $db->fetchOne("
    SELECT 
        COUNT(DISTINCT e.id) as total,
        SUM(CASE WHEN p.estado = 'publicada' THEN 1 ELSE 0 END) as activas,
        SUM(CASE WHEN p.estado = 'finalizada' THEN 1 ELSE 0 END) as finalizadas,
        SUM(CASE WHEN p.estado = 'borrador' THEN 1 ELSE 0 END) as borradores
    FROM evaluaciones e
    JOIN presentaciones p ON e.presentacion_id = p.id
    WHERE p.grupo_id = ?
", [$grupo_id]);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-clipboard-check"></i> Evaluaciones</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Evaluaciones</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Estadísticas -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?= $stats['total'] ?></h3>
                                <p>Total Evaluaciones</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= $stats['activas'] ?></h3>
                                <p>Activas</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-play"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= $stats['finalizadas'] ?></h3>
                                <p>Finalizadas</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-secondary">
                            <div class="inner">
                                <h3><?= $stats['borradores'] ?></h3>
                                <p>Borradores</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-edit"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filtros -->
                <div class="card collapsed-card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body" style="display: none;">
                        <form method="GET" class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Presentación</label>
                                    <select name="presentacion_id" class="form-control select2">
                                        <option value="">Todas</option>
                                        <?php foreach ($presentaciones as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $filtro_presentacion == $p['id'] ? 'selected' : '' ?>>
                                            <?= e($p['titulo']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Estado</label>
                                    <select name="estado" class="form-control">
                                        <option value="">Todos</option>
                                        <option value="borrador" <?= $filtro_estado === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                                        <option value="activa" <?= $filtro_estado === 'activa' ? 'selected' : '' ?>>Activa</option>
                                        <option value="finalizada" <?= $filtro_estado === 'finalizada' ? 'selected' : '' ?>>Finalizada</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Desde</label>
                                    <input type="date" name="fecha_desde" class="form-control" value="<?= e($filtro_fecha_desde) ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Hasta</label>
                                    <input type="date" name="fecha_hasta" class="form-control" value="<?= e($filtro_fecha_hasta) ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Buscar</label>
                                    <input type="text" name="buscar" class="form-control" placeholder="Título o descripción..." value="<?= e($filtro_buscar) ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-1">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <?php if ($filtro_presentacion || $filtro_estado || $filtro_fecha_desde || $filtro_fecha_hasta || $filtro_buscar): ?>
                        <div class="text-center mt-2">
                            <a href="evaluaciones.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar Filtros
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Acciones -->
                <div class="row mb-3">
                    <div class="col-12">
                        <?php if ($permisosHelper->puedeCrear('evaluaciones')): ?>
                        <a href="evaluacion-crear.php" class="btn btn-success">
                            <i class="fas fa-plus"></i> Nueva Evaluación
                        </a>
                        <?php endif; ?>
                        
                        <div class="btn-group float-right">
                            <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown">
                                <i class="fas fa-download"></i> Exportar
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" onclick="exportarEvaluaciones('csv')">
                                    <i class="fas fa-file-csv"></i> CSV
                                </a>
                                <a class="dropdown-item" href="#" onclick="exportarEvaluaciones('excel')">
                                    <i class="fas fa-file-excel"></i> Excel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tabla de Evaluaciones -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Lista de Evaluaciones</h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-striped table-valign-middle">
                            <thead>
                                <tr>
                                    <th>Título</th>
                                    <th>Presentación</th>
                                    <th>Estado</th>
                                    <th>Fecha Inicio</th>
                                    <th>Fecha Fin</th>
                                    <th>Respuestas</th>
                                    <th>Puntuación Promedio</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($evaluaciones) > 0): ?>
                                    <?php foreach ($evaluaciones as $eval): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($eval['titulo']) ?></strong>
                                            <?php if ($eval['descripcion']): ?>
                                            <br><small class="text-muted"><?= e(truncar($eval['descripcion'], 50)) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= e($eval['presentacion_titulo'] ?? 'Sin presentación') ?>
                                        </td>
                                        <td>
                                            <?php
                                            $estado = $eval['presentacion_estado'] ?? 'borrador';
                                            $badge_color = [
                                                'borrador' => 'secondary',
                                                'publicada' => 'success',
                                                'finalizada' => 'warning'
                                            ];
                                            $color = $badge_color[$estado] ?? 'secondary';
                                            ?>
                                            <span class="badge badge-<?= $color ?>">
                                                <?= ucfirst($estado) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= formatearFecha($eval['created_at'], 'd/m/Y H:i') ?>
                                        </td>
                                        <td>
                                            -
                                        </td>
                                        <td>
                                            <span class="badge badge-info"><?= $eval['total_respuestas'] ?></span>
                                        </td>
                                        <td>
                                            <?php if ($eval['puntuacion_promedio']): ?>
                                                <span class="badge badge-success">
                                                    <?= number_format($eval['puntuacion_promedio'], 1) ?>/5
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Sin respuestas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="evaluacion-ver.php?id=<?= $eval['id'] ?>" 
                                                   class="btn btn-sm btn-info" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($permisosHelper->puedeActualizar('evaluaciones')): ?>
                                                <a href="evaluacion-editar.php?id=<?= $eval['id'] ?>" 
                                                   class="btn btn-sm btn-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($eval['estado'] === 'activa' && $permisosHelper->puedeActualizar('evaluaciones')): ?>
                                                <button onclick="finalizarEvaluacion(<?= $eval['id'] ?>)" 
                                                        class="btn btn-sm btn-success" title="Finalizar">
                                                    <i class="fas fa-stop"></i>
                                                </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($permisosHelper->puedeEliminar('evaluaciones')): ?>
                                                <button onclick="eliminarEvaluacion(<?= $eval['id'] ?>)" 
                                                        class="btn btn-sm btn-danger" title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            No hay evaluaciones para mostrar con los filtros seleccionados
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    function finalizarEvaluacion(id) {
        confirmarEliminacion(function() {
            $.post('ajax/evaluacion-finalizar.php', {id: id}, function(response) {
                if (response.success) {
                    showToast('success', 'Evaluación finalizada correctamente');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showToast('error', response.message || 'Error al finalizar evaluación');
                }
            });
        });
    }
    
    function eliminarEvaluacion(id) {
        confirmarEliminacion(function() {
            $.post('ajax/evaluacion-eliminar.php', {id: id}, function(response) {
                if (response.success) {
                    showToast('success', 'Evaluación eliminada correctamente');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showToast('error', response.message || 'Error al eliminar evaluación');
                }
            });
        });
    }
    
    function exportarEvaluaciones(formato) {
        const params = new URLSearchParams(window.location.search);
        params.set('formato', formato);
        window.location.href = 'ajax/exportar-evaluaciones.php?' + params.toString();
    }
</script>
";

include 'includes/footer.php';
?>
