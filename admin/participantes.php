<?php
/**
 * Gestión de Participantes
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Verificar permisos
$permisosHelper = new PermisosHelper();
if (!$permisosHelper->puedeLeer('participantes')) {
    flash('error', 'No tienes permisos para acceder a los participantes', 'danger');
    redirect(APP_URL . '/admin/index.php');
}

$page_title = 'Participantes';
$current_page = 'participantes';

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
$where = ['pr.grupo_id = ?'];
$params = [$grupo_id];

if ($filtro_presentacion) {
    $where[] = 'p.presentacion_id = ?';
    $params[] = $filtro_presentacion;
}

if ($filtro_estado) {
    $where[] = 'p.esta_conectado = ?';
    $params[] = ($filtro_estado === 'activo') ? 1 : 0;
}

if ($filtro_fecha_desde) {
    $where[] = 'p.created_at >= ?';
    $params[] = $filtro_fecha_desde;
}

if ($filtro_fecha_hasta) {
    $where[] = 'p.created_at <= ?';
    $params[] = $filtro_fecha_hasta . ' 23:59:59';
}

if ($filtro_buscar) {
    $where[] = '(p.nombre LIKE ? OR p.email LIKE ? OR p.telefono LIKE ?)';
    $params[] = "%$filtro_buscar%";
    $params[] = "%$filtro_buscar%";
    $params[] = "%$filtro_buscar%";
}

$sql = "SELECT p.*, 
               pr.titulo as presentacion_titulo,
               COUNT(DISTINCT prog.id) as evaluaciones_completadas,
               AVG(prog.porcentaje) as puntuacion_promedio
        FROM participantes p
        LEFT JOIN presentaciones pr ON p.presentacion_id = pr.id
        LEFT JOIN progreso_participantes prog ON p.id = prog.participante_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY p.id
        ORDER BY p.created_at DESC";

$participantes = $db->fetchAll($sql, $params);

// Estadísticas
$stats = $db->fetchOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN esta_conectado = 1 THEN 1 ELSE 0 END) as activos,
        SUM(CASE WHEN esta_conectado = 0 THEN 1 ELSE 0 END) as inactivos,
        COUNT(DISTINCT email) as emails_unicos
    FROM participantes p
    JOIN presentaciones pr ON p.presentacion_id = pr.id
    WHERE pr.grupo_id = ?
", [$grupo_id]);

// Estadísticas por presentación
$stats_presentaciones = $db->fetchAll("
    SELECT pr.titulo, COUNT(p.id) as total_participantes
    FROM presentaciones pr
    LEFT JOIN participantes p ON pr.id = p.presentacion_id
    WHERE pr.grupo_id = ?
    GROUP BY pr.id, pr.titulo
    ORDER BY total_participantes DESC
    LIMIT 5
", [$grupo_id]);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-users"></i> Participantes</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Participantes</li>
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
                                <p>Total Participantes</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= $stats['activos'] ?></h3>
                                <p>Activos</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= $stats['inactivos'] ?></h3>
                                <p>Inactivos</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-primary">
                            <div class="inner">
                                <h3><?= $stats['emails_unicos'] ?></h3>
                                <p>Emails Únicos</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-envelope"></i>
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
                                        <option value="activo" <?= $filtro_estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                                        <option value="inactivo" <?= $filtro_estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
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
                                    <input type="text" name="buscar" class="form-control" placeholder="Nombre, email o teléfono..." value="<?= e($filtro_buscar) ?>">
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
                            <a href="participantes.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar Filtros
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Acciones -->
                <div class="row mb-3">
                    <div class="col-12">
                        <?php if ($permisosHelper->puedeCrear('participantes')): ?>
                        <a href="participante-crear.php" class="btn btn-success">
                            <i class="fas fa-plus"></i> Nuevo Participante
                        </a>
                        <?php endif; ?>
                        
                        <div class="btn-group float-right">
                            <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown">
                                <i class="fas fa-download"></i> Exportar
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" onclick="exportarParticipantes('csv')">
                                    <i class="fas fa-file-csv"></i> CSV
                                </a>
                                <a class="dropdown-item" href="#" onclick="exportarParticipantes('excel')">
                                    <i class="fas fa-file-excel"></i> Excel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tabla de Participantes -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Lista de Participantes</h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-striped table-valign-middle">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Presentación</th>
                                    <th>Estado</th>
                                    <th>Fecha Registro</th>
                                    <th>Evaluaciones</th>
                                    <th>Puntuación Promedio</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($participantes) > 0): ?>
                                    <?php foreach ($participantes as $part): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img class="img-circle img-sm" 
                                                     src="https://ui-avatars.com/api/?name=<?= urlencode($part['nombre']) ?>&size=32" 
                                                     alt="Avatar">
                                                <div class="ml-2">
                                                    <strong><?= e($part['nombre']) ?></strong>
                                                    <?php if ($part['pais_nombre']): ?>
                                                    <br><small class="text-muted"><?= e($part['pais_nombre']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="mailto:<?= e($part['email']) ?>"><?= e($part['email']) ?></a>
                                        </td>
                                        <td>
                                            <?= $part['telefono'] ? e($part['telefono']) : '-' ?>
                                        </td>
                                        <td>
                                            <?= e($part['presentacion_titulo'] ?? 'Sin presentación') ?>
                                        </td>
                                        <td>
                                            <?php
                                            $estado = $part['esta_conectado'] ? 'activo' : 'inactivo';
                                            $badge_color = [
                                                'activo' => 'success',
                                                'inactivo' => 'danger'
                                            ];
                                            $color = $badge_color[$estado] ?? 'secondary';
                                            ?>
                                            <span class="badge badge-<?= $color ?>">
                                                <?= ucfirst($estado) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= formatearFecha($part['created_at'], 'd/m/Y H:i') ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-info"><?= $part['evaluaciones_completadas'] ?></span>
                                        </td>
                                        <td>
                                            <?php if ($part['puntuacion_promedio']): ?>
                                                <span class="badge badge-success">
                                                    <?= number_format($part['puntuacion_promedio'], 1) ?>/5
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Sin evaluaciones</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="participante-ver.php?id=<?= $part['id'] ?>" 
                                                   class="btn btn-sm btn-info" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($permisosHelper->puedeActualizar('participantes')): ?>
                                                <a href="participante-editar.php?id=<?= $part['id'] ?>" 
                                                   class="btn btn-sm btn-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($permisosHelper->puedeEliminar('participantes')): ?>
                                                <button onclick="eliminarParticipante(<?= $part['id'] ?>)" 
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
                                        <td colspan="9" class="text-center text-muted">
                                            No hay participantes para mostrar con los filtros seleccionados
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Estadísticas por Presentación -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Participantes por Presentación</h3>
                            </div>
                            <div class="card-body">
                                <?php if (count($stats_presentaciones) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Presentación</th>
                                                    <th class="text-right">Total Participantes</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($stats_presentaciones as $stat): ?>
                                                <tr>
                                                    <td><?= e($stat['titulo']) ?></td>
                                                    <td class="text-right">
                                                        <span class="badge badge-primary"><?= $stat['total_participantes'] ?></span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center">No hay datos disponibles</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    function eliminarParticipante(id) {
        confirmarEliminacion(function() {
            $.post('ajax/participante-eliminar.php', {id: id}, function(response) {
                if (response.success) {
                    showToast('success', 'Participante eliminado correctamente');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showToast('error', response.message || 'Error al eliminar participante');
                }
            });
        });
    }
    
    function exportarParticipantes(formato) {
        const params = new URLSearchParams(window.location.search);
        params.set('formato', formato);
        window.location.href = 'ajax/exportar-participantes.php?' + params.toString();
    }
</script>
";

include 'includes/footer.php';
?>
