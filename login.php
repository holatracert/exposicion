<?php
/**
 * Página de inicio de sesión
 */

require_once 'includes/init.php';

// Si ya está autenticado, redirigir al dashboard
if (estaAutenticado()) {
    redirect(APP_URL . '/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizar($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $recordar = isset($_POST['recordar']);
    
    // Validar CSRF
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } elseif (empty($email) || empty($password)) {
        $error = 'Por favor, complete todos los campos';
    } else {
        $db = Database::getInstance();
        $auditoriaHelper = new AuditoriaHelper();
        $geolocationHelper = new GeolocationHelper();
        
        // Buscar usuario
        $usuario = $db->fetchOne(
            "SELECT u.*, r.nivel as rol_nivel, g.activo as grupo_activo
             FROM usuarios u
             LEFT JOIN roles r ON u.rol_id = r.id
             LEFT JOIN grupos g ON u.grupo_id = g.id
             WHERE u.email = ?",
            [$email]
        );
        
        if ($usuario && verificarPassword($password, $usuario['password'])) {
            // Verificar que el usuario esté activo
            if (!$usuario['activo']) {
                $error = 'Su cuenta ha sido desactivada. Contacte al administrador.';
                $auditoriaHelper->registrarLogin($usuario['id'], false);
            }
            // Verificar que el grupo esté activo
            elseif (!$usuario['grupo_activo']) {
                $error = 'Su organización ha sido desactivada. Contacte al administrador.';
                $auditoriaHelper->registrarLogin($usuario['id'], false);
            }
            // Verificar email verificado si es requerido
            elseif (REQUIRE_EMAIL_VERIFICATION && !$usuario['email_verificado']) {
                redirect(APP_URL . '/verificar-email.php?email=' . urlencode($email));
            }
            // Login exitoso
            else {
                // Establecer sesión
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['grupo_id'] = $usuario['grupo_id'];
                $_SESSION['rol_id'] = $usuario['rol_id'];
                $_SESSION['rol_nivel'] = $usuario['rol_nivel'];
                
                // Actualizar último acceso
                $db->update('usuarios', [
                    'ultimo_acceso' => date('Y-m-d H:i:s')
                ], 'id = ?', [$usuario['id']]);
                
                // Registrar en auditoría
                $auditoriaHelper->registrarLogin($usuario['id'], true);
                
                // Cookie de recordar
                if ($recordar) {
                    $token = generarToken();
                    setcookie('remember_token', $token, time() + (86400 * 30), '/'); // 30 días
                    $db->update('usuarios', [
                        'token_verificacion' => $token
                    ], 'id = ?', [$usuario['id']]);
                }
                
                // Redirigir según rol
                if ($usuario['rol_nivel'] >= 50) {
                    redirect(APP_URL . '/admin/index.php');
                } else {
                    redirect(APP_URL . '/participante/index.php');
                }
            }
        } else {
            $error = 'Credenciales incorrectas';
            if ($usuario) {
                $auditoriaHelper->registrarLogin($usuario['id'], false);
            }
        }
    }
}

$page_title = 'Iniciar Sesión';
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
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .login-container {
            max-width: 450px;
            width: 100%;
            padding: 20px;
        }
        
        .login-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .login-header h1 {
            font-size: 24px;
            margin: 0;
            font-weight: 600;
        }
        
        .login-header p {
            margin: 5px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        
        .login-body {
            padding: 40px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            border-radius: 8px;
            transition: transform 0.2s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #6c757d;
        }
        
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border-right: none;
        }
        
        .input-group .form-control {
            border-left: none;
        }
        
        .alert {
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 50px; margin-bottom: 15px;">
                <p>Sistema de Ponencias y Exposiciones</p>
            </div>
            
            <div class="login-body">
                <h3 class="mb-4 text-center">Iniciar Sesión</h3>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fas fa-exclamation-triangle"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>
                
                <?= mostrarFlash('success') ?>
                <?= mostrarFlash('info') ?>
                
                <form method="POST" action="">
                    <?= csrfField() ?>
                    
                    <div class="mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" name="email" class="form-control" placeholder="tu@email.com" 
                                   value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" id="password" class="form-control" 
                                   placeholder="••••••••" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="recordar" name="recordar">
                        <label class="form-check-label" for="recordar">
                            Recordarme
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                    </button>
                </form>
                
                <div class="register-link">
                    ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
                </div>
                
                <div class="register-link">
                    <a href="recuperar-password.php">¿Olvidaste tu contraseña?</a>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-3">
            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 25px; margin-bottom: 10px;">
            <p class="text-white">
                <small>&copy; <?= date('Y') ?> Tracert System EAS. Todos los derechos reservados.</small>
            </p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const password = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                password.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>

