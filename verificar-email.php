<?php
/**
 * Solicitar reenvío de correo de verificación
 */

require_once 'includes/init.php';

$mensaje = '';
$tipo = 'info';
$email_param = $_GET['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizar($_POST['email'] ?? '');
    
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        $mensaje = 'Token de seguridad inválido';
        $tipo = 'danger';
    } elseif (empty($email) || !esEmailValido($email)) {
        $mensaje = 'Por favor, ingrese un correo electrónico válido';
        $tipo = 'danger';
    } else {
        $db = Database::getInstance();
        $mailerHelper = new MailerHelper();
        
        // Buscar usuario
        $usuario = $db->fetchOne(
            "SELECT * FROM usuarios WHERE email = ?",
            [$email]
        );
        
        if (!$usuario) {
            // Por seguridad, no revelar si el email existe o no
            $mensaje = 'Si el correo existe en nuestro sistema, recibirás un email de verificación.';
            $tipo = 'info';
        } elseif ($usuario['email_verificado']) {
            $mensaje = 'Este correo ya ha sido verificado. Puedes iniciar sesión.';
            $tipo = 'success';
        } else {
            // Generar nuevo token
            $token = generarToken();
            $token_expira = date('Y-m-d H:i:s', strtotime('+' . TOKEN_EXPIRATION_HOURS . ' hours'));
            
            $db->update('usuarios', [
                'token_verificacion' => $token,
                'token_expira' => $token_expira
            ], 'id = ?', [$usuario['id']]);
            
            // Enviar correo
            $mailerHelper->enviarVerificacion(
                $usuario['id'],
                $usuario['email'],
                $usuario['nombre'],
                $token
            );
            
            $mensaje = 'Hemos enviado un nuevo correo de verificación. Por favor, revisa tu bandeja de entrada.';
            $tipo = 'success';
        }
    }
}

$page_title = 'Verificar Email';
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
        
        .verify-email-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }
        
        .verify-email-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .verify-email-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .verify-email-body {
            padding: 40px;
        }
        
        .btn-verify {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="verify-email-container">
        <div class="verify-email-card">
            <div class="verify-email-header">
                <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 50px; margin-bottom: 15px;">
                <h1 style="font-size: 24px; margin: 0;">Verificar Email</h1>
            </div>
            
            <div class="verify-email-body">
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?= $tipo ?>" role="alert">
                        <i class="fas fa-<?= $tipo === 'success' ? 'check-circle' : ($tipo === 'danger' ? 'exclamation-triangle' : 'info-circle') ?>"></i>
                        <?= e($mensaje) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($tipo !== 'success' || !$mensaje): ?>
                    <p class="text-muted mb-4">
                        Ingresa tu correo electrónico y te enviaremos un enlace de verificación.
                    </p>
                    
                    <form method="POST" action="">
                        <?= csrfField() ?>
                        
                        <div class="mb-3">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="tu@email.com"
                                   value="<?= e($email_param ?: ($_POST['email'] ?? '')) ?>" 
                                   required autofocus>
                        </div>
                        
                        <button type="submit" class="btn btn-verify">
                            <i class="fas fa-paper-plane"></i> Enviar Correo de Verificación
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="login.php">Volver al login</a>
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
</body>
</html>

