<?php
/**
 * Página de inicio / Landing page
 */

require_once 'includes/init.php';

// Si está autenticado, redirigir al panel
if (estaAutenticado()) {
    $usuario = usuarioActual();
    if ($usuario['rol_nivel'] >= 50) {
        redirect(APP_URL . '/admin/index.php');
    } else {
        redirect(APP_URL . '/participante/index.php');
    }
}

$page_title = 'Inicio';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .hero-section {
            background: var(--primary-gradient);
            color: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,112C672,96,768,96,864,112C960,128,1056,160,1152,160C1248,160,1344,128,1392,112L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
            background-position: bottom;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            animation: fadeInUp 1s;
        }
        
        .hero-subtitle {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            opacity: 0.95;
            animation: fadeInUp 1s 0.2s both;
        }
        
        .hero-buttons {
            animation: fadeInUp 1s 0.4s both;
        }
        
        .btn-hero {
            padding: 15px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            margin: 10px;
            transition: all 0.3s;
        }
        
        .btn-hero-primary {
            background: white;
            color: #667eea;
            border: none;
        }
        
        .btn-hero-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(255,255,255,0.3);
            color: #667eea;
        }
        
        .btn-hero-outline {
            background: transparent;
            color: white;
            border: 2px solid white;
        }
        
        .btn-hero-outline:hover {
            background: white;
            color: #667eea;
            transform: translateY(-3px);
        }
        
        .features-section {
            padding: 100px 0;
            background: #f8f9fa;
        }
        
        .feature-card {
            text-align: center;
            padding: 40px 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            height: 100%;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        
        .feature-icon {
            font-size: 3rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 20px;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .navbar {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 20px 0;
        }
        
        .navbar-brand {
            color: white !important;
            font-weight: 700;
            font-size: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 40px; margin-right: 10px;">
            </a>
            <div class="ms-auto">
                <a href="login.php" class="btn btn-outline-light me-2">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </a>
                <a href="registro.php" class="btn btn-light">
                    <i class="fas fa-user-plus"></i> Registrarse
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title">
                        Sistema Innovador de<br>
                        Ponencias y Exposiciones
                    </h1>
                    <p class="hero-subtitle">
                        Presenta, interactúa y aprende en tiempo real con herramientas avanzadas de presentación y evaluación.
                    </p>
                    <div class="hero-buttons">
                        <a href="registro.php" class="btn btn-hero btn-hero-primary">
                            <i class="fas fa-rocket"></i> Comenzar Gratis
                        </a>
                        <a href="#caracteristicas" class="btn btn-hero btn-hero-outline">
                            <i class="fas fa-info-circle"></i> Conocer Más
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center d-none d-lg-block">
                    <i class="fas fa-presentation fa-10x" style="opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="caracteristicas" class="features-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-4 fw-bold mb-3">Características Principales</h2>
                <p class="lead text-muted">Todo lo que necesitas para crear presentaciones profesionales e interactivas</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-chalkboard-teacher feature-icon"></i>
                        <h4>Presentaciones en Tiempo Real</h4>
                        <p class="text-muted">Sincronización perfecta entre presentador y participantes con pantalla dividida y audio.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-clipboard-check feature-icon"></i>
                        <h4>Evaluaciones Interactivas</h4>
                        <p class="text-muted">Crea cuestionarios y evaluaciones después de cada lección con retroalimentación inmediata.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-chart-line feature-icon"></i>
                        <h4>Estadísticas Avanzadas</h4>
                        <p class="text-muted">Reportes detallados de participación, progreso y rendimiento de cada participante.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-comments feature-icon"></i>
                        <h4>Chat en Vivo</h4>
                        <p class="text-muted">Comunícate con tus participantes durante la presentación en tiempo real.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-globe feature-icon"></i>
                        <h4>Detección de País</h4>
                        <p class="text-muted">Visualiza de dónde se conectan tus participantes con banderas y zonas horarias.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="fas fa-volume-up feature-icon"></i>
                        <h4>Audio por Slide</h4>
                        <p class="text-muted">Agrega narración de audio a cada slide para una experiencia más completa.</p>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-5">
                <a href="registro.php" class="btn btn-lg btn-primary" style="background: var(--primary-gradient); border: none; padding: 15px 50px; border-radius: 50px;">
                    <i class="fas fa-user-plus"></i> Crear Cuenta Gratuita
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 30px; margin-bottom: 15px;">
            <p class="mb-0">
                &copy; <?= date('Y') ?> Tracert System EAS. Todos los derechos reservados.
            </p>
            <p class="mb-0 mt-2">
                <small>Sistema Innovador de Ponencias y Exposiciones</small>
            </p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

