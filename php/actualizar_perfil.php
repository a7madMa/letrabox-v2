<?php

require_once 'conexion.php';

header('Content-Type: application/json');

if (!estaLogueado()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$bio = trim($data['bio'] ?? '');

$stmt = $conn->prepare("UPDATE usuarios SET bio = ? WHERE id = ?");
$stmt->bind_param("si", $bio, $_SESSION['usuario_id']);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Perfil actualizado']);
} else {
    echo json_encode(['success' => false, 'error' => 'Error al actualizar']);
}
?>