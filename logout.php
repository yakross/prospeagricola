<?php
/**
 * Logout - Cierra la sesión del usuario
 */

require_once 'core/Auth.php';
require_once 'core/Helper.php';

// Cerrar sesión
Auth::logout();

// Mensaje de confirmación
Helper::setFlash('success', 'Has cerrado sesión correctamente');

// Redirigir al login
header('Location: login.php');
exit();
