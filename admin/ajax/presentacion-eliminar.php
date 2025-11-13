<?php
/**
 * AJAX - Eliminar presentación
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

if (!estaAutenticado()) {
    jsonError('No autenticado', 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método no permitido', 405);
}

$presentacion_id = (int) ($_POST['id'] ?? 0);

if (!$presentacion_id) {
    jsonError('ID de presentación no válido');
}

$db = Database::getInstance();
$permisosHelper = new PermisosHelper();
$auditoriaHelper = new AuditoriaHelper();
$grupoHelper = new GrupoHelper();

// Verificar permisos
if (!$permisosHelper->puedeEliminar('presentaciones')) {
    $auditoriaHelper->registrarAccesoDenegado('presentaciones', 'delete');
    jsonError('No tienes permisos para eliminar presentaciones', 403);
}

// Obtener presentación
$presentacion = $db->fetchOne(
    "SELECT * FROM presentaciones WHERE id = ?",
    [$presentacion_id]
);

if (!$presentacion) {
    jsonError('Presentación no encontrada', 404);
}

// Verificar que pertenece al grupo del usuario
if (!$grupoHelper->tieneAccesoGrupo($presentacion['grupo_id'])) {
    $auditoriaHelper->registrarAccesoDenegado('presentaciones', 'delete');
    jsonError('No tienes acceso a esta presentación', 403);
}

try {
    // Registrar en auditoría antes de eliminar
    $auditoriaHelper->registrarEliminacion('presentaciones', $presentacion_id, $presentacion);
    
    // Eliminar presentación (el trigger se encarga de actualizar límites)
    $db->delete('presentaciones', 'id = ?', [$presentacion_id]);
    
    jsonSuccess(['mensaje' => 'Presentación eliminada correctamente']);
    
} catch (Exception $e) {
    $auditoriaHelper->registrarError('Error al eliminar presentación: ' . $e->getMessage());
    jsonError('Error al eliminar la presentación: ' . $e->getMessage(), 500);
}

