<?php

require_once __DIR__ . '/../conexion.php';

header('Content-Type: application/json');

if (!estaLogueado()) {
    echo json_encode(['en_watchlist' => false]);
    exit;
}

$usuario_id = usuarioActual();
$pelicula_id = $_GET['pelicula_id'] ?? 0;

if (!$pelicula_id) {
    echo json_encode(['en_watchlist' => false]);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM watchlist WHERE usuario_id = ? AND pelicula_id = ?");
$stmt->bind_param("ii", $usuario_id, $pelicula_id);
$stmt->execute();
$result = $stmt->get_result();

echo json_encode(['en_watchlist' => $result->num_rows > 0]);

$conn->close();
?>