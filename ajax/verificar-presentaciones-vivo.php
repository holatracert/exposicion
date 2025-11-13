<?php
/**
 * Verificar presentaciones en vivo para notificaciones
 */

require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance();
    $grupoHelper = new GrupoHelper();
    $grupo_id = $grupoHelper->getGrupoId();
    
    // Obtener presentaciones en vivo
    $presentaciones_vivo = $db->fetchAll(
        "SELECT p.id, p.titulo, p.descripcion, u.nombre as presentador_nombre,
                COUNT(pa.id) as participantes_conectados
         FROM presentaciones p
         LEFT JOIN usuarios u ON p.usuario_id = u.id
         LEFT JOIN participantes pa ON p.id = pa.presentacion_id 
            AND pa.ultima_actividad > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
         WHERE p.grupo_id = ? AND p.estado = 'en_vivo'
         GROUP BY p.id, p.titulo, p.descripcion, u.nombre
         ORDER BY p.fecha_actualizacion DESC",
        [$grupo_id]
    );
    
    echo json_encode([
        'success' => true,
        'presentaciones_vivo' => $presentaciones_vivo,
        'total' => count($presentaciones_vivo)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
