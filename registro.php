<?php
/**
 * Página de registro de usuarios
 */

require_once 'includes/init.php';

// Si ya está autenticado, redirigir
if (estaAutenticado()) {
    redirect(APP_URL . '/admin/index.php');
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $apellido = sanitizar($_POST['apellido'] ?? '');
    $email = sanitizar($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    // Validar CSRF
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    }
    // Validar campos
    elseif (empty($nombre) || empty($email) || empty($password)) {
        $error = 'Por favor, complete todos los campos obligatorios';
    }
    // Validar email
    elseif (!esEmailValido($email)) {
        $error = 'El correo electrónico no es válido';
    }
    // Validar contraseña
    elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    }
    // Confirmar contraseña
    elseif ($password !== $password_confirm) {
        $error = 'Las contraseñas no coinciden';
    }
    else {
        $db = Database::getInstance();
        $auditoriaHelper = new AuditoriaHelper();
        $mailerHelper = new MailerHelper();
        $geolocationHelper = new GeolocationHelper();
        $grupoHelper = new GrupoHelper();
        
        try {
            // Verificar si el email ya existe
            $existe = $db->exists('usuarios', 'email = ?', [$email]);
            
            if ($existe) {
                $error = 'El correo electrónico ya está registrado';
            } else {
                $db->beginTransaction();
                
                // Obtener información de geolocalización
                $geo_info = $geolocationHelper->getInfoPais();
                
                // Obtener rol de participante por defecto
                $rol_participante = $db->fetchOne("SELECT id FROM roles WHERE nombre = 'Participante' LIMIT 1");
                
                // Crear grupo personal (cada usuario empieza con su propio grupo)
                $resultado_grupo = $grupoHelper->crearGrupo([
                    'nombre' => 'Organización de ' . $nombre,
                    'descripcion' => 'Grupo personal'
                ]);
                
                if (!$resultado_grupo['success']) {
                    throw new Exception('Error al crear el grupo');
                }
                
                // Generar token de verificación
                $token = generarToken();
                $token_expira = date('Y-m-d H:i:s', strtotime('+' . TOKEN_EXPIRATION_HOURS . ' hours'));
                
                // Crear usuario
                $usuario_id = $db->insert('usuarios', [
                    'grupo_id' => $resultado_grupo['grupo_id'],
                    'rol_id' => $rol_participante['id'],
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'email' => $email,
                    'password' => hashPassword($password),
                    'pais_codigo' => $geo_info['pais_codigo'] ?? 'PY',
                    'pais_nombre' => $geo_info['pais_nombre'] ?? 'Paraguay',
                    'timezone' => $geo_info['timezone'] ?? 'America/Asuncion',
                    'email_verificado' => REQUIRE_EMAIL_VERIFICATION ? 0 : 1,
                    'token_verificacion' => $token,
                    'token_expira' => $token_expira,
                    'activo' => 1,
                    'recibe_notificaciones' => 1
                ]);
                
                // Registrar en auditoría
                $auditoriaHelper->registrarCreacion('usuarios', $usuario_id, [
                    'nombre' => $nombre,
                    'email' => $email
                ]);
                
                // Enviar correo de verificación
                if (REQUIRE_EMAIL_VERIFICATION) {
                    $mailerHelper->enviarVerificacion($usuario_id, $email, $nombre, $token);
                } else {
                    // Enviar correo de bienvenida
                    $mailerHelper->enviarBienvenida($email, $nombre);
                }
                
                // Enviar noticia sobre Tracert System
                $mailerHelper->enviarNotificiaTracert($email, $nombre, 'bienvenida');
                
                $db->commit();
                $success = true;
                
            }
        } catch (Exception $e) {
            $db->rollback();
            $error = 'Error al registrar usuario: ' . $e->getMessage();
            $auditoriaHelper->registrarError('Error en registro: ' . $e->getMessage());
        }
    }
}

$page_title = 'Registro';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - <?= APP_NAME ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }
        
        .register-container {
            max-width: 550px;
            width: 100%;
            padding: 20px;
        }
        
        .register-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .register-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .register-header h1 {
            font-size: 24px;
            margin: 0;
            font-weight: 600;
        }
        
        .register-body {
            padding: 40px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            border-radius: 8px;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .password-strength {
            height: 5px;
            border-radius: 3px;
            transition: all 0.3s;
        }
        
        .success-icon {
            font-size: 64px;
            color: #28a745;
            animation: bounce 1s;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-20px); }
            60% { transform: translateY(-10px); }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 50px; margin-bottom: 15px;">
                <h1>Crear Cuenta</h1>
            </div>
            
            <div class="register-body">
                <?php if ($success): ?>
                    <div class="text-center">
                        <i class="fas fa-check-circle success-icon"></i>
                        <h3 class="mt-3 mb-3">¡Registro Exitoso!</h3>
                        
                        <?php if (REQUIRE_EMAIL_VERIFICATION): ?>
                            <p class="text-muted">
                                Hemos enviado un correo de verificación a <strong><?= e($email) ?></strong>.
                                Por favor, revisa tu bandeja de entrada y haz clic en el enlace de verificación.
                            </p>
                            <a href="verificar-email.php?email=<?= urlencode($email) ?>" class="btn btn-primary">
                                <i class="fas fa-envelope"></i> Ir a Verificación
                            </a>
                        <?php else: ?>
                            <p class="text-muted">
                                Tu cuenta ha sido creada exitosamente. Ya puedes iniciar sesión.
                            </p>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                
                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle"></i> <?= e($error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="formRegistro">
                        <?= csrfField() ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="nombre" class="form-control" 
                                       value="<?= e($_POST['nombre'] ?? '') ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Apellido</label>
                                <input type="text" name="apellido" class="form-control" 
                                       value="<?= e($_POST['apellido'] ?? '') ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Correo Electrónico <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" 
                                   placeholder="tu@email.com"
                                   value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Contraseña <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="password" class="form-control" 
                                   placeholder="Mínimo 6 caracteres" required>
                            <div class="password-strength mt-2" id="passwordStrength"></div>
                            <small class="text-muted" id="strengthText"></small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirmar Contraseña <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirm" id="password_confirm" class="form-control" required>
                            <small class="text-muted" id="matchText"></small>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="aceptar" required>
                            <label class="form-check-label" for="aceptar">
                                Acepto los <a href="#" target="_blank">términos y condiciones</a> y 
                                la <a href="#" target="_blank">política de privacidad</a>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-register">
                            <i class="fas fa-user-plus"></i> Registrarse
                        </button>
                    </form>
                    
                    <div class="text-center mt-3">
                        ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
                    </div>
                    
                <?php endif; ?>
            </div>
        </div>
        
        <div class="text-center mt-3">
            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 25px; margin-bottom: 10px;">
            <p class="text-white">
                <small>&copy; <?= date('Y') ?> Tracert System EAS. Todos los derechos reservados.</small>
            </p>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validar fortaleza de contraseña
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let text = '';
            let color = '';
            
            if (password.length >= 6) strength++;
            if (password.length >= 10) strength++;
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^a-zA-Z\d]/.test(password)) strength++;
            
            switch (strength) {
                case 0:
                case 1:
                    text = 'Muy débil';
                    color = '#dc3545';
                    break;
                case 2:
                    text = 'Débil';
                    color = '#ffc107';
                    break;
                case 3:
                    text = 'Media';
                    color = '#17a2b8';
                    break;
                case 4:
                    text = 'Fuerte';
                    color = '#28a745';
                    break;
                case 5:
                    text = 'Muy fuerte';
                    color = '#007bff';
                    break;
            }
            
            strengthBar.style.width = (strength * 20) + '%';
            strengthBar.style.backgroundColor = color;
            strengthText.textContent = text;
            strengthText.style.color = color;
        });
        
        // Validar que las contraseñas coincidan
        document.getElementById('password_confirm').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            const matchText = document.getElementById('matchText');
            
            if (confirm.length > 0) {
                if (password === confirm) {
                    matchText.textContent = '✓ Las contraseñas coinciden';
                    matchText.style.color = '#28a745';
                } else {
                    matchText.textContent = '✗ Las contraseñas no coinciden';
                    matchText.style.color = '#dc3545';
                }
            } else {
                matchText.textContent = '';
            }
        });
    </script>
</body>
</html>

