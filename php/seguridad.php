<?php
// ============================================================
// Funciones comunes de seguridad y utilidades
// Se carga desde conexion.php (y desde los endpoints que solo
// usan config.php y llaman a la API de TMDB/YouTube)
// ============================================================

require_once __DIR__ . '/config.php';

// ── Sesión segura ───────────────────────────────────────────
function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $esHttps,
        'httponly' => true,      // JavaScript no puede leer la cookie
        'samesite' => 'Lax',     // otras webs no pueden usar tu sesión en peticiones POST
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// ── Protección CSRF ─────────────────────────────────────────
// Las peticiones que cambian datos (POST, PUT, DELETE) solo se
// aceptan si vienen de nuestra propia web (cabecera Origin/Referer).
function comprobarMismoOrigen() {
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($metodo, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }

    $host   = $_SERVER['HTTP_HOST'] ?? '';
    $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origen === '' && !empty($_SERVER['HTTP_REFERER'])) {
        $origen = $_SERVER['HTTP_REFERER'];
    }

    // Sin Origin ni Referer (algunos navegadores antiguos): se deja pasar,
    // la cookie SameSite=Lax ya bloquea los POST desde otras webs.
    if ($origen === '') {
        return;
    }

    $hostOrigen = parse_url($origen, PHP_URL_HOST);
    $puertoOrigen = parse_url($origen, PHP_URL_PORT);
    if ($puertoOrigen) {
        $hostOrigen .= ':' . $puertoOrigen;
    }

    if (strcasecmp($hostOrigen, $host) !== 0) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Petición no permitida']);
        exit;
    }
}

// ── Respuestas JSON ─────────────────────────────────────────
function responderJSON($datos, $codigo = 200) {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos);
    exit;
}

// Mensaje de error para el usuario. El detalle técnico va al log, no a la pantalla.
function errorInterno($e, $mensaje = 'Error interno del servidor') {
    error_log('[MOVIES DB] ' . ($e instanceof Throwable ? $e->getMessage() : (string) $e));
    return APP_DEBUG && $e instanceof Throwable ? $mensaje . ': ' . $e->getMessage() : $mensaje;
}

// Lee el cuerpo JSON de la petición (siempre devuelve un array)
function leerJSON() {
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

// ── Limpieza de datos ───────────────────────────────────────
// Texto plano: quita etiquetas HTML y recorta la longitud
function limpiarTexto($texto, $maximo = 1000) {
    $texto = trim(strip_tags((string) $texto));
    return mb_substr($texto, 0, $maximo);
}

// Imagen por defecto cuando una película no tiene póster
define('POSTER_POR_DEFECTO', '../assets/img/sin-poster.svg');

// Solo se aceptan pósters con URL http(s) o la imagen local por defecto
function limpiarPoster($url) {
    $url = trim((string) $url);
    if ($url === '' || !preg_match('#^https?://[^\s"\'<>]+$#i', $url) || strlen($url) > 500) {
        return POSTER_POR_DEFECTO;
    }
    return $url;
}

// ── Peticiones a APIs externas (TMDB, YouTube) ──────────────
function peticionHTTP($url) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,   // comprueba el certificado HTTPS
    ]);
    $respuesta = curl_exec($ch);
    if ($respuesta === false) {
        error_log('[MOVIES DB] Error cURL: ' . curl_error($ch));
    }
    curl_close($ch);
    return $respuesta ? json_decode($respuesta, true) : null;
}

// Si algún error no se captura, se responde con JSON y se guarda en el log
set_exception_handler(function ($e) {
    error_log('[MOVIES DB] Excepción no capturada: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'error' => APP_DEBUG ? $e->getMessage() : 'Error interno del servidor']);
});
