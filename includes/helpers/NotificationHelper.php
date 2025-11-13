<?php
/**
 * Helper para notificaciones en tiempo real
 * Sistema de alertas para presentaciones en vivo
 */

class NotificationHelper {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Enviar notificación a todos los usuarios cuando una presentación va en vivo
     */
    public function notificarPresentacionEnVivo($presentacion_id, $titulo, $presentador_nombre) {
        try {
            // Obtener todos los usuarios activos del grupo
            $grupoHelper = new GrupoHelper();
            $grupo_id = $grupoHelper->getGrupoId();
            
            $usuarios = $this->db->fetchAll(
                "SELECT u.id, u.nombre, u.email 
                 FROM usuarios u 
                 WHERE u.grupo_id = ? AND u.estado = 'activo'",
                [$grupo_id]
            );
            
            foreach ($usuarios as $usuario) {
                // Guardar notificación en BD
                $this->db->insert('notificaciones', [
                    'usuario_id' => $usuario['id'],
                    'tipo' => 'presentacion_en_vivo',
                    'titulo' => 'Presentación en Vivo',
                    'mensaje' => "{$presentador_nombre} está presentando: {$titulo}",
                    'datos_extra' => json_encode([
                        'presentacion_id' => $presentacion_id,
                        'presentador' => $presentador_nombre,
                        'titulo' => $titulo
                    ]),
                    'estado' => 'no_leida',
                    'fecha_creacion' => date('Y-m-d H:i:s')
                ]);
            }
            
            return ['success' => true, 'enviadas' => count($usuarios)];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Obtener notificaciones no leídas de un usuario
     */
    public function obtenerNotificacionesNoLeidas($usuario_id) {
        try {
            return $this->db->fetchAll(
                "SELECT * FROM notificaciones 
                 WHERE usuario_id = ? AND estado = 'no_leida' 
                 ORDER BY fecha_creacion DESC 
                 LIMIT 10",
                [$usuario_id]
            );
        } catch (Exception $e) {
            return [];
        }
    }
    
    /**
     * Marcar notificación como leída
     */
    public function marcarComoLeida($notificacion_id, $usuario_id) {
        try {
            $this->db->update(
                'notificaciones',
                ['estado' => 'leida', 'fecha_lectura' => date('Y-m-d H:i:s')],
                'id = ? AND usuario_id = ?',
                [$notificacion_id, $usuario_id]
            );
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Limpiar notificaciones antiguas (más de 30 días)
     */
    public function limpiarNotificacionesAntiguas() {
        try {
            $this->db->execute(
                "DELETE FROM notificaciones 
                 WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL 30 DAY)"
            );
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
?>
