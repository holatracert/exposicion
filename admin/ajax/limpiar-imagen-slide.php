<?php
/**
 * Limpiar referencia de imagen inexistente de un slide
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

try {
    // Verificar método
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    // Verificar autenticación
    PermisosHelper::requiereEmailVerificado();
    
    $usuario = usuarioActual();
    if (!$usuario) {
        throw new Exception('No autenticado');
    }
    
    // Obtener ID del slide
    $slide_id = (int) ($_POST['id'] ?? 0);
    if (!$slide_id) {
        throw new Exception('ID de slide no válido');
    }
    
    $db = Database::getInstance();
    $grupoHelper = new GrupoHelper();
    $grupo_id = $grupoHelper->getGrupoId();
    
    // Verificar que el slide existe y pertenece al grupo
    $slide = $db->fetchOne("
        SELECT s.id, s.imagen, s.presentacion_id, p.usuario_id 
        FROM slides s
        JOIN presentaciones p ON s.presentacion_id = p.id
        WHERE s.id = ? AND p.grupo_id = ?
    ", [$slide_id, $grupo_id]);
    
    if (!$slide) {
        throw new Exception('Slide no encontrado');
    }
    
    // Verificar permisos (igual que en slide-editar.php)
    if ($usuario['rol_nivel'] < 50 && $slide['usuario_id'] != $usuario['id']) {
        throw new Exception('No tienes permisos para editar este slide');
    }
    
    // Limpiar la referencia de imagen
    $db->update('slides', [
        'imagen' => null,
        'tipo' => 'texto'
    ], 'id = ?', [$slide_id]);
    
    // Registrar en auditoría
    $auditoria = new AuditoriaHelper();
    $auditoria->registrar(
        'actualizar',
        'slides',
        $slide_id,
        ['imagen' => null, 'tipo' => 'texto'],
        'info',
        'Referencia de imagen inexistente eliminada'
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Referencia de imagen eliminada correctamente'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
