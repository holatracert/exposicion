<?php
/**
 * Editar Slide
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();
$slide_id = (int) ($_GET['id'] ?? 0);

if (!$slide_id) {
    flash('error', 'ID de slide no válido', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Obtener slide con verificación de permisos
$slide = $db->fetchOne(
    "SELECT s.*, p.grupo_id, p.usuario_id, p.titulo as presentacion_titulo
     FROM slides s
     JOIN presentaciones p ON s.presentacion_id = p.id
     WHERE s.id = ? AND p.grupo_id = ?",
    [$slide_id, $grupo_id]
);

if (!$slide) {
    flash('error', 'Slide no encontrado', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

// Verificar permisos
if ($usuario['rol_nivel'] < 50 && $slide['usuario_id'] != $usuario['id']) {
    flash('error', 'No tienes permisos para editar este slide', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$page_title = 'Editar Slide';
$current_page = 'presentaciones';

$error = '';
$success = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $texto = trim($_POST['texto'] ?? '');
    $tiempo_indefinido = isset($_POST['tiempo_indefinido']);
    $duracion_audio = $tiempo_indefinido ? 0 : (int) ($_POST['duracion_audio_segundos'] ?? $slide['duracion_audio_segundos'] ?? 10);
    $orden = (int) ($_POST['orden'] ?? $slide['orden']);
    
    if (empty($titulo)) {
        $error = 'El título es obligatorio';
    } elseif (strlen($titulo) > 255) {
        $error = 'El título no puede exceder 255 caracteres';
    } elseif (!$tiempo_indefinido && ($duracion_audio < 1 || $duracion_audio > 300)) {
        $error = 'La duración debe estar entre 1 y 300 segundos';
    } else {
        // Procesar archivos subidos
        $imagen_path = $slide['imagen']; // Mantener imagen actual si no se sube nueva
        
        // Procesar nueva imagen - SOLUCIÓN DEFINITIVA
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $archivo = $_FILES['imagen'];
            
            // Validaciones básicas
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($extension, $extensiones_permitidas)) {
                $error = 'Tipo de archivo no permitido. Use: ' . implode(', ', $extensiones_permitidas);
            } elseif ($archivo['size'] > 10 * 1024 * 1024) { // 10MB
                $error = 'El archivo excede 10MB';
            } else {
                // Generar nombre único
                $nombre_archivo = 'file_' . uniqid() . '_' . time() . '.' . $extension;
                $directorio_destino = UPLOADS_PATH . '/images';
                
                // Crear directorio si no existe
                if (!is_dir($directorio_destino)) {
                    mkdir($directorio_destino, 0755, true);
                }
                
                $ruta_destino = $directorio_destino . '/' . $nombre_archivo;
                
                // Intentar mover archivo
                if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
                    $imagen_path = 'images/' . $nombre_archivo;
                    $success = 'Imagen subida correctamente';
                    
                    // Eliminar imagen anterior si existe
                    if ($slide['imagen'] && $slide['imagen'] !== $imagen_path) {
                        $imagen_anterior = UPLOADS_PATH . '/' . $slide['imagen'];
                        if (file_exists($imagen_anterior)) {
                            @unlink($imagen_anterior);
                        }
                    }
                } else {
                    $error = 'Error al guardar la imagen. Verifique permisos de escritura.';
                }
            }
        } elseif (isset($_FILES['imagen']) && $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'El archivo excede el límite del servidor',
                UPLOAD_ERR_FORM_SIZE => 'El archivo excede el límite del formulario',
                UPLOAD_ERR_PARTIAL => 'El archivo fue subido parcialmente',
                UPLOAD_ERR_NO_TMP_DIR => 'No existe directorio temporal',
                UPLOAD_ERR_CANT_WRITE => 'Error al escribir el archivo',
                UPLOAD_ERR_EXTENSION => 'Subida detenida por extensión'
            ];
            $error = 'Error al subir imagen: ' . ($upload_errors[$_FILES['imagen']['error']] ?? 'Error desconocido');
        }
        
        if (!$error) {
        try {
            $db->beginTransaction();
            
            // Si cambió el orden, ajustar otros slides
            if ($orden != $slide['orden']) {
                if ($orden > $slide['orden']) {
                    // Moviendo hacia abajo
                    $db->query(
                        "UPDATE slides 
                         SET orden = orden - 1 
                         WHERE presentacion_id = ? AND orden > ? AND orden <= ?",
                        [$slide['presentacion_id'], $slide['orden'], $orden]
                    );
                } else {
                    // Moviendo hacia arriba
                    $db->query(
                        "UPDATE slides 
                         SET orden = orden + 1 
                         WHERE presentacion_id = ? AND orden >= ? AND orden < ?",
                        [$slide['presentacion_id'], $orden, $slide['orden']]
                    );
                }
            }
            
            // Actualizar slide
            $db->update('slides', [
                'titulo' => $titulo,
                'contenido_texto' => $texto,
                'duracion_audio_segundos' => $duracion_audio,
                'orden' => $orden,
                'imagen' => $imagen_path,
                'tipo' => $imagen_path ? 'imagen' : 'texto'
            ], 'id = ?', [$slide_id]);
            
            $db->commit();
            $success = 'Slide actualizado correctamente';
            
            // Actualizar datos locales
            $slide['titulo'] = $titulo;
            $slide['contenido_texto'] = $texto;
            $slide['duracion_audio_segundos'] = $duracion_audio;
            $slide['orden'] = $orden;
            $slide['imagen'] = $imagen_path;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error al actualizar el slide: ' . $e->getMessage();
        }
        }
    }
}

// Obtener slides de la presentación para el selector de orden
$slides = $db->fetchAll(
    "SELECT id, titulo, orden FROM slides 
     WHERE presentacion_id = ? 
     ORDER BY orden ASC",
    [$slide['presentacion_id']]
);

// Obtener el total de slides para calcular la posición máxima
$total_slides = $db->fetchColumn(
    "SELECT COUNT(*) FROM slides WHERE presentacion_id = ?",
    [$slide['presentacion_id']]
);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-edit"></i> Editar Slide</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="presentaciones.php">Presentaciones</a></li>
                            <li class="breadcrumb-item"><a href="presentacion-editar.php?id=<?= $slide['presentacion_id'] ?>">Editar</a></li>
                            <li class="breadcrumb-item active">Slide</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Información del slide -->
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">Presentación: <?= e($slide['presentacion_titulo']) ?></h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Slide #<?= $slide['orden'] ?></strong></p>
                                <p><strong>Duración:</strong> <?= $slide['duracion_segundos'] ?> segundos</p>
                            </div>
                            <div class="col-md-6">
                                <?php if ($slide['imagen']): ?>
                                <p><strong>Imagen:</strong> <i class="fas fa-image text-success"></i> Subida</p>
                                <?php else: ?>
                                <p><strong>Imagen:</strong> <span class="text-muted">Sin imagen</span></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Formulario de edición -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Información del Slide</h3>
                        <div class="card-tools">
                            <a href="presentacion-editar.php?id=<?= $slide['presentacion_id'] ?>" class="btn btn-secondary btn-sm">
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
                                               value="<?= e($slide['titulo']) ?>"
                                               maxlength="255" 
                                               required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="texto">Texto del Slide</label>
                                        <div class="input-group">
                                            <textarea class="form-control" 
                                                      id="texto" 
                                                      name="texto" 
                                                      rows="6"><?= e($slide['contenido_texto'] ?? '') ?></textarea>
                                            <div class="input-group-append">
                                                <button type="button" 
                                                        class="btn btn-outline-secondary" 
                                                        id="btnSlideTextToSpeech"
                                                        title="Reproducir texto del slide">
                                                    <i class="fas fa-volume-up"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">
                                            Puedes usar HTML básico para formatear el texto
                                        </small>
                                        <div class="mt-2" id="slideTextSpeechControls" style="display: none;">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label class="form-label">Velocidad:</label>
                                                    <input type="range" 
                                                           class="form-control-range" 
                                                           id="slideTextSpeechRate" 
                                                           min="0.5" 
                                                           max="2" 
                                                           step="0.1" 
                                                           value="1">
                                                    <small class="text-muted" id="slideTextRateValue">1.0x</small>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Voz:</label>
                                                    <select class="form-control form-control-sm" id="slideTextVoiceSelect">
                                                        <option value="">Voz predeterminada</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="duracion_segundos">Duración (segundos)</label>
                                        <div class="form-check mb-2">
                                            <input type="checkbox" 
                                                   class="form-check-input" 
                                                   id="tiempo_indefinido" 
                                                   name="tiempo_indefinido" 
                                                   value="1">
                                            <label class="form-check-label" for="tiempo_indefinido">
                                                Tiempo indefinido (el presentador controla manualmente)
                                            </label>
                                        </div>
                                        <input type="number" 
                                               class="form-control" 
                                               id="duracion_segundos" 
                                               name="duracion_audio_segundos" 
                                               value="<?= e($slide['duracion_audio_segundos'] ?? 10) ?>"
                                               min="1" 
                                               max="300">
                                        <small class="form-text text-muted">
                                            Tiempo que se mostrará este slide (1-300 segundos)
                                        </small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="orden">Posición en la Presentación</label>
                                        <select class="form-control" id="orden" name="orden">
                                            <?php for ($i = 1; $i <= $total_slides; $i++): ?>
                                            <option value="<?= $i ?>" <?= $slide['orden'] == $i ? 'selected' : '' ?>>
                                                Posición <?= $i ?><?= $i == $slide['orden'] ? ' (actual)' : '' ?>
                                            </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                    
                                    <!-- Gestión de archivos -->
                                    <div class="card">
                                        <div class="card-header">
                                            <h5 class="card-title">Archivos</h5>
                                        </div>
                                        <div class="card-body">
                                            <div class="form-group">
                                                <label for="imagen">Imagen</label>
                                                <input type="file" 
                                                       class="form-control-file" 
                                                       id="imagen" 
                                                       name="imagen" 
                                                       accept="image/*">
                                                <?php if ($slide['imagen']): ?>
                                                    <?php 
                                                    $ruta_imagen = UPLOADS_PATH . '/' . $slide['imagen'];
                                                    $imagen_existe = file_exists($ruta_imagen);
                                                    ?>
                                                    <?php if ($imagen_existe): ?>
                                                        <small class="text-success">
                                                            <i class="fas fa-check"></i> Imagen actual: 
                                                            <a href="<?= APP_URL ?>/uploads/<?= e($slide['imagen']) ?>" target="_blank">Ver</a>
                                                        </small>
                                                    <?php else: ?>
                                                        <small class="text-danger">
                                                            <i class="fas fa-exclamation-triangle"></i> Imagen no encontrada: 
                                                            <code><?= e($slide['imagen']) ?></code>
                                                            <button type="button" onclick="limpiarImagenInexistente()" class="btn btn-sm btn-outline-danger ml-2">
                                                                <i class="fas fa-trash"></i> Limpiar
                                                            </button>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Cambios
                                </button>
                                <a href="presentacion-editar.php?id=<?= $slide['presentacion_id'] ?>" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                                <button type="button" onclick="eliminarSlide()" class="btn btn-danger float-right">
                                    <i class="fas fa-trash"></i> Eliminar Slide
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    function eliminarSlide() {
        Swal.fire({
            title: '¿Eliminar slide?',
            text: 'Esta acción no se puede deshacer',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('ajax/slide-eliminar.php', {id: " . json_encode($slide_id) . "}, function(response) {
                    if (response.success) {
                        Swal.fire('Eliminado', 'Slide eliminado correctamente', 'success').then(() => {
                            window.location.href = 'presentacion-editar.php?id=" . $slide['presentacion_id'] . "';
                        });
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                });
            }
        });
    }

    // Text-to-Speech para texto del slide
    let slideSpeechSynthesis = window.speechSynthesis;
    let currentSlideTextUtterance = null;
    let slideVoices = [];

    // Cargar voces disponibles para el slide
    function loadSlideVoices() {
        slideVoices = slideSpeechSynthesis.getVoices();
        const voiceSelect = document.getElementById('slideTextVoiceSelect');
        if (voiceSelect) {
            voiceSelect.innerHTML = '<option value=\"\">Voz predeterminada</option>';
            
            slideVoices.forEach((voice, index) => {
                const option = document.createElement('option');
                option.value = index;
                option.textContent = voice.name + ' (' + voice.lang + ')';
                voiceSelect.appendChild(option);
            });
        }
    }

    // Inicializar cuando las voces estén cargadas
    if (slideSpeechSynthesis.onvoiceschanged !== undefined) {
        slideSpeechSynthesis.onvoiceschanged = loadSlideVoices;
    }

    // Text-to-Speech button para texto del slide
    const btnSlideTextToSpeech = document.getElementById('btnSlideTextToSpeech');
    if (btnSlideTextToSpeech) {
        btnSlideTextToSpeech.addEventListener('click', function() {
            const slideText = document.getElementById('texto').value.trim();
            if (!slideText) {
                Swal.fire('Aviso', 'No hay texto para reproducir', 'info');
                return;
            }

            if (currentSlideTextUtterance && slideSpeechSynthesis.speaking) {
                // Si está reproduciendo, pausar
                slideSpeechSynthesis.cancel();
                this.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
                document.getElementById('slideTextSpeechControls').style.display = 'none';
                return;
            }

            // Crear nueva reproducción
            currentSlideTextUtterance = new SpeechSynthesisUtterance(slideText);
            const rate = document.getElementById('slideTextSpeechRate').value;
            const voiceIndex = document.getElementById('slideTextVoiceSelect').value;
            
            currentSlideTextUtterance.rate = parseFloat(rate);
            currentSlideTextUtterance.pitch = 1;
            currentSlideTextUtterance.volume = 1;
            
            if (voiceIndex && slideVoices[voiceIndex]) {
                currentSlideTextUtterance.voice = slideVoices[voiceIndex];
            }

            // Eventos
            currentSlideTextUtterance.onstart = function() {
                btnSlideTextToSpeech.innerHTML = '<i class=\"fas fa-stop\"></i>';
                document.getElementById('slideTextSpeechControls').style.display = 'block';
            };

            currentSlideTextUtterance.onend = function() {
                btnSlideTextToSpeech.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
                document.getElementById('slideTextSpeechControls').style.display = 'none';
                currentSlideTextUtterance = null;
            };

            currentSlideTextUtterance.onerror = function(event) {
                console.error('Error en text-to-speech:', event);
                btnSlideTextToSpeech.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
                document.getElementById('slideTextSpeechControls').style.display = 'none';
                Swal.fire('Error', 'Error al reproducir el audio', 'error');
            };

            slideSpeechSynthesis.speak(currentSlideTextUtterance);
        });
    }

    // Controles de velocidad para texto del slide
    const slideTextSpeechRate = document.getElementById('slideTextSpeechRate');
    if (slideTextSpeechRate) {
        slideTextSpeechRate.addEventListener('input', function() {
            document.getElementById('slideTextRateValue').textContent = this.value + 'x';
            if (currentSlideTextUtterance && slideSpeechSynthesis.speaking) {
                slideSpeechSynthesis.cancel();
                currentSlideTextUtterance.rate = parseFloat(this.value);
                slideSpeechSynthesis.speak(currentSlideTextUtterance);
            }
        });
    }

    // Manejar tiempo indefinido
    const tiempoIndefinidoCheckbox = document.getElementById('tiempo_indefinido');
    const duracionInput = document.getElementById('duracion_segundos');
    
    if (tiempoIndefinidoCheckbox && duracionInput) {
        // Marcar como indefinido si la duración es 0
        if (duracionInput.value == 0) {
            tiempoIndefinidoCheckbox.checked = true;
            duracionInput.disabled = true;
        }
        
        tiempoIndefinidoCheckbox.addEventListener('change', function() {
            if (this.checked) {
                duracionInput.disabled = true;
                duracionInput.value = 0;
            } else {
                duracionInput.disabled = false;
                duracionInput.value = duracionInput.value || 10;
            }
        });
    }
    
    // Limpiar imagen inexistente
    function limpiarImagenInexistente() {
        Swal.fire({
            title: '¿Limpiar imagen?',
            text: 'Esto eliminará la referencia a la imagen que no se encuentra',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, limpiar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('ajax/limpiar-imagen-slide.php', {id: " . json_encode($slide_id) . "}, function(response) {
                    if (response.success) {
                        Swal.fire('Limpieza', 'Referencia de imagen eliminada', 'success').then(() => {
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
