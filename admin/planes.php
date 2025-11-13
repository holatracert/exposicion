<?php
/**
 * Gestión de Planes y Suscripciones
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Solo administradores pueden ver planes
if ($usuario['rol_nivel'] < 80) {
    flash('error', 'No tienes permisos para acceder a esta sección', 'danger');
    redirect(APP_URL . '/admin/index.php');
}

$page_title = 'Planes y Suscripciones';
$current_page = 'planes';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();

// Obtener todos los planes
$planes = $db->fetchAll("SELECT * FROM planes ORDER BY orden ASC");

// Obtener grupo actual
$grupo = $grupoHelper->getGrupoActual();

// Obtener suscripción actual
$suscripcion_actual = $db->fetchOne(
    "SELECT s.*, p.nombre as plan_nombre 
     FROM suscripciones s
     JOIN planes p ON s.plan_id = p.id
     WHERE s.grupo_id = ? AND s.estado = 'activa'
     ORDER BY s.created_at DESC
     LIMIT 1",
    [$grupo['id']]
);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-box"></i> Planes y Suscripciones</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Planes</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Plan Actual -->
                <?php if ($suscripcion_actual): ?>
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">Tu Plan Actual</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h3><?= e($suscripcion_actual['plan_nombre']) ?></h3>
                                <p class="text-muted">
                                    Estado: <span class="badge badge-<?= getBadgeClase($suscripcion_actual['estado']) ?>">
                                        <?= ucfirst($suscripcion_actual['estado']) ?>
                                    </span>
                                </p>
                                <p><strong>Fecha de inicio:</strong> <?= formatearFecha($suscripcion_actual['fecha_inicio'], 'd/m/Y') ?></p>
                                <?php if ($suscripcion_actual['fecha_fin']): ?>
                                <p><strong>Fecha de vencimiento:</strong> <?= formatearFecha($suscripcion_actual['fecha_fin'], 'd/m/Y') ?></p>
                                <?php endif; ?>
                                <p><strong>Tipo:</strong> <?= ucfirst($suscripcion_actual['tipo_pago']) ?></p>
                            </div>
                            <div class="col-md-6">
                                <h4>Límites de tu plan</h4>
                                <?php
                                $limite_pres = $grupoHelper->verificarLimite('presentaciones');
                                $limite_part = $grupoHelper->verificarLimite('participantes');
                                $limite_alm = $grupoHelper->verificarLimite('almacenamiento');
                                ?>
                                <div class="mb-3">
                                    <strong>Presentaciones:</strong>
                                    <?= $limite_pres['usado'] ?> / <?= $limite_pres['maximo'] == -1 ? '∞' : $limite_pres['maximo'] ?>
                                    <div class="progress mt-1">
                                        <div class="progress-bar bg-<?= getPorcentajeColor($limite_pres['porcentaje'] ?? 0) ?>" 
                                             style="width: <?= min($limite_pres['porcentaje'] ?? 0, 100) ?>%"></div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <strong>Almacenamiento:</strong>
                                    <?= formatearTamano($limite_alm['usado'] * 1024 * 1024) ?> / 
                                    <?= $limite_alm['maximo'] == -1 ? '∞' : formatearTamano($limite_alm['maximo'] * 1024 * 1024) ?>
                                    <div class="progress mt-1">
                                        <div class="progress-bar bg-<?= getPorcentajeColor($limite_alm['porcentaje'] ?? 0) ?>" 
                                             style="width: <?= min($limite_alm['porcentaje'] ?? 0, 100) ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Planes Disponibles -->
                <h3 class="mb-3">Planes Disponibles</h3>
                <div class="row">
                    <?php foreach ($planes as $plan): ?>
                    <div class="col-md-3">
                        <div class="card <?= $suscripcion_actual && $suscripcion_actual['plan_id'] == $plan['id'] ? 'card-primary' : '' ?>">
                            <div class="card-header text-center">
                                <h4><?= e($plan['nombre']) ?></h4>
                            </div>
                            <div class="card-body">
                                <div class="text-center mb-3">
                                    <h2>
                                        <?php if ($plan['precio_mensual'] > 0): ?>
                                            $<?= number_format($plan['precio_mensual'], 2) ?>
                                            <small>/mes</small>
                                        <?php else: ?>
                                            GRATIS
                                        <?php endif; ?>
                                    </h2>
                                </div>
                                
                                <p class="text-muted"><?= e($plan['descripcion']) ?></p>
                                
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        <?= $plan['max_presentaciones'] == -1 ? 'Presentaciones ilimitadas' : $plan['max_presentaciones'] . ' presentaciones' ?>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        <?= $plan['max_participantes'] == -1 ? 'Participantes ilimitados' : $plan['max_participantes'] . ' participantes' ?>
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        <?= $plan['almacenamiento_gb'] ?> GB almacenamiento
                                    </li>
                                    <?php if ($plan['permite_audio']): ?>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Audio por slide
                                    </li>
                                    <?php endif; ?>
                                    <?php if ($plan['permite_reportes_avanzados']): ?>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Reportes avanzados
                                    </li>
                                    <?php endif; ?>
                                    <?php if ($plan['permite_exportar_datos']): ?>
                                    <li class="mb-2">
                                        <i class="fas fa-check text-success"></i>
                                        Exportar datos
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            <div class="card-footer text-center">
                                <?php if ($suscripcion_actual && $suscripcion_actual['plan_id'] == $plan['id']): ?>
                                    <span class="badge badge-success">Plan Actual</span>
                                <?php else: ?>
                                    <button onclick="cambiarPlan(<?= $plan['id'] ?>, '<?= e($plan['nombre']) ?>')" 
                                            class="btn btn-primary btn-block">
                                        Cambiar a este plan
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    function cambiarPlan(planId, planNombre) {
        Swal.fire({
            title: '¿Cambiar a ' + planNombre + '?',
            text: 'Tu plan actual será actualizado',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, cambiar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                showToast('info', 'Funcionalidad de pago en desarrollo. Contacta al administrador.');
            }
        });
    }
</script>
";

include 'includes/footer.php';
?>

