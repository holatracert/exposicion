<?php
/**
 * Clase MailerHelper - Gestión de envío de correos con PHPMailer
 */

// Cargar PHPMailer solo si existe
$phpmailer_exists = file_exists(ROOT_PATH . '/vendor/phpmailer/phpmailer/src/PHPMailer.php');

if ($phpmailer_exists) {
    require_once ROOT_PATH . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
    require_once ROOT_PATH . '/vendor/phpmailer/phpmailer/src/SMTP.php';
    require_once ROOT_PATH . '/vendor/phpmailer/phpmailer/src/Exception.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailerHelper {
    private $mailer;
    private $db;
    private $phpmailer_disponible;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->phpmailer_disponible = class_exists('PHPMailer\PHPMailer\PHPMailer');
        
        if ($this->phpmailer_disponible) {
            $this->configurarMailer();
        }
    }
    
    /**
     * Configura PHPMailer
     */
    private function configurarMailer() {
        if (!$this->phpmailer_disponible) {
            return;
        }
        
        try {
            $this->mailer = new PHPMailer(true);
            
            // Configuración del servidor
            $this->mailer->isSMTP();
            $this->mailer->Host = SMTP_HOST;
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = SMTP_USERNAME;
            $this->mailer->Password = SMTP_PASSWORD;
            $this->mailer->SMTPSecure = SMTP_ENCRYPTION;
            $this->mailer->Port = SMTP_PORT;
            $this->mailer->CharSet = 'UTF-8';
            
            // Remitente
            $this->mailer->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
            
        } catch (Exception $e) {
            error_log("Error configurando PHPMailer: " . $e->getMessage());
        }
    }
    
    /**
     * Envía un correo genérico
     */
    public function enviar($destinatario, $nombre_destinatario, $asunto, $cuerpo_html, $cuerpo_texto = null) {
        if (!$this->phpmailer_disponible) {
            $this->registrarEnvio($destinatario, $asunto, false, 'PHPMailer no instalado. Ejecute: composer install');
            error_log("PHPMailer no disponible. Para enviar correos, ejecute: composer install");
            return false;
        }
        
        try {
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($destinatario, $nombre_destinatario);
            
            $this->mailer->isHTML(true);
            $this->mailer->Subject = $asunto;
            $this->mailer->Body = $cuerpo_html;
            $this->mailer->AltBody = $cuerpo_texto ?? strip_tags($cuerpo_html);
            
            $resultado = $this->mailer->send();
            
            // Registrar en logs
            $this->registrarEnvio($destinatario, $asunto, $resultado);
            
            return $resultado;
            
        } catch (Exception $e) {
            error_log("Error enviando correo: " . $e->getMessage());
            $this->registrarEnvio($destinatario, $asunto, false, $e->getMessage());
            return false;
        }
    }
    
    /**
     * Envía correo de verificación
     */
    public function enviarVerificacion($usuario_id, $email, $nombre, $token) {
        $url_verificacion = APP_URL . "/verificar.php?token=" . $token;
        
        $asunto = "Verifique su correo electrónico - " . APP_NAME;
        
        $cuerpo = $this->getPlantillaEmail('verificacion', [
            'nombre' => $nombre,
            'url_verificacion' => $url_verificacion,
            'expiracion_horas' => TOKEN_EXPIRATION_HOURS
        ]);
        
        return $this->enviar($email, $nombre, $asunto, $cuerpo);
    }
    
    /**
     * Envía correo de bienvenida
     */
    public function enviarBienvenida($email, $nombre) {
        $asunto = "¡Bienvenido a " . APP_NAME . "!";
        
        $cuerpo = $this->getPlantillaEmail('bienvenida', [
            'nombre' => $nombre,
            'url_plataforma' => APP_URL
        ]);
        
        return $this->enviar($email, $nombre, $asunto, $cuerpo);
    }
    
    /**
     * Envía invitación a presentación
     */
    public function enviarInvitacionPresentacion($email, $nombre, $presentacion) {
        $asunto = "Invitación: " . $presentacion['titulo'];
        
        $url_presentacion = APP_URL . "/presentacion.php?id=" . $presentacion['id'];
        
        $cuerpo = $this->getPlantillaEmail('invitacion_presentacion', [
            'nombre' => $nombre,
            'titulo_presentacion' => $presentacion['titulo'],
            'descripcion' => $presentacion['descripcion'] ?? '',
            'fecha_programada' => $presentacion['fecha_programada'] ? date('d/m/Y H:i', strtotime($presentacion['fecha_programada'])) : 'Por confirmar',
            'url_presentacion' => $url_presentacion
        ]);
        
        return $this->enviar($email, $nombre, $asunto, $cuerpo);
    }
    
    /**
     * Envía recordatorio de presentación
     */
    public function enviarRecordatorio($email, $nombre, $presentacion, $minutos_antes = 15) {
        $asunto = "Recordatorio: " . $presentacion['titulo'] . " comienza en {$minutos_antes} minutos";
        
        $url_presentacion = APP_URL . "/presentacion.php?id=" . $presentacion['id'];
        
        $cuerpo = $this->getPlantillaEmail('recordatorio_presentacion', [
            'nombre' => $nombre,
            'titulo_presentacion' => $presentacion['titulo'],
            'minutos_antes' => $minutos_antes,
            'url_presentacion' => $url_presentacion
        ]);
        
        return $this->enviar($email, $nombre, $asunto, $cuerpo);
    }
    
    /**
     * Envía certificado de participación
     */
    public function enviarCertificado($email, $nombre, $presentacion, $calificacion) {
        $asunto = "Certificado de participación - " . $presentacion['titulo'];
        
        $cuerpo = $this->getPlantillaEmail('certificado', [
            'nombre' => $nombre,
            'titulo_presentacion' => $presentacion['titulo'],
            'fecha_completado' => date('d/m/Y'),
            'calificacion' => $calificacion
        ]);
        
        return $this->enviar($email, $nombre, $asunto, $cuerpo);
    }
    
    /**
     * Envía notificación sobre Tracert System EAS
     */
    public function enviarNotificiaTracert($email, $nombre, $tipo_noticia = 'general') {
        $asunto = "Noticias de Tracert System EAS";
        
        $cuerpo = $this->getPlantillaEmail('noticia_tracert', [
            'nombre' => $nombre,
            'tipo' => $tipo_noticia
        ]);
        
        return $this->enviar($email, $nombre, $asunto, $cuerpo);
    }
    
    /**
     * Obtiene plantilla de email
     */
    private function getPlantillaEmail($tipo, $datos) {
        $plantillas = [
            'verificacion' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
                    <div style="background-color: #ffffff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <div style="text-align: center; margin-bottom: 30px;">
                            <h1 style="color: #3498db; margin: 0;">Tracert System EAS</h1>
                            <p style="color: #7f8c8d; margin: 10px 0 0 0;">Sistema de Ponencias y Exposiciones</p>
                        </div>
                        
                        <h2 style="color: #2c3e50;">¡Hola, {nombre}!</h2>
                        
                        <p style="color: #34495e; line-height: 1.6;">
                            Gracias por registrarte en nuestro sistema. Para completar tu registro, por favor verifica tu correo electrónico haciendo clic en el siguiente botón:
                        </p>
                        
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{url_verificacion}" style="background-color: #3498db; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">
                                Verificar Correo Electrónico
                            </a>
                        </div>
                        
                        <p style="color: #7f8c8d; font-size: 14px;">
                            Este enlace expirará en {expiracion_horas} horas. Si no solicitaste este registro, puedes ignorar este correo.
                        </p>
                        
                        <hr style="border: none; border-top: 1px solid #ecf0f1; margin: 30px 0;">
                        
                        <p style="color: #95a5a6; font-size: 12px; text-align: center;">
                            © ' . date('Y') . ' Tracert System EAS. Todos los derechos reservados.
                        </p>
                    </div>
                </div>
            ',
            
            'bienvenida' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
                    <div style="background-color: #ffffff; padding: 30px; border-radius: 10px;">
                        <h1 style="color: #27ae60; text-align: center;">¡Bienvenido, {nombre}!</h1>
                        
                        <p style="color: #34495e; line-height: 1.6;">
                            Tu correo ha sido verificado exitosamente. Ahora puedes acceder a todas las funcionalidades de nuestra plataforma.
                        </p>
                        
                        <div style="background-color: #ecf0f1; padding: 20px; border-radius: 5px; margin: 20px 0;">
                            <h3 style="color: #2c3e50; margin-top: 0;">¿Qué puedes hacer?</h3>
                            <ul style="color: #34495e; line-height: 1.8;">
                                <li>Participar en presentaciones en tiempo real</li>
                                <li>Responder evaluaciones y medir tu progreso</li>
                                <li>Interactuar con presentadores y otros participantes</li>
                                <li>Recibir certificados de participación</li>
                            </ul>
                        </div>
                        
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{url_plataforma}" style="background-color: #27ae60; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; display: inline-block;">
                                Acceder a la Plataforma
                            </a>
                        </div>
                        
                        <p style="color: #7f8c8d; font-size: 14px; text-align: center;">
                            Tracert System EAS - Innovación en presentaciones
                        </p>
                    </div>
                </div>
            ',
            
            'invitacion_presentacion' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
                    <div style="background-color: #ffffff; padding: 30px; border-radius: 10px;">
                        <h2 style="color: #2c3e50;">¡Hola, {nombre}!</h2>
                        
                        <p style="color: #34495e; line-height: 1.6;">
                            Has sido invitado a participar en la siguiente presentación:
                        </p>
                        
                        <div style="background-color: #3498db; color: #ffffff; padding: 20px; border-radius: 5px; margin: 20px 0;">
                            <h3 style="margin: 0 0 10px 0;">{titulo_presentacion}</h3>
                            <p style="margin: 0; opacity: 0.9;">{descripcion}</p>
                            <p style="margin: 15px 0 0 0; font-weight: bold;">📅 Fecha: {fecha_programada}</p>
                        </div>
                        
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{url_presentacion}" style="background-color: #e74c3c; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 5px; display: inline-block;">
                                Unirse a la Presentación
                            </a>
                        </div>
                        
                        <p style="color: #95a5a6; font-size: 12px; text-align: center;">
                            Tracert System EAS
                        </p>
                    </div>
                </div>
            ',
            
            'recordatorio_presentacion' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #fff3cd;">
                    <div style="background-color: #ffffff; padding: 30px; border-radius: 10px; border: 2px solid #ffc107;">
                        <h2 style="color: #856404;">⏰ Recordatorio - {titulo_presentacion}</h2>
                        
                        <p style="color: #34495e; font-size: 18px; line-height: 1.6;">
                            <strong>{nombre}</strong>, la presentación comienza en <strong>{minutos_antes} minutos</strong>.
                        </p>
                        
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{url_presentacion}" style="background-color: #ffc107; color: #000000; padding: 15px 40px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">
                                Unirse Ahora
                            </a>
                        </div>
                    </div>
                </div>
            ',
            
            'certificado' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #ffffff; padding: 40px; border-radius: 10px; text-align: center;">
                        <h1 style="margin: 0 0 10px 0;">🎓 ¡Felicitaciones!</h1>
                        <h2 style="margin: 0;">{nombre}</h2>
                        
                        <p style="margin: 30px 0; font-size: 18px;">
                            Has completado exitosamente:
                        </p>
                        
                        <h3 style="margin: 20px 0; font-size: 24px;">{titulo_presentacion}</h3>
                        
                        <div style="background-color: rgba(255,255,255,0.2); padding: 20px; border-radius: 5px; margin: 30px 0;">
                            <p style="margin: 0; font-size: 16px;">Calificación Final</p>
                            <p style="margin: 10px 0 0 0; font-size: 36px; font-weight: bold;">{calificacion}%</p>
                        </div>
                        
                        <p style="font-size: 14px; opacity: 0.9;">
                            Fecha de completado: {fecha_completado}
                        </p>
                        
                        <p style="margin-top: 30px; font-size: 12px;">
                            Tracert System EAS - Sistema de Ponencias y Exposiciones
                        </p>
                    </div>
                </div>
            ',
            
            'noticia_tracert' => '
                <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5;">
                    <div style="background-color: #ffffff; padding: 30px; border-radius: 10px;">
                        <h2 style="color: #2c3e50;">Noticias de Tracert System EAS</h2>
                        
                        <p style="color: #34495e; line-height: 1.6;">
                            Hola {nombre},
                        </p>
                        
                        <p style="color: #34495e; line-height: 1.6;">
                            En Tracert System EAS estamos comprometidos con la innovación y la excelencia en sistemas de gestión y presentaciones.
                        </p>
                        
                        <div style="background-color: #ecf0f1; padding: 20px; border-radius: 5px; margin: 20px 0;">
                            <h3 style="color: #3498db; margin-top: 0;">Lo último en nuestra plataforma:</h3>
                            <ul style="color: #34495e; line-height: 1.8;">
                                <li>Nuevas funcionalidades de presentaciones en tiempo real</li>
                                <li>Sistema mejorado de evaluaciones y progreso</li>
                                <li>Reportes y estadísticas avanzadas</li>
                                <li>Integración con múltiples dispositivos</li>
                            </ul>
                        </div>
                        
                        <p style="color: #7f8c8d; font-size: 14px; text-align: center; margin-top: 30px;">
                            © ' . date('Y') . ' Tracert System EAS. Innovando en tecnología.
                        </p>
                    </div>
                </div>
            '
        ];
        
        $plantilla = $plantillas[$tipo] ?? $plantillas['noticia_tracert'];
        
        // Reemplazar variables
        foreach ($datos as $key => $value) {
            $plantilla = str_replace('{' . $key . '}', $value, $plantilla);
        }
        
        return $plantilla;
    }
    
    /**
     * Registra el envío de correo
     */
    private function registrarEnvio($destinatario, $asunto, $exitoso, $error = null) {
        $logFile = LOGS_PATH . '/emails.log';
        $timestamp = date('Y-m-d H:i:s');
        $estado = $exitoso ? 'ENVIADO' : 'ERROR';
        $logMessage = "[{$timestamp}] {$estado} | Para: {$destinatario} | Asunto: {$asunto}";
        
        if ($error) {
            $logMessage .= " | Error: {$error}";
        }
        
        $logMessage .= "\n";
        error_log($logMessage, 3, $logFile);
    }
}

