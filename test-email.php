<?php
/**
 * Script de prueba para verificar configuración de correo
 */

require_once __DIR__ . '/includes/init.php';

echo "<h2>🧪 Prueba de Configuración de Correo</h2>";

// Mostrar configuración actual
echo "<h3>📧 Configuración SMTP:</h3>";
echo "<ul>";
echo "<li><strong>Host:</strong> " . SMTP_HOST . "</li>";
echo "<li><strong>Puerto:</strong> " . SMTP_PORT . "</li>";
echo "<li><strong>Encriptación:</strong> " . SMTP_ENCRYPTION . "</li>";
echo "<li><strong>Usuario:</strong> " . SMTP_USERNAME . "</li>";
echo "<li><strong>Contraseña:</strong> " . str_repeat('*', strlen(SMTP_PASSWORD)) . "</li>";
echo "<li><strong>From:</strong> " . EMAIL_FROM . "</li>";
echo "<li><strong>From Name:</strong> " . EMAIL_FROM_NAME . "</li>";
echo "</ul>";

// Inicializar MailerHelper (carga PHPMailer si está disponible)
$mailerHelper = new MailerHelper();
$phpmailerDisponible = class_exists('PHPMailer\PHPMailer\PHPMailer');

// Verificar disponibilidad de PHPMailer
echo "<h3>📦 Estado de PHPMailer:</h3>";
if ($phpmailerDisponible) {
    echo "<p style='color: green;'>✅ PHPMailer está instalado y disponible</p>";
} else {
    echo "<p style='color: red;'>❌ PHPMailer NO está disponible</p>";
    echo "<p>Verifica que la carpeta <code>vendor/phpmailer/phpmailer</code> exista y tenga permisos de lectura.</p>";
    exit;
}

// Probar envío de correo
echo "<h3>🚀 Prueba de Envío:</h3>";

// Correo de prueba
$destinatario = 'redes@tracertsystem.net';
$nombre = 'Usuario de Prueba';
$asunto = '🧪 Prueba de Correo - Tracert System EAS';
$cuerpo_html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Prueba de Correo</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="text-align: center; margin-bottom: 30px;">
            <img src="' . APP_URL . '/assets/images/logo.svg" alt="Tracert System" style="height: 50px;">
            <h1 style="color: #667eea; margin: 10px 0;">Tracert System EAS</h1>
        </div>
        
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
            <h2 style="color: #28a745; margin-top: 0;">✅ ¡Correo de Prueba Exitoso!</h2>
            <p>Este es un correo de prueba para verificar que la configuración SMTP está funcionando correctamente.</p>
        </div>
        
        <div style="background: #e3f2fd; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
            <h3 style="margin-top: 0; color: #1976d2;">📧 Detalles de la Prueba:</h3>
            <ul>
                <li><strong>Fecha:</strong> ' . date('d/m/Y H:i:s') . '</li>
                <li><strong>Servidor:</strong> ' . SMTP_HOST . '</li>
                <li><strong>Puerto:</strong> ' . SMTP_PORT . '</li>
                <li><strong>Encriptación:</strong> ' . SMTP_ENCRYPTION . '</li>
            </ul>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <p style="color: #666; font-size: 14px;">
                Sistema de Ponencias y Exposiciones<br>
                © ' . date('Y') . ' Tracert System EAS
            </p>
        </div>
    </div>
</body>
</html>';

echo "<p>Enviando correo de prueba a: <strong>$destinatario</strong></p>";

try {
    $resultado = $mailerHelper->enviar($destinatario, $nombre, $asunto, $cuerpo_html);
    
    if ($resultado) {
        echo "<p style='color: green; font-weight: bold;'>✅ ¡Correo enviado exitosamente!</p>";
        echo "<p>Revisa tu bandeja de entrada en: <strong>$destinatario</strong></p>";
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ Error al enviar correo</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Excepción: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='" . APP_URL . "/login.php'>← Volver al Login</a></p>";
echo "<p><a href='" . APP_URL . "/admin/index.php'>→ Ir al Dashboard</a></p>";
?>
