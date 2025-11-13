<?php
/**
 * PRESENTACIÓN PARA OYENTES - Vista Simple
 * Solo para ver la presentación, sin controles complejos
 */

require_once 'includes/init.php';

$presentacion_id = (int) ($_GET['id'] ?? 0);

if (!$presentacion_id) {
    die('ID de presentación no válido');
}

$db = Database::getInstance();

// Obtener presentación
$presentacion = $db->fetchOne(
    "SELECT p.*, u.nombre as presentador_nombre
     FROM presentaciones p
     LEFT JOIN usuarios u ON p.usuario_id = u.id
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

$page_title = $presentacion['titulo'] . ' - Vista Oyentes';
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
        
        /* Contenedor principal - PANTALLA COMPLETA */
        .presentation-container {
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: #000;
        }
        
        /* Header minimalista */
        .presentation-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 100;
            flex-shrink: 0;
        }
        
        .presentation-title {
            font-size: 24px;
            font-weight: bold;
            color: white;
        }
        
        .live-indicator {
            background: #e74c3c;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        /* Contenido principal - OCUPA TODA LA PANTALLA */
        .slide-content-container {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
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
            padding: 60px;
        }
        
        /* Imágenes - AJUSTE PERFECTO */
        .slide-content img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            border-radius: 15px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
            margin: 20px 0;
        }
        
        /* Texto del slide */
        .slide-text {
            color: #ffffff;
            font-size: 32px;
            line-height: 1.8;
            margin: 30px 0;
            padding: 40px;
            background: rgba(102, 126, 234, 0.15);
            border-radius: 20px;
            border-left: 6px solid #667eea;
            max-width: 95%;
            word-wrap: break-word;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.7);
        }
        
        .slide-title {
            color: #667eea;
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 40px;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.8);
            text-align: center;
        }
        
        /* Navegación simple en la parte inferior */
        .slide-navigation {
            position: absolute;
            bottom: 40px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 20px;
            align-items: center;
            background: rgba(0,0,0,0.9);
            padding: 20px 35px;
            border-radius: 30px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(102, 126, 234, 0.3);
        }
        
        .nav-btn {
            background: rgba(102, 126, 234, 0.9);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 18px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
        }
        
        .nav-btn:hover {
            background: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.5);
        }
        
        .nav-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none;
            background: #666;
        }
        
        .slide-counter {
            color: #fff;
            padding: 15px 25px;
            font-size: 18px;
            font-weight: bold;
            background: rgba(102, 126, 234, 0.2);
            border-radius: 20px;
            border: 1px solid rgba(102, 126, 234, 0.4);
        }
        
        /* Botón de Ver Presentación */
        .view-presentation-btn {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 20px 40px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 20px;
            font-weight: bold;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
            z-index: 1000;
        }
        
        .view-presentation-btn:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translate(-50%, -50%) scale(1.05);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.6);
        }
        
        .view-presentation-btn i {
            font-size: 24px;
        }
        
        /* Responsive para móviles */
        @media (max-width: 768px) {
            .presentation-header {
                padding: 10px 20px;
            }
            
            .presentation-title {
                font-size: 18px;
            }
            
            .slide-content {
                padding: 20px;
            }
            
            .slide-text {
                font-size: 24px;
                padding: 25px;
            }
            
            .slide-title {
                font-size: 32px;
            }
            
            .slide-navigation {
                bottom: 20px;
                padding: 15px 25px;
            }
            
            .nav-btn {
                padding: 12px 20px;
                font-size: 16px;
            }
            
            .tts-controls {
                top: 20px;
                right: 20px;
                padding: 10px 15px;
            }
        }
        
        @media (max-width: 480px) {
            .slide-text {
                font-size: 20px;
                padding: 20px;
            }
            
            .slide-title {
                font-size: 28px;
            }
            
            .slide-navigation {
                flex-direction: column;
                gap: 10px;
                bottom: 10px;
            }
        }
        
        /* Indicador de carga */
        .loading-indicator {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #667eea;
            font-size: 24px;
            text-align: center;
        }
        
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid rgba(102, 126, 234, 0.3);
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="presentation-container">
        <!-- Header -->
        <div class="presentation-header">
            <div class="presentation-title">
                <?= e($presentacion['titulo']) ?>
            </div>
            <div class="live-indicator">
                🔴 EN VIVO
            </div>
        </div>
        
        <!-- Contenido Principal -->
        <div class="slide-content-container">
            <!-- Indicador de carga inicial -->
            <div class="loading-indicator" id="loadingIndicator">
                <div class="loading-spinner"></div>
                Cargando presentación...
            </div>
            
            <!-- Contenido del slide -->
            <div class="slide-content" id="slideContent" style="display: none;">
                <!-- Se llenará dinámicamente -->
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
            
            <!-- Text-to-Speech -->
            <div class="tts-controls">
                <button class="tts-btn" id="ttsButton">
                    <i class="fas fa-volume-up"></i> Audio
                </button>
            </div>
        </div>
    </div>

    <script>
        // Datos de la presentación
        const SLIDES = <?= json_encode($slides) ?>;
        const UPLOADS_URL = '<?= UPLOADS_URL ?>';
        
        let currentSlideIndex = 0;
        let speechSynthesis = window.speechSynthesis;
        let currentUtterance = null;
        let isTTSPlaying = false;
        
        // Inicialización
        document.addEventListener('DOMContentLoaded', function() {
            // Ocultar loading y mostrar contenido
            setTimeout(() => {
                document.getElementById('loadingIndicator').style.display = 'none';
                document.getElementById('slideContent').style.display = 'flex';
                showSlide();
            }, 1000);
            
            setupEventListeners();
        });
        
        // Event Listeners
        function setupEventListeners() {
            // Navegación
            document.getElementById('prevBtn').addEventListener('click', previousSlide);
            document.getElementById('nextBtn').addEventListener('click', nextSlide);
            
            // TTS
            document.getElementById('ttsButton').addEventListener('click', toggleTTS);
            
            // Navegación con teclado
            document.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowRight' || e.key === ' ') {
                    e.preventDefault();
                    nextSlide();
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    previousSlide();
                } else if (e.key === 'Escape') {
                    toggleTTS();
                }
            });
            
            // Navegación con touch/swipe para móviles
            let touchStartX = 0;
            let touchEndX = 0;
            
            document.addEventListener('touchstart', function(e) {
                touchStartX = e.changedTouches[0].screenX;
            });
            
            document.addEventListener('touchend', function(e) {
                touchEndX = e.changedTouches[0].screenX;
                handleSwipe();
            });
            
            function handleSwipe() {
                const swipeThreshold = 50;
                const diff = touchStartX - touchEndX;
                
                if (Math.abs(diff) > swipeThreshold) {
                    if (diff > 0) {
                        // Swipe izquierda - siguiente slide
                        nextSlide();
                    } else {
                        // Swipe derecha - slide anterior
                        previousSlide();
                    }
                }
            }
        }
        
        // Funciones de navegación
        function nextSlide() {
            if (currentSlideIndex < SLIDES.length - 1) {
                currentSlideIndex++;
                showSlide();
                updateNavigationButtons();
            }
        }
        
        function previousSlide() {
            if (currentSlideIndex > 0) {
                currentSlideIndex--;
                showSlide();
                updateNavigationButtons();
            }
        }
        
        function showSlide() {
            const slide = SLIDES[currentSlideIndex];
            const container = document.getElementById('slideContent');
            
            let html = '';
            
            // Título del slide
            if (slide.titulo) {
                html += `<div class="slide-title">${slide.titulo}</div>`;
            }
            
            // Imagen del slide
            if (slide.imagen) {
                html += `<img src="${UPLOADS_URL}/${slide.imagen}" 
                              alt="${slide.titulo || 'Slide'}" 
                              onerror="this.style.display='none'; console.error('Error cargando imagen:', this.src);"
                              onload="console.log('Imagen cargada correctamente:', this.src);">`;
            }
            
            // Contenido de texto
            if (slide.contenido_texto) {
                html += `<div class="slide-text">${slide.contenido_texto}</div>`;
            }
            
            // Si no hay contenido, mostrar mensaje
            if (!slide.titulo && !slide.imagen && !slide.contenido_texto) {
                html = `
                    <div class="slide-title">Slide ${currentSlideIndex + 1}</div>
                    <div class="slide-text">Este slide está vacío</div>
                `;
            }
            
            container.innerHTML = html;
            updateSlideCounter();
            
            // Auto-reproducir TTS si estaba activo
            if (isTTSPlaying && slide.contenido_texto) {
                setTimeout(() => speakText(slide.contenido_texto), 500);
            }
        }
        
        function updateSlideCounter() {
            document.getElementById('currentSlide').textContent = currentSlideIndex + 1;
            document.getElementById('totalSlides').textContent = SLIDES.length;
        }
        
        function updateNavigationButtons() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');
            
            prevBtn.disabled = currentSlideIndex === 0;
            nextBtn.disabled = currentSlideIndex === SLIDES.length - 1;
        }
        
        // Text-to-Speech
        function toggleTTS() {
            const slideText = document.querySelector('.slide-text');
            if (!slideText) return;
            
            const text = slideText.textContent.trim();
            const btn = document.getElementById('ttsButton');
            
            if (isTTSPlaying) {
                speechSynthesis.cancel();
                btn.innerHTML = '<i class="fas fa-volume-up"></i> Audio';
                btn.classList.remove('playing');
                isTTSPlaying = false;
                return;
            }
            
            if (!text) {
                alert('No hay texto para reproducir');
                return;
            }
            
            currentUtterance = new SpeechSynthesisUtterance(text);
            currentUtterance.rate = 0.9;
            currentUtterance.pitch = 1;
            currentUtterance.volume = 1;
            currentUtterance.lang = 'es-ES';
            
            currentUtterance.onstart = function() {
                btn.innerHTML = '<i class="fas fa-stop"></i> Detener';
                btn.classList.add('playing');
                isTTSPlaying = true;
            };
            
            currentUtterance.onend = function() {
                btn.innerHTML = '<i class="fas fa-volume-up"></i> Audio';
                btn.classList.remove('playing');
                isTTSPlaying = false;
            };
            
            currentUtterance.onerror = function(event) {
                console.error('Error en TTS:', event);
                btn.innerHTML = '<i class="fas fa-volume-up"></i> Audio';
                btn.classList.remove('playing');
                isTTSPlaying = false;
                alert('Error al reproducir el audio');
            };
            
            speechSynthesis.speak(currentUtterance);
        }
        
        function speakText(text) {
            if (!text) return;
            
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.rate = 0.9;
            utterance.pitch = 1;
            utterance.volume = 1;
            utterance.lang = 'es-ES';
            
            speechSynthesis.speak(utterance);
        }
        
        // Actualizar botones al inicio
        updateNavigationButtons();
    </script>
</body>
</html>
