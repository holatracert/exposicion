<?php
/**
 * Página para restablecer contraseña
 */

require_once 'includes/init.php';

$error = '';
$success = false;
$token = $_GET['token'] ?? '';

// Si no hay token, redirigir
if (empty($token)) {
    redirect(APP_URL . '/recuperar-password.php');
}

// Verificar token válido
$db = Database::getInstance();
$token_data = $db->fetchOne(
    "SELECT t.*, u.email, u.nombre 
     FROM tokens_recuperacion t 
     JOIN usuarios u ON t.usuario_id = u.id 
     WHERE t.token = ? AND t.usado = 0 AND t.expira > NOW()",
    [$token]
);

if (!$token_data) {
    $error = 'El enlace de recuperación no es válido o ha expirado. Por favor, solicita uno nuevo.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_data) {
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validar CSRF
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    }
    // Validar contraseña
    elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    }
    // Confirmar contraseña
    elseif ($password !== $password_confirm) {
        $error = 'Las contraseñas no coinciden';
    }
    else {
        try {
            $db->beginTransaction();
            
            // Actualizar contraseña
            $db->update('usuarios', [
                'password' => hashPassword($password)
            ], 'id = ?', [$token_data['usuario_id']]);
            
            // Marcar token como usado
            $db->update('tokens_recuperacion', [
                'usado' => 1
            ], 'id = ?', [$token_data['id']]);
            
            $db->commit();
            $success = true;
            
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error al restablecer la contraseña';
            error_log('Error en reset password: ' . $e->getMessage());
        }
    }
}

$page_title = $success ? 'Contraseña Restablecida' : 'Restablecer Contraseña';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> - <?= APP_NAME ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            min-height: 400px;
        }
        
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .login-header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }
        
        .login-body {
            padding: 30px;
        }
        
        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        
        .back-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            color: #764ba2;
            text-decoration: underline;
        }
        
        .success-icon {
            font-size: 48px;
            color: #28a745;
            margin-bottom: 20px;
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <i class="fas fa-key" style="font-size: 32px; margin-bottom: 10px;"></i>
            <h1><?= $success ? 'Contraseña Restablecida' : 'Restablecer Contraseña' ?></h1>
            <?php if (!$success && $token_data): ?>
                <p class="mb-0">Hola <?= e($token_data['nombre']) ?>, ingresa tu nueva contraseña</p>
            <?php endif; ?>
        </div>
        
        <div class="login-body">
            <?php if ($success): ?>
                <div class="text-center">
                    <i class="fas fa-check-circle success-icon"></i>
                    <h3 class="mb-3">¡Contraseña Actualizada!</h3>
                    <p class="text-muted mb-4">
                        Tu contraseña ha sido restablecida exitosamente. Ya puedes iniciar sesión con tu nueva contraseña.
                    </p>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                    </a>
                </div>
            <?php else: ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($token_data): ?>
                    <form method="POST">
                        <?= csrfField() ?>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i> Nueva Contraseña
                            </label>
                            <input type="password" 
                                   id="password"
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Mínimo 6 caracteres"
                                   required
                                   oninput="checkPasswordStrength(this.value)">
                            <div id="password-strength" class="password-strength"></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password_confirm" class="form-label">
                                <i class="fas fa-lock"></i> Confirmar Contraseña
                            </label>
                            <input type="password" 
                                   id="password_confirm"
                                   name="password_confirm" 
                                   class="form-control" 
                                   placeholder="Repite tu nueva contraseña"
                                   required
                                   oninput="checkPasswordMatch()">
                            <div id="password-match" class="password-strength"></div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary" id="submit-btn">
                                <i class="fas fa-save"></i> Restablecer Contraseña
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: #dc3545; margin-bottom: 20px;"></i>
                        <h3 class="mb-3">Enlace Inválido</h3>
                        <p class="text-muted mb-4">
                            El enlace de recuperación no es válido o ha expirado.
                        </p>
                        <a href="recuperar-password.php" class="btn btn-primary">
                            <i class="fas fa-redo"></i> Solicitar Nuevo Enlace
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="login.php" class="back-link">
                        <i class="fas fa-arrow-left"></i> Volver al Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function checkPasswordStrength(password) {
            const strengthDiv = document.getElementById('password-strength');
            const submitBtn = document.getElementById('submit-btn');
            
            if (password.length === 0) {
                strengthDiv.innerHTML = '';
                submitBtn.disabled = false;
                return;
            }
            
            let strength = 0;
            let feedback = '';
            
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            if (strength < 2) {
                strengthDiv.innerHTML = '<span class="strength-weak">🔴 Débil - Usa más caracteres y números</span>';
                submitBtn.disabled = true;
            } else if (strength < 4) {
                strengthDiv.innerHTML = '<span class="strength-medium">🟡 Media - Añade mayúsculas y símbolos</span>';
                submitBtn.disabled = false;
            } else {
                strengthDiv.innerHTML = '<span class="strength-strong">🟢 Fuerte - Excelente contraseña</span>';
                submitBtn.disabled = false;
            }
        }
        
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('password_confirm').value;
            const matchDiv = document.getElementById('password-match');
            const submitBtn = document.getElementById('submit-btn');
            
            if (confirm.length === 0) {
                matchDiv.innerHTML = '';
                return;
            }
            
            if (password === confirm) {
                matchDiv.innerHTML = '<span class="strength-strong">✅ Las contraseñas coinciden</span>';
                submitBtn.disabled = false;
            } else {
                matchDiv.innerHTML = '<span class="strength-weak">❌ Las contraseñas no coinciden</span>';
                submitBtn.disabled = true;
            }
        }
    </script>
</body>
</html>
