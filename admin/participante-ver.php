<?php
/**
 * Ver Participante
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

$participante_id = (int) ($_GET['id'] ?? 0);

if (!$participante_id) {
    header('Location: participantes.php');
    exit;
}

$db = Database::getInstance();
$permisosHelper = new PermisosHelper();

// Verificar permisos
if (!$permisosHelper->puedeLeer('participantes')) {
    header('Location: index.php');
    exit;
}

// Obtener participante
$participante = $db->fetchOne(
    "SELECT p.*, pr.titulo as presentacion_titulo, pr.slug as presentacion_slug
     FROM participantes p
     LEFT JOIN presentaciones pr ON p.presentacion_id = pr.id
     WHERE p.id = ?",
    [$participante_id]
);

if (!$participante) {
    header('Location: participantes.php');
    exit;
}

// Obtener interacciones del participante
$interacciones = $db->fetchAll(
    "SELECT * FROM interacciones_presentacion 
     WHERE participante_id = ? 
     ORDER BY fecha_creacion DESC 
     LIMIT 20",
    [$participante_id]
);

$page_title = 'Ver Participante - ' . $participante['nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css" rel="stylesheet">
    <style>
        .participant-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .participant-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .info-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: bold;
            color: #666;
        }
        
        .info-value {
            color: #333;
        }
        
        .interaction-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #667eea;
        }
        
        .interaction-type {
            font-weight: bold;
            color: #667eea;
            text-transform: uppercase;
            font-size: 12px;
        }
        
        .interaction-data {
            margin-top: 5px;
            color: #666;
        }
        
        .interaction-time {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .country-flag {
            width: 24px;
            height: 16px;
            margin-right: 8px;
            border-radius: 2px;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini">
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-user"></i> Ver Participante
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                            <li class="breadcrumb-item"><a href="participantes.php">Participantes</a></li>
                            <li class="breadcrumb-item active">Ver</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <!-- Header del Participante -->
                <div class="participant-header">
                    <div class="d-flex align-items-center">
                        <div class="participant-avatar">
                            <?= strtoupper(substr($participante['nombre'], 0, 1)) ?>
                        </div>
                        <div class="ml-3">
                            <h2 class="mb-1"><?= e($participante['nombre']) ?></h2>
                            <p class="mb-0">
                                <i class="fas fa-envelope"></i> <?= e($participante['email']) ?>
                            </p>
                            <p class="mb-0">
                                <i class="fas fa-presentation"></i> <?= e($participante['presentacion_titulo']) ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Información Personal -->
                    <div class="col-md-6">
                        <div class="info-card">
                            <h5 class="mb-3">
                                <i class="fas fa-info-circle"></i> Información Personal
                            </h5>
                            
                            <div class="info-item">
                                <span class="info-label">Nombre:</span>
                                <span class="info-value"><?= e($participante['nombre']) ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Email:</span>
                                <span class="info-value"><?= e($participante['email']) ?></span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">País:</span>
                                <span class="info-value">
                                    <?php if ($participante['pais_codigo']): ?>
                                        <img src="https://flagcdn.com/16x12/<?= strtolower($participante['pais_codigo']) ?>.png" 
                                             class="country-flag" 
                                             alt="<?= e($participante['pais_nombre']) ?>">
                                        <?= e($participante['pais_nombre']) ?>
                                    <?php else: ?>
                                        No especificado
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">IP:</span>
                                <span class="info-value"><?= e($participante['ip_address']) ?></span>
                            </div>
                        </div>

                        <!-- Información de Actividad -->
                        <div class="info-card">
                            <h5 class="mb-3">
                                <i class="fas fa-chart-line"></i> Actividad
                            </h5>
                            
                            <div class="info-item">
                                <span class="info-label">Estado:</span>
                                <span class="info-value">
                                    <?php 
                                    $isActive = strtotime($participante['ultima_actividad']) > (time() - 300); // 5 minutos
                                    ?>
                                    <span class="status-badge <?= $isActive ? 'status-active' : 'status-inactive' ?>">
                                        <?= $isActive ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Última Actividad:</span>
                                <span class="info-value">
                                    <?= date('d/m/Y H:i:s', strtotime($participante['ultima_actividad'])) ?>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Fecha de Registro:</span>
                                <span class="info-value">
                                    <?= date('d/m/Y H:i:s', strtotime($participante['fecha_registro'])) ?>
                                </span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-label">Presentación:</span>
                                <span class="info-value">
                                    <a href="presentacion-ver.php?id=<?= $participante['presentacion_id'] ?>" 
                                       class="text-primary">
                                        <?= e($participante['presentacion_titulo']) ?>
                                    </a>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Interacciones -->
                    <div class="col-md-6">
                        <div class="info-card">
                            <h5 class="mb-3">
                                <i class="fas fa-comments"></i> Últimas Interacciones
                            </h5>
                            
                            <?php if (empty($interacciones)): ?>
                                <div class="text-center text-muted py-4">
                                    <i class="fas fa-comment-slash fa-3x mb-3"></i>
                                    <p>No hay interacciones registradas</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($interacciones as $interaccion): ?>
                                    <div class="interaction-item">
                                        <div class="interaction-type">
                                            <?php
                                            switch ($interaccion['tipo']) {
                                                case 'mensaje':
                                                    echo '<i class="fas fa-comment"></i> Mensaje';
                                                    break;
                                                case 'mano_levantada':
                                                    echo '<i class="fas fa-hand-paper"></i> Mano Levantada';
                                                    break;
                                                case 'reaccion':
                                                    echo '<i class="fas fa-heart"></i> Reacción';
                                                    break;
                                                default:
                                                    echo '<i class="fas fa-circle"></i> ' . ucfirst($interaccion['tipo']);
                                            }
                                            ?>
                                        </div>
                                        
                                        <?php if ($interaccion['datos']): ?>
                                            <?php $datos = json_decode($interaccion['datos'], true); ?>
                                            <?php if (isset($datos['mensaje'])): ?>
                                                <div class="interaction-data">
                                                    "<?= e($datos['mensaje']) ?>"
                                                </div>
                                            <?php elseif (isset($datos['tipo'])): ?>
                                                <div class="interaction-data">
                                                    Reacción: <?= e($datos['tipo']) ?>
                                                </div>
                                            <?php elseif (isset($datos['activo'])): ?>
                                                <div class="interaction-data">
                                                    <?= $datos['activo'] ? 'Mano levantada' : 'Mano bajada' ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <div class="interaction-time">
                                            <i class="fas fa-clock"></i> 
                                            <?= date('d/m/Y H:i:s', strtotime($interaccion['fecha_creacion'])) ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body text-center">
                                <a href="participantes.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Volver a Participantes
                                </a>
                                
                                <?php if ($permisosHelper->puedeActualizar('participantes')): ?>
                                    <a href="participante-editar.php?id=<?= $participante['id'] ?>" class="btn btn-primary">
                                        <i class="fas fa-edit"></i> Editar Participante
                                    </a>
                                <?php endif; ?>
                                
                                <a href="../presentacion.php?id=<?= $participante['presentacion_id'] ?>" class="btn btn-info">
                                    <i class="fas fa-tv"></i> Ver Presentación
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>
