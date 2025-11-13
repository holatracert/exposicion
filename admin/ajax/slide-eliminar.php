<?php
/**
 * AJAX - Eliminar slide - SOLUCIÓN DEFINITIVA
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json');

// Verificar autenticación
if (!estaAutenticado()) {
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

$usuario = usuarioActual();
$slide_id = (int) ($_POST['id'] ?? 0);

if (!$slide_id) {
    echo json_encode(['success' => false, 'message' => 'ID de slide no válido']);
    exit;
}

try {
    $db = Database::getInstance();
    $grupoHelper = new GrupoHelper();
    $grupo_id = $grupoHelper->getGrupoId();

    // Obtener slide con verificación de permisos
    $slide = $db->fetchOne(
        "SELECT s.*, p.grupo_id, p.usuario_id
         FROM slides s
         JOIN presentaciones p ON s.presentacion_id = p.id
         WHERE s.id = ? AND p.grupo_id = ?",
        [$slide_id, $grupo_id]
    );
    
    if (!$slide) {
        echo json_encode(['success' => false, 'message' => 'Slide no encontrado']);
        exit;
    }
    
    // Verificar permisos
    if ($usuario['rol_nivel'] < 50 && $slide['usuario_id'] != $usuario['id']) {
        echo json_encode(['success' => false, 'message' => 'Sin permisos para eliminar este slide']);
        exit;
    }
    
    $db->beginTransaction();
    
    // Eliminar archivos físicos
    $archivos_eliminados = [];
    
    if ($slide['imagen']) {
        $imagen_path = UPLOADS_PATH . '/' . $slide['imagen'];
        if (file_exists($imagen_path)) {
            if (@unlink($imagen_path)) {
                $archivos_eliminados[] = 'imagen';
            }
        }
    }
    
    if ($slide['audio']) {
        $audio_path = UPLOADS_PATH . '/' . $slide['audio'];
        if (file_exists($audio_path)) {
            if (@unlink($audio_path)) {
                $archivos_eliminados[] = 'audio';
            }
        }
    }
    
    // Eliminar slide de la base de datos
    $db->delete('slides', 'id = ?', [$slide_id]);
    
    // Actualizar orden de slides restantes
    $db->execute(
        "UPDATE slides 
         SET orden = orden - 1 
         WHERE presentacion_id = ? AND orden > ?",
        [$slide['presentacion_id'], $slide['orden']]
    );
    
    $db->commit();
    
    // Registrar en auditoría
    try {
        $auditoriaHelper = new AuditoriaHelper();
        $auditoriaHelper->registrarEliminacion('slides', $slide_id, [
            'presentacion_id' => $slide['presentacion_id'],
            'titulo' => $slide['titulo']
        ]);
    } catch (Exception $e) {
        // No fallar si hay error en auditoría
        error_log('Error en auditoría: ' . $e->getMessage());
    }
    
    $mensaje = 'Slide eliminado correctamente';
    if (!empty($archivos_eliminados)) {
        $mensaje .= '. Archivos eliminados: ' . implode(', ', $archivos_eliminados);
    }
    
    echo json_encode(['success' => true, 'message' => $mensaje]);
    
} catch (Exception $e) {
    if (isset($db) && $db->getConnection()->inTransaction()) {
        $db->rollback();
    }
    echo json_encode(['success' => false, 'message' => 'Error al eliminar slide: ' . $e->getMessage()]);
}
?>