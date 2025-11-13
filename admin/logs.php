<?php
/**
 * Logs de Auditoría
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Solo administradores y super admin pueden ver logs
if ($usuario['rol_nivel'] < 80) {
    flash('error', 'No tienes permisos para acceder a los logs de auditoría', 'danger');
    redirect(APP_URL . '/admin/index.php');
}

$page_title = 'Logs de Auditoría';
$current_page = 'logs';

$db = Database::getInstance();
$auditoriaHelper = new AuditoriaHelper();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Filtros
$filtro_accion = $_GET['accion'] ?? '';
$filtro_usuario = $_GET['usuario_id'] ?? '';
$filtro_severidad = $_GET['severidad'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';
$filtro_buscar = $_GET['buscar'] ?? '';

// Preparar filtros para el helper
$filtros = [
    'grupo_id' => $grupo_id,
    'limit' => 100,
    'offset' => 0
];

if ($filtro_accion) $filtros['accion'] = $filtro_accion;
if ($filtro_usuario) $filtros['usuario_id'] = $filtro_usuario;
if ($filtro_severidad) $filtros['severidad'] = $filtro_severidad;
if ($filtro_fecha_desde) $filtros['fecha_desde'] = $filtro_fecha_desde;
if ($filtro_fecha_hasta) $filtros['fecha_hasta'] = $filtro_fecha_hasta;

// Obtener logs
$logs = $auditoriaHelper->getLogs($filtros);

// Obtener estadísticas
$estadisticas = $auditoriaHelper->getEstadisticas($grupo_id, 30);

// Obtener usuarios para el filtro
$usuarios = $grupoHelper->getUsuariosGrupo($grupo_id);

// Acciones comunes
$acciones_comunes = [
    'login_exitoso', 'login_fallido', 'logout', 'crear', 'actualizar', 
    'eliminar', 'acceso_denegado', 'error_sistema', 'email_verificado'
];

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-history"></i> Logs de Auditoría</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Logs</li>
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
                                <h3><?= formatearNumero($estadisticas['total_acciones']) ?></h3>
                                <p>Total Acciones (30 días)</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-list"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= count($estadisticas['usuarios_activos']) ?></h3>
                                <p>Usuarios Activos</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <?php
                                $warnings = 0;
                                foreach ($estadisticas['por_severidad'] as $sev) {
                                    if ($sev['severidad'] === 'warning') $warnings = $sev['total'];
                                }
                                ?>
                                <h3><?= $warnings ?></h3>
                                <p>Advertencias</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <?php
                                $errors = 0;
                                foreach ($estadisticas['por_severidad'] as $sev) {
                                    if (in_array($sev['severidad'], ['error', 'critical'])) $errors += $sev['total'];
                                }
                                ?>
                                <h3><?= $errors ?></h3>
                                <p>Errores</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-exclamation-circle"></i>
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
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Acción</label>
                                    <select name="accion" class="form-control">
                                        <option value="">Todas</option>
                                        <?php foreach ($acciones_comunes as $accion): ?>
                                        <option value="<?= $accion ?>" <?= $filtro_accion === $accion ? 'selected' : '' ?>>
                                            <?= ucfirst(str_replace('_', ' ', $accion)) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Usuario</label>
                                    <select name="usuario_id" class="form-control select2">
                                        <option value="">Todos</option>
                                        <?php foreach ($usuarios as $u): ?>
                                        <option value="<?= $u['id'] ?>" <?= $filtro_usuario == $u['id'] ? 'selected' : '' ?>>
                                            <?= e($u['nombre'] . ' ' . ($u['apellido'] ?? '')) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Severidad</label>
                                    <select name="severidad" class="form-control">
                                        <option value="">Todas</option>
                                        <option value="info" <?= $filtro_severidad === 'info' ? 'selected' : '' ?>>Info</option>
                                        <option value="warning" <?= $filtro_severidad === 'warning' ? 'selected' : '' ?>>Warning</option>
                                        <option value="error" <?= $filtro_severidad === 'error' ? 'selected' : '' ?>>Error</option>
                                        <option value="critical" <?= $filtro_severidad === 'critical' ? 'selected' : '' ?>>Critical</option>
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
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fas fa-search"></i> Buscar
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                        <?php if ($filtro_accion || $filtro_usuario || $filtro_severidad || $filtro_fecha_desde || $filtro_fecha_hasta): ?>
                        <div class="text-center mt-2">
                            <a href="logs.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar Filtros
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Tabla de Logs -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Últimos 100 Registros</h3>
                        <div class="card-tools">
                            <button onclick="exportarLogs()" class="btn btn-sm btn-success">
                                <i class="fas fa-file-excel"></i> Exportar CSV
                            </button>
                        </div>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-striped table-valign-middle">
                            <thead>
                                <tr>
                                    <th>Fecha/Hora</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Tabla</th>
                                    <th>Severidad</th>
                                    <th>IP</th>
                                    <th>Descripción</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($logs) > 0): ?>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td>
                                            <small><?= formatearFecha($log['created_at'], 'd/m/Y H:i:s') ?></small>
                                        </td>
                                        <td>
                                            <?= e($log['usuario_nombre'] ?? 'Sistema') ?><br>
                                            <small class="text-muted"><?= e($log['usuario_email'] ?? '') ?></small>
                                        </td>
                                        <td>
                                            <span class="badge badge-secondary">
                                                <?= e(str_replace('_', ' ', $log['accion'])) ?>
                                            </span>
                                        </td>
                                        <td><?= e($log['tabla_afectada'] ?? '-') ?></td>
                                        <td>
                                            <?php
                                            $badge_color = [
                                                'info' => 'info',
                                                'warning' => 'warning',
                                                'error' => 'danger',
                                                'critical' => 'dark'
                                            ];
                                            $color = $badge_color[$log['severidad']] ?? 'secondary';
                                            ?>
                                            <span class="badge badge-<?= $color ?>">
                                                <?= ucfirst($log['severidad']) ?>
                                            </span>
                                        </td>
                                        <td><small><?= e($log['ip_address']) ?></small></td>
                                        <td><?= e(truncar($log['descripcion'] ?? '', 60)) ?></td>
                                        <td>
                                            <button onclick="verDetalles(<?= $log['id'] ?>)" 
                                                    class="btn btn-sm btn-info" title="Ver detalles">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            No hay logs para mostrar con los filtros seleccionados
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Top 10 Acciones -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Top 10 Acciones (30 días)</h3>
                            </div>
                            <div class="card-body p-0">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Acción</th>
                                            <th class="text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estadisticas['por_accion'] as $accion): ?>
                                        <tr>
                                            <td><?= ucfirst(str_replace('_', ' ', $accion['accion'])) ?></td>
                                            <td class="text-right">
                                                <span class="badge badge-primary"><?= $accion['total'] ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Usuarios Más Activos (30 días)</h3>
                            </div>
                            <div class="card-body p-0">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Usuario</th>
                                            <th class="text-right">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($estadisticas['usuarios_activos'] as $user): ?>
                                        <tr>
                                            <td>
                                                <?= e($user['nombre']) ?><br>
                                                <small class="text-muted"><?= e($user['email']) ?></small>
                                            </td>
                                            <td class="text-right">
                                                <span class="badge badge-success"><?= $user['acciones'] ?></span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>

<!-- Modal de detalles -->
<div class="modal fade" id="modalDetalles" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalles del Log</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="modalDetallesContent">
                <div class="text-center">
                    <div class="spinner-border" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extra_js = "
<script>
    function verDetalles(logId) {
        $('#modalDetalles').modal('show');
        
        $.get('ajax/log-detalles.php?id=' + logId, function(response) {
            if (response.success) {
                let html = '<dl class=\"row\">';
                html += '<dt class=\"col-sm-3\">ID:</dt><dd class=\"col-sm-9\">' + response.log.id + '</dd>';
                html += '<dt class=\"col-sm-3\">Fecha:</dt><dd class=\"col-sm-9\">' + response.log.created_at + '</dd>';
                html += '<dt class=\"col-sm-3\">Usuario:</dt><dd class=\"col-sm-9\">' + (response.log.usuario_nombre || 'Sistema') + '</dd>';
                html += '<dt class=\"col-sm-3\">Acción:</dt><dd class=\"col-sm-9\"><span class=\"badge badge-secondary\">' + response.log.accion + '</span></dd>';
                html += '<dt class=\"col-sm-3\">Tabla:</dt><dd class=\"col-sm-9\">' + (response.log.tabla_afectada || '-') + '</dd>';
                html += '<dt class=\"col-sm-3\">Registro ID:</dt><dd class=\"col-sm-9\">' + (response.log.registro_id || '-') + '</dd>';
                html += '<dt class=\"col-sm-3\">Severidad:</dt><dd class=\"col-sm-9\"><span class=\"badge badge-' + getSeveridadColor(response.log.severidad) + '\">' + response.log.severidad + '</span></dd>';
                html += '<dt class=\"col-sm-3\">IP:</dt><dd class=\"col-sm-9\">' + response.log.ip_address + '</dd>';
                html += '<dt class=\"col-sm-3\">User Agent:</dt><dd class=\"col-sm-9\"><small>' + (response.log.user_agent || '-') + '</small></dd>';
                html += '<dt class=\"col-sm-3\">Descripción:</dt><dd class=\"col-sm-9\">' + (response.log.descripcion || '-') + '</dd>';
                
                if (response.log.datos_anteriores) {
                    html += '<dt class=\"col-sm-3\">Datos Anteriores:</dt><dd class=\"col-sm-9\"><pre>' + JSON.stringify(JSON.parse(response.log.datos_anteriores), null, 2) + '</pre></dd>';
                }
                
                if (response.log.datos_nuevos) {
                    html += '<dt class=\"col-sm-3\">Datos Nuevos:</dt><dd class=\"col-sm-9\"><pre>' + JSON.stringify(JSON.parse(response.log.datos_nuevos), null, 2) + '</pre></dd>';
                }
                
                html += '</dl>';
                
                $('#modalDetallesContent').html(html);
            } else {
                $('#modalDetallesContent').html('<div class=\"alert alert-danger\">Error al cargar detalles</div>');
            }
        });
    }
    
    function getSeveridadColor(severidad) {
        const colors = {
            'info': 'info',
            'warning': 'warning',
            'error': 'danger',
            'critical': 'dark'
        };
        return colors[severidad] || 'secondary';
    }
    
    function exportarLogs() {
        window.location.href = 'ajax/exportar-logs.php?' + window.location.search.substring(1);
    }
</script>
";

include 'includes/footer.php';
?>

