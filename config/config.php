<?php
/**
 * Archivo de Configuración Principal
 * Sistema de Ponencias y Exposiciones - Tracert System EAS
 */

// Zona horaria
date_default_timezone_set('America/Asuncion');

// Configuración de la base de datos
define('DB_HOST', '192.168.0.151');
define('DB_NAME', 'exposicion');
define('DB_USER', 'dev');
define('DB_PASS', 'Paraguay2024!.Py');
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'Sistema de Ponencias - Tracert System');
define('APP_URL', 'https://gestion.tracertsystem.net/exposicion');
define('APP_VERSION', '1.0.0');

// Rutas del sistema
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('LOGS_PATH', ROOT_PATH . '/logs');

// URLs públicas
define('ASSETS_URL', APP_URL . '/assets');
define('UPLOADS_URL', APP_URL . '/uploads');

// Configuración de sesiones
define('SESSION_LIFETIME', 480); // 8 horas en minutos
define('SESSION_NAME', 'TRACERT_SESSION');

// Configuración de seguridad
define('REQUIRE_EMAIL_VERIFICATION', true);
define('TOKEN_EXPIRATION_HOURS', 24);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME_MINUTES', 15);

// Configuración de archivos
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_AUDIO_EXTENSIONS', ['mp3', 'wav', 'ogg', 'm4a']);

// Configuración de tiempo real
define('SYNC_INTERVAL_SECONDS', 2);
define('HEARTBEAT_INTERVAL_SECONDS', 10);
define('PARTICIPANT_TIMEOUT_MINUTES', 5);

// Configuración de geolocalización
define('ENABLE_GEOLOCATION', true);
define('IPAPI_URL', 'http://ip-api.com/json/');

// Configuración de correo (PHPMailer)
define('SMTP_HOST', 'mail.tracertsystem.net');
define('SMTP_PORT', 465);
define('SMTP_ENCRYPTION', 'ssl');
define('SMTP_USERNAME', 'alerts@tracertsystem.net');
define('SMTP_PASSWORD', 'Paraguay2025!');
define('EMAIL_FROM', 'alerts@tracertsystem.net');
define('EMAIL_FROM_NAME', 'Tracert System EAS');

// Modo de desarrollo
define('APP_ENV', 'development');
define('DEBUG_MODE', true);
define('DISPLAY_ERRORS', true);

// Configurar errores
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', DISPLAY_ERRORS ? '1' : '0');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
}

// Configurar logs
ini_set('log_errors', '1');
ini_set('error_log', LOGS_PATH . '/php_errors.log');

// Autoloader simple
spl_autoload_register(function ($class) {
    $paths = [
        INCLUDES_PATH . '/classes/',
        INCLUDES_PATH . '/helpers/'
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Crear directorios si no existen
$directories = [
    UPLOADS_PATH,
    UPLOADS_PATH . '/images',
    UPLOADS_PATH . '/audio',
    UPLOADS_PATH . '/avatars',
    LOGS_PATH
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

