<?php
/**
 * Crear nueva presentación
 */

define('ADMIN_AREA', true);
require_once __DIR__ . '/../includes/init.php';

PermisosHelper::requiereEmailVerificado();

$permisosHelper = new PermisosHelper();
$permisosHelper->requierePermiso('presentaciones', 'create');

$page_title = 'Nueva Presentación';
$current_page = 'presentacion-crear';

$db = Database::getInstance();
$grupoHelper = new GrupoHelper();
$auditoriaHelper = new AuditoriaHelper();
$grupo_id = $grupoHelper->getGrupoId();

// Verificar límites
$limite = $grupoHelper->verificarLimite('presentaciones');
if (!$limite['permitido']) {
    flash('error', $limite['mensaje'], 'danger');
    redirect(APP_URL . '/admin/presentaciones.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validarCSRF($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } else {
        $titulo = sanitizar($_POST['titulo'] ?? '');
        $descripcion = $_POST['descripcion'] ?? '';
        $fecha_programada = $_POST['fecha_programada'] ?? null;
        $duracion_estimada = (int) ($_POST['duracion_estimada_minutos'] ?? 60);
        $permite_preguntas = isset($_POST['permite_preguntas']) ? 1 : 0;
        $permite_chat = isset($_POST['permite_chat']) ? 1 : 0;
        
        if (empty($titulo)) {
            $error = 'El título es obligatorio';
        } else {
            try {
                $presentacion_id = $db->insert('presentaciones', [
                    'grupo_id' => $grupo_id,
                    'usuario_id' => $_SESSION['usuario_id'],
                    'titulo' => $titulo,
                    'descripcion' => $descripcion,
                    'estado' => 'borrador',
                    'fecha_programada' => $fecha_programada ?: null,
                    'duracion_estimada_minutos' => $duracion_estimada,
                    'permite_preguntas' => $permite_preguntas,
                    'permite_chat' => $permite_chat
                ]);
                
                $auditoriaHelper->registrarCreacion('presentaciones', $presentacion_id, [
                    'titulo' => $titulo,
                    'grupo_id' => $grupo_id
                ]);
                
                flash('success', 'Presentación creada correctamente. Ahora puedes agregar slides.', 'success');
                redirect(APP_URL . '/admin/presentacion-editar.php?id=' . $presentacion_id);
                
            } catch (Exception $e) {
                $error = 'Error al crear la presentación: ' . $e->getMessage();
                $auditoriaHelper->registrarError($error);
            }
        }
    }
}

include 'includes/header.php';
?>

        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-plus"></i> Nueva Presentación</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="presentaciones.php">Presentaciones</a></li>
                            <li class="breadcrumb-item active">Nueva</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <i class="icon fas fa-exclamation-triangle"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Datos de la Presentación</h3>
                    </div>
                    <form method="POST" action="">
                        <div class="card-body">
                            <?= csrfField() ?>
                            
                            <div class="form-group">
                                <label for="titulo">Título <span class="text-danger">*</span></label>
                                <input type="text" name="titulo" id="titulo" class="form-control" 
                                       placeholder="Ej: Introducción a PHP" 
                                       value="<?= e($_POST['titulo'] ?? '') ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="descripcion">Descripción</label>
                                <textarea name="descripcion" id="descripcion" class="form-control" 
                                          rows="4" placeholder="Describe de qué trata la presentación..."><?= e($_POST['descripcion'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="fecha_programada">Fecha Programada</label>
                                        <input type="datetime-local" name="fecha_programada" id="fecha_programada" 
                                               class="form-control" value="<?= e($_POST['fecha_programada'] ?? '') ?>">
                                        <small class="form-text text-muted">Opcional: ¿Cuándo se realizará?</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="duracion_estimada_minutos">Duración Estimada (minutos)</label>
                                        <input type="number" name="duracion_estimada_minutos" id="duracion_estimada_minutos" 
                                               class="form-control" value="<?= e($_POST['duracion_estimada_minutos'] ?? '60') ?>" min="5">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" 
                                                   id="permite_preguntas" name="permite_preguntas" 
                                                   <?= isset($_POST['permite_preguntas']) ? 'checked' : 'checked' ?>>
                                            <label class="custom-control-label" for="permite_preguntas">
                                                Permitir preguntas de participantes
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" 
                                                   id="permite_chat" name="permite_chat" 
                                                   <?= isset($_POST['permite_chat']) ? 'checked' : 'checked' ?>>
                                            <label class="custom-control-label" for="permite_chat">
                                                Habilitar chat en vivo
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="icon fas fa-info-circle"></i>
                                <strong>Nota:</strong> Después de crear la presentación, podrás agregar slides, 
                                evaluaciones y configurar más opciones.
                            </div>
                        </div>
                        
                        <div class="card-footer">
                            <button type="submit" class="btn btn-gradient">
                                <i class="fas fa-save"></i> Crear Presentación
                            </button>
                            <a href="presentaciones.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Info del plan -->
                <div class="card">
                    <div class="card-header bg-info">
                        <h3 class="card-title">Información de tu Plan</h3>
                    </div>
                    <div class="card-body">
                        <p>
                            <strong>Presentaciones:</strong> 
                            <?= $limite['usado'] ?> de <?= $limite['maximo'] == -1 ? 'ilimitadas' : $limite['maximo'] ?>
                        </p>
                        <div class="progress mb-2">
                            <div class="progress-bar bg-<?= getPorcentajeColor($limite['porcentaje'] ?? 0) ?>" 
                                 style="width: <?= min($limite['porcentaje'] ?? 0, 100) ?>%">
                                <?= number_format($limite['porcentaje'] ?? 0, 0) ?>%
                            </div>
                        </div>
                        <?php if ($limite['porcentaje'] > 80): ?>
                        <small class="text-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            Te estás acercando al límite. <a href="planes.php">Ver planes disponibles</a>
                        </small>
                        <?php endif; ?>
                    </div>
                </div>
                
            </div>
        </section>

<?php
include 'includes/footer.php';
?>

