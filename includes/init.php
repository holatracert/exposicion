<?php
/**
 * Archivo de inicialización
 * Se debe incluir en todos los archivos PHP
 */

// Cargar configuración
require_once __DIR__ . '/../config/config.php';

// Cargar funciones auxiliares
require_once INCLUDES_PATH . '/functions.php';

// Cargar clases (el autoloader ya está en config.php)

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
    
    // Configurar tiempo de vida de sesión
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > (SESSION_LIFETIME * 60))) {
        // Última actividad fue hace más del tiempo límite
        session_unset();
        session_destroy();
        session_start();
    }
    $_SESSION['LAST_ACTIVITY'] = time();
}

// Registrar manejador de errores personalizado
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $error_type = match($errno) {
        E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR => 'ERROR',
        E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING => 'WARNING',
        E_NOTICE, E_USER_NOTICE => 'NOTICE',
        default => 'UNKNOWN'
    };
    
    $log_message = "[{$error_type}] {$errstr} en {$errfile} línea {$errline}\n";
    
    // Intentar escribir en log, si falla usar error_log estándar
    @error_log($log_message, 3, LOGS_PATH . '/php_errors.log') or error_log($log_message);
    
    if (DEBUG_MODE && in_array($errno, [E_ERROR, E_USER_ERROR])) {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 10px; border-radius: 5px;'>";
        echo "<strong>Error:</strong> {$errstr}<br>";
        echo "<strong>Archivo:</strong> {$errfile}<br>";
        echo "<strong>Línea:</strong> {$errline}";
        echo "</div>";
    }
    
    return true;
});

// Registrar manejador de excepciones
set_exception_handler(function($exception) {
    $log_message = "[EXCEPTION] " . $exception->getMessage() . " en " . $exception->getFile() . " línea " . $exception->getLine() . "\n";
    $log_message .= "Stack trace:\n" . $exception->getTraceAsString() . "\n";
    
    // Intentar escribir en log, si falla usar error_log estándar
    @error_log($log_message, 3, LOGS_PATH . '/php_errors.log') or error_log($log_message);
    
    if (DEBUG_MODE) {
        echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 10px; border-radius: 5px;'>";
        echo "<strong>Excepción:</strong> " . $exception->getMessage() . "<br>";
        echo "<strong>Archivo:</strong> " . $exception->getFile() . "<br>";
        echo "<strong>Línea:</strong> " . $exception->getLine() . "<br>";
        echo "<pre>" . $exception->getTraceAsString() . "</pre>";
        echo "</div>";
    } else {
        echo "<div style='text-align: center; padding: 50px;'>";
        echo "<h2>Oops! Algo salió mal</h2>";
        echo "<p>Lo sentimos, ha ocurrido un error. Por favor, inténtelo de nuevo más tarde.</p>";
        echo "</div>";
    }
});

// Zona horaria por defecto
if (isset($_SESSION['usuario_id'])) {
    $db = Database::getInstance();
    $timezone = $db->fetchColumn(
        "SELECT timezone FROM usuarios WHERE id = ?",
        [$_SESSION['usuario_id']]
    );
    if ($timezone) {
        date_default_timezone_set($timezone);
    }
}

