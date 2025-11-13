<?php
/**
 * Gestión de Usuarios
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Verificar permisos
$permisosHelper = new PermisosHelper();
if (!$permisosHelper->puedeLeer('usuarios')) {
    flash('error', 'No tienes permisos para acceder a la gestión de usuarios', 'danger');
    redirect(APP_URL . '/admin/index.php');
}

$page_title = 'Gestión de Usuarios';
$current_page = 'usuarios';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Filtros
$filtro_rol = $_GET['rol_id'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_buscar = $_GET['buscar'] ?? '';

// Obtener roles para el filtro
$roles = $db->fetchAll("
    SELECT id, nombre, nivel 
    FROM roles 
    ORDER BY nivel DESC
");

// Construir consulta con filtros
$where = ['u.grupo_id = ?'];
$params = [$grupo_id];

if ($filtro_rol) {
    $where[] = 'u.rol_id = ?';
    $params[] = $filtro_rol;
}

if ($filtro_estado) {
    if ($filtro_estado === 'activo') {
        $where[] = 'u.activo = 1';
    } elseif ($filtro_estado === 'inactivo') {
        $where[] = 'u.activo = 0';
    } elseif ($filtro_estado === 'sin_verificar') {
        $where[] = 'u.email_verificado = 0';
    }
}

if ($filtro_buscar) {
    $where[] = '(u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)';
    $params[] = "%$filtro_buscar%";
    $params[] = "%$filtro_buscar%";
    $params[] = "%$filtro_buscar%";
}

$sql = "SELECT u.*, 
               r.nombre as rol_nombre,
               r.nivel as rol_nivel,
               COUNT(DISTINCT p.id) as total_presentaciones,
               COUNT(DISTINCT pa.id) as total_participaciones
        FROM usuarios u
        LEFT JOIN roles r ON u.rol_id = r.id
        LEFT JOIN presentaciones p ON u.id = p.usuario_id
        LEFT JOIN participantes pa ON u.id = pa.usuario_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY u.id
        ORDER BY u.created_at DESC";

$usuarios = $db->fetchAll($sql, $params);

// Estadísticas
$stats = $db->fetchOne("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
        SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos,
        SUM(CASE WHEN email_verificado = 0 THEN 1 ELSE 0 END) as sin_verificar
    FROM usuarios 
    WHERE grupo_id = ?
", [$grupo_id]);

// Estadísticas por rol
$stats_roles = $db->fetchAll("
    SELECT 
        r.nombre as rol_nombre,
        COUNT(u.id) as total_usuarios
    FROM roles r
    LEFT JOIN usuarios u ON r.id = u.rol_id AND u.grupo_id = ?
    GROUP BY r.id, r.nombre
    ORDER BY r.nivel DESC
", [$grupo_id]);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-user-shield"></i> Gestión de Usuarios</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Usuarios</li>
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
                                <p>Total Usuarios</p>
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
                                <h3><?= $stats['sin_verificar'] ?></h3>
                                <p>Sin Verificar</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-times"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3><?= $stats['inactivos'] ?></h3>
                                <p>Inactivos</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-user-slash"></i>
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
                                    <label>Rol</label>
                                    <select name="rol_id" class="form-control select2">
                                        <option value="">Todos</option>
                                        <?php foreach ($roles as $rol): ?>
                                        <option value="<?= $rol['id'] ?>" <?= $filtro_rol == $rol['id'] ? 'selected' : '' ?>>
                                            <?= e($rol['nombre']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Estado</label>
                                    <select name="estado" class="form-control">
                                        <option value="">Todos</option>
                                        <option value="activo" <?= $filtro_estado === 'activo' ? 'selected' : '' ?>>Activo</option>
                                        <option value="inactivo" <?= $filtro_estado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                        <option value="sin_verificar" <?= $filtro_estado === 'sin_verificar' ? 'selected' : '' ?>>Sin Verificar</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Buscar</label>
                                    <input type="text" name="buscar" class="form-control" placeholder="Nombre, apellido o email..." value="<?= e($filtro_buscar) ?>">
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
                        
                        <?php if ($filtro_rol || $filtro_estado || $filtro_buscar): ?>
                        <div class="text-center mt-2">
                            <a href="usuarios.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Limpiar Filtros
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Acciones -->
                <div class="row mb-3">
                    <div class="col-12">
                        <?php if ($permisosHelper->puedeCrear('usuarios')): ?>
                        <a href="usuario-crear.php" class="btn btn-success">
                            <i class="fas fa-plus"></i> Nuevo Usuario
                        </a>
                        <?php endif; ?>
                        
                        <div class="btn-group float-right">
                            <button type="button" class="btn btn-info dropdown-toggle" data-toggle="dropdown">
                                <i class="fas fa-download"></i> Exportar
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" onclick="exportarUsuarios('csv')">
                                    <i class="fas fa-file-csv"></i> CSV
                                </a>
                                <a class="dropdown-item" href="#" onclick="exportarUsuarios('excel')">
                                    <i class="fas fa-file-excel"></i> Excel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tabla de Usuarios -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Lista de Usuarios</h3>
                    </div>
                    <div class="card-body table-responsive p-0">
                        <table class="table table-striped table-valign-middle">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Último Acceso</th>
                                    <th>Actividad</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($usuarios) > 0): ?>
                                    <?php foreach ($usuarios as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img class="img-circle img-sm" 
                                                     src="<?= $user['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['nombre']) ?>" 
                                                     alt="Avatar">
                                                <div class="ml-2">
                                                    <strong><?= e($user['nombre'] . ' ' . ($user['apellido'] ?? '')) ?></strong>
                                                    <br><small class="text-muted">
                                                        <?= $user['pais_nombre'] ? e($user['pais_nombre']) : 'Sin ubicación' ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="mailto:<?= e($user['email']) ?>"><?= e($user['email']) ?></a>
                                            <?php if (!$user['email_verificado']): ?>
                                            <br><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Sin verificar</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= $user['rol_nivel'] >= 80 ? 'danger' : ($user['rol_nivel'] >= 50 ? 'warning' : 'info') ?>">
                                                <?= e($user['rol_nombre']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['activo']): ?>
                                                <span class="badge badge-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['ultimo_acceso']): ?>
                                                <?= formatearFecha($user['ultimo_acceso'], 'd/m/Y H:i') ?>
                                            <?php else: ?>
                                                <span class="text-muted">Nunca</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="row">
                                                <div class="col-6 text-center">
                                                    <small class="text-muted">Presentaciones</small><br>
                                                    <span class="badge badge-primary"><?= $user['total_presentaciones'] ?></span>
                                                </div>
                                                <div class="col-6 text-center">
                                                    <small class="text-muted">Participaciones</small><br>
                                                    <span class="badge badge-info"><?= $user['total_participaciones'] ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <?php 
                                                // Solo puede ver usuarios de nivel inferior o igual (excepto super admin)
                                                $puede_ver = ($usuario['rol_nivel'] > $user['rol_nivel']) || 
                                                           ($usuario['rol_nivel'] >= 100) || 
                                                           ($user['id'] == $usuario['id']);
                                                ?>
                                                
                                                <?php if ($puede_ver): ?>
                                                <a href="usuario-ver.php?id=<?= $user['id'] ?>" 
                                                   class="btn btn-sm btn-info" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Solo puede editar usuarios de nivel inferior o su propio perfil
                                                $puede_editar = (($usuario['rol_nivel'] > $user['rol_nivel']) && $permisosHelper->puedeActualizar('usuarios')) || 
                                                               ($user['id'] == $usuario['id']);
                                                ?>
                                                
                                                <?php if ($puede_editar): ?>
                                                <a href="usuario-editar.php?id=<?= $user['id'] ?>" 
                                                   class="btn btn-sm btn-warning" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Solo puede eliminar usuarios de nivel inferior y que no sea él mismo
                                                $puede_eliminar = ($user['id'] != $usuario['id']) && 
                                                                ($usuario['rol_nivel'] > $user['rol_nivel']) && 
                                                                $permisosHelper->puedeEliminar('usuarios');
                                                ?>
                                                
                                                <?php if ($puede_eliminar): ?>
                                                <button onclick="eliminarUsuario(<?= $user['id'] ?>)" 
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
                                        <td colspan="7" class="text-center text-muted">
                                            No hay usuarios para mostrar con los filtros seleccionados
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Estadísticas por Rol -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Distribución por Rol</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php foreach ($stats_roles as $stat): ?>
                                    <div class="col-md-3">
                                        <div class="info-box">
                                            <span class="info-box-icon bg-<?= $stat['total_usuarios'] > 0 ? 'primary' : 'secondary' ?>">
                                                <i class="fas fa-user-tag"></i>
                                            </span>
                                            <div class="info-box-content">
                                                <span class="info-box-text"><?= e($stat['rol_nombre']) ?></span>
                                                <span class="info-box-number"><?= $stat['total_usuarios'] ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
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
    function eliminarUsuario(id) {
        confirmarEliminacion(function() {
            $.post('ajax/usuario-eliminar.php', {id: id}, function(response) {
                if (response.success) {
                    showToast('success', 'Usuario eliminado correctamente');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                } else {
                    showToast('error', response.message || 'Error al eliminar usuario');
                }
            });
        });
    }
    
    function exportarUsuarios(formato) {
        const params = new URLSearchParams(window.location.search);
        params.set('formato', formato);
        window.location.href = 'ajax/exportar-usuarios.php?' + params.toString();
    }
</script>
";

include 'includes/footer.php';
?>
