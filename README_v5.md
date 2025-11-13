# README v5 - Correos habilitados via SMTP SSL

## 📬 Cambios Implementados

- 🔐 Credenciales actualizadas en `config/config.php` para usar la cuenta `alerts@tracertsystem.net`.
- 📤 Configuración `SMTP_USERNAME`, `SMTP_PASSWORD` y `EMAIL_FROM` ajustadas al buzón de alertas.
- 🔁 Se mantiene el cifrado `ssl` en el puerto `465` recomendado por el proveedor.

## 📌 Detalles Técnicos

- **Servidor SMTP:** `mail.tracertsystem.net`
- **Autenticación:** obligatoria para IMAP/POP3/SMTP.
- **Cuenta emisora:** `alerts@tracertsystem.net`
- **Logs:** Los resultados de envío continúan registrándose en `logs/emails.log`.

## ✅ Verificación Recomendada

1. Ejecutar `php test-email.php` y confirmar recepción en la bandeja del destinatario.
2. Probar registro de usuario nuevo y validar que llegue el correo de verificación.
3. Revisar `logs/emails.log` para confirmar el estado `ENVIADO`.

## 🔄 Checklist Post-Deploy

- [ ] Cambiar la contraseña por una clave de aplicación si el proveedor lo permite.
- [ ] Activar `DEBUG_MODE = false` y `DISPLAY_ERRORS = false` en `config/config.php` cuando se pase a producción.
- [ ] Documentar cualquier cambio adicional en `SOLUCION_ERRORES.md` si se detectan incidencias.

## 📊 Versión del Sistema

- **Versión anterior:** v4
- **Versión actual:** v5
- **Fecha de actualización:** <?= date('d/m/Y') ?>

