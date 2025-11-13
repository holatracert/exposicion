<?php
/**
 * Clase PermisosHelper - Gestión de permisos y roles jerárquicos
 */

class PermisosHelper {
    private $db;
    private $grupoHelper;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->grupoHelper = new GrupoHelper();
    }
    
    /**
     * Obtiene el rol del usuario actual
     */
    public function getRolActual() {
        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }
        
        return $this->db->fetchOne(
            "SELECT r.* FROM roles r
             JOIN usuarios u ON r.id = u.rol_id
             WHERE u.id = ?",
            [$_SESSION['usuario_id']]
        );
    }
    
    /**
     * Obtiene el nivel del rol del usuario
     */
    public function getNivelRol($usuario_id = null) {
        if ($usuario_id === null) {
            $usuario_id = $_SESSION['usuario_id'] ?? null;
        }
        
        if (!$usuario_id) {
            return 0;
        }
        
        $nivel = $this->db->fetchColumn(
            "SELECT r.nivel FROM usuarios u
             JOIN roles r ON u.rol_id = r.id
             WHERE u.id = ?",
            [$usuario_id]
        );
        
        return (int) $nivel;
    }
    
    /**
     * Verifica si el usuario tiene un permiso específico
     */
    public function tienePermiso($permiso, $accion = null) {
        $rol = $this->getRolActual();
        
        if (!$rol) {
            return false;
        }
        
        // Super admin tiene todos los permisos
        if ($rol['nivel'] >= 100) {
            return true;
        }
        
        // Decodificar permisos JSON
        $permisos = json_decode($rol['permisos'], true);
        
        if (!$permisos) {
            return false;
        }
        
        // Verificar permiso específico
        if (isset($permisos['all']) && $permisos['all'] === true) {
            return true;
        }
        
        if ($accion === null) {
            return isset($permisos[$permiso]);
        }
        
        return isset($permisos[$permiso]) && in_array($accion, $permisos[$permiso]);
    }
    
    /**
     * Verifica si el usuario puede realizar una acción CRUD
     */
    public function puedeCrear($recurso) {
        return $this->tienePermiso($recurso, 'create');
    }
    
    public function puedeLeer($recurso) {
        return $this->tienePermiso($recurso, 'read');
    }
    
    public function puedeActualizar($recurso) {
        return $this->tienePermiso($recurso, 'update');
    }
    
    public function puedeEliminar($recurso) {
        return $this->tienePermiso($recurso, 'delete');
    }
    
    /**
     * Verifica si el usuario puede exportar datos
     */
    public function puedeExportar() {
        $grupo = $this->grupoHelper->getGrupoActual();
        return $grupo && $grupo['permite_exportar_datos'] == 1;
    }
    
    /**
     * Verifica si el usuario puede ver reportes avanzados
     */
    public function puedeVerReportesAvanzados() {
        $grupo = $this->grupoHelper->getGrupoActual();
        return $grupo && $grupo['permite_reportes_avanzados'] == 1;
    }
    
    /**
     * Verifica si el usuario tiene nivel superior a otro usuario
     */
    public function tieneNivelSuperior($usuario_id_objetivo) {
        $nivel_actual = $this->getNivelRol();
        $nivel_objetivo = $this->getNivelRol($usuario_id_objetivo);
        
        return $nivel_actual > $nivel_objetivo;
    }
    
    /**
     * Verifica si el usuario puede gestionar a otro usuario
     */
    public function puedeGestionarUsuario($usuario_id_objetivo) {
        // Verificar que pertenezcan al mismo grupo
        $grupo_actual = $this->grupoHelper->getGrupoId();
        $grupo_objetivo = $this->db->fetchColumn(
            "SELECT grupo_id FROM usuarios WHERE id = ?",
            [$usuario_id_objetivo]
        );
        
        if ($grupo_actual != $grupo_objetivo && !$this->grupoHelper->esSuperAdmin()) {
            return false;
        }
        
        // Verificar nivel jerárquico
        return $this->tieneNivelSuperior($usuario_id_objetivo);
    }
    
    /**
     * Obtiene todos los roles disponibles para asignar
     */
    public function getRolesDisponibles() {
        $nivel_actual = $this->getNivelRol();
        
        // Solo puede asignar roles de nivel inferior
        return $this->db->fetchAll(
            "SELECT * FROM roles WHERE nivel < ? ORDER BY nivel DESC",
            [$nivel_actual]
        );
    }
    
    /**
     * Verifica acceso a presentación
     */
    public function puedeAccederPresentacion($presentacion_id) {
        if (!isset($_SESSION['usuario_id'])) {
            return false;
        }
        
        // Obtener grupo de la presentación
        $grupo_presentacion = $this->db->fetchColumn(
            "SELECT grupo_id FROM presentaciones WHERE id = ?",
            [$presentacion_id]
        );
        
        // Verificar acceso al grupo
        return $this->grupoHelper->tieneAccesoGrupo($grupo_presentacion);
    }
    
    /**
     * Verifica si es el propietario de un recurso
     */
    public function esPropietario($tabla, $registro_id) {
        if (!isset($_SESSION['usuario_id'])) {
            return false;
        }
        
        $propietario = $this->db->fetchColumn(
            "SELECT usuario_id FROM `{$tabla}` WHERE id = ?",
            [$registro_id]
        );
        
        return $propietario == $_SESSION['usuario_id'];
    }
    
    /**
     * Verifica permisos completos para CRUD protegido
     */
    public function verificarPermisoCRUD($recurso, $accion, $registro_id = null) {
        // Verificar permiso básico
        if (!$this->tienePermiso($recurso, $accion)) {
            return [
                'permitido' => false,
                'mensaje' => 'No tiene permisos para realizar esta acción'
            ];
        }
        
        // Si es actualización o eliminación, verificar propietario
        if (in_array($accion, ['update', 'delete']) && $registro_id) {
            $tabla_mapa = [
                'presentaciones' => 'presentaciones',
                'evaluaciones' => 'evaluaciones',
                'usuarios' => 'usuarios'
            ];
            
            if (isset($tabla_mapa[$recurso])) {
                $es_propietario = $this->esPropietario($tabla_mapa[$recurso], $registro_id);
                $es_admin = $this->getNivelRol() >= 80;
                
                if (!$es_propietario && !$es_admin) {
                    return [
                        'permitido' => false,
                        'mensaje' => 'Solo puede modificar sus propios recursos'
                    ];
                }
            }
        }
        
        return ['permitido' => true];
    }
    
    /**
     * Middleware para verificar autenticación
     */
    public static function requiereAutenticacion() {
        if (!isset($_SESSION['usuario_id'])) {
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }
    }
    
    /**
     * Middleware para verificar email verificado
     */
    public static function requiereEmailVerificado() {
        self::requiereAutenticacion();
        
        if (REQUIRE_EMAIL_VERIFICATION) {
            $db = Database::getInstance();
            $verificado = $db->fetchColumn(
                "SELECT email_verificado FROM usuarios WHERE id = ?",
                [$_SESSION['usuario_id']]
            );
            
            if (!$verificado) {
                header('Location: ' . APP_URL . '/verificar-email.php');
                exit;
            }
        }
    }
    
    /**
     * Middleware para verificar permiso específico
     */
    public function requierePermiso($permiso, $accion = null) {
        self::requiereAutenticacion();
        
        if (!$this->tienePermiso($permiso, $accion)) {
            header('HTTP/1.1 403 Forbidden');
            die('No tiene permisos para acceder a este recurso');
        }
    }
}

