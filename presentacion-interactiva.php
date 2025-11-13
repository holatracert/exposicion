<?php
/**
 * PRESENTACIÓN INTERACTIVA AVANZADA
 * Sistema similar a Zoom pero con funcionalidades de aprendizaje
 * Incluye: video/audio, compartir pantalla, chat, interacciones, modo individual
 */

require_once 'includes/init.php';

$presentacion_id = (int) ($_GET['id'] ?? 0);
$modo = $_GET['modo'] ?? 'presentador'; // presentador, participante, individual

if (!$presentacion_id) {
    die('ID de presentación no válido');
}

$db = Database::getInstance();
$notificationHelper = new NotificationHelper();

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

// Si es presentador, notificar que la presentación está en vivo
if ($modo === 'presentador' && $presentacion['estado'] === 'en_vivo') {
    $notificationHelper->notificarPresentacionEnVivo(
        $presentacion_id, 
        $presentacion['titulo'], 
        $presentacion['presentador_nombre']
    );
}

// Obtener slides
$slides = $db->fetchAll(
    "SELECT * FROM slides 
     WHERE presentacion_id = ? 
     ORDER BY orden ASC",
    [$presentacion_id]
);

$page_title = $presentacion['titulo'] . ' - Presentación Interactiva';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            overflow: hidden;
        }
        
        .main-container {
            display: flex;
            height: 100vh;
        }
        
        /* Panel izquierdo - Slides y controles */
        .left-panel {
            width: 65%;
            background: #1a1a1a;
            display: flex;
            flex-direction: column;
            position: relative;
        }
        
        .slide-container {
            flex: 1;
            background: #2d2d2d;
            margin: 20px;
            border-radius: 15px;
            padding: 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        
        .slide-content {
            max-width: 100%;
            max-height: 100%;
            text-align: center;
        }
        
        .slide-content img {
            max-width: 100%;
            max-height: 60vh;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }
        
        .slide-text {
            color: #ffffff;
            font-size: 24px;
            line-height: 1.6;
            margin-top: 20px;
            padding: 20px;
            background: rgba(102, 126, 234, 0.1);
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        
        .slide-navigation {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
        }
        
        .nav-btn {
            background: rgba(102, 126, 234, 0.8);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .nav-btn:hover {
            background: #667eea;
            transform: translateY(-2px);
        }
        
        .nav-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Panel derecho - Interacciones */
        .right-panel {
            width: 35%;
            background: #1a1a1a;
            display: flex;
            flex-direction: column;
            border-left: 2px solid #333;
        }
        
        .panel-header {
            background: #2d2d2d;
            padding: 15px 20px;
            border-bottom: 1px solid #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .panel-title {
            color: #667eea;
            font-weight: bold;
            font-size: 18px;
        }
        
        .mode-selector {
            display: flex;
            gap: 10px;
        }
        
        .mode-btn {
            background: #404040;
            color: #ccc;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .mode-btn.active {
            background: #667eea;
            color: white;
        }
        
        /* Chat */
        .chat-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 20px;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 15px;
            padding: 10px;
            background: #2d2d2d;
            border-radius: 10px;
        }
        
        .chat-message {
            background: #404040;
            padding: 10px 15px;
            border-radius: 15px;
            margin-bottom: 10px;
            color: #fff;
        }
        
        .chat-message.own {
            background: #667eea;
            margin-left: 20px;
        }
        
        .chat-input-container {
            display: flex;
            gap: 10px;
        }
        
        .chat-input {
            flex: 1;
            background: #2d2d2d;
            border: 1px solid #444;
            color: #fff;
            padding: 12px 15px;
            border-radius: 25px;
            font-size: 14px;
        }
        
        .chat-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .send-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .send-btn:hover {
            background: #5a6fd8;
        }
        
        /* Interacciones */
        .interactions-panel {
            background: #2d2d2d;
            padding: 20px;
            border-top: 1px solid #333;
        }
        
        .interaction-buttons {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .interaction-btn {
            background: #404040;
            color: #fff;
            border: none;
            padding: 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .interaction-btn:hover {
            background: #505050;
            transform: translateY(-2px);
        }
        
        .interaction-btn.raised {
            background: #e74c3c;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        /* Video/Audio Controls */
        .media-controls {
            background: #2d2d2d;
            padding: 15px 20px;
            border-bottom: 1px solid #333;
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        .media-btn {
            background: #404040;
            color: #fff;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .media-btn:hover {
            background: #505050;
        }
        
        .media-btn.active {
            background: #667eea;
        }
        
        .media-btn.disabled {
            background: #e74c3c;
        }
        
        .media-btn:disabled {
            background: #6c757d !important;
            cursor: not-allowed !important;
            opacity: 0.6;
        }
        
        /* Participantes */
        .participants-container {
            background: #2d2d2d;
            padding: 20px;
            border-top: 1px solid #333;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .participant-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px;
            background: #404040;
            border-radius: 8px;
            margin-bottom: 5px;
            color: #fff;
        }
        
        .participant-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        
        /* Individual Learning Mode */
        .individual-mode {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #2d2d2d;
            color: #fff;
            padding: 15px;
            border-radius: 10px;
            z-index: 1000;
            display: none;
        }
        
        .individual-mode.active {
            display: block;
        }
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: #404040;
            border-radius: 3px;
            margin: 10px 0;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: #667eea;
            transition: width 0.3s;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }
            
            .left-panel, .right-panel {
                width: 100%;
            }
            
            .right-panel {
                height: 40vh;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Panel Izquierdo - Slides -->
        <div class="left-panel">
            <!-- Controles de Media -->
            <div class="media-controls">
                <button class="media-btn" id="videoBtn" title="Video">
                    <i class="fas fa-video"></i>
                </button>
                <button class="media-btn" id="audioBtn" title="Audio">
                    <i class="fas fa-microphone"></i>
                </button>
                <button class="media-btn" id="screenBtn" title="Compartir Pantalla">
                    <i class="fas fa-desktop"></i>
                </button>
                <button class="media-btn" id="settingsBtn" title="Configuración">
                    <i class="fas fa-cog"></i>
                </button>
            </div>
            
            <!-- Contenedor de Slide -->
            <div class="slide-container">
                <div class="slide-content" id="slideContent">
                    <div class="slide-text">
                        <h2><?= e($presentacion['titulo']) ?></h2>
                        <p>Haz clic en "Siguiente" para comenzar la presentación</p>
                    </div>
                </div>
                
                <!-- Navegación de Slides -->
                <div class="slide-navigation">
                    <button class="nav-btn" id="prevBtn">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <span id="slideCounter" style="color: #fff; padding: 12px 20px;">
                        <span id="currentSlide">1</span> / <span id="totalSlides"><?= count($slides) ?></span>
                    </span>
                    <button class="nav-btn" id="nextBtn">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Panel Derecho - Interacciones -->
        <div class="right-panel">
            <!-- Header del Panel -->
            <div class="panel-header">
                <div class="panel-title">Interacciones</div>
                <div class="mode-selector">
                    <button class="mode-btn active" data-mode="group">Grupo</button>
                    <button class="mode-btn" data-mode="individual">Individual</button>
                </div>
            </div>
            
            <!-- Chat -->
            <div class="chat-container">
                <div class="chat-messages" id="chatMessages">
                    <div class="chat-message">
                        <strong>Sistema:</strong> Bienvenido a la presentación interactiva
                    </div>
                </div>
                <div class="chat-input-container">
                    <input type="text" class="chat-input" id="chatInput" placeholder="Escribe un mensaje...">
                    <button class="send-btn" id="sendBtn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
            
            <!-- Botones de Interacción -->
            <div class="interactions-panel">
                <div class="interaction-buttons">
                    <button class="interaction-btn" id="raiseHandBtn">
                        <i class="fas fa-hand-paper"></i> Levantar Mano
                    </button>
                    <button class="interaction-btn" id="clapBtn">
                        <i class="fas fa-hands-clapping"></i> Aplaudir
                    </button>
                    <button class="interaction-btn" id="winkBtn">
                        <i class="fas fa-eye"></i> Guiño
                    </button>
                    <button class="interaction-btn" id="questionBtn">
                        <i class="fas fa-question"></i> Pregunta
                    </button>
                </div>
            </div>
            
            <!-- Lista de Participantes -->
            <div class="participants-container">
                <h4 style="color: #667eea; margin-bottom: 10px;">Participantes</h4>
                <div id="participantsList">
                    <!-- Se llenará dinámicamente -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modo Individual -->
    <div class="individual-mode" id="individualMode">
        <h4>Modo Individual</h4>
        <p>Explora a tu propio ritmo</p>
        <div class="progress-bar">
            <div class="progress-fill" id="individualProgress"></div>
        </div>
        <div style="display: flex; gap: 10px; margin-top: 10px;">
            <button class="nav-btn" id="individualPrevBtn">Anterior</button>
            <button class="nav-btn" id="individualNextBtn">Siguiente</button>
        </div>
    </div>

    <script>
        // Datos de la presentación
        const PRESENTACION_ID = <?= json_encode($presentacion_id) ?>;
        const SLIDES = <?= json_encode($slides) ?>;
        const MODO = '<?= $modo ?>';
        const UPLOADS_URL = '<?= UPLOADS_URL ?>';
        
        let currentSlideIndex = 0;
        let isIndividualMode = false;
        let mediaState = {
            video: true,
            audio: true,
            screen: false
        };
        
        // Inicialización
        document.addEventListener('DOMContentLoaded', function() {
            updateSlideCounter();
            loadParticipants();
            setupEventListeners();
            checkBrowserCompatibility();
            
            // Si es modo individual, activar
            if (MODO === 'individual') {
                toggleIndividualMode();
            }
        });
        
        // Verificar compatibilidad del navegador
        function checkBrowserCompatibility() {
            const issues = [];
            
            // Verificar HTTPS
            if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
                issues.push('El sitio debe usar HTTPS para acceder a cámara/micrófono');
            }
            
            // Verificar MediaDevices API
            if (!navigator.mediaDevices) {
                issues.push('MediaDevices API no disponible - usa un navegador moderno');
            }
            
            // Verificar getUserMedia
            if (navigator.mediaDevices && !navigator.mediaDevices.getUserMedia) {
                issues.push('getUserMedia no disponible');
            }
            
            // Verificar getDisplayMedia
            if (navigator.mediaDevices && !navigator.mediaDevices.getDisplayMedia) {
                issues.push('Compartir pantalla no disponible en este navegador');
            }
            
            // Mostrar advertencias si hay problemas
            if (issues.length > 0) {
                console.warn('Problemas de compatibilidad detectados:', issues);
                
                // Deshabilitar botones problemáticos
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    document.getElementById('videoBtn').disabled = true;
                    document.getElementById('audioBtn').disabled = true;
                    document.getElementById('videoBtn').title = 'No disponible en este navegador';
                    document.getElementById('audioBtn').title = 'No disponible en este navegador';
                }
                
                if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
                    document.getElementById('screenBtn').disabled = true;
                    document.getElementById('screenBtn').title = 'No disponible en este navegador';
                }
            }
        }
        
        // Event Listeners
        function setupEventListeners() {
            // Navegación
            document.getElementById('prevBtn').addEventListener('click', previousSlide);
            document.getElementById('nextBtn').addEventListener('click', nextSlide);
            
            // Modo individual
            document.getElementById('individualPrevBtn').addEventListener('click', previousSlide);
            document.getElementById('individualNextBtn').addEventListener('click', nextSlide);
            
            // Chat
            document.getElementById('sendBtn').addEventListener('click', sendMessage);
            document.getElementById('chatInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') sendMessage();
            });
            
            // Interacciones
            document.getElementById('raiseHandBtn').addEventListener('click', raiseHand);
            document.getElementById('clapBtn').addEventListener('click', () => sendReaction('clap'));
            document.getElementById('winkBtn').addEventListener('click', () => sendReaction('wink'));
            document.getElementById('questionBtn').addEventListener('click', () => sendReaction('question'));
            
            // Media controls
            document.getElementById('videoBtn').addEventListener('click', toggleVideo);
            document.getElementById('audioBtn').addEventListener('click', toggleAudio);
            document.getElementById('screenBtn').addEventListener('click', toggleScreenShare);
            
            // Mode selector
            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const mode = this.dataset.mode;
                    if (mode === 'individual') {
                        toggleIndividualMode();
                    }
                });
            });
        }
        
        // Funciones de navegación
        function nextSlide() {
            if (currentSlideIndex < SLIDES.length - 1) {
                currentSlideIndex++;
                showSlide();
                updateProgress();
            }
        }
        
        function previousSlide() {
            if (currentSlideIndex > 0) {
                currentSlideIndex--;
                showSlide();
                updateProgress();
            }
        }
        
        function showSlide() {
            const slide = SLIDES[currentSlideIndex];
            const container = document.getElementById('slideContent');
            
            let html = '<div class="slide-content">';
            
            if (slide.imagen) {
                html += `<img src="${UPLOADS_URL}/${slide.imagen}" 
                              alt="${slide.titulo || 'Slide'}" 
                              style="max-width: 100%; max-height: 60vh; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.3);"
                              onerror="this.style.display='none'; console.error('Error cargando imagen:', this.src);"
                              onload="console.log('Imagen cargada correctamente:', this.src);">`;
            }
            
            if (slide.titulo) {
                html += `<h2 style="color: #667eea; margin: 20px 0;">${slide.titulo}</h2>`;
            }
            
            if (slide.contenido_texto) {
                html += `<div class="slide-text">${slide.contenido_texto}</div>`;
            }
            
            html += '</div>';
            
            container.innerHTML = html;
            updateSlideCounter();
            
            // Text-to-Speech si hay texto
            if (slide.contenido_texto && !isIndividualMode) {
                speakText(slide.contenido_texto);
            }
        }
        
        function updateSlideCounter() {
            document.getElementById('currentSlide').textContent = currentSlideIndex + 1;
            document.getElementById('totalSlides').textContent = SLIDES.length;
        }
        
        function updateProgress() {
            const progress = ((currentSlideIndex + 1) / SLIDES.length) * 100;
            document.getElementById('individualProgress').style.width = progress + '%';
        }
        
        // Funciones de interacción
        function sendMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (message) {
                addChatMessage('Tú', message, true);
                input.value = '';
                
                // Enviar al servidor
                fetch('<?= APP_URL ?>/ajax/enviar-mensaje-interactivo.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        presentacion_id: PRESENTACION_ID,
                        mensaje: message,
                        tipo: 'mensaje'
                    })
                });
            }
        }
        
        function addChatMessage(author, message, isOwn = false) {
            const container = document.getElementById('chatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `chat-message ${isOwn ? 'own' : ''}`;
            messageDiv.innerHTML = `<strong>${author}:</strong> ${message}`;
            container.appendChild(messageDiv);
            container.scrollTop = container.scrollHeight;
        }
        
        function raiseHand() {
            const btn = document.getElementById('raiseHandBtn');
            btn.classList.toggle('raised');
            
            fetch('<?= APP_URL ?>/ajax/enviar-interaccion.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    presentacion_id: PRESENTACION_ID,
                    tipo: 'mano_levantada',
                    datos: {activo: btn.classList.contains('raised')}
                })
            });
        }
        
        function sendReaction(type) {
            fetch('<?= APP_URL ?>/ajax/enviar-interaccion.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    presentacion_id: PRESENTACION_ID,
                    tipo: 'reaccion',
                    datos: {tipo: type}
                })
            });
            
            // Feedback visual
            addChatMessage('Tú', `Enviaste: ${type}`, true);
        }
        
        // Funciones de media
        function toggleVideo() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Video no está disponible en este navegador. Por favor, usa HTTPS y un navegador moderno.');
                return;
            }
            
            mediaState.video = !mediaState.video;
            const btn = document.getElementById('videoBtn');
            
            if (mediaState.video) {
                // Solicitar acceso a la cámara
                navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        width: { ideal: 640 },
                        height: { ideal: 480 }
                    } 
                })
                .then(stream => {
                    console.log('Video activado');
                    btn.classList.add('active');
                    btn.classList.remove('disabled');
                    
                    // Crear elemento de video para mostrar la cámara
                    const video = document.createElement('video');
                    video.srcObject = stream;
                    video.autoplay = true;
                    video.muted = true;
                    video.style.cssText = `
                        position: fixed;
                        bottom: 20px;
                        right: 20px;
                        width: 200px;
                        height: 150px;
                        border: 2px solid #667eea;
                        border-radius: 10px;
                        z-index: 1000;
                        background: #000;
                    `;
                    video.id = 'userVideo';
                    document.body.appendChild(video);
                })
                .catch(err => {
                    console.error('Error accediendo a la cámara:', err);
                    mediaState.video = false;
                    btn.classList.remove('active');
                    
                    if (err.name === 'NotAllowedError') {
                        alert('Se necesita permiso para acceder a la cámara.');
                    } else {
                        alert('Error al acceder a la cámara: ' + err.message);
                    }
                });
            } else {
                // Detener video
                const video = document.getElementById('userVideo');
                if (video && video.srcObject) {
                    video.srcObject.getTracks().forEach(track => track.stop());
                    video.remove();
                }
                btn.classList.remove('active');
            }
        }
        
        function toggleAudio() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Audio no está disponible en este navegador. Por favor, usa HTTPS y un navegador moderno.');
                return;
            }
            
            mediaState.audio = !mediaState.audio;
            const btn = document.getElementById('audioBtn');
            
            if (mediaState.audio) {
                // Solicitar acceso al micrófono
                navigator.mediaDevices.getUserMedia({ audio: true })
                .then(stream => {
                    console.log('Audio activado');
                    btn.classList.add('active');
                    btn.classList.remove('disabled');
                    
                    // Guardar referencia al stream para poder detenerlo después
                    window.audioStream = stream;
                })
                .catch(err => {
                    console.error('Error accediendo al micrófono:', err);
                    mediaState.audio = false;
                    btn.classList.remove('active');
                    
                    if (err.name === 'NotAllowedError') {
                        alert('Se necesita permiso para acceder al micrófono.');
                    } else {
                        alert('Error al acceder al micrófono: ' + err.message);
                    }
                });
            } else {
                // Detener audio
                if (window.audioStream) {
                    window.audioStream.getTracks().forEach(track => track.stop());
                    window.audioStream = null;
                }
                btn.classList.remove('active');
            }
        }
        
        function toggleScreenShare() {
            mediaState.screen = !mediaState.screen;
            const btn = document.getElementById('screenBtn');
            btn.classList.toggle('active', mediaState.screen);
            
            if (mediaState.screen) {
                // Verificar si getDisplayMedia está disponible
                if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
                    alert('Compartir pantalla no está disponible en este navegador. Por favor, usa Chrome, Firefox o Edge.');
                    mediaState.screen = false;
                    btn.classList.remove('active');
                    return;
                }
                
                // Implementar compartir pantalla
                navigator.mediaDevices.getDisplayMedia({
                    video: {
                        mediaSource: 'screen',
                        width: { ideal: 1920 },
                        height: { ideal: 1080 }
                    },
                    audio: true
                })
                .then(stream => {
                    console.log('Pantalla compartida exitosamente');
                    
                    // Crear elemento de video para mostrar la pantalla compartida
                    const video = document.createElement('video');
                    video.srcObject = stream;
                    video.autoplay = true;
                    video.muted = true;
                    video.style.cssText = `
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        width: 300px;
                        height: 200px;
                        border: 2px solid #667eea;
                        border-radius: 10px;
                        z-index: 1000;
                        background: #000;
                    `;
                    
                    // Añadir botón para cerrar
                    const closeBtn = document.createElement('button');
                    closeBtn.innerHTML = '✕';
                    closeBtn.style.cssText = `
                        position: absolute;
                        top: -10px;
                        right: -10px;
                        background: #e74c3c;
                        color: white;
                        border: none;
                        border-radius: 50%;
                        width: 25px;
                        height: 25px;
                        cursor: pointer;
                        font-size: 12px;
                    `;
                    closeBtn.onclick = () => {
                        video.remove();
                        closeBtn.remove();
                        stream.getTracks().forEach(track => track.stop());
                        mediaState.screen = false;
                        btn.classList.remove('active');
                    };
                    
                    document.body.appendChild(video);
                    video.parentNode.appendChild(closeBtn);
                    
                    // Detener cuando el usuario termine de compartir
                    stream.getVideoTracks()[0].addEventListener('ended', () => {
                        video.remove();
                        closeBtn.remove();
                        mediaState.screen = false;
                        btn.classList.remove('active');
                    });
                })
                .catch(err => {
                    console.error('Error compartiendo pantalla:', err);
                    mediaState.screen = false;
                    btn.classList.remove('active');
                    
                    if (err.name === 'NotAllowedError') {
                        alert('Se necesita permiso para compartir pantalla. Por favor, permite el acceso cuando se solicite.');
                    } else if (err.name === 'NotFoundError') {
                        alert('No se encontró pantalla para compartir.');
                    } else {
                        alert('Error al compartir pantalla: ' + err.message);
                    }
                });
            } else {
                // Si se desactiva, detener todas las pistas
                const videos = document.querySelectorAll('video[srcObject]');
                videos.forEach(video => {
                    if (video.srcObject) {
                        video.srcObject.getTracks().forEach(track => track.stop());
                    }
                    video.remove();
                });
            }
        }
        
        // Modo individual
        function toggleIndividualMode() {
            isIndividualMode = !isIndividualMode;
            document.getElementById('individualMode').classList.toggle('active', isIndividualMode);
            
            // Actualizar botones de modo
            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.mode === (isIndividualMode ? 'individual' : 'group'));
            });
        }
        
        // Text-to-Speech mejorado
        function speakText(text) {
            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'es-ES';
                utterance.rate = 0.9;
                utterance.pitch = 1;
                speechSynthesis.speak(utterance);
            }
        }
        
        // Cargar participantes
        function loadParticipants() {
            fetch(`<?= APP_URL ?>/ajax/obtener-participantes.php?presentacion_id=${PRESENTACION_ID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const container = document.getElementById('participantsList');
                        container.innerHTML = '';
                        
                        data.participantes.forEach(participante => {
                            const div = document.createElement('div');
                            div.className = 'participant-item';
                            div.innerHTML = `
                                <div class="participant-avatar">${participante.nombre.charAt(0).toUpperCase()}</div>
                                <span>${participante.nombre}</span>
                            `;
                            container.appendChild(div);
                        });
                    }
                });
        }
        
        // Actualización en tiempo real
        setInterval(() => {
            // Verificar nuevas interacciones
            fetch(`<?= APP_URL ?>/ajax/obtener-interacciones.php?presentacion_id=${PRESENTACION_ID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.interacciones.length > 0) {
                        data.interacciones.forEach(interaccion => {
                            if (interaccion.tipo === 'mensaje') {
                                addChatMessage(interaccion.participante_nombre, interaccion.datos.mensaje);
                            }
                        });
                    }
                });
        }, 2000);
    </script>
</body>
</html>
