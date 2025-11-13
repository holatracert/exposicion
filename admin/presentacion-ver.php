<?php
/**
 * Visualizar Presentación - Slider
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

// Obtener presentación con verificación de permisos
$presentacion = $db->fetchOne(
    "SELECT * FROM presentaciones 
     WHERE id = ? AND grupo_id = ?",
    [$presentacion_id, $grupo_id]
);

if (!$presentacion) {
    flash('error', 'Presentación no encontrada', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

// Verificar permisos
if ($usuario['rol_nivel'] < 50 && $presentacion['usuario_id'] != $usuario['id']) {
    flash('error', 'No tienes permisos para ver esta presentación', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

// Obtener slides de la presentación ordenados
$slides = $db->fetchAll(
    "SELECT * FROM slides 
     WHERE presentacion_id = ? 
     ORDER BY orden ASC",
    [$presentacion_id]
);

if (empty($slides)) {
    flash('error', 'Esta presentación no tiene slides', 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$page_title = 'Visualizar: ' . $presentacion['titulo'];
$current_page = 'presentaciones';

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-play"></i> Visualizar Presentación</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="presentaciones.php">Presentaciones</a></li>
                            <li class="breadcrumb-item active"><?= e($presentacion['titulo']) ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Controles del slider -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-images"></i> <?= e($presentacion['titulo']) ?>
                        </h3>
                        <div class="card-tools">
                            <button id="playPauseBtn" class="btn btn-success btn-sm">
                                <i class="fas fa-play"></i> Iniciar
                            </button>
                            <button id="prevBtn" class="btn btn-primary btn-sm">
                                <i class="fas fa-chevron-left"></i> Anterior
                            </button>
                            <button id="nextBtn" class="btn btn-primary btn-sm">
                                Siguiente <i class="fas fa-chevron-right"></i>
                            </button>
                            <a href="presentacion-editar.php?id=<?= $presentacion_id ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-edit"></i> Editar
                            </a>
                            <a href="presentaciones.php" class="btn btn-default btn-sm">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Información de la presentación con Text-to-Speech -->
                        <?php if (!empty($presentacion['descripcion'])): ?>
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card bg-light">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-info-circle"></i> Descripción de la Presentación
                                            <button type="button" 
                                                    class="btn btn-outline-primary btn-sm ml-2" 
                                                    id="btnDescripcionTTS"
                                                    title="Reproducir descripción">
                                                <i class="fas fa-volume-up"></i>
                                            </button>
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <!-- Texto original (siempre visible) -->
                                        <div id="descripcionOriginal">
                                            <p class="mb-3"><?= nl2br(e($presentacion['descripcion'])) ?></p>
                                        </div>
                                        
                                        <!-- Texto resaltado durante reproducción -->
                                        <div id="descripcionReproduccion" style="display: none;">
                                            <div class="alert alert-info">
                                                <strong><i class="fas fa-volume-up"></i> Reproduciendo descripción:</strong>
                                                <div id="textoActual" class="mt-2" style="background: #e3f2fd; padding: 10px; border-radius: 4px; font-size: 16px; line-height: 1.6;"></div>
                                                <div class="mt-2">
                                                    <small class="text-muted">
                                                        Progreso: <span id="progresoTexto">0</span>% | 
                                                        Velocidad: <span id="velocidadActual">1.0x</span>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div id="descripcionSpeechControls" style="display: none;">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label class="form-label">Velocidad:</label>
                                                    <input type="range" 
                                                           class="form-control-range" 
                                                           id="descripcionSpeechRate" 
                                                           min="0.3" 
                                                           max="1.5" 
                                                           step="0.1" 
                                                           value="0.8">
                                                    <small class="text-muted" id="descripcionRateValue">0.8x</small>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Volumen:</label>
                                                    <input type="range" 
                                                           class="form-control-range" 
                                                           id="descripcionSpeechVolume" 
                                                           min="0.1" 
                                                           max="1" 
                                                           step="0.1" 
                                                           value="1">
                                                    <small class="text-muted" id="descripcionVolumeValue">100%</small>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Tono:</label>
                                                    <input type="range" 
                                                           class="form-control-range" 
                                                           id="descripcionSpeechPitch" 
                                                           min="0.5" 
                                                           max="2" 
                                                           step="0.1" 
                                                           value="1">
                                                    <small class="text-muted" id="descripcionPitchValue">Normal</small>
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="form-label">Voz:</label>
                                                    <select class="form-control form-control-sm" id="descripcionVoiceSelect">
                                                        <option value="">Voz predeterminada</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <!-- Información del slide actual -->
                                <div class="alert alert-info">
                                    <strong>Slide <span id="currentSlide">1</span> de <span id="totalSlides"><?= count($slides) ?></span></strong>
                                    <span id="slideTitle" class="ml-2"></span>
                                    <div class="mt-2">
                                        <small>Tiempo restante: <span id="timeRemaining">0</span> segundos</small>
                                    </div>
                                </div>
                                
                                <!-- Contenedor del slider -->
                                <div class="slider-container" style="background: #000; border-radius: 8px; overflow: hidden; position: relative; min-height: 400px;">
                                    <?php foreach ($slides as $index => $slide): ?>
                                    <div class="slide-content <?= $index === 0 ? 'active' : '' ?>" 
                                         data-slide="<?= $index ?>" 
                                         data-duration="<?= $slide['duracion_audio_segundos'] ?: 10 ?>"
                                         style="display: <?= $index === 0 ? 'block' : 'none' ?>; padding: 20px; color: white; text-align: center;">
                                        
                                        <?php if ($slide['imagen']): ?>
                                        <div class="slide-image mb-3">
                                            <img src="<?= e(APP_URL . '/' . $slide['imagen']) ?>" 
                                                 alt="<?= e($slide['titulo']) ?>"
                                                 style="max-width: 100%; max-height: 300px; border-radius: 4px;">
                                        </div>
                                        <?php endif; ?>
                                        
                                        <div class="slide-text">
                                            <h3 style="color: white; margin-bottom: 15px;"><?= e($slide['titulo']) ?></h3>
                                            <?php if ($slide['contenido_texto']): ?>
                                            <div style="font-size: 16px; line-height: 1.6;">
                                                <?= nl2br($slide['contenido_texto']) ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php if ($slide['audio']): ?>
                                        <audio id="audio-<?= $slide['id'] ?>" 
                                               preload="auto" 
                                               style="display: none;">
                                            <source src="<?= e(APP_URL . '/' . $slide['audio']) ?>" type="audio/mpeg">
                                            Tu navegador no soporta el elemento de audio.
                                        </audio>
                                        <?php endif; ?>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <!-- Barra de progreso -->
                                <div class="progress mt-3" style="height: 6px;">
                                    <div id="progressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <!-- Lista de slides -->
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">Lista de Slides</h5>
                                    </div>
                                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                        <?php foreach ($slides as $index => $slide): ?>
                                        <div class="slide-item <?= $index === 0 ? 'active' : '' ?>" 
                                             data-slide="<?= $index ?>"
                                             style="padding: 8px; margin-bottom: 5px; border-radius: 4px; cursor: pointer; border-left: 3px solid #007bff; background: #f8f9fa;">
                                            <strong>#<?= $index + 1 ?>: <?= e($slide['titulo']) ?></strong>
                                            <br>
                                            <small class="text-muted"><?= $slide['duracion_audio_segundos'] ?: 10 ?> segundos</small>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <!-- Configuración -->
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5 class="card-title">Configuración</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-group">
                                            <label>Velocidad de reproducción</label>
                                            <select id="playbackSpeed" class="form-control">
                                                <option value="0.5">0.5x (Lento)</option>
                                                <option value="1" selected>1x (Normal)</option>
                                                <option value="1.5">1.5x (Rápido)</option>
                                                <option value="2">2x (Muy rápido)</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Reproducir audio</label>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="playAudio" checked>
                                                <label class="form-check-label" for="playAudio">
                                                    Reproducir audio automáticamente
                                                </label>
                                            </div>
                                        </div>
                                    </div>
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
    let currentSlideIndex = 0;
    let totalSlides = " . count($slides) . ";
    let slides = " . json_encode($slides) . ";
    let isPlaying = false;
    let slideTimer = null;
    let currentDuration = 0;
    let playbackSpeed = 1;
    
    function updateSlideDisplay() {
        // Ocultar todos los slides
        document.querySelectorAll('.slide-content').forEach(slide => {
            slide.style.display = 'none';
            slide.classList.remove('active');
        });
        
        // Mostrar slide actual
        const currentSlide = document.querySelector(`.slide-content[data-slide=\"\${currentSlideIndex}\"]`);
        if (currentSlide) {
            currentSlide.style.display = 'block';
            currentSlide.classList.add('active');
        }
        
        // Actualizar información
        document.getElementById('currentSlide').textContent = currentSlideIndex + 1;
        document.getElementById('slideTitle').textContent = slides[currentSlideIndex].titulo;
        
        // Actualizar lista de slides
        document.querySelectorAll('.slide-item').forEach((item, index) => {
            item.classList.toggle('active', index === currentSlideIndex);
        });
        
        // Actualizar duración
        currentDuration = slides[currentSlideIndex].duracion_audio_segundos || 10;
        document.getElementById('timeRemaining').textContent = currentDuration;
        
        // Reproducir audio si está habilitado
        const audio = document.getElementById(`audio-\${slides[currentSlideIndex].id}`);
        if (audio && document.getElementById('playAudio').checked) {
            audio.currentTime = 0;
            audio.play().catch(e => console.log('Error reproduciendo audio:', e));
        }
        
        // Actualizar barra de progreso
        updateProgressBar();
    }
    
    function updateProgressBar() {
        const progress = ((currentSlideIndex + 1) / totalSlides) * 100;
        document.getElementById('progressBar').style.width = progress + '%';
    }
    
    function startTimer() {
        if (slideTimer) clearInterval(slideTimer);
        
        let timeLeft = currentDuration;
        document.getElementById('timeRemaining').textContent = timeLeft;
        
        slideTimer = setInterval(() => {
            timeLeft -= (1 / playbackSpeed);
            document.getElementById('timeRemaining').textContent = Math.max(0, Math.ceil(timeLeft));
            
            if (timeLeft <= 0) {
                nextSlide();
            }
        }, 1000);
    }
    
    function nextSlide() {
        if (slideTimer) clearInterval(slideTimer);
        
        if (currentSlideIndex < totalSlides - 1) {
            currentSlideIndex++;
            updateSlideDisplay();
            if (isPlaying) {
                startTimer();
            }
        } else {
            // Fin de la presentación
            isPlaying = false;
            document.getElementById('playPauseBtn').innerHTML = '<i class=\"fas fa-play\"></i> Iniciar';
            document.getElementById('timeRemaining').textContent = '0';
        }
    }
    
    function prevSlide() {
        if (slideTimer) clearInterval(slideTimer);
        
        if (currentSlideIndex > 0) {
            currentSlideIndex--;
            updateSlideDisplay();
            if (isPlaying) {
                startTimer();
            }
        }
    }
    
    function togglePlayPause() {
        if (isPlaying) {
            isPlaying = false;
            if (slideTimer) clearInterval(slideTimer);
            document.getElementById('playPauseBtn').innerHTML = '<i class=\"fas fa-play\"></i> Iniciar';
        } else {
            isPlaying = true;
            document.getElementById('playPauseBtn').innerHTML = '<i class=\"fas fa-pause\"></i> Pausar';
            startTimer();
        }
    }
    
    function goToSlide(index) {
        if (slideTimer) clearInterval(slideTimer);
        currentSlideIndex = index;
        updateSlideDisplay();
        if (isPlaying) {
            startTimer();
        }
    }
    
    // Event listeners
    document.getElementById('playPauseBtn').addEventListener('click', togglePlayPause);
    document.getElementById('nextBtn').addEventListener('click', nextSlide);
    document.getElementById('prevBtn').addEventListener('click', prevSlide);
    document.getElementById('playbackSpeed').addEventListener('change', (e) => {
        playbackSpeed = parseFloat(e.target.value);
        if (isPlaying) {
            startTimer();
        }
    });
    
    // Click en lista de slides
    document.querySelectorAll('.slide-item').forEach((item, index) => {
        item.addEventListener('click', () => goToSlide(index));
    });
    
    // Controles de teclado
    document.addEventListener('keydown', (e) => {
        switch(e.key) {
            case ' ':
                e.preventDefault();
                togglePlayPause();
                break;
            case 'ArrowLeft':
                e.preventDefault();
                prevSlide();
                break;
            case 'ArrowRight':
                e.preventDefault();
                nextSlide();
                break;
        }
    });
    
    // Text-to-Speech para descripción de la presentación
    let speechSynthesis = window.speechSynthesis;
    let currentDescripcionUtterance = null;
    let voices = [];
    let textoCompleto = '';
    let textoActual = '';
    let indiceActual = 0;
    let timerTexto = null;

    // Cargar voces disponibles
    function loadVoices() {
        voices = speechSynthesis.getVoices();
        const voiceSelect = document.getElementById('descripcionVoiceSelect');
        if (voiceSelect) {
            voiceSelect.innerHTML = '<option value=\"\">Voz predeterminada</option>';
            
            // Filtrar voces en español o inglés para mejor comprensión
            voices.forEach((voice, index) => {
                if (voice.lang.startsWith('es') || voice.lang.startsWith('en')) {
                    const option = document.createElement('option');
                    option.value = index;
                    option.textContent = voice.name + ' (' + voice.lang + ')';
                    voiceSelect.appendChild(option);
                }
            });
        }
    }

    // Inicializar cuando las voces estén cargadas
    if (speechSynthesis.onvoiceschanged !== undefined) {
        speechSynthesis.onvoiceschanged = loadVoices;
    }

    // Función para mostrar progreso del texto
    function mostrarProgresoTexto() {
        if (!textoCompleto || indiceActual >= textoCompleto.length) return;
        
        // Simular progreso basado en tiempo transcurrido
        const progreso = Math.min((indiceActual / textoCompleto.length) * 100, 100);
        document.getElementById('progresoTexto').textContent = Math.round(progreso);
        
        // Mostrar texto hasta el punto actual
        const textoHastaAhora = textoCompleto.substring(0, indiceActual);
        document.getElementById('textoActual').innerHTML = textoHastaAhora + '<span style=\"background: yellow; padding: 2px;\">|</span>';
        
        // Avanzar el índice gradualmente
        indiceActual += Math.max(1, Math.floor(textoCompleto.length / 100));
    }

    // Text-to-Speech button para descripción
    const btnDescripcionTTS = document.getElementById('btnDescripcionTTS');
    if (btnDescripcionTTS) {
        btnDescripcionTTS.addEventListener('click', function() {
            const descripcion = " . json_encode($presentacion['descripcion'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . ";
            if (!descripcion.trim()) {
                alert('No hay descripción para reproducir');
                return;
            }

            if (currentDescripcionUtterance && speechSynthesis.speaking) {
                // Si está reproduciendo, pausar
                speechSynthesis.cancel();
                if (timerTexto) clearInterval(timerTexto);
                this.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
                document.getElementById('descripcionSpeechControls').style.display = 'none';
                document.getElementById('descripcionReproduccion').style.display = 'none';
                document.getElementById('descripcionOriginal').style.display = 'block';
                return;
            }

            // Preparar para nueva reproducción
            textoCompleto = descripcion;
            indiceActual = 0;
            
            // Mostrar interfaz de reproducción
            document.getElementById('descripcionOriginal').style.display = 'none';
            document.getElementById('descripcionReproduccion').style.display = 'block';
            document.getElementById('descripcionSpeechControls').style.display = 'block';

            // Crear nueva reproducción con configuraciones optimizadas
            currentDescripcionUtterance = new SpeechSynthesisUtterance(descripcion);
            const rate = parseFloat(document.getElementById('descripcionSpeechRate').value);
            const volume = parseFloat(document.getElementById('descripcionSpeechVolume').value);
            const pitch = parseFloat(document.getElementById('descripcionSpeechPitch').value);
            const voiceIndex = document.getElementById('descripcionVoiceSelect').value;
            
            // Configuraciones optimizadas para mejor comprensión
            currentDescripcionUtterance.rate = rate;
            currentDescripcionUtterance.pitch = pitch;
            currentDescripcionUtterance.volume = volume;
            
            // Preferir voces en español
            if (voiceIndex && voices[voiceIndex]) {
                currentDescripcionUtterance.voice = voices[voiceIndex];
            } else {
                // Buscar automáticamente una voz en español
                const vozEspanol = voices.find(voice => voice.lang.startsWith('es'));
                if (vozEspanol) {
                    currentDescripcionUtterance.voice = vozEspanol;
                }
            }

            // Eventos
            currentDescripcionUtterance.onstart = function() {
                btnDescripcionTTS.innerHTML = '<i class=\"fas fa-stop\"></i>';
                document.getElementById('velocidadActual').textContent = rate + 'x';
                
                // Iniciar timer para mostrar progreso del texto
                timerTexto = setInterval(mostrarProgresoTexto, 100);
            };

            currentDescripcionUtterance.onend = function() {
                btnDescripcionTTS.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
                document.getElementById('descripcionSpeechControls').style.display = 'none';
                document.getElementById('descripcionReproduccion').style.display = 'none';
                document.getElementById('descripcionOriginal').style.display = 'block';
                if (timerTexto) clearInterval(timerTexto);
                currentDescripcionUtterance = null;
            };

            currentDescripcionUtterance.onerror = function(event) {
                console.error('Error en text-to-speech:', event);
                btnDescripcionTTS.innerHTML = '<i class=\"fas fa-volume-up\"></i>';
                document.getElementById('descripcionSpeechControls').style.display = 'none';
                document.getElementById('descripcionReproduccion').style.display = 'none';
                document.getElementById('descripcionOriginal').style.display = 'block';
                if (timerTexto) clearInterval(timerTexto);
                alert('Error al reproducir el audio: ' + event.error);
            };

            speechSynthesis.speak(currentDescripcionUtterance);
        });
    }

    // Controles mejorados para descripción
    const descripcionSpeechRate = document.getElementById('descripcionSpeechRate');
    if (descripcionSpeechRate) {
        descripcionSpeechRate.addEventListener('input', function() {
            document.getElementById('descripcionRateValue').textContent = this.value + 'x';
            if (currentDescripcionUtterance && speechSynthesis.speaking) {
                speechSynthesis.cancel();
                currentDescripcionUtterance.rate = parseFloat(this.value);
                speechSynthesis.speak(currentDescripcionUtterance);
            }
        });
    }

    // Control de volumen
    const descripcionSpeechVolume = document.getElementById('descripcionSpeechVolume');
    if (descripcionSpeechVolume) {
        descripcionSpeechVolume.addEventListener('input', function() {
            document.getElementById('descripcionVolumeValue').textContent = Math.round(this.value * 100) + '%';
            if (currentDescripcionUtterance && speechSynthesis.speaking) {
                speechSynthesis.cancel();
                currentDescripcionUtterance.volume = parseFloat(this.value);
                speechSynthesis.speak(currentDescripcionUtterance);
            }
        });
    }

    // Control de tono
    const descripcionSpeechPitch = document.getElementById('descripcionSpeechPitch');
    if (descripcionSpeechPitch) {
        descripcionSpeechPitch.addEventListener('input', function() {
            const pitchValue = parseFloat(this.value);
            let pitchText = 'Normal';
            if (pitchValue < 0.8) pitchText = 'Grave';
            else if (pitchValue > 1.2) pitchText = 'Agudo';
            document.getElementById('descripcionPitchValue').textContent = pitchText;
            
            if (currentDescripcionUtterance && speechSynthesis.speaking) {
                speechSynthesis.cancel();
                currentDescripcionUtterance.pitch = pitchValue;
                speechSynthesis.speak(currentDescripcionUtterance);
            }
        });
    }

    // Inicializar
    updateSlideDisplay();
</script>
";

include 'includes/footer.php';
?>
