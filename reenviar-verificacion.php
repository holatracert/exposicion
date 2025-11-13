<?php
/**
 * Reenviar correo de verificación
 */

require_once __DIR__ . '/includes/init.php';

$page_title = 'Reenviar Verificación';
$error = '';
$success = '';

// Si ya está logueado, redirigir
if (estaAutenticado()) {
    redirect(APP_URL . '/admin/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Por favor, ingresa tu correo electrónico';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor, ingresa un correo electrónico válido';
    } else {
        $db = Database::getInstance();
        $mailerHelper = new MailerHelper();
        $auditoriaHelper = new AuditoriaHelper();
        
        try {
            // Buscar usuario por email
            $usuario = $db->fetchOne(
                "SELECT id, nombre, email, email_verificado, token_verificacion, token_expira 
                 FROM usuarios 
                 WHERE email = ? AND activo = 1",
                [$email]
            );
            
            if (!$usuario) {
                $error = 'No se encontró una cuenta con ese correo electrónico';
            } elseif ($usuario['email_verificado']) {
                $success = 'Tu cuenta ya está verificada. Puedes iniciar sesión.';
            } else {
                // Verificar si el token ha expirado
                $token_expirado = strtotime($usuario['token_expira']) < time();
                
                if ($token_expirado) {
                    // Generar nuevo token
                    $token = generarToken();
                    $token_expira = date('Y-m-d H:i:s', strtotime('+' . TOKEN_EXPIRATION_HOURS . ' hours'));
                    
                    $db->update('usuarios', [
                        'token_verificacion' => $token,
                        'token_expira' => $token_expira
                    ], 'id = ?', [$usuario['id']]);
                    
                    $usuario['token_verificacion'] = $token;
                }
                
                // Enviar correo de verificación
                $enviado = $mailerHelper->enviarVerificacion(
                    $usuario['id'],
                    $usuario['email'],
                    $usuario['nombre'],
                    $usuario['token_verificacion']
                );
                
                if ($enviado) {
                    $success = 'Se ha enviado un nuevo correo de verificación a tu dirección de email.';
                    
                    // Registrar en auditoría
                    $auditoriaHelper->registrar('reenviar_verificacion', 'usuarios', $usuario['id'], null, [
                        'email' => $usuario['email']
                    ], 'info', 'Reenvío de correo de verificación');
                } else {
                    $error = 'No se pudo enviar el correo. Por favor, inténtalo de nuevo más tarde.';
                }
            }
            
        } catch (Exception $e) {
            $error = 'Error al procesar la solicitud: ' . $e->getMessage();
            $auditoriaHelper->registrarError('Error en reenvío de verificación: ' . $e->getMessage());
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= APP_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            background: rgba(255,255,255,0.95);
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .form-control {
            border-radius: 25px;
            border: 2px solid #e9ecef;
            padding: 12px 20px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .alert {
            border-radius: 15px;
            border: none;
        }
        
        .text-muted {
            color: #6c757d !important;
        }
        
        .logo-container {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-container img {
            max-height: 60px;
            width: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-body p-5">
                        <div class="logo-container">
                            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 50px; margin-bottom: 15px;">
                            <h1 class="h4 mb-0">Reenviar Verificación</h1>
                            <p class="text-muted">Ingresa tu correo para reenviar el enlace de verificación</p>
                        </div>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?= e($error) ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?= e($success) ?>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <div class="mb-4">
                                <label for="email" class="form-label">
                                    <i class="fas fa-envelope me-2"></i>Correo Electrónico
                                </label>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       name="email" 
                                       value="<?= e($_POST['email'] ?? '') ?>"
                                       placeholder="tu@email.com" 
                                       required>
                                <div class="invalid-feedback">
                                    Por favor, ingresa un correo electrónico válido.
                                </div>
                            </div>
                            
                            <div class="d-grid mb-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>
                                    Reenviar Verificación
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center">
                            <p class="mb-2">
                                <a href="<?= APP_URL ?>/login.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-2"></i>Volver al Login
                                </a>
                            </p>
                            <p class="mb-0">
                                <a href="<?= APP_URL ?>/registro.php" class="text-decoration-none">
                                    <i class="fas fa-user-plus me-2"></i>Crear Nueva Cuenta
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Footer -->
                <div class="text-center mt-4">
                    <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 25px; margin-bottom: 10px;">
                    <p class="text-white">
                        <small>&copy; <?= date('Y') ?> Tracert System EAS. Todos los derechos reservados.</small>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Validación del formulario
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();
    </script>
</body>
</html>
