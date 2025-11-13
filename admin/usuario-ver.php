<?php
/**
 * Ver Usuario
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario_actual = usuarioActual();
$usuario_id = (int) ($_GET['id'] ?? 0);

if (!$usuario_id) {
    flash('error', 'ID de usuario no válido', 'danger');
    redirect('usuarios.php');
}

$db = Database::getInstance();
$permisosHelper = new PermisosHelper();

// Obtener usuario
$usuario = $db->fetchOne(
    "SELECT u.*, r.nombre as rol_nombre, r.nivel as rol_nivel, g.nombre as grupo_nombre
     FROM usuarios u
     LEFT JOIN roles r ON u.rol_id = r.id
     LEFT JOIN grupos g ON u.grupo_id = g.id
     WHERE u.id = ?",
    [$usuario_id]
);

if (!$usuario) {
    flash('error', 'Usuario no encontrado', 'danger');
    redirect('usuarios.php');
}

// Verificar permisos - Solo puede ver usuarios de nivel inferior o igual (excepto super admin)
$puede_ver = ($usuario_actual['rol_nivel'] > $usuario['rol_nivel']) || 
             ($usuario_actual['rol_nivel'] >= 100) || 
             ($usuario['id'] == $usuario_actual['id']);

if (!$puede_ver) {
    flash('error', 'No tienes permisos para ver este usuario', 'danger');
    redirect('usuarios.php');
}

// Obtener estadísticas del usuario
$stats = $db->fetchOne(
    "SELECT 
        COUNT(DISTINCT p.id) as total_presentaciones,
        COUNT(DISTINCT par.id) as total_participaciones,
        COUNT(DISTINCT e.id) as total_evaluaciones
     FROM usuarios u
     LEFT JOIN presentaciones p ON p.usuario_id = u.id
     LEFT JOIN participantes par ON par.usuario_id = u.id
     LEFT JOIN evaluaciones e ON e.usuario_id = u.id
     WHERE u.id = ?",
    [$usuario_id]
);

$page_title = 'Ver Usuario - ' . e($usuario['nombre'] . ' ' . $usuario['apellido']);
$current_page = 'usuarios';

include 'includes/header.php';
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Ver Usuario</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="usuarios.php">Usuarios</a></li>
                        <li class="breadcrumb-item active">Ver Usuario</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Información del Usuario -->
            <div class="row">
                <div class="col-md-4">
                    <div class="card card-primary">
                        <div class="card-body text-center">
                            <div class="user-avatar mb-3">
                                <?php if ($usuario['avatar']): ?>
                                    <img src="<?= UPLOADS_URL ?>/avatars/<?= e($usuario['avatar']) ?>" 
                                         class="img-circle elevation-2" width="100" height="100" 
                                         alt="Avatar">
                                <?php else: ?>
                                    <div class="img-circle elevation-2 bg-primary d-flex align-items-center justify-content-center" 
                                         style="width: 100px; height: 100px; margin: 0 auto;">
                                        <i class="fas fa-user fa-3x text-white"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <h3><?= e($usuario['nombre'] . ' ' . $usuario['apellido']) ?></h3>
                            <p class="text-muted"><?= e($usuario['email']) ?></p>
                            <span class="badge badge-<?= $usuario['rol_nivel'] >= 80 ? 'danger' : ($usuario['rol_nivel'] >= 50 ? 'warning' : 'info') ?> badge-lg">
                                <?= e($usuario['rol_nombre']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Información Personal</h3>
                            <div class="card-tools">
                                <?php if (($usuario_actual['rol_nivel'] > $usuario['rol_nivel'] && $permisosHelper->puedeActualizar('usuarios')) || $usuario['id'] == $usuario_actual['id']): ?>
                                <a href="usuario-editar.php?id=<?= $usuario['id'] ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Editar
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Nombre:</strong></td>
                                            <td><?= e($usuario['nombre']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Apellido:</strong></td>
                                            <td><?= e($usuario['apellido']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Email:</strong></td>
                                            <td>
                                                <a href="mailto:<?= e($usuario['email']) ?>"><?= e($usuario['email']) ?></a>
                                                <?php if (!$usuario['email_verificado']): ?>
                                                <br><small class="text-warning"><i class="fas fa-exclamation-triangle"></i> Sin verificar</small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>País:</strong></td>
                                            <td><?= e($usuario['pais_nombre']) ?></td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>Rol:</strong></td>
                                            <td>
                                                <span class="badge badge-<?= $usuario['rol_nivel'] >= 80 ? 'danger' : ($usuario['rol_nivel'] >= 50 ? 'warning' : 'info') ?>">
                                                    <?= e($usuario['rol_nombre']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Grupo:</strong></td>
                                            <td><?= e($usuario['grupo_nombre']) ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Estado:</strong></td>
                                            <td>
                                                <?php if ($usuario['activo']): ?>
                                                    <span class="badge badge-success">Activo</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Último Acceso:</strong></td>
                                            <td>
                                                <?php if ($usuario['ultimo_acceso']): ?>
                                                    <?= formatearFecha($usuario['ultimo_acceso'], 'd/m/Y H:i') ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Nunca</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Estadísticas -->
            <div class="row">
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-primary"><i class="fas fa-presentation"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Presentaciones</span>
                            <span class="info-box-number"><?= $stats['total_presentaciones'] ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Participaciones</span>
                            <span class="info-box-number"><?= $stats['total_participaciones'] ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box">
                        <span class="info-box-icon bg-warning"><i class="fas fa-poll"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Evaluaciones</span>
                            <span class="info-box-number"><?= $stats['total_evaluaciones'] ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Acciones -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center">
                            <a href="usuarios.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver a Usuarios
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include 'includes/footer.php'; ?>
