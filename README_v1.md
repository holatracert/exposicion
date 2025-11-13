# Sistema de Ponencias y Exposiciones - Tracert System EAS

**Versión:** 1.0.0  
**Fecha:** <?= date('d/m/Y') ?>  
**Desarrollado por:** Tracert System EAS

## 📋 Descripción

Sistema innovador de ponencias y exposiciones que permite crear presentaciones interactivas en tiempo real con características avanzadas como:

- ✅ Presentaciones en tiempo real con sincronización entre presentador y participantes
- ✅ Pantalla dividida (presentador + contenido)
- ✅ Audio narrado por cada slide con reproducción automática
- ✅ Sistema de evaluaciones por lección con selección múltiple y texto libre
- ✅ Seguimiento de progreso individual para cada participante
- ✅ Dashboard con estadísticas, reportes y análisis avanzados
- ✅ Detección automática de país y zona horaria de participantes
- ✅ Registro con validación de correo electrónico (PHPMailer)
- ✅ Sistema de roles jerárquicos y permisos
- ✅ Planes empresariales con límites configurables
- ✅ Sistema de suscripciones con plan gratuito
- ✅ Logs de auditoría completos
- ✅ Protección de datos por grupos/organizaciones
- ✅ Chat en vivo durante presentaciones
- ✅ Formulario final de reflexión opcional
- ✅ Notificaciones sobre Tracert System EAS

## 🛠️ Tecnologías Utilizadas

- **Backend:** PHP 7.4+ (Vanilla PHP, sin frameworks)
- **Base de Datos:** MySQL 8.0+ / MariaDB 10.5+
- **Frontend:** Bootstrap 5 + AdminLTE 3.2
- **Iconos:** Font Awesome 6.4
- **Gráficos:** Chart.js 4
- **Tablas:** DataTables
- **Email:** PHPMailer 6.8
- **Geolocalización:** IP-API
- **Estilos:** CSS3 + Gradientes personalizados

## 📦 Estructura del Proyecto

```
exposicion/
├── config/
│   └── config.php                 # Configuración principal
├── includes/
│   ├── init.php                   # Inicialización del sistema
│   ├── functions.php              # Funciones auxiliares globales
│   ├── classes/
│   │   └── Database.php           # Clase de conexión PDO
│   └── helpers/
│       ├── GrupoHelper.php        # Gestión de grupos y límites
│       ├── PermisosHelper.php     # Sistema de permisos
│       ├── AuditoriaHelper.php    # Logs de auditoría
│       ├── MailerHelper.php       # Envío de correos
│       ├── GeolocationHelper.php  # Detección de país
│       └── UploadHelper.php       # Carga de archivos
├── admin/
│   ├── index.php                  # Dashboard principal
│   ├── presentaciones.php         # CRUD de presentaciones
│   ├── evaluaciones.php           # Gestión de evaluaciones
│   ├── participantes.php          # Lista de participantes
│   ├── reportes.php               # Reportes y estadísticas
│   ├── usuarios.php               # Gestión de usuarios
│   ├── planes.php                 # Planes y suscripciones
│   ├── logs.php                   # Logs de auditoría
│   └── includes/
│       ├── header.php             # Header AdminLTE
│       └── footer.php             # Footer AdminLTE
├── participante/
│   ├── index.php                  # Panel del participante
│   ├── presentacion.php           # Vista de presentación
│   ├── evaluacion.php             # Responder evaluaciones
│   └── progreso.php               # Ver progreso personal
├── uploads/
│   ├── images/                    # Imágenes de slides
│   ├── audio/                     # Archivos de audio
│   └── avatars/                   # Fotos de perfil
├── logs/
│   ├── php_errors.log             # Errores de PHP
│   ├── database_errors.log        # Errores de BD
│   └── emails.log                 # Log de correos enviados
├── vendor/                        # Dependencias (PHPMailer)
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
├── database.sql                   # Script de base de datos
├── index.php                      # Landing page
├── login.php                      # Inicio de sesión
├── registro.php                   # Registro de usuarios
├── verificar.php                  # Verificación de email
├── logout.php                     # Cerrar sesión
├── db.txt                         # Credenciales de BD
└── README_v1.md                   # Este archivo
```

## 🚀 Instalación

### Requisitos Previos

- PHP 7.4 o superior
- MySQL 8.0+ o MariaDB 10.5+
- Apache 2.4+ con mod_rewrite habilitado
- Composer (opcional, para PHPMailer)
- Extensiones PHP requeridas:
  - pdo_mysql
  - mbstring
  - gd
  - json
  - openssl
  - curl

### Paso 1: Clonar o Descargar

Coloca los archivos en tu directorio web (ejemplo: `/var/www/html/exposicion/`)

### Paso 2: Configurar Base de Datos

1. Crea una base de datos MySQL:
```sql
CREATE DATABASE exposicion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Crea el usuario de base de datos (ya configurado en `db.txt`):
```sql
CREATE USER 'dev'@'%' IDENTIFIED BY 'Paraguay2024!.Py';
GRANT ALL PRIVILEGES ON exposicion.* TO 'dev'@'%';
FLUSH PRIVILEGES;
```

3. Importa el script de base de datos:
```bash
mysql -u dev -p'Paraguay2024!.Py' exposicion < database.sql
```

### Paso 3: Instalar Dependencias

#### Opción A: Con Composer (Recomendado)
```bash
composer require phpmailer/phpmailer
```

#### Opción B: Manual
Descarga PHPMailer desde https://github.com/PHPMailer/PHPMailer y colócalo en `vendor/phpmailer/phpmailer/`

### Paso 4: Configurar Permisos

```bash
chmod 755 -R exposicion/
chmod 777 -R exposicion/uploads/
chmod 777 -R exposicion/logs/
```

### Paso 5: Configurar Correo Electrónico

Edita `config/config.php` y configura las credenciales SMTP:

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@gmail.com');
define('SMTP_PASSWORD', 'tu-contraseña-app');
```

**Nota:** Para Gmail, necesitas crear una "Contraseña de aplicación" desde tu cuenta de Google.

### Paso 6: Configurar Apache (Opcional)

Si quieres URLs amigables, crea un archivo `.htaccess`:

```apache
RewriteEngine On
RewriteBase /exposicion/

# No reescribir archivos y directorios existentes
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

# Reescribir todo lo demás a index.php
RewriteRule ^(.*)$ index.php [L,QSA]
```

### Paso 7: Acceder al Sistema

1. Accede a: `http://tu-servidor/exposicion/`
2. Credenciales por defecto:
   - **Email:** admin@tracertsystem.com
   - **Contraseña:** password

**⚠️ IMPORTANTE:** Cambia la contraseña del administrador inmediatamente después del primer acceso.

## 📊 Estructura de Base de Datos

### Tablas Principales

#### 1. **planes**
Define los planes de suscripción con límites y características.

#### 2. **grupos**
Organizaciones/empresas que usan el sistema. Cada grupo tiene:
- Plan asignado
- Límites de uso
- Usuarios asociados

#### 3. **roles**
Roles jerárquicos del sistema:
- Super Admin (nivel 100)
- Administrador (nivel 80)
- Presentador (nivel 50)
- Editor (nivel 30)
- Participante (nivel 10)

#### 4. **usuarios**
Usuarios del sistema con:
- Grupo al que pertenecen
- Rol asignado
- Información de geolocalización
- Estado de verificación de email

#### 5. **presentaciones**
Presentaciones creadas con:
- Slides asociados
- Estado (borrador, publicada, en_vivo, finalizada, archivada)
- Configuración de reproducción
- Slide actual en tiempo real

#### 6. **slides**
Diapositivas de cada presentación con:
- Imagen
- Texto
- Audio
- Orden
- Notas del presentador

#### 7. **participantes**
Registros de participación en presentaciones con:
- Información de conexión
- País y zona horaria
- Tiempo de conexión
- Estado actual (conectado/desconectado)

#### 8. **evaluaciones**
Cuestionarios por lección con:
- Preguntas asociadas
- Tipo (selección múltiple, texto libre, verdadero/falso, escala)
- Puntaje máximo
- Configuración de tiempo

#### 9. **progreso_participantes**
Seguimiento del progreso individual de cada participante.

#### 10. **formulario_final**
Feedback final opcional de los participantes.

#### 11. **sincronizacion_presentacion**
Control en tiempo real del estado de las presentaciones.

#### 12. **logs_auditoria**
Registro completo de todas las acciones en el sistema.

### Relaciones Clave

```
grupos → usuarios → presentaciones → slides
                  → evaluaciones → preguntas_evaluacion
                  
presentaciones → participantes → respuestas_participantes
                              → progreso_participantes
                              → formulario_final
                              
presentaciones → mensajes_chat
```

## 🔐 Sistema de Seguridad

### Protección de Datos por Grupo

Cada grupo tiene sus datos completamente aislados:
- Los usuarios solo ven datos de su grupo
- Las operaciones CRUD verifican pertenencia al grupo
- Los reportes se filtran automáticamente por grupo

### Roles y Permisos

Sistema jerárquico donde:
- Roles con nivel superior pueden gestionar roles inferiores
- Permisos definidos en JSON por rol
- Verificación de permisos en cada operación CRUD

### Auditoría Completa

Todas las acciones críticas se registran:
- Login/Logout
- Creación, actualización y eliminación de registros
- Cambios en configuración
- Accesos denegados
- Errores del sistema

### Validación de Correo

Sistema de verificación con:
- Token único de 64 caracteres
- Expiración configurable (24 horas por defecto)
- Reenvío de correo de verificación
- Notificaciones automáticas

## 📧 Sistema de Correos

### Plantillas Disponibles

1. **Verificación de Email**
2. **Bienvenida**
3. **Invitación a Presentación**
4. **Recordatorio de Presentación**
5. **Certificado de Participación**
6. **Noticias de Tracert System EAS**

### Configuración SMTP

El sistema usa PHPMailer con soporte para:
- SMTP con autenticación
- TLS/SSL
- Gmail, Outlook, servidores personalizados
- Plantillas HTML responsivas

## 📱 Características en Tiempo Real

### Sincronización de Presentaciones

- El presentador controla qué slide se muestra
- Todos los participantes ven el mismo slide automáticamente
- Actualización cada 2 segundos (configurable)
- Reproducción de audio sincronizada

### Control de Participantes

- Detección automática de conexión/desconexión
- Timeout de inactividad (5 minutos)
- Registro de hora de conexión y desconexión
- Cálculo automático de tiempo de participación

### Chat en Vivo

- Mensajes entre presentador y participantes
- Destacar preguntas importantes
- Marcar preguntas como respondidas
- Historial completo

## 📈 Reportes y Estadísticas

### Dashboard Principal

- Presentaciones totales y activas
- Participantes conectados en tiempo real
- Gráficos de presentaciones por estado
- Participantes por día (últimos 7 días)
- Top 10 países de participantes
- Estado del plan actual

### Reportes Avanzados

(Disponible en planes Pro y superiores)

- Análisis de participación detallado
- Resultados de evaluaciones por pregunta
- Tiempo promedio por slide
- Tasa de completación
- Exportación a CSV/Excel

## 🌍 Detección de Geolocalización

El sistema detecta automáticamente:
- País del participante (código ISO y nombre)
- Bandera del país (visual)
- Zona horaria
- Ciudad (opcional)

Se usa IP-API para la detección (sin necesidad de API key).

## 💰 Sistema de Planes

### Planes Predefinidos

#### 1. Gratuito (€0/mes)
- 3 presentaciones
- 50 participantes por presentación
- 20 slides por presentación
- 1 GB de almacenamiento
- Audio básico

#### 2. Profesional (€29.99/mes)
- 25 presentaciones
- 500 participantes
- 100 slides por presentación
- 10 GB de almacenamiento
- Reportes avanzados
- Exportar datos

#### 3. Empresarial (€99.99/mes)
- Presentaciones ilimitadas
- Participantes ilimitados
- Slides ilimitados
- 100 GB de almacenamiento
- Todo incluido

#### 4. Premium (€199.99/mes)
- Sin límites en nada
- 500 GB de almacenamiento
- Soporte prioritario
- Personalización

### Control de Límites

El sistema verifica automáticamente:
- Número de presentaciones creadas
- Participantes totales
- Almacenamiento usado
- Características del plan

Notifica al usuario cuando se acerca al límite (80%).

## 🔄 Actualizaciones y Mantenimiento

### Logs del Sistema

Ubicación de logs:
- `logs/php_errors.log` - Errores de PHP
- `logs/database_errors.log` - Errores de BD
- `logs/emails.log` - Correos enviados

### Limpieza de Logs

Los logs de auditoría se pueden limpiar automáticamente:

```php
$auditoriaHelper = new AuditoriaHelper();
$eliminados = $auditoriaHelper->limpiarLogsAntiguos(90); // 90 días
```

### Backup de Base de Datos

Recomendado: backup diario automático

```bash
#!/bin/bash
mysqldump -u dev -p'Paraguay2024!.Py' exposicion > backup_$(date +%Y%m%d).sql
```

## 🐛 Solución de Problemas

### Error: "No se puede conectar a la base de datos"

1. Verifica credenciales en `db.txt`
2. Verifica que MySQL esté corriendo
3. Verifica permisos del usuario

### Error: "No se pueden enviar correos"

1. Verifica configuración SMTP en `config/config.php`
2. Para Gmail, usa contraseña de aplicación
3. Verifica firewall no bloquee puerto 587

### Error: "No se pueden subir archivos"

1. Verifica permisos de `uploads/`: `chmod 777 uploads/`
2. Verifica `upload_max_filesize` en php.ini
3. Verifica `post_max_size` en php.ini

### Error: "Session expired"

1. Verifica que `session.save_path` sea escribible
2. Ajusta `SESSION_LIFETIME` en `config/config.php`

## 📞 Soporte

Para soporte técnico o consultas:
- **Email:** soporte@tracertsystem.com
- **Web:** https://tracertsystem.com
- **Documentación:** https://docs.tracertsystem.com

## 📄 Licencia

© 2025 Tracert System EAS. Todos los derechos reservados.

Este software es propiedad de Tracert System EAS y está protegido por las leyes de derechos de autor.

## 🎯 Roadmap Futuro

### Versión 1.1 (Planificado)
- [ ] Integración con Zoom/Meet
- [ ] App móvil nativa
- [ ] IA para generar resúmenes automáticos
- [ ] Traducción automática en tiempo real

### Versión 1.2 (Planificado)
- [ ] Presentaciones colaborativas
- [ ] Pizarra interactiva
- [ ] Grabación de sesiones
- [ ] Certificados PDF personalizados

## 📝 Changelog

### Versión 1.0.0 (07/10/2025)

**✨ Características Iniciales**
- Sistema completo de presentaciones en tiempo real
- Panel de administración con AdminLTE
- Sistema de autenticación con verificación de email
- Gestión de presentaciones y slides
- Sistema de evaluaciones por lección
- Seguimiento de progreso individual
- Dashboard con estadísticas y gráficos
- Detección de país y geolocalización
- Sistema de roles y permisos jerárquicos
- Planes empresariales con límites
- Sistema de suscripciones
- Logs de auditoría completos
- Protección de datos por grupos
- Chat en vivo
- Formulario final de reflexión
- Sistema de notificaciones por email

**🗄️ Base de Datos**
- 20+ tablas con relaciones optimizadas
- Triggers automáticos para límites
- Vistas para consultas frecuentes
- Índices para rendimiento

**🎨 Frontend**
- Bootstrap 5
- AdminLTE 3.2
- Font Awesome 6
- Chart.js 4
- DataTables
- SweetAlert2
- Select2

**🔒 Seguridad**
- Protección CSRF
- Prepared statements (PDO)
- Password hashing (bcrypt)
- Validación de email
- Logs de auditoría
- Aislamiento por grupos
- Control de permisos jerárquico

---

**Desarrollado con ❤️ por Tracert System EAS**

*Sistema Innovador de Ponencias y Exposiciones*

