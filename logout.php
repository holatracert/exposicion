<?php
/**
 * Cerrar sesión
 */

require_once 'includes/init.php';

if (isset($_SESSION['usuario_id'])) {
    $auditoriaHelper = new AuditoriaHelper();
    $auditoriaHelper->registrarLogout($_SESSION['usuario_id']);
}

// Destruir sesión
session_unset();
session_destroy();

// Eliminar cookie de recordar
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirigir al login
flash('info', 'Has cerrado sesión correctamente', 'success');
redirect(APP_URL . '/login.php');

