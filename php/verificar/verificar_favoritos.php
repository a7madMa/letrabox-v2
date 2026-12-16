<?php
require_once __DIR__ . '/../conexion.php';
header('Content-Type: application/json; charset=utf-8');

$pelicula_id = intval($_GET['id'] ?? 0);
$usuario_id  = usuarioActual();

if (!$pelicula_id || !$usuario_id) {
    responderJSON(['esFavorito' => false]);
}

$stmt = $conn->prepare("SELECT id FROM favoritos WHERE pelicula_id = ? AND usuario_id = ?");
$stmt->bind_param("ii", $pelicula_id, $usuario_id);
$stmt->execute();
echo json_encode(['esFavorito' => $stmt->get_result()->num_rows > 0]);

$conn->close();
