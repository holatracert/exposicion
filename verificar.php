<?php
/**
 * Verificación de correo electrónico
 */

require_once 'includes/init.php';

$mensaje = '';
$tipo = 'info';
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $mensaje = 'Token de verificación no proporcionado';
    $tipo = 'danger';
} else {
    $db = Database::getInstance();
    $auditoriaHelper = new AuditoriaHelper();
    $mailerHelper = new MailerHelper();
    
    // Buscar usuario con este token
    $usuario = $db->fetchOne(
        "SELECT * FROM usuarios 
         WHERE token_verificacion = ? 
         AND token_expira > NOW() 
         AND email_verificado = 0",
        [$token]
    );
    
    if (!$usuario) {
        $mensaje = 'El token de verificación es inválido o ha expirado. Por favor, solicita un nuevo correo de verificación.';
        $tipo = 'danger';
    } else {
        try {
            // Verificar email
            $db->update('usuarios', [
                'email_verificado' => 1,
                'token_verificacion' => null,
                'token_expira' => null
            ], 'id = ?', [$usuario['id']]);
            
            // Registrar en auditoría
            $auditoriaHelper->registrar(
                'email_verificado',
                'usuarios',
                $usuario['id'],
                ['email_verificado' => 0],
                ['email_verificado' => 1],
                'info',
                'Usuario verificó su correo electrónico'
            );
            
            // Enviar correo de bienvenida
            $mailerHelper->enviarBienvenida($usuario['email'], $usuario['nombre']);
            
            $mensaje = '¡Tu correo electrónico ha sido verificado exitosamente! Ya puedes iniciar sesión.';
            $tipo = 'success';
            
            // Auto-login
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['grupo_id'] = $usuario['grupo_id'];
            $_SESSION['rol_id'] = $usuario['rol_id'];
            
            // Redirigir después de 3 segundos
            header("refresh:3;url=" . APP_URL . "/admin/index.php");
            
        } catch (Exception $e) {
            $mensaje = 'Error al verificar el correo: ' . $e->getMessage();
            $tipo = 'danger';
            $auditoriaHelper->registrarError('Error verificando email: ' . $e->getMessage());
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
        
        .verify-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }
        
        .verify-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            padding: 50px 40px;
            text-align: center;
        }
        
        .verify-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .verify-icon.success {
            color: #28a745;
            animation: bounce 1s;
        }
        
        .verify-icon.danger {
            color: #dc3545;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-20px); }
            60% { transform: translateY(-10px); }
        }
        
        .btn-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
    </style>
</head>
<body>
    <div class="verify-container">
        <div class="verify-card">
            <?php if ($tipo === 'success'): ?>
                <i class="fas fa-check-circle verify-icon success"></i>
                <h3 class="mb-3">¡Verificación Exitosa!</h3>
            <?php else: ?>
                <i class="fas fa-exclamation-circle verify-icon danger"></i>
                <h3 class="mb-3">Error en la Verificación</h3>
            <?php endif; ?>
            
            <p class="text-muted"><?= e($mensaje) ?></p>
            
            <?php if ($tipo === 'success'): ?>
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle"></i> Serás redirigido automáticamente al panel en unos segundos...
                </div>
                <a href="<?= APP_URL ?>/admin/index.php" class="btn-custom">
                    <i class="fas fa-home"></i> Ir al Panel
                </a>
            <?php else: ?>
                <a href="verificar-email.php" class="btn-custom">
                    <i class="fas fa-envelope"></i> Solicitar Nuevo Correo
                </a>
                <br>
                <a href="login.php" class="mt-3 d-inline-block">Volver al login</a>
            <?php endif; ?>
        </div>
        
        <div class="text-center mt-3">
            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 30px; margin-bottom: 10px;">
            <p class="text-white">
                <small>&copy; <?= date('Y') ?> Tracert System EAS</small>
            </p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

