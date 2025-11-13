<?php
/**
 * Gestión de Perfil de Usuario
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$usuario = usuarioActual();
$page_title = 'Mi Perfil';
$current_page = 'perfil';

$db = Database::getInstance();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $password_actual = $_POST['password_actual'] ?? '';
        $password_nueva = $_POST['password_nueva'] ?? '';
        $password_confirmar = $_POST['password_confirmar'] ?? '';
        
        // Validaciones
        if (empty($nombre)) {
            throw new Exception('El nombre es obligatorio');
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('El email es obligatorio y debe ser válido');
        }
        
        // Verificar si el email ya existe en otro usuario
        if ($email !== $usuario['email']) {
            $existe = $db->fetchOne("SELECT id FROM usuarios WHERE email = ? AND id != ?", [$email, $usuario['id']]);
            if ($existe) {
                throw new Exception('El email ya está registrado por otro usuario');
            }
        }
        
        // Si se está cambiando la contraseña
        if (!empty($password_nueva)) {
            if (empty($password_actual)) {
                throw new Exception('La contraseña actual es obligatoria para cambiar la contraseña');
            }
            
            if (!password_verify($password_actual, $usuario['password'])) {
                throw new Exception('La contraseña actual es incorrecta');
            }
            
            if (strlen($password_nueva) < 8) {
                throw new Exception('La nueva contraseña debe tener al menos 8 caracteres');
            }
            
            if ($password_nueva !== $password_confirmar) {
                throw new Exception('Las contraseñas nuevas no coinciden');
            }
            
            $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
        }
        
        // Actualizar usuario
        $sql = "UPDATE usuarios SET 
                nombre = ?, 
                apellido = ?, 
                email = ?, 
                telefono = ?";
        
        $params = [$nombre, $apellido, $email, $telefono];
        
        if (!empty($password_nueva)) {
            $sql .= ", password = ?, email_verificado = 0";
            $params[] = $password_hash;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $usuario['id'];
        
        $db->query($sql, $params);
        
        // Si cambió el email, enviar verificación
        if ($email !== $usuario['email']) {
            // Generar nuevo token de verificación
            $token = bin2hex(random_bytes(32));
            $db->query("UPDATE usuarios SET token_verificacion = ? WHERE id = ?", [$token, $usuario['id']]);
            
            // Enviar email de verificación
            $mailer = new MailerHelper();
            $mailer->enviarVerificacionEmail($email, $nombre, $token);
            
            flash('success', 'Perfil actualizado. Se ha enviado un nuevo email de verificación.', 'success');
        } else {
            flash('success', 'Perfil actualizado correctamente', 'success');
        }
        
        // Registrar en auditoría
        $auditoria = new AuditoriaHelper();
        $auditoria->registrar('actualizar', 'usuarios', $usuario['id'], [
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
            'telefono' => $telefono
        ], 'info', 'Usuario actualizó su perfil');
        
        // Recargar datos del usuario
        redirect(APP_URL . '/admin/perfil.php');
        
    } catch (Exception $e) {
        flash('error', $e->getMessage(), 'danger');
    }
}

// Obtener datos actualizados del usuario
$usuario = $db->fetchOne("SELECT * FROM usuarios WHERE id = ?", [$usuario['id']]);

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-user"></i> Mi Perfil</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Mi Perfil</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <div class="row">
                    <!-- Información del Perfil -->
                    <div class="col-md-4">
                        <div class="card card-primary card-outline">
                            <div class="card-body box-profile">
                                <div class="text-center">
                                    <img class="profile-user-img img-fluid img-circle" 
                                         src="<?= $usuario['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($usuario['nombre']) ?>" 
                                         alt="Avatar del usuario">
                                </div>

                                <h3 class="profile-username text-center"><?= e($usuario['nombre'] . ' ' . ($usuario['apellido'] ?? '')) ?></h3>

                                <p class="text-muted text-center"><?= e($usuario['rol_nombre']) ?></p>

                                <ul class="list-group list-group-unbordered mb-3">
                                    <li class="list-group-item">
                                        <b>Email</b> <a class="float-right"><?= e($usuario['email']) ?></a>
                                    </li>
                                    <li class="list-group-item">
                                        <b>Teléfono</b> <a class="float-right"><?= e($usuario['telefono'] ?? 'No especificado') ?></a>
                                    </li>
                                    <li class="list-group-item">
                                        <b>Estado</b> 
                                        <span class="float-right">
                                            <?php if ($usuario['email_verificado']): ?>
                                                <span class="badge badge-success">Verificado</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Sin verificar</span>
                                            <?php endif; ?>
                                        </span>
                                    </li>
                                    <li class="list-group-item">
                                        <b>Última conexión</b> 
                                        <a class="float-right">
                                            <?= $usuario['ultimo_acceso'] ? formatearFecha($usuario['ultimo_acceso'], 'd/m/Y H:i') : 'Nunca' ?>
                                        </a>
                                    </li>
                                </ul>

                                <?php if (!$usuario['email_verificado']): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Email sin verificar</strong><br>
                                    Tu email no ha sido verificado. 
                                    <a href="<?= APP_URL ?>/reenviar-verificacion.php" class="alert-link">Reenviar verificación</a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario de Edición -->
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Editar Información</h3>
                            </div>
                            <form method="POST">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="nombre">Nombre *</label>
                                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                                       value="<?= e($usuario['nombre']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="apellido">Apellido</label>
                                                <input type="text" class="form-control" id="apellido" name="apellido" 
                                                       value="<?= e($usuario['apellido'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email">Email *</label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?= e($usuario['email']) ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="telefono">Teléfono</label>
                                                <input type="tel" class="form-control" id="telefono" name="telefono" 
                                                       value="<?= e($usuario['telefono'] ?? '') ?>">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <hr>
                                    <h5>Cambiar Contraseña</h5>
                                    <p class="text-muted">Deja en blanco si no quieres cambiar la contraseña</p>
                                    
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="password_actual">Contraseña Actual</label>
                                                <input type="password" class="form-control" id="password_actual" name="password_actual">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="password_nueva">Nueva Contraseña</label>
                                                <input type="password" class="form-control" id="password_nueva" name="password_nueva" 
                                                       minlength="8">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="password_confirmar">Confirmar Contraseña</label>
                                                <input type="password" class="form-control" id="password_confirmar" name="password_confirmar" 
                                                       minlength="8">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Guardar Cambios
                                    </button>
                                    <a href="<?= APP_URL ?>/admin/index.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left"></i> Volver
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Actividad Reciente -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Actividad Reciente</h3>
                            </div>
                            <div class="card-body">
                                <?php
                                $auditoria = new AuditoriaHelper();
                                $actividad = $auditoria->getLogs([
                                    'usuario_id' => $usuario['id'],
                                    'limit' => 10
                                ]);
                                ?>
                                
                                <?php if (count($actividad) > 0): ?>
                                    <div class="timeline">
                                        <?php foreach ($actividad as $log): ?>
                                        <div class="time-label">
                                            <span class="bg-primary">
                                                <?= formatearFecha($log['created_at'], 'd/m/Y') ?>
                                            </span>
                                        </div>
                                        
                                        <div>
                                            <i class="fas fa-<?= $log['accion'] === 'login_exitoso' ? 'sign-in-alt' : 'edit' ?> bg-blue"></i>
                                            <div class="timeline-item">
                                                <span class="time">
                                                    <i class="fas fa-clock"></i> 
                                                    <?= formatearFecha($log['created_at'], 'H:i:s') ?>
                                                </span>
                                                <h3 class="timeline-header">
                                                    <?= e(str_replace('_', ' ', ucfirst($log['accion']))) ?>
                                                </h3>
                                                <div class="timeline-body">
                                                    <?= e($log['descripcion']) ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted text-center">No hay actividad reciente</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
            </div>
        </section>

<?php
$extra_js = "
<script>
    // Validación de contraseñas
    document.getElementById('password_nueva').addEventListener('input', function() {
        const password = this.value;
        const confirmar = document.getElementById('password_confirmar');
        
        if (password && confirmar.value) {
            if (password !== confirmar.value) {
                confirmar.setCustomValidity('Las contraseñas no coinciden');
            } else {
                confirmar.setCustomValidity('');
            }
        }
    });
    
    document.getElementById('password_confirmar').addEventListener('input', function() {
        const password = document.getElementById('password_nueva').value;
        const confirmar = this.value;
        
        if (password && confirmar) {
            if (password !== confirmar) {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        }
    });
</script>
";

include 'includes/footer.php';
?>
