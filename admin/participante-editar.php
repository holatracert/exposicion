<?php
/**
 * Editar Participante
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

$participante_id = (int) ($_GET['id'] ?? 0);

if (!$participante_id) {
    header('Location: participantes.php');
    exit;
}

$db = Database::getInstance();
$permisosHelper = new PermisosHelper();

// Verificar permisos
if (!$permisosHelper->puedeActualizar('participantes')) {
    header('Location: index.php');
    exit;
}

// Obtener participante
$participante = $db->fetchOne(
    "SELECT p.*, pr.titulo as presentacion_titulo
     FROM participantes p
     LEFT JOIN presentaciones pr ON p.presentacion_id = pr.id
     WHERE p.id = ?",
    [$participante_id]
);

if (!$participante) {
    header('Location: participantes.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitizar($_POST['nombre'] ?? '');
    $email = sanitizar($_POST['email'] ?? '');
    $pais_codigo = sanitizar($_POST['pais_codigo'] ?? '');
    $pais_nombre = sanitizar($_POST['pais_nombre'] ?? '');
    
    if (empty($nombre)) {
        $error = 'El nombre es obligatorio';
    } elseif (empty($email)) {
        $error = 'El email es obligatorio';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email no es válido';
    } else {
        try {
            // Verificar si el email ya existe en otro participante
            $existing = $db->fetchOne(
                "SELECT id FROM participantes WHERE email = ? AND id != ?",
                [$email, $participante_id]
            );
            
            if ($existing) {
                $error = 'Ya existe un participante con ese email';
            } else {
                // Actualizar participante
                $db->update('participantes', [
                    'nombre' => $nombre,
                    'email' => $email,
                    'pais_codigo' => $pais_codigo,
                    'pais_nombre' => $pais_nombre,
                    'fecha_actualizacion' => date('Y-m-d H:i:s')
                ], 'id = ?', [$participante_id]);
                
                $success = 'Participante actualizado correctamente';
                
                // Recargar datos
                $participante = $db->fetchOne(
                    "SELECT p.*, pr.titulo as presentacion_titulo
                     FROM participantes p
                     LEFT JOIN presentaciones pr ON p.presentacion_id = pr.id
                     WHERE p.id = ?",
                    [$participante_id]
                );
            }
        } catch (Exception $e) {
            $error = 'Error al actualizar el participante: ' . $e->getMessage();
            error_log('Error actualizando participante: ' . $e->getMessage());
        }
    }
}

$page_title = 'Editar Participante - ' . $participante['nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css" rel="stylesheet">
    <style>
        .participant-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
        
        .country-flag {
            width: 24px;
            height: 16px;
            margin-right: 8px;
            border-radius: 2px;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini">
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">
                            <i class="fas fa-user-edit"></i> Editar Participante
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
                            <li class="breadcrumb-item"><a href="participantes.php">Participantes</a></li>
                            <li class="breadcrumb-item"><a href="participante-ver.php?id=<?= $participante['id'] ?>">Ver</a></li>
                            <li class="breadcrumb-item active">Editar</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <!-- Header del Participante -->
                <div class="participant-header">
                    <div class="d-flex align-items-center">
                        <div class="mr-3">
                            <i class="fas fa-user fa-3x"></i>
                        </div>
                        <div>
                            <h2 class="mb-1"><?= e($participante['nombre']) ?></h2>
                            <p class="mb-0">
                                <i class="fas fa-presentation"></i> <?= e($participante['presentacion_titulo']) ?>
                            </p>
                            <p class="mb-0">
                                <i class="fas fa-calendar"></i> Registrado: <?= date('d/m/Y H:i:s', strtotime($participante['fecha_registro'])) ?>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-edit"></i> Información del Participante
                                </h3>
                            </div>
                            
                            <form method="POST">
                                <div class="card-body">
                                    <?php if ($error): ?>
                                        <div class="alert alert-danger">
                                            <i class="fas fa-exclamation-triangle"></i> <?= e($error) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($success): ?>
                                        <div class="alert alert-success">
                                            <i class="fas fa-check-circle"></i> <?= e($success) ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="nombre">
                                                    <i class="fas fa-user"></i> Nombre Completo *
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       id="nombre" 
                                                       name="nombre" 
                                                       value="<?= e($participante['nombre']) ?>"
                                                       required>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email">
                                                    <i class="fas fa-envelope"></i> Email *
                                                </label>
                                                <input type="email" 
                                                       class="form-control" 
                                                       id="email" 
                                                       name="email" 
                                                       value="<?= e($participante['email']) ?>"
                                                       required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="pais_codigo">
                                                    <i class="fas fa-flag"></i> Código del País
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       id="pais_codigo" 
                                                       name="pais_codigo" 
                                                       value="<?= e($participante['pais_codigo']) ?>"
                                                       maxlength="2"
                                                       placeholder="Ej: PY, AR, BR">
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="pais_nombre">
                                                    <i class="fas fa-globe"></i> Nombre del País
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       id="pais_nombre" 
                                                       name="pais_nombre" 
                                                       value="<?= e($participante['pais_nombre']) ?>"
                                                       placeholder="Ej: Paraguay, Argentina, Brasil">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>
                                                    <i class="fas fa-network-wired"></i> IP Address
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       value="<?= e($participante['ip_address']) ?>"
                                                       readonly>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>
                                                    <i class="fas fa-clock"></i> Última Actividad
                                                </label>
                                                <input type="text" 
                                                       class="form-control" 
                                                       value="<?= date('d/m/Y H:i:s', strtotime($participante['ultima_actividad'])) ?>"
                                                       readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Guardar Cambios
                                    </button>
                                    
                                    <a href="participante-ver.php?id=<?= $participante['id'] ?>" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Cancelar
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <!-- Información Adicional -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-info-circle"></i> Información Adicional
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="info-item mb-3">
                                    <strong>ID del Participante:</strong><br>
                                    <code><?= $participante['id'] ?></code>
                                </div>
                                
                                <div class="info-item mb-3">
                                    <strong>Presentación:</strong><br>
                                    <a href="presentacion-ver.php?id=<?= $participante['presentacion_id'] ?>" 
                                       class="text-primary">
                                        <?= e($participante['presentacion_titulo']) ?>
                                    </a>
                                </div>
                                
                                <div class="info-item mb-3">
                                    <strong>Estado:</strong><br>
                                    <?php 
                                    $isActive = strtotime($participante['ultima_actividad']) > (time() - 300); // 5 minutos
                                    ?>
                                    <span class="badge <?= $isActive ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $isActive ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                </div>
                                
                                <div class="info-item mb-3">
                                    <strong>Fecha de Registro:</strong><br>
                                    <?= date('d/m/Y H:i:s', strtotime($participante['fecha_registro'])) ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Acciones Rápidas -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-bolt"></i> Acciones Rápidas
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="participante-ver.php?id=<?= $participante['id'] ?>" class="btn btn-info">
                                        <i class="fas fa-eye"></i> Ver Participante
                                    </a>
                                    
                                    <a href="../presentacion.php?id=<?= $participante['presentacion_id'] ?>" class="btn btn-success">
                                        <i class="fas fa-tv"></i> Ver Presentación
                                    </a>
                                    
                                    <a href="participantes.php" class="btn btn-secondary">
                                        <i class="fas fa-list"></i> Lista de Participantes
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    
    <script>
        // Auto-llenar nombre del país cuando se cambie el código
        document.getElementById('pais_codigo').addEventListener('input', function() {
            const codigo = this.value.toUpperCase();
            const nombreInput = document.getElementById('pais_nombre');
            
            if (codigo.length === 2) {
                // Mapeo básico de códigos de país
                const paises = {
                    'PY': 'Paraguay',
                    'AR': 'Argentina',
                    'BR': 'Brasil',
                    'UY': 'Uruguay',
                    'CL': 'Chile',
                    'PE': 'Perú',
                    'BO': 'Bolivia',
                    'EC': 'Ecuador',
                    'CO': 'Colombia',
                    'VE': 'Venezuela',
                    'MX': 'México',
                    'ES': 'España',
                    'US': 'Estados Unidos'
                };
                
                if (paises[codigo]) {
                    nombreInput.value = paises[codigo];
                }
            }
        });
    </script>
</body>
</html>
