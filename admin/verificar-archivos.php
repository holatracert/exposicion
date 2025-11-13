<?php
/**
 * Script de Verificación de Archivos
 * Diagnostica problemas con archivos subidos
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();

// Solo administradores pueden acceder
if ($usuario['rol_nivel'] < 80) {
    die('Acceso denegado');
}

$page_title = 'Verificación de Archivos';
$current_page = 'logs';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Obtener slides con imágenes
$slides_con_imagenes = $db->fetchAll("
    SELECT id, titulo, imagen, presentacion_id
    FROM slides 
    WHERE imagen IS NOT NULL AND imagen != ''
    ORDER BY id DESC
");

// Verificar cada imagen
$problemas = [];
foreach ($slides_con_imagenes as $slide) {
    $ruta_completa = UPLOADS_PATH . '/' . $slide['imagen'];
    $url_publica = APP_URL . '/uploads/' . $slide['imagen'];
    
    $problema = [
        'slide_id' => $slide['id'],
        'titulo' => $slide['titulo'],
        'imagen' => $slide['imagen'],
        'presentacion_id' => $slide['presentacion_id'],
        'ruta_completa' => $ruta_completa,
        'url_publica' => $url_publica,
        'existe' => file_exists($ruta_completa),
        'legible' => false,
        'tamano' => 0,
        'permisos' => '',
        'directorio' => ''
    ];
    
    if ($problema['existe']) {
        $problema['legible'] = is_readable($ruta_completa);
        $problema['tamano'] = filesize($ruta_completa);
        $problema['permisos'] = substr(sprintf('%o', fileperms($ruta_completa)), -4);
        $problema['directorio'] = dirname($ruta_completa);
    }
    
    $problemas[] = $problema;
}

// Verificar directorios
$directorios = [
    'uploads' => UPLOADS_PATH,
    'uploads/images' => UPLOADS_PATH . '/images',
    'uploads/audio' => UPLOADS_PATH . '/audio',
    'uploads/avatars' => UPLOADS_PATH . '/avatars'
];

$estado_directorios = [];
foreach ($directorios as $nombre => $ruta) {
    $estado_directorios[$nombre] = [
        'ruta' => $ruta,
        'existe' => is_dir($ruta),
        'escribible' => is_writable($ruta),
        'legible' => is_readable($ruta),
        'permisos' => is_dir($ruta) ? substr(sprintf('%o', fileperms($ruta)), -4) : 'N/A'
    ];
}

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-search"></i> Verificación de Archivos</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Verificación</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Estado de Directorios -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Estado de Directorios</h3>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Directorio</th>
                                        <th>Ruta</th>
                                        <th>Existe</th>
                                        <th>Escribible</th>
                                        <th>Legible</th>
                                        <th>Permisos</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($estado_directorios as $nombre => $estado): ?>
                                    <tr>
                                        <td><strong><?= e($nombre) ?></strong></td>
                                        <td><code><?= e($estado['ruta']) ?></code></td>
                                        <td>
                                            <?php if ($estado['existe']): ?>
                                                <span class="badge badge-success">Sí</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($estado['escribible']): ?>
                                                <span class="badge badge-success">Sí</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($estado['legible']): ?>
                                                <span class="badge badge-success">Sí</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">No</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><code><?= e($estado['permisos']) ?></code></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Verificación de Imágenes -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Verificación de Imágenes de Slides</h3>
                    </div>
                    <div class="card-body">
                        <?php if (count($problemas) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Slide ID</th>
                                            <th>Título</th>
                                            <th>Archivo</th>
                                            <th>Estado</th>
                                            <th>Tamaño</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($problemas as $problema): ?>
                                        <tr>
                                            <td><?= $problema['slide_id'] ?></td>
                                            <td><?= e($problema['titulo']) ?></td>
                                            <td><code><?= e($problema['imagen']) ?></code></td>
                                            <td>
                                                <?php if ($problema['existe'] && $problema['legible']): ?>
                                                    <span class="badge badge-success">OK</span>
                                                <?php elseif ($problema['existe'] && !$problema['legible']): ?>
                                                    <span class="badge badge-warning">No legible</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">No existe</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($problema['tamano'] > 0): ?>
                                                    <?= number_format($problema['tamano'] / 1024, 2) ?> KB
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($problema['existe'] && $problema['legible']): ?>
                                                    <a href="<?= e($problema['url_publica']) ?>" target="_blank" class="btn btn-sm btn-success">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </a>
                                                <?php else: ?>
                                                    <button onclick="eliminarReferenciaImagen(<?= $problema['slide_id'] ?>)" class="btn btn-sm btn-danger">
                                                        <i class="fas fa-trash"></i> Limpiar
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No hay slides con imágenes para verificar.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Información del Sistema -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Información del Sistema</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Configuración de Uploads</h5>
                                <ul class="list-unstyled">
                                    <li><strong>UPLOADS_PATH:</strong> <code><?= UPLOADS_PATH ?></code></li>
                                    <li><strong>UPLOADS_URL:</strong> <code><?= UPLOADS_URL ?></code></li>
                                    <li><strong>APP_URL:</strong> <code><?= APP_URL ?></code></li>
                                    <li><strong>MAX_FILE_SIZE:</strong> <?= number_format(MAX_FILE_SIZE / 1024 / 1024, 2) ?> MB</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h5>Extensiones Permitidas</h5>
                                <ul class="list-unstyled">
                                    <li><strong>Imágenes:</strong> <?= implode(', ', ALLOWED_IMAGE_EXTENSIONS) ?></li>
                                    <li><strong>Audio:</strong> <?= implode(', ', ALLOWED_AUDIO_EXTENSIONS) ?></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    function eliminarReferenciaImagen(slideId) {
        Swal.fire({
            title: '¿Limpiar referencia?',
            text: 'Esto eliminará la referencia a la imagen inexistente del slide',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, limpiar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('ajax/limpiar-imagen-slide.php', {id: slideId}, function(response) {
                    if (response.success) {
                        Swal.fire('Limpieza', 'Referencia eliminada correctamente', 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                });
            }
        });
    }
</script>
";

include 'includes/footer.php';
?>
