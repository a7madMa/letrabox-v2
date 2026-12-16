<?php

require_once 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON(['success' => false, 'error' => 'No autorizado'], 401);
}

$data = leerJSON();
$bio  = limpiarTexto($data['bio'] ?? '', 500);
$usuario_id = usuarioActual();

try {
    $stmt = $conn->prepare("UPDATE usuarios SET bio = ? WHERE id = ?");
    $stmt->bind_param("si", $bio, $usuario_id);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Perfil actualizado', 'bio' => $bio]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e, 'Error al actualizar')]);
}
