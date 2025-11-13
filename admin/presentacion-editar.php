<?php
/**
 * Editar Presentación
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();
$presentacion_id = (int) ($_GET['id'] ?? 0);

if (!$presentacion_id) {
    flash('error', 'ID de presentación no válido', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Obtener presentación
$presentacion = $db->fetchOne(
    "SELECT p.*, u.nombre as presentador_nombre, u.email as presentador_email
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
    flash('error', 'No tienes permisos para editar esta presentación', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$page_title = 'Editar Presentación';
$current_page = 'presentaciones';

$error = '';
$success = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $fecha_programada = $_POST['fecha_programada'] ?? '';
    $tiempo_indefinido = isset($_POST['tiempo_indefinido']);
    $duracion_estimada_minutos = $tiempo_indefinido ? 0 : (int) ($_POST['duracion_minutos'] ?? 60);
    $estado = $_POST['estado'] ?? 'borrador';
    $permite_chat = isset($_POST['permite_chat']) ? 1 : 0;
    $permite_preguntas = isset($_POST['permite_preguntas']) ? 1 : 0;
    
    if (empty($titulo)) {
        $error = 'El título es obligatorio';
    } elseif (strlen($titulo) > 255) {
        $error = 'El título no puede exceder 255 caracteres';
    } elseif (strlen($descripcion) > 1000) {
        $error = 'La descripción no puede exceder 1000 caracteres';
    } else {
        try {
            $db->beginTransaction();
            
            // Actualizar presentación
            $db->update('presentaciones', [
                'titulo' => $titulo,
                'descripcion' => $descripcion,
                'fecha_programada' => $fecha_programada ?: null,
                'duracion_estimada_minutos' => $duracion_estimada_minutos,
                'estado' => $estado,
                'permite_chat' => $permite_chat,
                'permite_preguntas' => $permite_preguntas,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$presentacion_id]);
            
            $db->commit();
            $success = 'Presentación actualizada correctamente';
            
            // Actualizar datos locales
            $presentacion['titulo'] = $titulo;
            $presentacion['descripcion'] = $descripcion;
            $presentacion['fecha_programada'] = $fecha_programada;
            $presentacion['duracion_estimada_minutos'] = $duracion_estimada_minutos;
            $presentacion['estado'] = $estado;
            $presentacion['permite_chat'] = $permite_chat;
            $presentacion['permite_preguntas'] = $permite_preguntas;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error al actualizar la presentación: ' . $e->getMessage();
        }
    }
}

// Obtener slides de la presentación
$slides = $db->fetchAll(
    "SELECT * FROM slides 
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
                        <h1 class="m-0"><i class="fas fa-edit"></i> Editar Presentación</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="presentaciones.php">Presentaciones</a></li>
                            <li class="breadcrumb-item active">Editar</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Formulario de edición -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Información de la Presentación</h3>
                        <div class="card-tools">
                            <a href="presentaciones.php" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label for="titulo">Título *</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="titulo" 
                                               name="titulo" 
                                               value="<?= e($presentacion['titulo']) ?>"
                                               maxlength="255" 
                                               required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="descripcion">
                                            <i class="fas fa-align-left"></i> Descripción
                                            <span class="badge badge-info ml-2">Test de Voz Disponible</span>
                                        </label>
                                        <div class="input-group">
                                            <textarea class="form-control" 
                                                      id="descripcion" 
                                                      name="descripcion" 
                                                      rows="4" 
                                                      maxlength="1000"
                                                      placeholder="Describe el contenido de tu presentación..."
                                                      oninput="updateCharCount()"><?= e($presentacion['descripcion']) ?></textarea>
                                            <div class="input-group-append">
                                                <button type="button" 
                                                        class="btn btn-success" 
                                                        id="btnTestVoice"
                                                        title="Probar voz de la descripción"
                                                        onclick="toggleVoiceTestPanel()">
                                                    <i class="fas fa-microphone"></i>
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-outline-secondary" 
                                                        id="btnTextToSpeech"
                                                        title="Reproducir descripción">
                                                    <i class="fas fa-volume-up"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">
                                            Máximo 1000 caracteres - <span id="charCount"><?= strlen($presentacion['descripcion']) ?></span>/1000
                                        </small>
                                        
                                        <!-- Panel de Test de Voz Avanzado -->
                                        <div class="mt-3" id="voiceTestPanel" style="display: none;">
                                            <div class="card border-primary">
                                                <div class="card-header bg-primary text-white">
                                                    <h6 class="mb-0">
                                                        <i class="fas fa-microphone-alt"></i> Test de Voz Avanzado
                                                        <small class="float-right">Prueba cómo sonará tu descripción</small>
                                                    </h6>
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-4">
                                                            <label class="form-label">
                                                                <i class="fas fa-voice"></i> Voz:
                                                            </label>
                                                            <select class="form-control" id="voiceSelect">
                                                                <option value="">Cargando voces...</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label">
                                                                <i class="fas fa-tachometer-alt"></i> Velocidad:
                                                            </label>
                                                            <input type="range" 
                                                                   class="form-control-range" 
                                                                   id="speechRate" 
                                                                   min="0.5" 
                                                                   max="2" 
                                                                   step="0.1" 
                                                                   value="0.85"
                                                                   oninput="updateRateDisplay()">
                                                            <small class="form-text text-muted">
                                                                Velocidad: <span id="rateValue">0.85</span>x
                                                            </small>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label">
                                                                <i class="fas fa-volume-up"></i> Tono:
                                                            </label>
                                                            <input type="range" 
                                                                   class="form-control-range" 
                                                                   id="speechPitch" 
                                                                   min="0.5" 
                                                                   max="2" 
                                                                   step="0.1" 
                                                                   value="1.1"
                                                                   oninput="updatePitchDisplay()">
                                                            <small class="form-text text-muted">
                                                                Tono: <span id="pitchValue">1.1</span>
                                                            </small>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="row mt-3">
                                                        <div class="col-12">
                                                            <div class="btn-group w-100" role="group">
                                                                <button type="button" 
                                                                        class="btn btn-primary" 
                                                                        id="btnPlayTest"
                                                                        onclick="playVoiceTest()">
                                                                    <i class="fas fa-play"></i> Probar Voz
                                                                </button>
                                                                <button type="button" 
                                                                        class="btn btn-warning" 
                                                                        id="btnStopTest"
                                                                        onclick="stopVoiceTest()"
                                                                        disabled>
                                                                    <i class="fas fa-stop"></i> Detener
                                                                </button>
                                                                <button type="button" 
                                                                        class="btn btn-info" 
                                                                        onclick="saveVoiceSettings()">
                                                                    <i class="fas fa-save"></i> Guardar Configuración
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mt-3" id="voiceStatus">
                                                        <div class="alert alert-info mb-0">
                                                            <i class="fas fa-info-circle"></i> 
                                                            <strong>Configuración optimizada para voz natural:</strong><br>
                                                            • Velocidad 0.85x (más natural)<br>
                                                            • Tono 1.1 (menos robótico)<br>
                                                            • Auto-selección de mejor voz disponible<br>
                                                            Escribe tu descripción arriba y usa "Probar Voz" para escuchar
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="fecha_programada">Fecha Programada</label>
                                        <input type="date" 
                                               class="form-control" 
                                               id="fecha_programada" 
                                               name="fecha_programada" 
                                               value="<?= e($presentacion['fecha_programada']) ?>">
                                    </div>
                                    
                                    
                                    <div class="form-group">
                                        <label for="duracion_minutos">Duración</label>
                                        <div class="row">
                                            <div class="col-md-8">
                                                <input type="number" 
                                                       class="form-control" 
                                                       id="duracion_minutos" 
                                                       name="duracion_minutos" 
                                                       value="<?= e($presentacion['duracion_estimada_minutos'] > 0 ? $presentacion['duracion_estimada_minutos'] : 60) ?>"
                                                       min="1" 
                                                       max="1440"
                                                       <?= $presentacion['duracion_estimada_minutos'] == 0 ? 'disabled' : '' ?>>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="custom-control custom-switch mt-2">
                                                    <input type="checkbox" 
                                                           class="custom-control-input" 
                                                           id="tiempo_indefinido" 
                                                           name="tiempo_indefinido"
                                                           <?= $presentacion['duracion_estimada_minutos'] == 0 ? 'checked' : '' ?>>
                                                    <label class="custom-control-label" for="tiempo_indefinido">
                                                        Tiempo indefinido
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <small class="form-text text-muted">
                                            Duración estimada de la presentación (1-1440 minutos) o tiempo indefinido
                                        </small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="estado">Estado</label>
                                        <select class="form-control" id="estado" name="estado">
                                            <option value="borrador" <?= $presentacion['estado'] === 'borrador' ? 'selected' : '' ?>>Borrador</option>
                                            <option value="programada" <?= $presentacion['estado'] === 'programada' ? 'selected' : '' ?>>Programada</option>
                                            <option value="en_vivo" <?= $presentacion['estado'] === 'en_vivo' ? 'selected' : '' ?>>En Vivo</option>
                                            <option value="finalizada" <?= $presentacion['estado'] === 'finalizada' ? 'selected' : '' ?>>Finalizada</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" 
                                                   class="form-check-input" 
                                                   id="permite_chat" 
                                                   name="permite_chat" 
                                                   <?= $presentacion['permite_chat'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="permite_chat">
                                                Permitir Chat en Vivo
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="form-check">
                                            <input type="checkbox" 
                                                   class="form-check-input" 
                                                   id="permite_preguntas" 
                                                   name="permite_preguntas" 
                                                   <?= $presentacion['permite_preguntas'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="permite_preguntas">
                                                Permitir Preguntas
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Guardar Cambios
                                </button>
                                <a href="presentaciones.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Gestión de Slides -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Diapositivas (<?= count($slides) ?>)</h3>
                        <div class="card-tools">
                            <button onclick="agregarSlide()" class="btn btn-success btn-sm">
                                <i class="fas fa-plus"></i> Agregar Slide
                            </button>
                            <a href="slide-crear.php?presentacion_id=<?= $presentacion_id ?>" class="btn btn-success btn-sm ml-2">
                                <i class="fas fa-plus"></i> Agregar (Directo)
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (count($slides) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Orden</th>
                                            <th>Imagen</th>
                                            <th>Título</th>
                                            <th>Texto</th>
                                            <th>Audio</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($slides as $slide): ?>
                                        <tr>
                                            <td><?= $slide['orden'] ?></td>
                                            <td>
                                                <?php if ($slide['imagen_url']): ?>
                                                    <img src="<?= e($slide['imagen_url']) ?>" 
                                                         alt="Slide" 
                                                         style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                                                <?php else: ?>
                                                    <span class="text-muted">Sin imagen</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e($slide['titulo'] ?: 'Sin título') ?></td>
                                            <td><?= e(truncar($slide['texto'] ?: '', 50)) ?></td>
                                            <td>
                                                <?php if ($slide['audio_url']): ?>
                                                    <i class="fas fa-volume-up text-success"></i>
                                                <?php else: ?>
                                                    <span class="text-muted">Sin audio</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button onclick="editarSlide(<?= $slide['id'] ?>)" 
                                                        class="btn btn-sm btn-info" title="Editar">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button onclick="eliminarSlide(<?= $slide['id'] ?>)" 
                                                        class="btn btn-sm btn-danger" title="Eliminar">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-images fa-3x mb-3"></i>
                                <p>No hay diapositivas en esta presentación</p>
                                <button onclick="agregarSlide()" class="btn btn-primary mr-2">
                                    <i class="fas fa-plus"></i> Agregar Primera Diapositiva
                                </button>
                                <a href="slide-crear.php?presentacion_id=<?= $presentacion_id ?>" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Agregar Primera Diapositiva (Directo)
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    // Función para agregar slide
    function agregarSlide() {
        try {
            const presentacionId = " . $presentacion_id . ";
            if (!presentacionId || presentacionId === 0) {
                alert('Error: ID de presentación no válido');
                return;
            }
            window.location.href = 'slide-crear.php?presentacion_id=' + presentacionId;
        } catch (error) {
            console.error('Error en agregarSlide:', error);
            alert('Error al agregar slide. Usa el enlace directo.');
        }
    }
    
    // Función para editar slide
    function editarSlide(slideId) {
        if (!slideId) {
            alert('ID de slide no válido');
            return;
        }
        window.location.href = 'slide-editar.php?id=' + slideId;
    }
    
    // Función para eliminar slide
    function eliminarSlide(slideId) {
        if (!slideId) {
            alert('ID de slide no válido');
            return;
        }
        
        Swal.fire({
            title: '¿Eliminar diapositiva?',
            text: 'Esta acción no se puede deshacer',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('ajax/slide-eliminar.php', {id: slideId}, function(response) {
                    if (response.success) {
                        Swal.fire('Eliminado', 'Diapositiva eliminada correctamente', 'success');
                        location.reload();
                    } else {
                        Swal.fire('Error', response.message, 'error');
                    }
                }).fail(function() {
                    Swal.fire('Error', 'Error de conexión al eliminar slide', 'error');
                });
            }
        });
    }

    // Text-to-Speech functionality
    let speechSynthesis = window.speechSynthesis;
    let currentUtterance = null;
    let voices = [];

    // Cargar voces disponibles
    function loadVoices() {
        voices = speechSynthesis.getVoices();
        const voiceSelect = document.getElementById('voiceSelect');
        
        console.log('Cargando voces...', voices.length, 'voces encontradas');
        
        if (!voiceSelect) {
            console.error('Elemento voiceSelect no encontrado');
            return;
        }
        
        if (voices.length > 0) {
            voiceSelect.innerHTML = '<option value=\"\">Voz predeterminada</option>';
            
            // Filtrar y categorizar voces
            const spanishVoices = voices.filter(voice => 
                voice.lang.startsWith('es') || voice.lang.includes('Spanish') || voice.lang.includes('es-')
            );
            
            const maleVoices = spanishVoices.filter(voice =>
                voice.name.toLowerCase().includes('male') ||
                voice.name.toLowerCase().includes('masculino') ||
                voice.name.toLowerCase().includes('diego') ||
                voice.name.toLowerCase().includes('antonio') ||
                voice.name.toLowerCase().includes('carlos') ||
                voice.name.toLowerCase().includes('jose')
            );
            
            const femaleVoices = spanishVoices.filter(voice =>
                voice.name.toLowerCase().includes('female') ||
                voice.name.toLowerCase().includes('femenino') ||
                voice.name.toLowerCase().includes('maria') ||
                voice.name.toLowerCase().includes('ana') ||
                voice.name.toLowerCase().includes('sofia') ||
                voice.name.toLowerCase().includes('lucia')
            );
            
            // Añadir voces masculinas
            if (maleVoices.length > 0) {
                const maleGroup = document.createElement('optgroup');
                maleGroup.label = 'Voces Masculinas';
                maleVoices.forEach(voice => {
                    const option = document.createElement('option');
                    option.value = voices.indexOf(voice);
                    option.textContent = voice.name + ' (' + voice.lang + ')';
                    maleGroup.appendChild(option);
                });
                voiceSelect.appendChild(maleGroup);
            }
            
            // Añadir voces femeninas
            if (femaleVoices.length > 0) {
                const femaleGroup = document.createElement('optgroup');
                femaleGroup.label = 'Voces Femeninas';
                femaleVoices.forEach(voice => {
                    const option = document.createElement('option');
                    option.value = voices.indexOf(voice);
                    option.textContent = voice.name + ' (' + voice.lang + ')';
                    femaleGroup.appendChild(option);
                });
                voiceSelect.appendChild(femaleGroup);
            }
            
            // Si no hay voces en español, mostrar todas las disponibles
            if (spanishVoices.length === 0 && voices.length > 0) {
                console.log('No se encontraron voces en español, mostrando todas las voces disponibles');
                voices.forEach((voice, index) => {
                    const option = document.createElement('option');
                    option.value = index;
                    option.textContent = voice.name + ' (' + voice.lang + ')';
                    voiceSelect.appendChild(option);
                });
            }
            
            console.log('Voces cargadas:', voiceSelect.options.length - 1);
        } else {
            console.log('No se encontraron voces disponibles');
            voiceSelect.innerHTML = '<option value=\"\">No hay voces disponibles</option>';
        }
        
        // Cargar configuración guardada después de cargar voces
        setTimeout(loadSavedSettings, 100);
    }

    // Inicializar cuando las voces estén cargadas
    if (speechSynthesis.onvoiceschanged !== undefined) {
        speechSynthesis.onvoiceschanged = loadVoices;
    }

    // Cargar voces inmediatamente si ya están disponibles
    setTimeout(function() {
        loadVoices();
    }, 100);
    
    // Forzar carga de voces después de un delay
    setTimeout(function() {
        if (voices.length === 0) {
            console.log('Intentando cargar voces nuevamente...');
            loadVoices();
        }
    }, 1000);
    
    // También intentar cargar voces cuando el usuario interactúe
    document.addEventListener('click', function() {
        if (voices.length === 0) {
            console.log('Cargando voces al hacer clic...');
            loadVoices();
        }
    });

    // Text-to-Speech button
    document.getElementById('btnTextToSpeech').addEventListener('click', function() {
        const text = document.getElementById('descripcion').value.trim();
        if (!text) {
            Swal.fire('Aviso', 'No hay texto para reproducir', 'info');
            return;
        }

        if (currentUtterance && speechSynthesis.speaking) {
            // Si está reproduciendo, pausar
            speechSynthesis.cancel();
            this.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
            document.getElementById('speechControls').style.display = 'none';
            return;
        }

        // Crear nueva reproducción con parámetros optimizados
        currentUtterance = new SpeechSynthesisUtterance(text);
        const rateElement = document.getElementById('speechRate');
        const voiceSelectElement = document.getElementById('voiceSelect');
        
        // Parámetros optimizados para voz más natural
        currentUtterance.rate = rateElement ? Math.max(0.7, parseFloat(rateElement.value)) : 0.85;
        currentUtterance.pitch = 1.1; // Ligeramente más alto para sonar más natural
        currentUtterance.volume = 0.9; // Volumen optimizado
        currentUtterance.lang = 'es-ES';
        
        // Seleccionar mejor voz disponible
        if (voiceSelectElement && voiceSelectElement.value && voices[voiceSelectElement.value]) {
            currentUtterance.voice = voices[voiceSelectElement.value];
        } else {
            // Auto-seleccionar mejor voz en español
            const spanishVoices = voices.filter(voice => 
                voice.lang.startsWith('es') || voice.lang.includes('Spanish')
            );
            
            if (spanishVoices.length > 0) {
                // Preferir voces femeninas que suelen sonar más naturales
                const femaleVoice = spanishVoices.find(voice => 
                    voice.name.toLowerCase().includes('female') ||
                    voice.name.toLowerCase().includes('femenino') ||
                    voice.name.toLowerCase().includes('maria') ||
                    voice.name.toLowerCase().includes('ana')
                );
                
                currentUtterance.voice = femaleVoice || spanishVoices[0];
            }
        }

        // Eventos
        currentUtterance.onstart = function() {
            const btn = document.getElementById('btnTextToSpeech');
            const controls = document.getElementById('speechControls');
            if (btn) btn.innerHTML = '<i class=\"fas fa-stop\"></i>';
            if (controls) controls.style.display = 'block';
        };

        currentUtterance.onend = function() {
            const btn = document.getElementById('btnTextToSpeech');
            const controls = document.getElementById('speechControls');
            if (btn) btn.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
            if (controls) controls.style.display = 'none';
            currentUtterance = null;
        };

        currentUtterance.onerror = function(event) {
            console.error('Error en text-to-speech:', event);
            const btn = document.getElementById('btnTextToSpeech');
            const controls = document.getElementById('speechControls');
            if (btn) btn.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
            if (controls) controls.style.display = 'none';
            Swal.fire('Error', 'Error al reproducir el audio', 'error');
        };

        speechSynthesis.speak(currentUtterance);
    });

    // Controles de velocidad
    const speechRateElement = document.getElementById('speechRate');
    if (speechRateElement) {
        speechRateElement.addEventListener('input', function() {
            const rateValueElement = document.getElementById('rateValue');
            if (rateValueElement) {
                rateValueElement.textContent = this.value + 'x';
            }
            if (currentUtterance && speechSynthesis.speaking) {
                speechSynthesis.cancel();
                currentUtterance.rate = parseFloat(this.value);
                speechSynthesis.speak(currentUtterance);
            }
        });
    }

    // Manejo del tiempo indefinido
    const tiempoIndefinidoElement = document.getElementById('tiempo_indefinido');
    if (tiempoIndefinidoElement) {
        tiempoIndefinidoElement.addEventListener('change', function() {
            const duracionInput = document.getElementById('duracion_minutos');
            if (duracionInput) {
                if (this.checked) {
                    duracionInput.disabled = true;
                    duracionInput.value = '0';
                } else {
                    duracionInput.disabled = false;
                    duracionInput.value = duracionInput.value || '60';
                }
            }
        });
    }

    // ===== FUNCIONES MEJORADAS DE TEST DE VOZ =====
    
    // Variables adicionales
    let isPlaying = false;
    let savedVoiceSettings = {
        voice: '',
        rate: 1,
        pitch: 1
    };

    // Actualizar contador de caracteres
    function updateCharCount() {
        const textarea = document.getElementById('descripcion');
        const counter = document.getElementById('charCount');
        if (counter) {
            counter.textContent = textarea.value.length;
            
            // Cambiar color según el límite
            if (textarea.value.length > 900) {
                counter.style.color = '#e74c3c';
            } else if (textarea.value.length > 700) {
                counter.style.color = '#f39c12';
            } else {
                counter.style.color = '#6c757d';
            }
        }
    }

    // Toggle panel de test de voz
    function toggleVoiceTestPanel() {
        const panel = document.getElementById('voiceTestPanel');
        const btn = document.getElementById('btnTestVoice');
        
        if (panel.style.display === 'none') {
            panel.style.display = 'block';
            btn.innerHTML = '<i class=\"fas fa-microphone-slash\"></i>';
            btn.title = 'Ocultar test de voz';
            btn.classList.remove('btn-success');
            btn.classList.add('btn-danger');
        } else {
            panel.style.display = 'none';
            btn.innerHTML = '<i class=\"fas fa-microphone\"></i>';
            btn.title = 'Probar voz de la descripción';
            btn.classList.remove('btn-danger');
            btn.classList.add('btn-success');
        }
    }

    // Actualizar display de velocidad
    function updateRateDisplay() {
        const rate = document.getElementById('speechRate').value;
        const rateValue = document.getElementById('rateValue');
        if (rateValue) {
            rateValue.textContent = rate;
        }
    }

    // Actualizar display de tono
    function updatePitchDisplay() {
        const pitch = document.getElementById('speechPitch').value;
        const pitchValue = document.getElementById('pitchValue');
        if (pitchValue) {
            pitchValue.textContent = pitch;
        }
    }

    // Probar voz avanzado
    function playVoiceTest() {
        const text = document.getElementById('descripcion').value.trim();
        if (!text) {
            Swal.fire('Aviso', 'Escribe algo en la descripción para probar la voz', 'info');
            return;
        }

        if (isPlaying) {
            stopVoiceTest();
            return;
        }

        // Crear utterance
        const utterance = new SpeechSynthesisUtterance(text);
        
        // Configurar voz
        const voiceSelect = document.getElementById('voiceSelect');
        if (voiceSelect && voiceSelect.value && voices[voiceSelect.value]) {
            utterance.voice = voices[voiceSelect.value];
        }
        
        // Configurar parámetros para voz más natural
        const rateSlider = document.getElementById('speechRate');
        const pitchSlider = document.getElementById('speechPitch');
        
        // Parámetros optimizados para voz más natural
        utterance.rate = rateSlider ? parseFloat(rateSlider.value) : 0.85; // Más lento para sonar natural
        utterance.pitch = pitchSlider ? parseFloat(pitchSlider.value) : 1.1; // Ligeramente más alto
        utterance.volume = 0.9; // Volumen ligeramente reducido
        utterance.lang = 'es-ES';
        
        // Configuraciones adicionales para mejorar calidad
        if (utterance.voice) {
            // Priorizar voces de alta calidad
            utterance.rate = Math.max(0.7, utterance.rate); // Mínimo 0.7x para evitar sonido robótico
            utterance.pitch = Math.max(0.8, Math.min(1.4, utterance.pitch)); // Rango optimizado
        }
        
        // Actualizar UI
        const playBtn = document.getElementById('btnPlayTest');
        const stopBtn = document.getElementById('btnStopTest');
        const status = document.getElementById('voiceStatus');
        
        if (playBtn) {
            playBtn.innerHTML = '<i class=\"fas fa-stop\"></i> Detener';
            playBtn.classList.remove('btn-primary');
            playBtn.classList.add('btn-warning');
        }
        
        if (stopBtn) stopBtn.disabled = false;
        isPlaying = true;
        
        // Actualizar status
        if (status) {
            status.innerHTML = '<div class=\"alert alert-success mb-0\">' +
                '<i class=\"fas fa-play\"></i> Reproduciendo: \"' + 
                text.substring(0, 50) + (text.length > 50 ? '...' : '') + '\"' +
                '</div>';
        }
        
        // Eventos
        utterance.onstart = function() {
            console.log('Iniciando reproducción de voz');
        };
        
        utterance.onend = function() {
            console.log('Reproducción terminada');
            stopVoiceTest();
        };
        
        utterance.onerror = function(event) {
            console.error('Error en TTS:', event);
            Swal.fire('Error', 'Error al reproducir la voz: ' + event.error, 'error');
            stopVoiceTest();
        };
        
        // Reproducir
        speechSynthesis.speak(utterance);
    }

    // Detener voz
    function stopVoiceTest() {
        if (speechSynthesis.speaking) {
            speechSynthesis.cancel();
        }
        
        // Actualizar UI
        const playBtn = document.getElementById('btnPlayTest');
        const stopBtn = document.getElementById('btnStopTest');
        const status = document.getElementById('voiceStatus');
        
        if (playBtn) {
            playBtn.innerHTML = '<i class=\"fas fa-play\"></i> Probar Voz';
            playBtn.classList.remove('btn-warning');
            playBtn.classList.add('btn-primary');
        }
        
        if (stopBtn) stopBtn.disabled = true;
        isPlaying = false;
        
        // Actualizar status
        if (status) {
            status.innerHTML = '<div class=\"alert alert-info mb-0\">' +
                '<i class=\"fas fa-info-circle\"></i> ' +
                'Escribe tu descripción arriba y usa \"Probar Voz\" para escuchar cómo sonará' +
                '</div>';
        }
    }

    // Guardar configuración de voz
    function saveVoiceSettings() {
        const voiceSelect = document.getElementById('voiceSelect');
        const rateSlider = document.getElementById('speechRate');
        const pitchSlider = document.getElementById('speechPitch');
        
        savedVoiceSettings = {
            voice: voiceSelect ? voiceSelect.value : '',
            rate: rateSlider ? parseFloat(rateSlider.value) : 1,
            pitch: pitchSlider ? parseFloat(pitchSlider.value) : 1
        };
        
        localStorage.setItem('voiceTestSettings', JSON.stringify(savedVoiceSettings));
        
        Swal.fire({
            title: 'Configuración Guardada',
            text: 'Tu configuración de voz ha sido guardada para futuras pruebas',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });
    }

    // Cargar configuración guardada
    function loadSavedSettings() {
        const saved = localStorage.getItem('voiceTestSettings');
        if (saved) {
            try {
                savedVoiceSettings = JSON.parse(saved);
                const voiceSelect = document.getElementById('voiceSelect');
                const rateSlider = document.getElementById('speechRate');
                const pitchSlider = document.getElementById('speechPitch');
                
                if (voiceSelect) voiceSelect.value = savedVoiceSettings.voice;
                if (rateSlider) rateSlider.value = savedVoiceSettings.rate;
                if (pitchSlider) pitchSlider.value = savedVoiceSettings.pitch;
                
                updateRateDisplay();
                updatePitchDisplay();
            } catch (e) {
                console.error('Error cargando configuración:', e);
            }
        }
    }

    // Inicializar contador de caracteres
    setTimeout(updateCharCount, 100);
</script>
";

include 'includes/footer.php';
?>
