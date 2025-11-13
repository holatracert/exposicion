<?php
/**
 * Funciones auxiliares globales
 */

/**
 * Escapa HTML para prevenir XSS
 */
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirige a una URL
 */
function redirect($url, $permanent = false) {
    $status = $permanent ? 301 : 302;
    header("Location: {$url}", true, $status);
    exit;
}

/**
 * Genera un token seguro
 */
function generarToken($longitud = 32) {
    return bin2hex(random_bytes($longitud));
}

/**
 * Genera un hash de contraseña
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verifica una contraseña
 */
function verificarPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Formatea una fecha
 */
function formatearFecha($fecha, $formato = 'd/m/Y H:i') {
    if (!$fecha) return '-';
    return date($formato, strtotime($fecha));
}

/**
 * Obtiene tiempo relativo (hace 5 minutos, hace 2 horas, etc.)
 */
function tiempoRelativo($fecha) {
    if (!$fecha) return '-';
    
    $tiempo = strtotime($fecha);
    $ahora = time();
    $diferencia = $ahora - $tiempo;
    
    if ($diferencia < 60) {
        return 'hace unos segundos';
    } elseif ($diferencia < 3600) {
        $minutos = floor($diferencia / 60);
        return "hace {$minutos} " . ($minutos == 1 ? 'minuto' : 'minutos');
    } elseif ($diferencia < 86400) {
        $horas = floor($diferencia / 3600);
        return "hace {$horas} " . ($horas == 1 ? 'hora' : 'horas');
    } elseif ($diferencia < 604800) {
        $dias = floor($diferencia / 86400);
        return "hace {$dias} " . ($dias == 1 ? 'día' : 'días');
    } elseif ($diferencia < 2592000) {
        $semanas = floor($diferencia / 604800);
        return "hace {$semanas} " . ($semanas == 1 ? 'semana' : 'semanas');
    } else {
        return formatearFecha($fecha);
    }
}

/**
 * Formatea bytes a tamaño legible
 */
function formatearTamano($bytes) {
    $unidades = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($unidades) - 1);
    $bytes /= (1 << (10 * $pow));
    
    return round($bytes, 2) . ' ' . $unidades[$pow];
}

/**
 * Formatea número con separadores
 */
function formatearNumero($numero, $decimales = 0) {
    return number_format($numero, $decimales, ',', '.');
}

/**
 * Trunca texto
 */
function truncar($texto, $longitud = 100, $sufijo = '...') {
    if (mb_strlen($texto) <= $longitud) {
        return $texto;
    }
    
    return mb_substr($texto, 0, $longitud) . $sufijo;
}

/**
 * Valida email
 */
function esEmailValido($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valida URL
 */
function esUrlValida($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * Genera slug de texto
 */
function slug($texto) {
    $texto = strtolower(trim($texto));
    $texto = preg_replace('/[^a-z0-9-]/', '-', $texto);
    $texto = preg_replace('/-+/', '-', $texto);
    return trim($texto, '-');
}

/**
 * Obtiene valor de array con valor por defecto
 */
function obtener($array, $key, $default = null) {
    return isset($array[$key]) ? $array[$key] : $default;
}

/**
 * Verifica si usuario está autenticado
 */
function estaAutenticado() {
    return isset($_SESSION['usuario_id']);
}

/**
 * Obtiene usuario actual
 */
function usuarioActual() {
    if (!estaAutenticado()) {
        return null;
    }
    
    $db = Database::getInstance();
    return $db->fetchOne(
        "SELECT u.*, r.nombre as rol_nombre, r.nivel as rol_nivel, g.nombre as grupo_nombre
         FROM usuarios u
         LEFT JOIN roles r ON u.rol_id = r.id
         LEFT JOIN grupos g ON u.grupo_id = g.id
         WHERE u.id = ?",
        [$_SESSION['usuario_id']]
    );
}

/**
 * Genera mensaje de alerta Bootstrap
 */
function alerta($tipo, $mensaje, $dismissible = true) {
    $dismiss = $dismissible ? '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>' : '';
    return '<div class="alert alert-' . $tipo . ' ' . ($dismissible ? 'alert-dismissible fade show' : '') . '" role="alert">' 
           . $mensaje . $dismiss . '</div>';
}

/**
 * Establece mensaje flash en sesión
 */
function flash($key, $mensaje = null, $tipo = 'info') {
    if ($mensaje === null) {
        // Obtener y limpiar
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }
    
    // Establecer
    $_SESSION['flash'][$key] = [
        'mensaje' => $mensaje,
        'tipo' => $tipo
    ];
}

/**
 * Muestra mensaje flash si existe
 */
function mostrarFlash($key) {
    $flash = flash($key);
    if ($flash) {
        return alerta($flash['tipo'], $flash['mensaje']);
    }
    return '';
}

/**
 * Valida token CSRF
 */
function validarCSRF($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Genera token CSRF
 */
function generarCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generarToken();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Campo oculto con CSRF token
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . generarCSRF() . '">';
}

/**
 * Debug - imprime variable
 */
function dd($variable) {
    echo '<pre>';
    print_r($variable);
    echo '</pre>';
    die();
}

/**
 * Obtiene clase de badge según estado
 */
function getBadgeClase($estado) {
    $clases = [
        'activo' => 'success',
        'activa' => 'success',
        'publicada' => 'info',
        'en_vivo' => 'danger',
        'finalizada' => 'secondary',
        'borrador' => 'warning',
        'archivada' => 'dark',
        'pendiente' => 'warning',
        'completada' => 'success',
        'aprobada' => 'success',
        'reprobada' => 'danger',
        'suspendida' => 'danger',
        'cancelada' => 'secondary',
        'vencida' => 'dark'
    ];
    
    return $clases[$estado] ?? 'secondary';
}

/**
 * Obtiene icono según tipo
 */
function getIcono($tipo) {
    $iconos = [
        'presentacion' => 'fas fa-presentation',
        'presentaciones' => 'fas fa-chalkboard-teacher',
        'evaluacion' => 'fas fa-clipboard-check',
        'participante' => 'fas fa-user',
        'usuario' => 'fas fa-user',
        'grupo' => 'fas fa-users',
        'plan' => 'fas fa-box',
        'dashboard' => 'fas fa-tachometer-alt',
        'estadisticas' => 'fas fa-chart-bar',
        'reportes' => 'fas fa-file-chart',
        'configuracion' => 'fas fa-cog',
        'notificacion' => 'fas fa-bell',
        'email' => 'fas fa-envelope',
        'chat' => 'fas fa-comments',
        'slide' => 'fas fa-image',
        'audio' => 'fas fa-volume-up',
        'video' => 'fas fa-video',
        'check' => 'fas fa-check',
        'times' => 'fas fa-times',
        'edit' => 'fas fa-edit',
        'delete' => 'fas fa-trash',
        'view' => 'fas fa-eye',
        'download' => 'fas fa-download',
        'upload' => 'fas fa-upload',
        'export' => 'fas fa-file-export',
        'import' => 'fas fa-file-import',
        'calendar' => 'fas fa-calendar',
        'clock' => 'fas fa-clock'
    ];
    
    return $iconos[$tipo] ?? 'fas fa-circle';
}

/**
 * Obtiene porcentaje con color
 */
function getPorcentajeColor($porcentaje) {
    if ($porcentaje >= 80) return 'success';
    if ($porcentaje >= 60) return 'info';
    if ($porcentaje >= 40) return 'warning';
    return 'danger';
}

/**
 * Calcula diferencia en minutos entre dos fechas
 */
function minutosEntre($fecha1, $fecha2) {
    $timestamp1 = strtotime($fecha1);
    $timestamp2 = strtotime($fecha2);
    return abs($timestamp2 - $timestamp1) / 60;
}

/**
 * Sanitiza entrada de texto
 */
function sanitizar($texto) {
    return trim(strip_tags($texto));
}

/**
 * Genera options de select HTML
 */
function generarOptions($array, $value_key, $text_key, $selected = null) {
    $html = '';
    foreach ($array as $item) {
        $value = is_array($item) ? $item[$value_key] : $item;
        $text = is_array($item) ? $item[$text_key] : $item;
        $is_selected = $value == $selected ? 'selected' : '';
        $html .= "<option value=\"{$value}\" {$is_selected}>{$text}</option>";
    }
    return $html;
}

/**
 * Verifica si la petición es AJAX
 */
function esAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) 
           && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
}

/**
 * Respuesta JSON
 */
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Respuesta de error JSON
 */
function jsonError($mensaje, $status = 400) {
    jsonResponse(['success' => false, 'error' => $mensaje], $status);
}

/**
 * Respuesta de éxito JSON
 */
function jsonSuccess($data = [], $mensaje = 'Operación exitosa') {
    jsonResponse(array_merge(['success' => true, 'mensaje' => $mensaje], $data));
}

