<?php
/**
 * Header del panel de administración
 */

if (!defined('ADMIN_AREA')) {
    die('Acceso denegado');
}

$usuario = usuarioActual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $page_title ?? 'Panel' ?> - <?= APP_NAME ?></title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <!-- Select2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        .main-header .navbar-nav .nav-link {
            height: 100%;
            display: flex;
            align-items: center;
        }
        
        .user-panel .info {
            padding-left: 10px;
        }
        
        .brand-link {
            font-weight: 600;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white !important;
        }
        
        .sidebar-dark-primary .nav-sidebar>.nav-item>.nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .content-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
        }
        
        .small-box {
            border-radius: 10px;
            transition: transform 0.3s;
        }
        
        .small-box:hover {
            transform: translateY(-5px);
        }
        
        .card {
            box-shadow: 0 0 20px rgba(0,0,0,0.05);
            border: none;
            border-radius: 10px;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        
        .btn-gradient:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
        }
        
        .navbar-badge {
            font-size: 0.6rem;
            padding: 2px 4px;
        }
    </style>
    
    <?php if (isset($extra_css)): ?>
        <?= $extra_css ?>
    <?php endif; ?>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="<?= APP_URL ?>/admin/index.php" class="nav-link">
                    <i class="fas fa-home"></i> Inicio
                </a>
            </li>
        </ul>

        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
            <!-- Notifications -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-bell"></i>
                    <span class="badge badge-warning navbar-badge" id="notif-count">0</span>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-item dropdown-header">Notificaciones</span>
                    <div class="dropdown-divider"></div>
                    <div id="notif-list">
                        <a href="#" class="dropdown-item text-center text-muted">
                            No hay notificaciones
                        </a>
                    </div>
                </div>
            </li>
            
            <!-- User Menu -->
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="far fa-user"></i> <?= e($usuario['nombre']) ?>
                </a>
                <div class="dropdown-menu dropdown-menu-right">
                    <a href="<?= APP_URL ?>/admin/perfil.php" class="dropdown-item">
                        <i class="fas fa-user mr-2"></i> Mi Perfil
                    </a>
                    <a href="<?= APP_URL ?>/admin/configuracion.php" class="dropdown-item">
                        <i class="fas fa-cog mr-2"></i> Configuración
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= APP_URL ?>/logout.php" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                    </a>
                </div>
            </li>
        </ul>
    </nav>
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <!-- Brand Logo -->
        <a href="<?= APP_URL ?>/admin/index.php" class="brand-link text-center" style="padding: 15px;">
            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 35px; width: auto; display: block; margin: 0 auto;">
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Sidebar user panel -->
            <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                <div class="image">
                    <img src="<?= $usuario['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuario['nombre']) ?>" 
                         class="img-circle elevation-2" alt="User Image">
                </div>
                <div class="info">
                    <a href="<?= APP_URL ?>/admin/perfil.php" class="d-block">
                        <?= e($usuario['nombre']) ?><br>
                        <small class="text-muted"><?= e($usuario['rol_nombre']) ?></small>
                    </a>
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/index.php" class="nav-link <?= ($current_page ?? '') == 'dashboard' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <!-- Presentaciones -->
                    <?php if ((new PermisosHelper())->puedeLeer('presentaciones')): ?>
                    <li class="nav-item <?= in_array($current_page ?? '', ['presentaciones', 'presentacion-crear', 'presentacion-editar']) ? 'menu-open' : '' ?>">
                        <a href="#" class="nav-link <?= in_array($current_page ?? '', ['presentaciones', 'presentacion-crear', 'presentacion-editar']) ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-chalkboard-teacher"></i>
                            <p>
                                Presentaciones
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="<?= APP_URL ?>/admin/presentaciones.php" class="nav-link <?= ($current_page ?? '') == 'presentaciones' ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Todas las Presentaciones</p>
                                </a>
                            </li>
                            <?php if ((new PermisosHelper())->puedeCrear('presentaciones')): ?>
                            <li class="nav-item">
                                <a href="<?= APP_URL ?>/admin/presentacion-crear.php" class="nav-link <?= ($current_page ?? '') == 'presentacion-crear' ? 'active' : '' ?>">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Nueva Presentación</p>
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Evaluaciones -->
                    <?php if ((new PermisosHelper())->puedeLeer('evaluaciones')): ?>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/evaluaciones.php" class="nav-link <?= ($current_page ?? '') == 'evaluaciones' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-clipboard-check"></i>
                            <p>Evaluaciones</p>
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- Participantes -->
                    <?php if ((new PermisosHelper())->puedeLeer('participantes')): ?>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/participantes.php" class="nav-link <?= ($current_page ?? '') == 'participantes' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Participantes</p>
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- Reportes -->
                    <?php if ((new PermisosHelper())->tienePermiso('reportes', 'read')): ?>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/reportes.php" class="nav-link <?= ($current_page ?? '') == 'reportes' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-chart-bar"></i>
                            <p>Reportes y Estadísticas</p>
                        </a>
                    </li>
                    <?php endif; ?>

                    <li class="nav-header">ADMINISTRACIÓN</li>

                    <!-- Usuarios -->
                    <?php if ((new PermisosHelper())->puedeLeer('usuarios')): ?>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/usuarios.php" class="nav-link <?= ($current_page ?? '') == 'usuarios' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-user-shield"></i>
                            <p>Usuarios</p>
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- Planes y Suscripciones -->
                    <?php if ($usuario['rol_nivel'] >= 80): ?>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/planes.php" class="nav-link <?= ($current_page ?? '') == 'planes' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-box"></i>
                            <p>Planes</p>
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- Logs de Auditoría -->
                    <?php if ($usuario['rol_nivel'] >= 80): ?>
                    <li class="nav-item">
                        <a href="<?= APP_URL ?>/admin/logs.php" class="nav-link <?= ($current_page ?? '') == 'logs' ? 'active' : '' ?>">
                            <i class="nav-icon fas fa-history"></i>
                            <p>Logs de Auditoría</p>
                        </a>
                    </li>
                    <?php endif; ?>

                </ul>
            </nav>
            <!-- /.sidebar-menu -->
        </div>
        <!-- /.sidebar -->
    </aside>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">

    <!-- Sistema de Notificaciones de Presentaciones en Vivo -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let lastCheck = 0;
        
        function checkLivePresentations() {
            fetch('<?= APP_URL ?>/ajax/verificar-presentaciones-vivo.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.presentaciones_vivo.length > 0) {
                        updateNotificationUI(data.presentaciones_vivo);
                    }
                })
                .catch(error => console.error('Error verificando presentaciones:', error));
        }
        
        function updateNotificationUI(presentaciones) {
            const notifCount = document.getElementById('notif-count');
            const notifList = document.getElementById('notif-list');
            
            notifCount.textContent = presentaciones.length;
            notifCount.style.display = presentaciones.length > 0 ? 'inline' : 'none';
            
            notifList.innerHTML = '';
            
            presentaciones.forEach(presentacion => {
                const notifItem = document.createElement('a');
                notifItem.href = `../presentacion-interactiva.php?id=${presentacion.id}&modo=participante`;
                notifItem.className = 'dropdown-item';
                notifItem.innerHTML = `
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-tv text-danger"></i>
                        </div>
                        <div class="flex-grow-1 ml-3">
                            <div class="text-truncate">
                                <strong>${presentacion.titulo}</strong>
                            </div>
                            <div class="text-muted small">
                                ${presentacion.presentador_nombre} • ${presentacion.participantes_conectados} conectados
                            </div>
                        </div>
                    </div>
                `;
                notifList.appendChild(notifItem);
            });
            
            // Mostrar notificación toast si hay nuevas presentaciones
            if (presentaciones.length > 0 && lastCheck === 0) {
                showLiveNotification(presentaciones[0]);
            }
        }
        
        function showLiveNotification(presentacion) {
            // Usar SweetAlert2 para mostrar notificación
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '🎥 Presentación en Vivo',
                    html: `
                        <div class="text-left">
                            <h5>${presentacion.titulo}</h5>
                            <p><strong>Presentador:</strong> ${presentacion.presentador_nombre}</p>
                            <p><strong>Participantes:</strong> ${presentacion.participantes_conectados}</p>
                        </div>
                    `,
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Unirse',
                    cancelButtonText: 'Más tarde',
                    confirmButtonColor: '#667eea',
                    cancelButtonColor: '#6c757d',
                    timer: 10000,
                    timerProgressBar: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.open(`../presentacion-interactiva.php?id=${presentacion.id}&modo=participante`, '_blank');
                    }
                });
            }
        }
        
        // Verificar cada 30 segundos
        setInterval(checkLivePresentations, 30000);
        
        // Verificar inmediatamente
        checkLivePresentations();
    });
    </script>

