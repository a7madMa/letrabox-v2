<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$usuario_id = usuarioActual();

try {
    // Datos del usuario
    $stmt = $conn->prepare("SELECT id, nombre_usuario, email, avatar, bio, fecha_registro FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    if (!$usuario) throw new Exception('Usuario no encontrado');

    // Estadísticas
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peliculas WHERE usuario_id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $stats['peliculas'] = $stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM favoritos WHERE usuario_id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $stats['favoritos'] = $stmt->get_result()->fetch_assoc()['total'];

    // Seguidores y siguiendo (REALES desde la tabla seguidores)
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE usuario_id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $stats['seguidores'] = $stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE seguidor_id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $stats['siguiendo'] = $stmt->get_result()->fetch_assoc()['total'];

    echo json_encode([
        'success' => true,
        'usuario' => $usuario,
        'stats'   => $stats
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}