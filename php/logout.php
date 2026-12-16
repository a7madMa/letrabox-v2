<?php
// Cierra la sesión (se usa desde el enlace "Salir" si JavaScript no está disponible)
require_once __DIR__ . '/seguridad.php';

iniciarSesionSegura();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();

header('Location: ../html/index.php');
exit;
