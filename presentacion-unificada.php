<?php
/**
 * PRESENTACIÓN UNIFICADA - Sistema consolidado
 * Combina presentación simple + interactiva + compatibilidad multiplataforma
 */

require_once 'includes/init.php';

$presentacion_id = (int) ($_GET['id'] ?? 0);
$modo = $_GET['modo'] ?? 'participante'; // presentador, participante
$vista = $_GET['vista'] ?? 'simple'; // simple, interactiva, pantalla_completa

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

// Obtener slides
$slides = $db->fetchAll(
    "SELECT * FROM slides 
     WHERE presentacion_id = ? 
     ORDER BY orden ASC",
    [$presentacion_id]
);

// Obtener usuario actual
$usuario = usuarioActual();
$es_admin = $usuario && $usuario['rol_nivel'] >= 50;

$page_title = $presentacion['titulo'] . ' - Presentación Unificada';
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
            background: #000;
            color: #fff;
            overflow: hidden;
            height: 100vh;
        }
        
        /* Modo pantalla completa */
        .fullscreen-mode {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            z-index: 9999;
            background: #000;
        }
        
        /* Contenedor principal */
        .main-container {
            display: flex;
            height: 100vh;
            transition: all 0.3s ease;
        }
        
        /* Panel de slide - AJUSTE PERFECTO DE PANTALLA */
        .slide-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #000;
            position: relative;
        }
        
        /* Header de presentación */
        .presentation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
            position: relative;
        }
        
        .presentation-title {
            font-size: 18px;
            font-weight: bold;
        }
        
        .presentation-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .live-indicator {
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        /* Contenedor de slide - MEJORADO PARA MEJOR VISIBILIDAD */
        .slide-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
            background: #000;
            position: relative;
            overflow: hidden;
        }
        
        .slide-content {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 20px;
            max-width: 95vw;
            max-height: 85vh;
            overflow: auto;
        }
        
        .slide-content img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .slide-text {
            color: #ffffff;
            font-size: clamp(18px, 4vw, 28px);
            line-height: 1.6;
            margin: 15px 0;
            padding: 25px;
            background: rgba(102, 126, 234, 0.15);
            border-radius: 15px;
            border-left: 5px solid #667eea;
            max-width: 100%;
            word-wrap: break-word;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
        }
        
        .slide-title {
            color: #667eea;
            font-size: clamp(24px, 5vw, 36px);
            font-weight: bold;
            margin-bottom: 25px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.7);
            text-align: center;
            line-height: 1.2;
        }
        
        /* Navegación de slides - MEJORADA */
        .slide-navigation {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 12px;
            align-items: center;
            background: rgba(0,0,0,0.85);
            padding: 12px 20px;
            border-radius: 30px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(102, 126, 234, 0.3);
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            z-index: 1000;
        }
        
        .nav-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        .nav-btn:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        
        .nav-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none;
            background: rgba(102, 126, 234, 0.3);
        }
        
        .nav-btn i {
            font-size: 16px;
        }
        
        .slide-counter {
            color: #fff;
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        /* Panel lateral - MEJORADO PARA MEJOR UX */
        .sidebar-panel {
            width: 380px;
            background: linear-gradient(180deg, #1a1a1a 0%, #2a2a2a 100%);
            display: flex;
            flex-direction: column;
            border-left: 2px solid rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
            box-shadow: -5px 0 20px rgba(0,0,0,0.3);
        }
        
        .sidebar-panel.hidden {
            width: 0;
            overflow: hidden;
            border-left: none;
        }
        
        /* Controles de media */
        .media-controls {
            background: #2d2d2d;
            padding: 15px;
            display: flex;
            justify-content: center;
            gap: 15px;
            border-bottom: 1px solid #333;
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
            position: relative;
        }
        
        .media-btn:hover {
            background: #505050;
            transform: scale(1.1);
        }
        
        .media-btn.active {
            background: #667eea;
            box-shadow: 0 0 20px rgba(102, 126, 234, 0.5);
        }
        
        .media-btn.disabled {
            background: #e74c3c;
        }
        
        .media-btn:disabled {
            background: #6c757d !important;
            cursor: not-allowed !important;
            opacity: 0.6;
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
            max-height: 300px;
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
        
        /* Text-to-Speech Controls */
        .tts-controls {
            background: #2d2d2d;
            padding: 15px;
            border-top: 1px solid #333;
            text-align: center;
        }
        
        .tts-controls button {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 20px;
            cursor: pointer;
            margin: 5px;
            transition: all 0.3s;
        }
        
        .tts-controls button:hover {
            background: #5a6fd8;
        }
        
        .voice-selector {
            margin: 10px 0;
        }
        
        .voice-selector select {
            background: #404040;
            color: #fff;
            border: 1px solid #666;
            padding: 8px 12px;
            border-radius: 5px;
            width: 100%;
        }
        
        .rate-control {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
        }
        
        .rate-control input[type="range"] {
            flex: 1;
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
        
        /* Botón de toggle sidebar */
        .toggle-sidebar {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #667eea;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            z-index: 1000;
            transition: all 0.3s;
        }
        
        .toggle-sidebar:hover {
            background: #5a6fd8;
            transform: scale(1.1);
        }
        
        /* Responsive - MEJORADO PARA MEJOR UX */
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }
            
            .slide-container {
                padding: 10px;
            }
            
            .slide-content {
                padding: 15px;
                max-height: 75vh;
            }
            
            .slide-text {
                font-size: clamp(16px, 5vw, 22px);
                padding: 20px;
                margin: 10px 0;
            }
            
            .slide-title {
                font-size: clamp(20px, 6vw, 28px);
                margin-bottom: 20px;
            }
            
            .sidebar-panel {
                width: 100%;
                position: fixed;
                top: 0;
                right: -100%;
                height: 100vh;
                z-index: 1000;
                transition: right 0.3s ease;
            }
            
            .sidebar-panel.show {
                right: 0;
            }
            
            .slide-text {
                font-size: 20px;
                padding: 20px;
            }
            
            .slide-title {
                font-size: 28px;
            }
        }
        
        /* Tablet */
        @media (min-width: 769px) and (max-width: 1024px) {
            .sidebar-panel {
                width: 320px;
            }
            
            .slide-content {
                padding: 25px;
                max-height: 80vh;
            }
            
            .slide-text {
                font-size: clamp(20px, 3.5vw, 26px);
                padding: 25px;
            }
            
            .slide-title {
                font-size: clamp(28px, 4.5vw, 32px);
            }
        }
        
        /* Desktop Large */
        @media (min-width: 1200px) {
            .slide-content {
                padding: 40px;
                max-height: 85vh;
            }
            
            .slide-text {
                font-size: clamp(24px, 3vw, 32px);
                padding: 30px;
            }
            
            .slide-title {
                font-size: clamp(32px, 4vw, 40px);
            }
            
            .sidebar-panel {
                width: 400px;
            }
        }
        
        /* Video containers WebRTC */
        .video-container {
            position: relative;
            background: #000;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
            border: 2px solid #667eea;
        }
        
        .video-container.local {
            border-color: #28a745;
        }
        
        .video-container.remote {
            border-color: #667eea;
        }
        
        .video-container video {
            width: 100%;
            height: 150px;
            object-fit: cover;
            display: block;
        }
        
        .video-label {
            position: absolute;
            top: 5px;
            left: 5px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            z-index: 10;
        }
        
        .video-controls {
            position: absolute;
            top: 5px;
            right: 5px;
            z-index: 10;
        }
        
        .video-controls button {
            background: rgba(220, 53, 69, 0.8);
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .video-controls button:hover {
            background: rgba(220, 53, 69, 1);
        }
        
        /* Screen sharing */
        .screen-share-container {
            position: relative;
            background: #000;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        .screen-share-video {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        
        /* Video flotante (legacy) */
        .floating-video {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 250px;
            height: 180px;
            border: 2px solid #667eea;
            border-radius: 10px;
            background: #000;
            z-index: 1000;
            overflow: hidden;
        }
        
        /* Notificaciones */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.9);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            max-width: 400px;
            animation: slideIn 0.3s ease;
        }
        
        .notification-success {
            border-left: 4px solid #28a745;
        }
        
        .notification-info {
            border-left: 4px solid #17a2b8;
        }
        
        .notification-warning {
            border-left: 4px solid #ffc107;
        }
        
        .notification-error {
            border-left: 4px solid #dc3545;
        }
        
        .notification-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        
        .notification-close {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            padding: 0;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .notification-close:hover {
            opacity: 0.7;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        /* Efectos de reacción */
        .reaction-effect {
            position: fixed;
            font-size: 48px;
            z-index: 9999;
            pointer-events: none;
            animation: reactionBounce 1s ease-out forwards;
            user-select: none;
        }
        
        @keyframes reactionBounce {
            0% {
                transform: scale(0.3) rotate(-10deg);
                opacity: 1;
            }
            50% {
                transform: scale(1.2) rotate(5deg);
                opacity: 1;
            }
            100% {
                transform: scale(1.5) rotate(0deg);
                opacity: 0;
            }
        }
        
        .floating-video video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .video-controls {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(0,0,0,0.7);
            padding: 5px;
            border-radius: 5px;
        }
        
        .close-video {
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            cursor: pointer;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Panel de Slide -->
        <div class="slide-panel">
            <!-- Header -->
            <div class="presentation-header">
                <div class="presentation-title">
                    <?= e($presentacion['titulo']) ?>
                </div>
                <div class="presentation-controls">
                    <span class="live-indicator">EN VIVO</span>
                    <span id="participantCount">0 participantes</span>
                </div>
            </div>
            
            <!-- Contenedor de Slide -->
            <div class="slide-container">
                <div class="slide-content" id="slideContent">
                    <div class="slide-text">
                        <h2><?= e($presentacion['titulo']) ?></h2>
                        <p>Haz clic en "Siguiente" para comenzar la presentación</p>
                    </div>
                </div>
                
                <!-- Navegación -->
                <div class="slide-navigation">
                    <button class="nav-btn" id="prevBtn">
                        <i class="fas fa-chevron-left"></i> Anterior
                    </button>
                    <span class="slide-counter">
                        <span id="currentSlide">1</span> / <span id="totalSlides"><?= count($slides) ?></span>
                    </span>
                    <button class="nav-btn" id="nextBtn">
                        Siguiente <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Panel Lateral -->
        <div class="sidebar-panel" id="sidebarPanel">
            <!-- Controles de Media -->
            <div class="media-controls">
                <button class="media-btn" id="videoBtn" title="Video">
                    <i class="fas fa-video"></i>
                </button>
                <button class="media-btn" id="audioBtn" title="Audio">
                    <i class="fas fa-microphone"></i>
                </button>
                <?php if ($es_admin): ?>
                <button class="media-btn" id="screenBtn" title="Compartir Pantalla (Solo Admin)">
                    <i class="fas fa-desktop"></i>
                </button>
                <?php endif; ?>
                <button class="media-btn" id="fullscreenBtn" title="Pantalla Completa">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
            
            <!-- Chat -->
            <div class="chat-container">
                <div class="chat-messages" id="chatMessages">
                    <div class="chat-message">
                        <strong>Sistema:</strong> Bienvenido a la presentación unificada
                    </div>
                </div>
                <div class="chat-input-container">
                    <input type="text" class="chat-input" id="chatInput" placeholder="Escribe un mensaje...">
                    <button class="send-btn" id="sendBtn">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
            
            <!-- Text-to-Speech -->
            <div class="tts-controls">
                <h4 style="color: #667eea; margin-bottom: 10px;">Audio del Texto</h4>
                <button id="ttsButton" class="btn btn-primary">
                    <i class="fas fa-volume-up"></i> Reproducir
                </button>
                <div class="voice-selector">
                    <select id="voiceSelect">
                        <option value="">Voz predeterminada</option>
                    </select>
                </div>
                <div class="rate-control">
                    <label>Velocidad:</label>
                    <input type="range" id="rateSlider" min="0.5" max="2" step="0.1" value="1">
                    <span id="rateValue">1.0x</span>
                </div>
            </div>
            
            <!-- Interacciones -->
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
            
            <!-- Participantes -->
            <div class="participants-container">
                <h4 style="color: #667eea; margin-bottom: 10px;">Participantes</h4>
                <div id="participantsList">
                    <!-- Se llenará dinámicamente -->
                </div>
            </div>
        </div>
    </div>
    
    <!-- Botón Toggle Sidebar -->
    <button class="toggle-sidebar" id="toggleSidebar">
        <i class="fas fa-comments"></i>
    </button>

    <script>
        // Datos de la presentación
        const PRESENTACION_ID = <?= json_encode($presentacion_id) ?>;
        const SLIDES = <?= json_encode($slides) ?>;
        const MODO = '<?= $modo ?>';
        const UPLOADS_URL = '<?= UPLOADS_URL ?>';
        const ES_ADMIN = <?= json_encode($es_admin) ?>;
        const APP_URL = '<?= APP_URL ?>';
        
        let currentSlideIndex = 0;
        let mediaState = {
            video: false,
            audio: false,
            screen: false
        };
        let speechSynthesis = window.speechSynthesis;
        let currentUtterance = null;
        let voices = [];
        let isTTSPlaying = false;
        
        // WebRTC variables
        let peerConnections = new Map();
        let localStream = null;
        let localVideoElement = null;
        let remoteVideoElements = new Map();
        let isInitiator = false;
        let signalingInterval = null;
        let lastSignalCheck = new Date().toISOString();
        
        // Detectar sistema operativo y navegador
        const userAgent = navigator.userAgent.toLowerCase();
        const isLinux = userAgent.includes('linux');
        const isWindows = userAgent.includes('windows');
        const isMac = userAgent.includes('mac');
        const isAndroid = userAgent.includes('android');
        const isIOS = userAgent.includes('iphone') || userAgent.includes('ipad');
        
        console.log('Sistema detectado:', {
            linux: isLinux,
            windows: isWindows,
            mac: isMac,
            android: isAndroid,
            ios: isIOS,
            userAgent: userAgent
        });
        
        // Inicialización
        document.addEventListener('DOMContentLoaded', function() {
            updateSlideCounter();
            loadParticipants();
            setupEventListeners();
            checkBrowserCompatibility();
            loadVoices();
            
            // Mostrar slide inicial
            if (SLIDES.length > 0) {
                showSlide();
            }
        });
        
        // Verificar compatibilidad del navegador
        function checkBrowserCompatibility() {
            const issues = [];
            
            // Verificar HTTPS
            if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
                issues.push('HTTPS requerido para funciones de media');
            }
            
            // Verificar MediaDevices API
            if (!navigator.mediaDevices) {
                issues.push('MediaDevices API no disponible');
                document.getElementById('videoBtn').disabled = true;
                document.getElementById('audioBtn').disabled = true;
            }
            
            // Verificar getDisplayMedia
            if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
                issues.push('Compartir pantalla no disponible');
                const screenBtn = document.getElementById('screenBtn');
                if (screenBtn) screenBtn.disabled = true;
            }
            
            // Verificaciones específicas por sistema operativo
            if (isAndroid) {
                console.warn('Android detectado - algunas funciones pueden ser limitadas');
                if (!navigator.mediaDevices?.getDisplayMedia) {
                    const screenBtn = document.getElementById('screenBtn');
                    if (screenBtn) {
                        screenBtn.disabled = true;
                        screenBtn.title = 'No disponible en Android';
                    }
                }
            }
            
            if (isLinux) {
                console.info('Linux detectado - verificando compatibilidad');
                // Linux puede tener limitaciones con algunos codecs
            }
            
            if (issues.length > 0) {
                console.warn('Problemas de compatibilidad:', issues);
            }
        }
        
        // Event Listeners
        function setupEventListeners() {
            // Navegación
            document.getElementById('prevBtn').addEventListener('click', previousSlide);
            document.getElementById('nextBtn').addEventListener('click', nextSlide);
            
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
            if (document.getElementById('screenBtn')) {
                document.getElementById('screenBtn').addEventListener('click', toggleScreenShare);
            }
            document.getElementById('fullscreenBtn').addEventListener('click', toggleFullscreen);
            
            // Toggle sidebar
            document.getElementById('toggleSidebar').addEventListener('click', toggleSidebar);
            
            // TTS
            document.getElementById('ttsButton').addEventListener('click', toggleTTS);
            document.getElementById('rateSlider').addEventListener('input', function() {
                document.getElementById('rateValue').textContent = this.value + 'x';
            });
        }
        
        // Funciones de navegación
        function nextSlide() {
            if (currentSlideIndex < SLIDES.length - 1) {
                currentSlideIndex++;
                showSlide();
            }
        }
        
        function previousSlide() {
            if (currentSlideIndex > 0) {
                currentSlideIndex--;
                showSlide();
            }
        }
        
        function showSlide() {
            const slide = SLIDES[currentSlideIndex];
            const container = document.getElementById('slideContent');
            
            let html = '<div class="slide-content">';
            
            if (slide.titulo) {
                html += `<div class="slide-title">${slide.titulo}</div>`;
            }
            
            if (slide.imagen) {
                html += `<img src="${UPLOADS_URL}/${slide.imagen}" 
                              alt="${slide.titulo || 'Slide'}" 
                              onerror="this.style.display='none'; console.error('Error cargando imagen:', this.src);"
                              onload="console.log('Imagen cargada:', this.src);">`;
            }
            
            if (slide.contenido_texto) {
                html += `<div class="slide-text">${slide.contenido_texto}</div>`;
            }
            
            html += '</div>';
            
            container.innerHTML = html;
            updateSlideCounter();
            
            // Auto TTS si está habilitado
            if (slide.contenido_texto && isTTSPlaying) {
                speakText(slide.contenido_texto);
            }
        }
        
        function updateSlideCounter() {
            document.getElementById('currentSlide').textContent = currentSlideIndex + 1;
            document.getElementById('totalSlides').textContent = SLIDES.length;
        }
        
        // Funciones de media WebRTC
        async function toggleVideo() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Video no disponible en este navegador');
                return;
            }
            
            const btn = document.getElementById('videoBtn');
            
            if (!mediaState.video) {
                try {
                    // Obtener stream de video/audio
                    localStream = await navigator.mediaDevices.getUserMedia({ 
                        video: { 
                            width: { ideal: 640 },
                            height: { ideal: 480 }
                        },
                        audio: true
                    });
                    
                    mediaState.video = true;
                    btn.classList.add('active');
                    
                    // Crear elemento de video local
                    createLocalVideoElement();
                    
                    // Iniciar WebRTC
                    await initializeWebRTC();
                    
                    showNotification('🎥 Video activado - Conectando con participantes...', 'success');
                    
                } catch (err) {
                    console.error('Error con video:', err);
                    mediaState.video = false;
                    alert('Error al acceder a la cámara: ' + err.message);
                }
            } else {
                stopVideo();
                showNotification('📹 Video desactivado', 'info');
            }
        }
        
        async function initializeWebRTC() {
            // Unirse a la sala
            await joinRoom();
            
            // Iniciar polling de señales
            startSignalingPolling();
        }
        
        async function joinRoom() {
            try {
                const response = await fetch(`${APP_URL}/ajax/webrtc-signaling.php`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=join&presentacion_id=${PRESENTACION_ID}`
                });
                
                const data = await response.json();
                if (data.success) {
                    console.log('Unido a la sala:', data.participantes);
                    
                    // Crear conexiones con TODOS los participantes existentes
                    for (const participant of data.participantes) {
                        if (participant.usuario_id != data.usuario_id) {
                            await createPeerConnection(participant.usuario_id);
                        }
                    }
                    
                    showNotification(`🎉 Conectado con ${data.participantes.length} participantes`, 'success');
                }
            } catch (error) {
                console.error('Error uniéndose a la sala:', error);
                showNotification('❌ Error conectando a la sala', 'error');
            }
        }
        
        async function createPeerConnection(targetUserId) {
            // Evitar conexiones duplicadas
            if (peerConnections.has(targetUserId)) {
                console.log('Conexión ya existe para usuario:', targetUserId);
                return peerConnections.get(targetUserId);
            }
            
            console.log('Creando conexión peer con usuario:', targetUserId);
            
            const peerConnection = new RTCPeerConnection({
                iceServers: [
                    { urls: 'stun:stun.l.google.com:19302' },
                    { urls: 'stun:stun1.l.google.com:19302' }
                ]
            });
            
            // Añadir stream local SI está disponible
            if (localStream) {
                localStream.getTracks().forEach(track => {
                    peerConnection.addTrack(track, localStream);
                    console.log('Track añadido:', track.kind);
                });
            }
            
            // Manejar stream remoto
            peerConnection.ontrack = (event) => {
                console.log('Stream remoto recibido de:', targetUserId, event.streams[0]);
                createRemoteVideoElement(targetUserId, event.streams[0]);
                showNotification(`📹 Video recibido de ${targetUserId}`, 'info');
            };
            
            // Manejar ICE candidates
            peerConnection.onicecandidate = (event) => {
                if (event.candidate) {
                    console.log('Enviando ICE candidate a:', targetUserId);
                    sendSignal(targetUserId, 'ice-candidate', event.candidate);
                }
            };
            
            // Manejar cambios de conexión
            peerConnection.onconnectionstatechange = () => {
                console.log('Estado de conexión con', targetUserId, ':', peerConnection.connectionState);
                if (peerConnection.connectionState === 'connected') {
                    showNotification(`✅ Conectado con usuario ${targetUserId}`, 'success');
                }
            };
            
            peerConnections.set(targetUserId, peerConnection);
            
            // SIEMPRE crear oferta cuando tenemos stream local
            if (localStream) {
                try {
                    console.log('Creando oferta para:', targetUserId);
                    const offer = await peerConnection.createOffer();
                    await peerConnection.setLocalDescription(offer);
                    await sendSignal(targetUserId, 'offer', offer);
                    console.log('Oferta enviada a:', targetUserId);
                } catch (error) {
                    console.error('Error creando oferta:', error);
                }
            }
            
            return peerConnection;
        }
        
        function stopVideo() {
            // Detener stream local
            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
                localStream = null;
            }
            
            // Cerrar conexiones peer
            peerConnections.forEach(connection => {
                connection.close();
            });
            peerConnections.clear();
            
            // Limpiar elementos de video
            if (localVideoElement) {
                localVideoElement.remove();
                localVideoElement = null;
            }
            
            remoteVideoElements.forEach(element => element.remove());
            remoteVideoElements.clear();
            
            // Detener polling
            if (signalingInterval) {
                clearInterval(signalingInterval);
                signalingInterval = null;
            }
            
            // Notificar salida
            fetch(`${APP_URL}/ajax/webrtc-signaling.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=leave&presentacion_id=${PRESENTACION_ID}`
            });
            
            document.getElementById('videoBtn').classList.remove('active');
            mediaState.video = false;
        }
        
        function createLocalVideoElement() {
            if (localVideoElement) {
                localVideoElement.remove();
            }
            
            const video = document.createElement('video');
            video.srcObject = localStream;
            video.autoplay = true;
            video.muted = true;
            video.id = 'localVideo';
            video.className = 'local-video';
            
            const container = document.createElement('div');
            container.className = 'video-container local';
            container.innerHTML = `
                <div class="video-label">Tu video</div>
                <div class="video-controls">
                    <button onclick="toggleVideo()" title="Cerrar video">✕</button>
                </div>
            `;
            container.appendChild(video);
            
            // Añadir al sidebar o como flotante
            const sidebar = document.getElementById('sidebarPanel');
            if (sidebar && !sidebar.classList.contains('hidden')) {
                const mediaSection = sidebar.querySelector('.media-controls');
                if (mediaSection) {
                    mediaSection.appendChild(container);
                }
            } else {
                // Como elemento flotante
                container.style.position = 'fixed';
                container.style.bottom = '20px';
                container.style.right = '20px';
                container.style.width = '200px';
                container.style.zIndex = '1000';
                document.body.appendChild(container);
            }
            
            localVideoElement = container;
        }
        
        function createRemoteVideoElement(userId, stream) {
            const video = document.createElement('video');
            video.srcObject = stream;
            video.autoplay = true;
            video.id = `remoteVideo_${userId}`;
            video.className = 'remote-video';
            
            const container = document.createElement('div');
            container.className = 'video-container remote';
            container.innerHTML = `
                <div class="video-label">Participante</div>
            `;
            container.appendChild(video);
            
            // Añadir al sidebar
            const sidebar = document.getElementById('sidebarPanel');
            if (sidebar && !sidebar.classList.contains('hidden')) {
                const mediaSection = sidebar.querySelector('.media-controls');
                if (mediaSection) {
                    mediaSection.appendChild(container);
                }
            } else {
                // Como elemento flotante
                container.style.position = 'fixed';
                container.style.top = '20px';
                container.style.right = '20px';
                container.style.width = '200px';
                container.style.zIndex = '1000';
                document.body.appendChild(container);
            }
            
            remoteVideoElements.set(userId, container);
        }
        
        async function sendSignal(targetUserId, type, data) {
            try {
                await fetch(`${APP_URL}/ajax/webrtc-signaling.php`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        action: type,
                        presentacion_id: PRESENTACION_ID,
                        target_user_id: targetUserId,
                        [type]: data
                    })
                });
            } catch (error) {
                console.error('Error enviando señal:', error);
            }
        }
        
        function startSignalingPolling() {
            if (signalingInterval) {
                clearInterval(signalingInterval);
            }
            
            signalingInterval = setInterval(async () => {
                try {
                    const response = await fetch(`${APP_URL}/ajax/webrtc-poll.php?presentacion_id=${PRESENTACION_ID}&last_check=${lastSignalCheck}`);
                    const data = await response.json();
                    
                    if (data.success) {
                        lastSignalCheck = data.timestamp;
                        
                        // Procesar señales
                        for (const signal of data.signals) {
                            await handleSignal(signal);
                        }
                        
                        // Actualizar lista de participantes
                        updateParticipantsList(data.participantes);
                    }
                } catch (error) {
                    console.error('Error en polling:', error);
                }
            }, 1000); // Poll cada segundo
        }
        
        async function handleSignal(signal) {
            console.log('Manejando señal:', signal.type, 'de:', signal.from_user_id);
            
            let peerConnection = peerConnections.get(signal.from_user_id);
            
            if (!peerConnection) {
                console.log('Creando nueva conexión para:', signal.from_user_id);
                peerConnection = await createPeerConnection(signal.from_user_id);
            }
            
            try {
                const data = JSON.parse(signal.data);
                
                switch (signal.type) {
                    case 'offer':
                        console.log('Procesando oferta de:', signal.from_user_id);
                        await peerConnection.setRemoteDescription(new RTCSessionDescription(data));
                        
                        // Crear respuesta
                        const answer = await peerConnection.createAnswer();
                        await peerConnection.setLocalDescription(answer);
                        await sendSignal(signal.from_user_id, 'answer', answer);
                        console.log('Respuesta enviada a:', signal.from_user_id);
                        break;
                        
                    case 'answer':
                        console.log('Procesando respuesta de:', signal.from_user_id);
                        await peerConnection.setRemoteDescription(new RTCSessionDescription(data));
                        break;
                        
                    case 'ice-candidate':
                        console.log('Añadiendo ICE candidate de:', signal.from_user_id);
                        await peerConnection.addIceCandidate(new RTCIceCandidate(data));
                        break;
                }
            } catch (error) {
                console.error('Error manejando señal:', error);
                showNotification('❌ Error procesando señal WebRTC', 'error');
            }
        }
        
        function updateParticipantsList(participantes) {
            const container = document.getElementById('participantsList');
            const countElement = document.getElementById('participantCount');
            
            if (container && countElement) {
                container.innerHTML = '';
                countElement.textContent = `${participantes.length} participantes`;
                
                participantes.forEach(participante => {
                    const div = document.createElement('div');
                    div.className = 'participant-item';
                    div.innerHTML = `
                        <div class="participant-avatar">${participante.nombre.charAt(0).toUpperCase()}</div>
                        <span>${participante.nombre}</span>
                        ${participante.rol === 'presentador' ? '<span class="badge badge-warning">Presentador</span>' : ''}
                    `;
                    container.appendChild(div);
                });
            }
        }
        
        async function toggleAudio() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('Audio no disponible en este navegador');
                return;
            }
            
            const btn = document.getElementById('audioBtn');
            
            if (!mediaState.audio) {
                try {
                    // Si no tenemos stream local, crear uno solo de audio
                    if (!localStream) {
                        localStream = await navigator.mediaDevices.getUserMedia({ 
                            audio: {
                                echoCancellation: true,
                                noiseSuppression: true,
                                autoGainControl: true
                            }
                        });
                    } else {
                        // Si ya tenemos stream, solo añadir audio
                        const audioStream = await navigator.mediaDevices.getUserMedia({ 
                            audio: {
                                echoCancellation: true,
                                noiseSuppression: true,
                                autoGainControl: true
                            }
                        });
                        
                        // Añadir audio track al stream existente
                        const audioTrack = audioStream.getAudioTracks()[0];
                        localStream.addTrack(audioTrack);
                    }
                    
                    mediaState.audio = true;
                    btn.classList.add('active');
                    
                    // Actualizar todas las conexiones peer
                    peerConnections.forEach(async (peerConnection, userId) => {
                        try {
                            // Añadir audio track a conexiones existentes
                            const audioTracks = localStream.getAudioTracks();
                            for (const track of audioTracks) {
                                peerConnection.addTrack(track, localStream);
                            }
                            
                            // Re-negociar si es necesario
                            if (peerConnection.signalingState === 'stable') {
                                const offer = await peerConnection.createOffer();
                                await peerConnection.setLocalDescription(offer);
                                await sendSignal(userId, 'offer', offer);
                            }
                        } catch (error) {
                            console.error('Error actualizando audio para', userId, ':', error);
                        }
                    });
                    
                    showNotification('🎤 Audio activado - Los participantes pueden escucharte', 'success');
                    
                } catch (err) {
                    console.error('Error con audio:', err);
                    mediaState.audio = false;
                    btn.classList.remove('active');
                    alert('Error al acceder al micrófono: ' + err.message);
                }
            } else {
                // Desactivar audio
                if (localStream) {
                    const audioTracks = localStream.getAudioTracks();
                    audioTracks.forEach(track => track.stop());
                    
                    // Remover audio tracks de conexiones
                    peerConnections.forEach(async (peerConnection, userId) => {
                        try {
                            const senders = peerConnection.getSenders();
                            for (const sender of senders) {
                                if (sender.track && sender.track.kind === 'audio') {
                                    peerConnection.removeTrack(sender);
                                }
                            }
                        } catch (error) {
                            console.error('Error removiendo audio para', userId, ':', error);
                        }
                    });
                }
                
                mediaState.audio = false;
                btn.classList.remove('active');
                showNotification('🔇 Audio desactivado', 'info');
            }
        }
        
        async function toggleScreenShare() {
            if (!ES_ADMIN) {
                alert('Solo los administradores pueden compartir pantalla');
                return;
            }
            
            if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
                alert('Compartir pantalla no disponible en este navegador');
                return;
            }
            
            const btn = document.getElementById('screenBtn');
            
            if (!mediaState.screen) {
                try {
                    // Obtener stream de pantalla
                    const screenStream = await navigator.mediaDevices.getDisplayMedia({
                        video: {
                            mediaSource: 'screen',
                            width: { ideal: 1920 },
                            height: { ideal: 1080 }
                        },
                        audio: true
                    });
                    
                    console.log('Pantalla compartida obtenida');
                    mediaState.screen = true;
                    btn.classList.add('active');
                    
                    // Reemplazar el stream local con el de pantalla
                    if (localStream) {
                        localStream.getTracks().forEach(track => track.stop());
                    }
                    
                    localStream = screenStream;
                    
                    // Actualizar todas las conexiones peer con el nuevo stream
                    peerConnections.forEach(async (peerConnection, userId) => {
                        // Remover tracks anteriores
                        const senders = peerConnection.getSenders();
                        for (const sender of senders) {
                            peerConnection.removeTrack(sender);
                        }
                        
                        // Añadir nuevos tracks de pantalla
                        screenStream.getTracks().forEach(track => {
                            peerConnection.addTrack(track, screenStream);
                        });
                        
                        // Re-negociar conexión
                        try {
                            const offer = await peerConnection.createOffer();
                            await peerConnection.setLocalDescription(offer);
                            await sendSignal(userId, 'offer', offer);
                        } catch (error) {
                            console.error('Error re-negociando con', userId, ':', error);
                        }
                    });
                    
                    // Crear elemento de video local para pantalla compartida
                    createScreenShareElement(screenStream);
                    
                    showNotification('🖥️ Pantalla compartida - Los participantes pueden ver tu pantalla', 'success');
                    
                    // Detener cuando termine
                    screenStream.getVideoTracks()[0].addEventListener('ended', () => {
                        stopScreenShare();
                    });
                    
                } catch (err) {
                    console.error('Error compartiendo pantalla:', err);
                    mediaState.screen = false;
                    btn.classList.remove('active');
                    showNotification('❌ Error compartiendo pantalla: ' + err.message, 'error');
                }
            } else {
                stopScreenShare();
            }
        }
        
        function stopScreenShare() {
            const btn = document.getElementById('screenBtn');
            const screenVideo = document.getElementById('screenShareVideo');
            const closeBtn = document.getElementById('screenShareCloseBtn');
            
            // Detener stream de pantalla
            if (localStream && mediaState.screen) {
                localStream.getTracks().forEach(track => track.stop());
                localStream = null;
            }
            
            // Limpiar elementos
            if (screenVideo) screenVideo.remove();
            if (closeBtn) closeBtn.remove();
            
            mediaState.screen = false;
            btn.classList.remove('active');
            
            showNotification('📺 Pantalla compartida detenida', 'info');
        }
        
        function createScreenShareElement(stream) {
            // Limpiar elemento anterior si existe
            const existing = document.getElementById('screenShareVideo');
            if (existing) existing.remove();
            
            const video = document.createElement('video');
            video.srcObject = stream;
            video.autoplay = true;
            video.muted = true;
            video.id = 'screenShareVideo';
            video.className = 'screen-share-video';
            
            const container = document.createElement('div');
            container.className = 'screen-share-container';
            container.innerHTML = `
                <div class="video-label">Pantalla Compartida</div>
                <div class="video-controls">
                    <button id="screenShareCloseBtn" onclick="stopScreenShare()" title="Detener pantalla compartida">✕</button>
                </div>
            `;
            container.appendChild(video);
            
            // Añadir como elemento flotante prominente
            container.style.cssText = `
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 60vw;
                height: 40vh;
                max-width: 800px;
                max-height: 600px;
                z-index: 9999;
                border: 3px solid #e74c3c;
                border-radius: 15px;
                background: #000;
                box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            `;
            
            document.body.appendChild(container);
        }
        
        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(err => {
                    console.error('Error entrando a pantalla completa:', err);
                });
            } else {
                document.exitFullscreen();
            }
        }
        
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebarPanel');
            sidebar.classList.toggle('hidden');
        }
        
        // Funciones de interacción
        function sendMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            
            if (message) {
                addChatMessage('Tú', message, true);
                input.value = '';
                
                fetch(`${APP_URL}/ajax/enviar-mensaje-interactivo.php`, {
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
            
            fetch(`${APP_URL}/ajax/enviar-interaccion.php`, {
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
            // Mostrar efecto visual inmediatamente
            showReactionEffect(type);
            
            // Enviar al servidor
            fetch(`${APP_URL}/ajax/enviar-interaccion.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    presentacion_id: PRESENTACION_ID,
                    tipo: 'reaccion',
                    datos: {tipo: type}
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addChatMessage('Tú', `Enviaste: ${getReactionText(type)}`, true);
                    showNotification(`✨ Reacción enviada: ${getReactionText(type)}`, 'success');
                }
            })
            .catch(error => {
                console.error('Error enviando reacción:', error);
                showNotification('❌ Error enviando reacción', 'error');
            });
        }
        
        function showReactionEffect(type) {
            const emoji = getReactionEmoji(type);
            const effect = document.createElement('div');
            effect.className = 'reaction-effect';
            effect.innerHTML = emoji;
            
            // Posición aleatoria en la pantalla
            effect.style.left = Math.random() * (window.innerWidth - 100) + 'px';
            effect.style.top = Math.random() * (window.innerHeight - 100) + 'px';
            
            document.body.appendChild(effect);
            
            // Animación
            setTimeout(() => {
                effect.style.transform = 'scale(1.5)';
                effect.style.opacity = '0';
            }, 100);
            
            setTimeout(() => {
                effect.remove();
            }, 1000);
        }
        
        function getReactionEmoji(type) {
            const emojis = {
                'clap': '👏',
                'wink': '😉',
                'question': '❓',
                'heart': '❤️',
                'thumbs_up': '👍',
                'laugh': '😂'
            };
            return emojis[type] || '👍';
        }
        
        function getReactionText(type) {
            const texts = {
                'clap': 'aplauso',
                'wink': 'guiño',
                'question': 'pregunta',
                'heart': 'corazón',
                'thumbs_up': 'pulgar arriba',
                'laugh': 'risa'
            };
            return texts[type] || type;
        }
        
        // Text-to-Speech
        function loadVoices() {
            if (speechSynthesis) {
                voices = speechSynthesis.getVoices();
                const voiceSelect = document.getElementById('voiceSelect');
                
                if (voices.length > 0) {
                    voices.forEach((voice, index) => {
                        const option = document.createElement('option');
                        option.value = index;
                        option.textContent = `${voice.name} (${voice.lang})`;
                        voiceSelect.appendChild(option);
                    });
                }
            }
        }
        
        function toggleTTS() {
            const slideText = document.querySelector('.slide-text');
            if (!slideText) return;
            
            const text = slideText.textContent.trim();
            
            if (isTTSPlaying) {
                speechSynthesis.cancel();
                document.getElementById('ttsButton').innerHTML = '<i class="fas fa-volume-up"></i> Reproducir';
                isTTSPlaying = false;
                return;
            }
            
            if (!text) {
                alert('No hay texto para reproducir');
                return;
            }
            
            currentUtterance = new SpeechSynthesisUtterance(text);
            const voiceSelect = document.getElementById('voiceSelect');
            const rateSlider = document.getElementById('rateSlider');
            
            if (voiceSelect.value && voices[voiceSelect.value]) {
                currentUtterance.voice = voices[voiceSelect.value];
            }
            
            currentUtterance.rate = parseFloat(rateSlider.value);
            currentUtterance.pitch = 1;
            currentUtterance.volume = 1;
            currentUtterance.lang = 'es-ES';
            
            currentUtterance.onstart = function() {
                document.getElementById('ttsButton').innerHTML = '<i class="fas fa-stop"></i> Detener';
                isTTSPlaying = true;
            };
            
            currentUtterance.onend = function() {
                document.getElementById('ttsButton').innerHTML = '<i class="fas fa-volume-up"></i> Reproducir';
                isTTSPlaying = false;
            };
            
            speechSynthesis.speak(currentUtterance);
        }
        
        // Cargar participantes
        function loadParticipants() {
            fetch(`${APP_URL}/ajax/obtener-participantes.php?presentacion_id=${PRESENTACION_ID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const container = document.getElementById('participantsList');
                        const countElement = document.getElementById('participantCount');
                        
                        container.innerHTML = '';
                        countElement.textContent = `${data.total_activos} participantes`;
                        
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
                })
                .catch(error => console.error('Error cargando participantes:', error));
        }
        
        // Enviar estado de media a otros usuarios
        function sendMediaState(type, active) {
            fetch(`${APP_URL}/ajax/enviar-interaccion.php`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    presentacion_id: PRESENTACION_ID,
                    tipo: 'media_state',
                    datos: {
                        media_type: type,
                        active: active,
                        timestamp: Date.now()
                    }
                })
            })
            .catch(error => console.error('Error enviando estado de media:', error));
        }
        
        // Mostrar notificación
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.innerHTML = `
                <div class="notification-content">
                    <span class="notification-message">${message}</span>
                    <button class="notification-close" onclick="this.parentElement.parentElement.remove()">×</button>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            // Auto-remove after 3 seconds
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, 3000);
        }
        
        // Actualización en tiempo real
        setInterval(() => {
            loadParticipants();
            
            fetch(`${APP_URL}/ajax/obtener-interacciones.php?presentacion_id=${PRESENTACION_ID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.interacciones.length > 0) {
                        data.interacciones.forEach(interaccion => {
                            if (interaccion.tipo === 'mensaje') {
                                addChatMessage(interaccion.participante_nombre, interaccion.datos.mensaje);
                            }
                        });
                    }
                })
                .catch(error => console.error('Error cargando interacciones:', error));
        }, 3000);
        
        // Cargar voces cuando estén disponibles
        if (speechSynthesis.onvoiceschanged !== undefined) {
            speechSynthesis.onvoiceschanged = loadVoices;
        }
    </script>
</body>
</html>
