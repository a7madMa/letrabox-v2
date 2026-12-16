<?php

require_once __DIR__ . '/seguridad.php';

iniciarSesionSegura();
comprobarMismoOrigen();

// Los errores de MySQL lanzan excepciones (se capturan en cada endpoint)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('[MOVIES DB] Error de conexión: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']));
}

function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

function usuarioActual() {
    return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
}

function obtenerUsuarioActual() {
    global $conn;
    if (!estaLogueado()) return null;
    $id = usuarioActual();
    $stmt = $conn->prepare("SELECT id, nombre_usuario, email, avatar, bio, fecha_registro FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}
