<?php
/**
 * Vista de presentación para participantes
 * Sistema de sincronización en tiempo real
 */

require_once 'includes/init.php';

$presentacion_id = (int) ($_GET['id'] ?? 0);

if (!$presentacion_id) {
    die('ID de presentación no válido');
}

$db = Database::getInstance();
$geolocationHelper = new GeolocationHelper();

// Obtener presentación
$presentacion = $db->fetchOne(
    "SELECT p.*, u.nombre as presentador_nombre, g.nombre as organizacion
     FROM presentaciones p
     LEFT JOIN usuarios u ON p.usuario_id = u.id
     LEFT JOIN grupos g ON p.grupo_id = g.id
     WHERE p.id = ? AND p.estado IN ('publicada', 'en_vivo')",
    [$presentacion_id]
);

if (!$presentacion) {
    die('Presentación no encontrada o no disponible');
}

// Si no está autenticado como usuario, solicitar datos de participante
$participante_id = $_SESSION['participante_id'] ?? null;

if (!$participante_id && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $email = sanitizar($_POST['email'] ?? '');
    
    if ($nombre && $email && esEmailValido($email)) {
        // Obtener información geográfica
        $geo_info = $geolocationHelper->getInfoPais();
        
        // Registrar participante
        $participante_id = $db->insert('participantes', [
            'presentacion_id' => $presentacion_id,
            'usuario_id' => $_SESSION['usuario_id'] ?? null,
            'nombre' => $nombre,
            'email' => $email,
            'pais_codigo' => $geo_info['pais_codigo'] ?? 'PY',
            'pais_nombre' => $geo_info['pais_nombre'] ?? 'Paraguay',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'hora_conexion' => date('Y-m-d H:i:s'),
            'esta_conectado' => 1,
            'ultima_actividad' => date('Y-m-d H:i:s')
        ]);
        
        $_SESSION['participante_id'] = $participante_id;
        $_SESSION['participante_nombre'] = $nombre;
        $_SESSION['participante_email'] = $email;
        
        // Enviar notificación
        $mailerHelper = new MailerHelper();
        $mailerHelper->enviarInvitacionPresentacion($email, $nombre, $presentacion);
    }
}

// Obtener slides
$slides = $db->fetchAll(
    "SELECT * FROM slides WHERE presentacion_id = ? ORDER BY orden ASC",
    [$presentacion_id]
);

// Obtener slide actual desde sincronización
$sync = $db->fetchOne(
    "SELECT * FROM sincronizacion_presentacion WHERE presentacion_id = ?",
    [$presentacion_id]
);

$slide_actual = $sync['slide_actual'] ?? 1;

// Si no hay registro de sincronización, crearlo
if (!$sync) {
    $db->insert('sincronizacion_presentacion', [
        'presentacion_id' => $presentacion_id,
        'slide_actual' => 1,
        'esta_reproduciendo_audio' => 0
    ]);
}

$page_title = $presentacion['titulo'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - <?= APP_NAME ?></title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background: #1a1a1a;
            color: #ffffff;
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .presentation-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            height: 100vh;
            gap: 0;
        }
        
        .sidebar {
            background: #2d2d2d;
            padding: 20px;
            overflow-y: auto;
            border-right: 2px solid #404040;
        }
        
        .main-content {
            display: flex;
            flex-direction: column;
            height: 100vh;
        }
        
        .presentation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            text-align: center;
        }
        
        .presentation-header h1 {
            margin: 0;
            font-size: 1.8rem;
        }
        
        .slide-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: #1a1a1a;
            position: relative;
        }
        
        .slide-content {
            max-width: 100%;
            max-height: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 50px rgba(0,0,0,0.5);
            overflow: hidden;
        }
        
        .slide-content img {
            width: 100%;
            height: auto;
            display: block;
        }
        
        .slide-text {
            padding: 30px;
            color: #333;
            font-size: 1.2rem;
            line-height: 1.8;
        }
        
        .controls {
            background: #2d2d2d;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .slide-indicator {
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .audio-controls {
            text-align: center;
        }
        
        .audio-controls button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .audio-controls button:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.5);
        }
        
        .slides-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .slide-item {
            background: #404040;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .slide-item:hover {
            background: #505050;
            transform: translateX(5px);
        }
        
        .slide-item.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .chat-container {
            background: #2d2d2d;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .chat-message {
            background: #404040;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 8px;
        }
        
        .chat-message strong {
            color: #667eea;
        }
        
        .badge-country {
            font-size: 1.5rem;
            margin-right: 5px;
        }
        
        .loading {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 9999;
        }
        
        .sync-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border-radius: 50px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        @media (max-width: 768px) {
            .presentation-container {
                grid-template-columns: 1fr;
                grid-template-rows: auto 1fr;
            }
            
            .sidebar {
                max-height: 200px;
            }
        }
    </style>
</head>
<body>

<?php if (!$participante_id): ?>
    <!-- Modal de registro de participante -->
    <div class="modal fade show" style="display: block; background: rgba(0,0,0,0.9);" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <h5 class="modal-title">Bienvenido a la Presentación</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <p class="text-dark"><strong><?= e($presentacion['titulo']) ?></strong></p>
                        <p class="text-muted">Presentado por: <?= e($presentacion['presentador_nombre']) ?></p>
                        
                        <hr>
                        
                        <p class="text-dark">Por favor, ingresa tus datos para unirte:</p>
                        
                        <div class="mb-3">
                            <label class="form-label text-dark">Nombre Completo</label>
                            <input type="text" name="nombre" class="form-control" required autofocus>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-dark">Correo Electrónico</label>
                            <input type="email" name="email" class="form-control" required>
                            <small class="form-text text-muted">
                                Recibirás actualizaciones sobre Tracert System EAS
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;">
                            <i class="fas fa-sign-in-alt"></i> Unirse a la Presentación
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php else: ?>

    <div class="sync-indicator">
        <i class="fas fa-broadcast-tower"></i> En Vivo
    </div>

    <div class="presentation-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <h5><i class="fas fa-list"></i> Contenido</h5>
            <hr>
            
            <ul class="slides-list" id="slidesList">
                <?php foreach ($slides as $index => $slide): ?>
                <li class="slide-item <?= ($index + 1) == $slide_actual ? 'active' : '' ?>" data-slide="<?= $index + 1 ?>">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <strong><?= $index + 1 ?>.</strong> <?= e($slide['titulo'] ?: 'Slide ' . ($index + 1)) ?>
                        </div>
                        <?php if ($slide['audio']): ?>
                        <i class="fas fa-volume-up text-primary"></i>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            
            <?php if ($presentacion['permite_chat']): ?>
            <div class="chat-container" id="chatContainer">
                <h6><i class="fas fa-comments"></i> Chat</h6>
                <div id="chatMessages"></div>
                <div class="input-group mt-2">
                    <input type="text" id="chatInput" class="form-control" placeholder="Escribe un mensaje...">
                    <button onclick="enviarMensaje()" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="presentation-header">
                <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 40px; margin-bottom: 10px;">
                <h1><?= e($presentacion['titulo']) ?></h1>
                <p class="mb-0">
                    <i class="fas fa-user"></i> <?= e($presentacion['presentador_nombre']) ?>
                    <span class="mx-2">|</span>
                    <i class="fas fa-building"></i> <?= e($presentacion['organizacion']) ?>
                </p>
            </div>
            
            <div class="slide-container" id="slideContainer">
                <div class="loading">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            </div>
            
            <div class="controls">
                <div class="slide-indicator">
                    Slide <span id="currentSlide"><?= $slide_actual ?></span> de <?= count($slides) ?>
                </div>
                
                <div class="audio-controls" id="audioControls" style="display: none;">
                    <button onclick="toggleAudio()">
                        <i class="fas fa-play" id="audioIcon"></i>
                        <span id="audioText">Reproducir Audio</span>
                    </button>
                </div>
                
                <div>
                    <span class="badge-country" id="countryFlag"></span>
                    <strong><?= e($_SESSION['participante_nombre']) ?></strong>
                </div>
            </div>
        </div>
    </div>

    <audio id="audioPlayer" style="display: none;"></audio>

<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<?php if ($participante_id): ?>
<script>
    const PRESENTACION_ID = <?= $presentacion_id ?>;
    const PARTICIPANTE_ID = <?= $participante_id ?>;
    const SYNC_INTERVAL = <?= SYNC_INTERVAL_SECONDS * 1000 ?>;
    const SLIDES = <?= json_encode($slides) ?>;
    
    let currentSlideNum = <?= $slide_actual ?>;
    let audioPlayer = document.getElementById('audioPlayer');
    let isPlayingAudio = false;
    
    // Cargar slide inicial
    cargarSlide(currentSlideNum);
    
    // Sincronizar cada X segundos
    setInterval(sincronizar, SYNC_INTERVAL);
    
    // Actualizar actividad cada 30 segundos
    setInterval(actualizarActividad, 30000);
    
    // Cargar mensajes de chat
    <?php if ($presentacion['permite_chat']): ?>
    setInterval(cargarMensajes, 5000);
    cargarMensajes();
    <?php endif; ?>
    
    function sincronizar() {
        $.get('ajax/sincronizar.php?presentacion_id=' + PRESENTACION_ID, function(response) {
            if (response.success && response.slide_actual != currentSlideNum) {
                currentSlideNum = response.slide_actual;
                cargarSlide(currentSlideNum);
                
                // Actualizar lista de slides
                $('.slide-item').removeClass('active');
                $(`.slide-item[data-slide="${currentSlideNum}"]`).addClass('active');
            }
        });
    }
    
    function cargarSlide(slideNum) {
        const slide = SLIDES[slideNum - 1];
        if (!slide) return;
        
        document.getElementById('currentSlide').textContent = slideNum;
        
        let html = '<div class="slide-content">';
        
        if (slide.imagen) {
            html += `<img src="<?= UPLOADS_URL ?>/${slide.imagen}" 
                          alt="${slide.titulo || 'Slide'}" 
                          style="max-width: 100%; height: auto; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);"
                          onerror="this.style.display='none'; console.error('Error cargando imagen:', this.src);"
                          onload="console.log('Imagen cargada:', this.src);">`;
        }
        
        if (slide.contenido_texto) {
            html += `<div class="slide-text">
                        ${slide.contenido_texto}
                        <div class="tts-controls" style="margin-top: 15px; text-align: center;">
                            <button onclick="toggleTTS()" id="ttsButton" class="btn btn-primary btn-sm" style="margin-right: 10px;">
                                <i class="fas fa-volume-up"></i> Reproducir Texto
                            </button>
                            <select id="voiceSelect" style="margin-right: 10px; padding: 5px; border-radius: 5px;">
                                <option value="">Seleccionar voz...</option>
                            </select>
                            <label style="color: #ccc; font-size: 12px;">
                                Velocidad: <input type="range" id="rateSlider" min="0.5" max="2" step="0.1" value="1" style="width: 100px;">
                                <span id="rateValue">1.0x</span>
                            </label>
                        </div>
                    </div>`;
        }
        
        html += '</div>';
        
        document.getElementById('slideContainer').innerHTML = html;
        
        // Configurar audio si existe
        if (slide.audio) {
            document.getElementById('audioControls').style.display = 'block';
            audioPlayer.src = '<?= UPLOADS_URL ?>/' + slide.audio;
            audioPlayer.load();
        } else {
            document.getElementById('audioControls').style.display = 'none';
        }
    }
    
    function toggleAudio() {
        if (isPlayingAudio) {
            audioPlayer.pause();
            document.getElementById('audioIcon').className = 'fas fa-play';
            document.getElementById('audioText').textContent = 'Reproducir Audio';
        } else {
            audioPlayer.play();
            document.getElementById('audioIcon').className = 'fas fa-pause';
            document.getElementById('audioText').textContent = 'Pausar Audio';
        }
        isPlayingAudio = !isPlayingAudio;
    }
    
    audioPlayer.addEventListener('ended', function() {
        isPlayingAudio = false;
        document.getElementById('audioIcon').className = 'fas fa-play';
        document.getElementById('audioText').textContent = 'Reproducir Audio';
    });
    
    function actualizarActividad() {
        $.post('ajax/actualizar-actividad.php', {
            participante_id: PARTICIPANTE_ID
        });
    }
    
    function cargarMensajes() {
        $.get('ajax/cargar-mensajes.php?presentacion_id=' + PRESENTACION_ID, function(response) {
            if (response.success) {
                let html = '';
                response.mensajes.forEach(function(msg) {
                    html += `
                        <div class="chat-message">
                            <strong>${msg.nombre_remitente}:</strong> ${msg.mensaje}
                            <br><small class="text-muted">${msg.tiempo}</small>
                        </div>
                    `;
                });
                document.getElementById('chatMessages').innerHTML = html;
            }
        });
    }
    
    function enviarMensaje() {
        const input = document.getElementById('chatInput');
        const mensaje = input.value.trim();
        
        if (!mensaje) return;
        
        $.post('ajax/enviar-mensaje.php', {
            presentacion_id: PRESENTACION_ID,
            participante_id: PARTICIPANTE_ID,
            mensaje: mensaje
        }, function(response) {
            if (response.success) {
                input.value = '';
                cargarMensajes();
            }
        });
    }
    
    // Enter para enviar mensaje
    document.getElementById('chatInput')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            enviarMensaje();
        }
    });
    
    // Detectar cuando el usuario sale
    window.addEventListener('beforeunload', function() {
        $.post('ajax/desconectar.php', {
            participante_id: PARTICIPANTE_ID
        });
    });
    
    // Obtener y mostrar bandera del país
    $.get('ajax/obtener-pais.php?participante_id=' + PARTICIPANTE_ID, function(response) {
        if (response.success && response.bandera) {
            document.getElementById('countryFlag').innerHTML = response.bandera;
        }
    });
    
    // SISTEMA DE TEXT-TO-SPEECH MODERNO
    let speechSynthesis = window.speechSynthesis;
    let currentUtterance = null;
    let voices = [];
    let isTTSPlaying = false;
    
    // Cargar voces disponibles
    function loadVoices() {
        voices = speechSynthesis.getVoices();
        const voiceSelect = document.getElementById('voiceSelect');
        
        if (voiceSelect && voices.length > 0) {
            voiceSelect.innerHTML = '<option value="">Voz predeterminada</option>';
            
            // Filtrar y categorizar voces
            const spanishVoices = voices.filter(voice => 
                voice.lang.startsWith('es') || voice.lang.includes('Spanish')
            );
            
            const maleVoices = spanishVoices.filter(voice => 
                voice.name.toLowerCase().includes('male') || 
                voice.name.toLowerCase().includes('masculino') ||
                voice.name.toLowerCase().includes('man') ||
                voice.name.toLowerCase().includes('diego') ||
                voice.name.toLowerCase().includes('antonio')
            );
            
            const femaleVoices = spanishVoices.filter(voice => 
                voice.name.toLowerCase().includes('female') || 
                voice.name.toLowerCase().includes('femenino') ||
                voice.name.toLowerCase().includes('woman') ||
                voice.name.toLowerCase().includes('maria') ||
                voice.name.toLowerCase().includes('ana') ||
                voice.name.toLowerCase().includes('sofia')
            );
            
            // Añadir voces masculinas
            if (maleVoices.length > 0) {
                const maleGroup = document.createElement('optgroup');
                maleGroup.label = 'Voces Masculinas';
                maleVoices.forEach(voice => {
                    const option = document.createElement('option');
                    option.value = voices.indexOf(voice);
                    option.textContent = `${voice.name} (${voice.lang})`;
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
                    option.textContent = `${voice.name} (${voice.lang})`;
                    femaleGroup.appendChild(option);
                });
                voiceSelect.appendChild(femaleGroup);
            }
            
            // Si no hay voces en español, usar todas las disponibles
            if (spanishVoices.length === 0) {
                voices.forEach((voice, index) => {
                    const option = document.createElement('option');
                    option.value = index;
                    option.textContent = `${voice.name} (${voice.lang})`;
                    voiceSelect.appendChild(option);
                });
            }
        }
    }
    
    // Inicializar voces cuando estén disponibles
    if (speechSynthesis.onvoiceschanged !== undefined) {
        speechSynthesis.onvoiceschanged = loadVoices;
    }
    
    // Cargar voces inmediatamente si ya están disponibles
    if (voices.length > 0) {
        loadVoices();
    }
    
    // Función para reproducir texto
    function toggleTTS() {
        const slideText = document.querySelector('.slide-text');
        if (!slideText) return;
        
        const text = slideText.textContent.replace(/Reproducir Texto|Seleccionar voz\.\.\.|Velocidad:/g, '').trim();
        
        if (isTTSPlaying) {
            // Pausar
            speechSynthesis.cancel();
            document.getElementById('ttsButton').innerHTML = '<i class="fas fa-volume-up"></i> Reproducir Texto';
            isTTSPlaying = false;
            return;
        }
        
        if (!text) {
            alert('No hay texto para reproducir');
            return;
        }
        
        // Crear nueva reproducción
        currentUtterance = new SpeechSynthesisUtterance(text);
        
        // Configurar voz
        const voiceSelect = document.getElementById('voiceSelect');
        const rateSlider = document.getElementById('rateSlider');
        
        if (voiceSelect.value && voices[voiceSelect.value]) {
            currentUtterance.voice = voices[voiceSelect.value];
        }
        
        // Configurar parámetros
        currentUtterance.rate = parseFloat(rateSlider.value);
        currentUtterance.pitch = 1;
        currentUtterance.volume = 1;
        currentUtterance.lang = 'es-ES';
        
        // Eventos
        currentUtterance.onstart = function() {
            document.getElementById('ttsButton').innerHTML = '<i class="fas fa-stop"></i> Detener';
            isTTSPlaying = true;
        };
        
        currentUtterance.onend = function() {
            document.getElementById('ttsButton').innerHTML = '<i class="fas fa-volume-up"></i> Reproducir Texto';
            isTTSPlaying = false;
        };
        
        currentUtterance.onerror = function(event) {
            console.error('Error en text-to-speech:', event);
            document.getElementById('ttsButton').innerHTML = '<i class="fas fa-volume-up"></i> Reproducir Texto';
            isTTSPlaying = false;
            alert('Error al reproducir el audio');
        };
        
        // Reproducir
        speechSynthesis.speak(currentUtterance);
    }
    
    // Control de velocidad
    document.addEventListener('input', function(e) {
        if (e.target.id === 'rateSlider') {
            document.getElementById('rateValue').textContent = e.target.value + 'x';
            
            // Si está reproduciendo, aplicar el cambio
            if (isTTSPlaying && currentUtterance) {
                speechSynthesis.cancel();
                currentUtterance.rate = parseFloat(e.target.value);
                speechSynthesis.speak(currentUtterance);
            }
        }
    });
</script>
<?php endif; ?>

</body>
</html>

