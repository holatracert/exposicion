<?php
/**
 * AJAX - Obtener notificaciones del usuario
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

if (!estaAutenticado()) {
    jsonError('No autenticado', 401);
}

$db = Database::getInstance();
$usuario_id = $_SESSION['usuario_id'];

// Obtener notificaciones no leídas
$notificaciones = $db->fetchAll(
    "SELECT * FROM notificaciones 
     WHERE usuario_id = ? AND leida = 0 
     ORDER BY created_at DESC 
     LIMIT 10",
    [$usuario_id]
);

// Formatear notificaciones
$notificaciones_formateadas = [];
foreach ($notificaciones as $notif) {
    $notificaciones_formateadas[] = [
        'id' => $notif['id'],
        'titulo' => $notif['titulo'],
        'mensaje' => truncar($notif['mensaje'], 60),
        'link' => $notif['link'] ?: '#',
        'tiempo' => tiempoRelativo($notif['created_at']),
        'icono' => getIconoNotificacion($notif['tipo'])
    ];
}

function getIconoNotificacion($tipo) {
    $iconos = [
        'info' => 'info-circle',
        'success' => 'check-circle',
        'warning' => 'exclamation-triangle',
        'danger' => 'exclamation-circle',
        'presentation' => 'chalkboard-teacher'
    ];
    return $iconos[$tipo] ?? 'bell';
}

jsonSuccess([
    'notificaciones' => $notificaciones_formateadas,
    'count' => count($notificaciones)
]);

