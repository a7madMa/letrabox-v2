<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión']);
    exit;
}

$usuario_id = usuarioActual();
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id']) || !isset($data['accion'])) {
    echo json_encode(['success' => false, 'error' => 'Faltan datos']);
    exit;
}

$pelicula_id = intval($data['id']);
$accion = $data['accion'];

if ($accion === 'agregar') {
    $stmt = $conn->prepare("INSERT IGNORE INTO favoritos (pelicula_id, usuario_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $pelicula_id, $usuario_id);
} else {
    $stmt = $conn->prepare("DELETE FROM favoritos WHERE pelicula_id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $pelicula_id, $usuario_id);
}

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $conn->error]);
}

$conn->close();