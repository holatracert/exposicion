<?php
/**
 * AJAX - Obtener detalles de un log
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

if (!estaAutenticado()) {
    jsonError('No autenticado', 401);
}

$usuario = usuarioActual();
if ($usuario['rol_nivel'] < 80) {
    jsonError('Sin permisos', 403);
}

$log_id = (int) ($_GET['id'] ?? 0);

if (!$log_id) {
    jsonError('ID de log no válido');
}

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Obtener log
$log = $db->fetchOne(
    "SELECT l.*, u.nombre as usuario_nombre, u.email as usuario_email
     FROM logs_auditoria l
     LEFT JOIN usuarios u ON l.usuario_id = u.id
     WHERE l.id = ? AND (l.grupo_id = ? OR l.grupo_id IS NULL)",
    [$log_id, $grupo_id]
);

if (!$log) {
    jsonError('Log no encontrado', 404);
}

jsonSuccess(['log' => $log]);

