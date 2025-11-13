<?php
/**
 * Crear Slide
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();
$presentacion_id = (int) ($_GET['presentacion_id'] ?? 0);

if (!$presentacion_id) {
    flash('error', 'ID de presentación no válido. Recibido: ' . ($_GET['presentacion_id'] ?? 'vacío'), 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Obtener presentación
$presentacion = $db->fetchOne(
    "SELECT p.*, u.nombre as presentador_nombre
     FROM presentaciones p
     JOIN usuarios u ON p.usuario_id = u.id
     WHERE p.id = ? AND p.grupo_id = ?",
    [$presentacion_id, $grupo_id]
);

if (!$presentacion) {
    flash('error', 'Presentación no encontrada', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

// Verificar permisos
if ($usuario['rol_nivel'] < 50 && $presentacion['usuario_id'] != $usuario['id']) {
    flash('error', 'No tienes permisos para agregar slides a esta presentación', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$page_title = 'Crear Slide';
$current_page = 'presentaciones';

$error = '';
$success = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $texto = trim($_POST['texto'] ?? '');
    $orden = (int) ($_POST['orden'] ?? 1);
    $duracion_audio = (int) ($_POST['duracion_audio_segundos'] ?? 10);
    
    if (empty($titulo)) {
        $error = 'El título es obligatorio';
    } elseif (strlen($titulo) > 255) {
        $error = 'El título no puede exceder 255 caracteres';
    } else {
        // Procesar archivos subidos
        $imagen_path = null;
        $audio_path = null;
        
        // Procesar imagen
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $uploadHelper = new UploadHelper();
            $resultado = $uploadHelper->subirArchivo($_FILES['imagen'], 'images', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            
            if ($resultado['success']) {
                $imagen_path = $resultado['path'];
            } else {
                $error = $resultado['message'];
            }
        }
        
        // Procesar audio
        if (!$error && isset($_FILES['audio']) && $_FILES['audio']['error'] === UPLOAD_ERR_OK) {
            $uploadHelper = new UploadHelper();
            $resultado = $uploadHelper->subirArchivo($_FILES['audio'], 'audio', ['mp3', 'wav', 'ogg']);
            
            if ($resultado['success']) {
                $audio_path = $resultado['path'];
            } else {
                $error = $resultado['message'];
            }
        }
        
        if (!$error) {
        try {
            $db->beginTransaction();
            
            // Obtener siguiente orden si no se especifica
            if ($orden <= 0) {
                $max_orden = $db->fetchColumn(
                    "SELECT COALESCE(MAX(orden), 0) FROM slides WHERE presentacion_id = ?",
                    [$presentacion_id]
                );
                $orden = $max_orden + 1;
            }
            
            // Ajustar orden de slides existentes
            $db->query(
                "UPDATE slides 
                 SET orden = orden + 1 
                 WHERE presentacion_id = ? AND orden >= ?",
                [$presentacion_id, $orden]
            );
            
            // Crear slide
            $slide_id = $db->insert('slides', [
                'presentacion_id' => $presentacion_id,
                'titulo' => $titulo,
                'contenido_texto' => $texto,
                'orden' => $orden,
                'imagen' => $imagen_path,
                'audio' => $audio_path,
                'duracion_audio_segundos' => $duracion_audio,
                'tipo' => $imagen_path ? ($audio_path ? 'mixto' : 'imagen') : ($audio_path ? 'texto' : 'texto')
            ]);
            
            $db->commit();
            $success = 'Slide creado correctamente';
            
            // Redirigir a editar el slide
            redirect(APP_URL . '/admin/slide-editar.php?id=' . $slide_id);
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error al crear el slide: ' . $e->getMessage();
        }
        }
    }
}

// Obtener slides existentes para mostrar el orden
$slides = $db->fetchAll(
    "SELECT id, titulo, orden FROM slides 
     WHERE presentacion_id = ? 
     ORDER BY orden ASC",
    [$presentacion_id]
);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-plus"></i> Crear Slide</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="presentaciones.php">Presentaciones</a></li>
                            <li class="breadcrumb-item"><a href="presentacion-editar.php?id=<?= $presentacion_id ?>">Editar</a></li>
                            <li class="breadcrumb-item active">Nuevo Slide</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Información de la presentación -->
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">Presentación: <?= e($presentacion['titulo']) ?></h3>
                    </div>
                    <div class="card-body">
                        <p><strong>Presentador:</strong> <?= e($presentacion['presentador_nombre']) ?></p>
                        <p><strong>Estado:</strong> <span class="badge badge-<?= getBadgeClase($presentacion['estado']) ?>"><?= ucfirst($presentacion['estado']) ?></span></p>
                        <p><strong>Slides actuales:</strong> <?= count($slides) ?></p>
                    </div>
                </div>
                
                <!-- Formulario de creación -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Información del Slide</h3>
                        <div class="card-tools">
                            <a href="presentacion-editar.php?id=<?= $presentacion_id ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="titulo">Título del Slide *</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="titulo" 
                                               name="titulo" 
                                               value="<?= e($_POST['titulo'] ?? '') ?>"
                                               maxlength="255" 
                                               placeholder="Título de la diapositiva"
                                               required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="texto">Texto del Slide</label>
                                        <textarea class="form-control" 
                                                  id="texto" 
                                                  name="texto" 
                                                  rows="6" 
                                                  placeholder="Contenido de la diapositiva..."><?= e($_POST['texto'] ?? '') ?></textarea>
                                        <small class="form-text text-muted">
                                            Puedes usar HTML básico para formatear el texto
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="orden">Posición en la Presentación</label>
                                        <select class="form-control" id="orden" name="orden">
                                            <option value="0">Al final</option>
                                            <?php foreach ($slides as $slide): ?>
                                            <option value="<?= $slide['orden'] ?>" <?= ($_POST['orden'] ?? 0) == $slide['orden'] ? 'selected' : '' ?>>
                                                Después de: <?= e($slide['titulo']) ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <small class="form-text text-muted">
                                            Selecciona dónde insertar este slide
                                        </small>
                                    </div>
                                    
                                    <!-- Gestión de archivos -->
                                    <div class="card">
                                        <div class="card-header">
                                            <h5 class="card-title">Archivos (Opcional)</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="imagen">Imagen</label>
                                                <input type="file" 
                                                       class="form-control-file" 
                                                       id="imagen" 
                                                       name="imagen" 
                                                       accept="image/*">
                                                <small class="form-text text-muted">
                                                    Formatos: JPG, PNG, GIF, WebP. Máximo 10MB.
                                                </small>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="audio">Audio</label>
                                                <input type="file" 
                                                       class="form-control-file" 
                                                       id="audio" 
                                                       name="audio" 
                                                       accept="audio/*">
                                                <small class="form-text text-muted">
                                                    Formatos: MP3, WAV, OGG. Máximo 10MB.
                                                </small>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="duracion_audio_segundos">Duración del audio (segundos)</label>
                                                <input type="number" 
                                                       class="form-control" 
                                                       id="duracion_audio_segundos" 
                                                       name="duracion_audio_segundos" 
                                                       value="<?= $_POST['duracion_audio_segundos'] ?? 10 ?>"
                                                       min="1" 
                                                       max="300">
                                                <small class="form-text text-muted">
                                                    Duración del audio en segundos (1-300)
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Crear Slide
                                </button>
                                <a href="presentacion-editar.php?id=<?= $presentacion_id ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Slides existentes -->
                <?php if (count($slides) > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Slides Existentes (<?= count($slides) ?>)</h3>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Título</th>
                                        <th style="width: 100px;">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($slides as $slide): ?>
                                    <tr>
                                        <td><?= $slide['orden'] ?></td>
                                        <td><?= e($slide['titulo']) ?></td>
                                        <td>
                                            <a href="slide-editar.php?id=<?= $slide['id'] ?>" 
                                               class="btn btn-sm btn-info" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    // Auto-focus en el título
    document.getElementById('titulo').focus();
    
    // Validación del formulario
    document.querySelector('form').addEventListener('submit', function(e) {
        const titulo = document.getElementById('titulo').value.trim();
        if (!titulo) {
            e.preventDefault();
            Swal.fire('Error', 'El título es obligatorio', 'error');
            return false;
        }
    });
</script>
";

include 'includes/footer.php';
?>
