<?php
/**
 * Lista de presentaciones
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$permisosHelper = new PermisosHelper();
$permisosHelper->requierePermiso('presentaciones', 'read');

$page_title = 'Presentaciones';
$current_page = 'presentaciones';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Filtros
$filtro_estado = $_GET['estado'] ?? '';
$filtro_buscar = $_GET['buscar'] ?? '';

// Construir query
$where = ['p.grupo_id = ?'];
$params = [$grupo_id];

if ($filtro_estado) {
    $where[] = 'p.estado = ?';
    $params[] = $filtro_estado;
}

if ($filtro_buscar) {
    $where[] = '(p.titulo LIKE ? OR p.descripcion LIKE ?)';
    $params[] = "%{$filtro_buscar}%";
    $params[] = "%{$filtro_buscar}%";
}

$sql = "SELECT p.*, u.nombre as creador_nombre,
               COUNT(DISTINCT pa.id) as total_participantes,
               COUNT(DISTINCT s.id) as total_slides,
               COUNT(DISTINCT e.id) as total_evaluaciones
        FROM presentaciones p
        LEFT JOIN usuarios u ON p.usuario_id = u.id
        LEFT JOIN participantes pa ON p.id = pa.presentacion_id
        LEFT JOIN slides s ON p.id = s.presentacion_id
        LEFT JOIN evaluaciones e ON p.id = e.presentacion_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY p.id
        ORDER BY p.created_at DESC";

$presentaciones = $db->fetchAll($sql, $params);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-chalkboard-teacher"></i> Presentaciones</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Presentaciones</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <?= mostrarFlash('success') ?>
                <?= mostrarFlash('error') ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Lista de Presentaciones</h3>
                        <div class="card-tools">
                            <?php if ($permisosHelper->puedeCrear('presentaciones')): ?>
                            <a href="presentacion-crear.php" class="btn btn-gradient">
                                <i class="fas fa-plus"></i> Nueva Presentación
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        
                        <!-- Filtros -->
                        <form method="GET" class="row mb-3">
                            <div class="col-md-4">
                                <input type="text" name="buscar" class="form-control" 
                                       placeholder="Buscar por título..." 
                                       value="<?= e($filtro_buscar) ?>">
                            </div>
                            <div class="col-md-3">
                                <select name="estado" class="form-control">
                                    <option value="">Todos los estados</option>
                                    <option value="borrador" <?= $filtro_estado === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                                    <option value="publicada" <?= $filtro_estado === 'publicada' ? 'selected' : '' ?>>Publicada</option>
                                    <option value="en_vivo" <?= $filtro_estado === 'en_vivo' ? 'selected' : '' ?>>En Vivo</option>
                                    <option value="finalizada" <?= $filtro_estado === 'finalizada' ? 'selected' : '' ?>>Finalizada</option>
                                    <option value="archivada" <?= $filtro_estado === 'archivada' ? 'selected' : '' ?>>Archivada</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Buscar
                                </button>
                            </div>
                            <?php if ($filtro_buscar || $filtro_estado): ?>
                            <div class="col-md-2">
                                <a href="presentaciones.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Limpiar
                                </a>
                            </div>
                            <?php endif; ?>
                        </form>
                        
                        <!-- Tabla -->
                        <div class="table-responsive">
                            <table id="tablaPresentaciones" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Estado</th>
                                        <th>Creador</th>
                                        <th>Slides</th>
                                        <th>Participantes</th>
                                        <th>Evaluaciones</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($presentaciones as $pres): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($pres['titulo']) ?></strong><br>
                                            <small class="text-muted"><?= e(truncar($pres['descripcion'] ?? '', 80)) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?= getBadgeClase($pres['estado']) ?>">
                                                <?= ucfirst($pres['estado']) ?>
                                            </span>
                                        </td>
                                        <td><?= e($pres['creador_nombre']) ?></td>
                                        <td><span class="badge badge-info"><?= $pres['total_slides'] ?></span></td>
                                        <td><span class="badge badge-success"><?= $pres['total_participantes'] ?></span></td>
                                        <td><span class="badge badge-warning"><?= $pres['total_evaluaciones'] ?></span></td>
                                        <td><?= formatearFecha($pres['created_at'], 'd/m/Y') ?></td>
                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a href="presentacion-ver.php?id=<?= $pres['id'] ?>" 
                                                   class="btn btn-sm btn-info" title="Ver">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
        <?php if ($pres['estado'] === 'en_vivo'): ?>
        <a href="../presentacion-unificada.php?id=<?= $pres['id'] ?>&modo=presentador"
           class="btn btn-sm btn-danger" title="Controlar Presentación">
            <i class="fas fa-tv"></i>
        </a>
        <a href="../presentacion-oyentes.php?id=<?= $pres['id'] ?>"
           class="btn btn-sm btn-success" title="Vista para Oyentes">
            <i class="fas fa-users"></i>
        </a>
        <?php endif; ?>
                                                
                                                <?php if ($permisosHelper->puedeActualizar('presentaciones')): ?>
                                                <a href="presentacion-editar.php?id=<?= $pres['id'] ?>" 
                                                   class="btn btn-sm btn-primary" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php endif; ?>
                                                
                                                <?php if ($permisosHelper->puedeEliminar('presentaciones')): ?>
                                                <button onclick="eliminarPresentacion(<?= $pres['id'] ?>)" 
                                                        class="btn btn-sm btn-danger" title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    $(document).ready(function() {
        $('#tablaPresentaciones').DataTable({
            order: [[6, 'desc']],
            columnDefs: [
                { orderable: false, targets: 7 }
            ]
        });
    });
    
    function eliminarPresentacion(id) {
        confirmarEliminacion(function() {
            $.ajax({
                url: 'ajax/presentacion-eliminar.php',
                method: 'POST',
                data: { id: id },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showToast('success', 'Presentación eliminada correctamente');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showToast('error', response.error || 'Error al eliminar');
                    }
                },
                error: function() {
                    showToast('error', 'Error de conexión');
                }
            });
        });
    }
</script>
";

include 'includes/footer.php';
?>

