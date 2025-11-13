# Guía de Instalación Rápida
## Sistema de Ponencias y Exposiciones - Tracert System EAS

Esta guía te ayudará a instalar el sistema en menos de 10 minutos.

## 📋 Requisitos Mínimos

- **Servidor Web:** Apache 2.4+ o Nginx 1.18+
- **PHP:** 7.4 o superior (recomendado PHP 8.0+)
- **Base de Datos:** MySQL 8.0+ o MariaDB 10.5+
- **Memoria:** Mínimo 256 MB de RAM
- **Disco:** Mínimo 500 MB de espacio

### Extensiones PHP Requeridas

Verifica que tengas instaladas estas extensiones:

```bash
php -m | grep -E 'pdo_mysql|mbstring|gd|json|openssl|curl'
```

Si falta alguna, instálala:

```bash
# Ubuntu/Debian
sudo apt-get install php-mysql php-mbstring php-gd php-json php-curl

# CentOS/RHEL
sudo yum install php-mysql php-mbstring php-gd php-json php-curl
```

## 🚀 Instalación en 5 Pasos

### Paso 1: Descargar o Clonar

```bash
cd /var/www/html
# Si tienes el código en un repositorio
git clone https://github.com/tu-usuario/exposicion.git

# O descomprime el archivo ZIP
unzip exposicion.zip
cd exposicion
```

### Paso 2: Crear Base de Datos

```bash
# Conectar a MySQL
mysql -u root -p

# Ejecutar estos comandos
CREATE DATABASE exposicion CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dev'@'localhost' IDENTIFIED BY 'Paraguay2024!.Py';
GRANT ALL PRIVILEGES ON exposicion.* TO 'dev'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Importar la estructura
mysql -u dev -p'Paraguay2024!.Py' exposicion < database.sql
```

**✅ La base de datos ahora tiene:**
- Todas las tablas creadas
- Usuario admin por defecto
- Plan gratuito configurado
- Datos de ejemplo

### Paso 3: Instalar PHPMailer

**Opción A - Con Composer (Recomendado):**

```bash
# Instalar Composer si no lo tienes
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Instalar dependencias
composer install
```

**Opción B - Manual:**

```bash
# Crear directorio vendor
mkdir -p vendor/phpmailer

# Descargar PHPMailer
cd vendor/phpmailer
wget https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v6.8.0.zip
unzip v6.8.0.zip
mv PHPMailer-6.8.0 phpmailer
cd ../..
```

### Paso 4: Configurar Permisos

```bash
# Dar permisos de escritura a uploads y logs
chmod 755 -R .
chmod 777 -R uploads
chmod 777 -R logs

# Asegurarse de que Apache es el dueño
sudo chown -R www-data:www-data .
```

### Paso 5: Configurar SMTP (Opcional pero recomendado)

Edita `config/config.php`:

```php
// Para Gmail
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'tu-email@gmail.com');
define('SMTP_PASSWORD', 'tu-contraseña-de-aplicacion');

// Para Outlook/Hotmail
// define('SMTP_HOST', 'smtp-mail.outlook.com');
// define('SMTP_USERNAME', 'tu-email@outlook.com');
```

**Para Gmail:** Necesitas crear una "Contraseña de aplicación":
1. Ve a https://myaccount.google.com/security
2. Habilita "Verificación en 2 pasos"
3. Ve a "Contraseñas de aplicaciones"
4. Genera una nueva contraseña
5. Úsala en el config

## ✅ Verificar Instalación

### 1. Acceder al Sistema

Abre tu navegador y ve a:
```
http://tu-servidor/exposicion/
```

Deberías ver la página de inicio del sistema.

### 2. Iniciar Sesión

Credenciales por defecto:
- **Email:** admin@tracertsystem.com
- **Password:** password

**⚠️ IMPORTANTE:** Cambia esta contraseña inmediatamente.

### 3. Verificar Dashboard

Después de iniciar sesión, deberías ver:
- ✅ Dashboard con estadísticas
- ✅ Menú lateral funcional
- ✅ Plan "Gratuito" asignado
- ✅ 0 presentaciones, 0 participantes

## 🔧 Configuración Adicional

### Configurar URL Base

Si tu instalación NO está en la raíz, edita `config/config.php`:

```php
// Cambiar de:
define('APP_URL', 'http://localhost/exposicion');

// A tu URL real:
define('APP_URL', 'https://tu-dominio.com/ruta/exposicion');
```

### Habilitar Modo Producción

Una vez todo funcione, desactiva el modo debug:

```php
define('DEBUG_MODE', false);
define('DISPLAY_ERRORS', false);
```

### Configurar Zona Horaria

Por defecto está en `America/Asuncion`. Cámbialo si es necesario:

```php
date_default_timezone_set('America/Asuncion'); // Cambiar según tu zona
```

Zonas horarias comunes:
- `America/Mexico_City`
- `America/Bogota`
- `America/Argentina/Buenos_Aires`
- `America/Santiago`
- `Europe/Madrid`

## 🔍 Solución de Problemas Comunes

### ❌ Error: "No se puede conectar a la base de datos"

**Solución:**
1. Verifica que MySQL esté corriendo: `sudo systemctl status mysql`
2. Verifica credenciales en `db.txt`
3. Prueba la conexión: `mysql -u dev -p'Paraguay2024!.Py' exposicion`

### ❌ Error: "Cannot write to uploads directory"

**Solución:**
```bash
chmod 777 -R uploads/
sudo chown -R www-data:www-data uploads/
```

### ❌ Error: "Session error"

**Solución:**
```bash
# Verificar directorio de sesiones
sudo chmod 1733 /var/lib/php/sessions
sudo systemctl restart apache2
```

### ❌ Error: "Cannot send emails"

**Solución:**
1. Verifica configuración SMTP en `config/config.php`
2. Para Gmail, usa contraseña de aplicación (no tu contraseña normal)
3. Verifica que el puerto 587 no esté bloqueado en el firewall

### ❌ Página en blanco o error 500

**Solución:**
```bash
# Ver errores de PHP
tail -f logs/php_errors.log

# Ver errores de Apache
sudo tail -f /var/log/apache2/error.log
```

### ❌ "Class not found" errors

**Solución:**
```bash
# Regenerar autoload de Composer
composer dump-autoload

# O verificar que las rutas en config.php sean correctas
```

## 🎯 Primeros Pasos Después de Instalar

1. **Cambiar contraseña del admin**
   - Ve a Perfil → Cambiar contraseña

2. **Configurar tu organización**
   - Ve a Configuración → Datos de la organización

3. **Crear tu primera presentación**
   - Panel → Presentaciones → Nueva Presentación

4. **Subir imágenes para slides**
   - Editar presentación → Agregar slides

5. **Invitar participantes**
   - Compartir el enlace de la presentación

6. **Probar el sistema**
   - Iniciar presentación en vivo
   - Conectarse como participante en otra ventana/dispositivo

## 📚 Siguiente Lectura

- `README_v1.md` - Documentación completa
- `database.sql` - Estructura de base de datos
- `config/config.php` - Todas las opciones de configuración

## 🆘 Soporte

Si tienes problemas:
1. Revisa los logs en `logs/`
2. Verifica que cumples todos los requisitos
3. Contacta a soporte@tracertsystem.com

## 🎉 ¡Listo!

Tu sistema está instalado y funcionando. Ahora puedes:
- Crear presentaciones profesionales
- Invitar participantes
- Realizar evaluaciones
- Ver estadísticas en tiempo real

---

**¡Disfruta usando el Sistema de Ponencias y Exposiciones de Tracert System EAS!**

