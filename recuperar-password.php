<?php
/**
 * Recuperar Contraseña
 */

require_once 'includes/init.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizar($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = 'Por favor, ingresa tu email';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email no válido';
    } else {
        try {
            $db = Database::getInstance();
            
            // Verificar si el usuario existe
            $usuario = $db->fetchOne(
                "SELECT id, nombre, email FROM usuarios WHERE email = ?",
                [$email]
            );
            
            if ($usuario) {
                // Generar token de recuperación
                $token = bin2hex(random_bytes(32));
                $expira = date('Y-m-d H:i:s', time() + 3600); // 1 hora
                
                // Guardar token en la base de datos
                $db->insert('tokens_recuperacion', [
                    'usuario_id' => $usuario['id'],
                    'token' => $token,
                    'expira' => $expira,
                    'usado' => 0
                ]);
                
                // Enviar email (simulado por ahora)
                $reset_link = APP_URL . "/reset-password.php?token=" . $token;
                
                // Aquí iría el envío real del email
                $success = "Se ha enviado un enlace de recuperación a tu email. Si no lo recibes en unos minutos, revisa tu carpeta de spam.";
                
                // Para desarrollo, mostrar el link
                if (APP_ENV === 'development') {
                    $success .= "<br><br><div class='dev-link-container'><strong>🔗 Enlace de Desarrollo:</strong><br><a href='$reset_link' class='btn btn-outline-primary btn-sm mt-2' target='_blank'><i class='fas fa-external-link-alt'></i> Abrir Enlace de Recuperación</a></div>";
                }
            } else {
                $error = 'No se encontró una cuenta con ese email';
            }
        } catch (Exception $e) {
            $error = 'Error interno del servidor';
            error_log('Error en recuperar password: ' . $e->getMessage());
        }
    }
}

$page_title = 'Recuperar Contraseña';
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
        
        .dev-link-container {
            background: #f8f9fa;
            border: 2px dashed #667eea;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            text-align: center;
        }
        
        .dev-link-container strong {
            color: #667eea;
            display: block;
            margin-bottom: 10px;
        }
        
        .btn-outline-primary {
            border: 2px solid #667eea;
            color: #667eea;
            background: transparent;
            border-radius: 8px;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-outline-primary:hover {
            background: #667eea;
            color: white;
            text-decoration: none;
            transform: translateY(-1px);
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-key"></i> Recuperar Contraseña</h1>
            <p class="mb-0">Ingresa tu email para recibir un enlace de recuperación</p>
        </div>
        
        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> <?= e($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?= $success ?>
                </div>
            <?php endif; ?>
            
            <?php if (!$success): ?>
                <form method="POST" autocomplete="on">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i> Email
                        </label>
                                                <input type="email" 
                                                       class="form-control" 
                                                       id="email" 
                                                       name="email" 
                                                       value="<?= e($_POST['email'] ?? '') ?>"
                                                       placeholder="tu@email.com"
                                                       autocomplete="email"
                                                       required>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Enviar Enlace de Recuperación
                        </button>
                    </div>
                </form>
            <?php endif; ?>
            
            <div class="back-link">
                <a href="login.php">
                    <i class="fas fa-arrow-left"></i> Volver al Login
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
