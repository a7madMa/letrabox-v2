<?php

require_once __DIR__ . '/../conexion.php';

header('Content-Type: application/json; charset=utf-8');

$tmdb_id = intval($_GET['tmdb_id'] ?? 0);

if (!$tmdb_id) {
    responderJSON(['exists' => false]);
}

$stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? ORDER BY id LIMIT 1");
$stmt->bind_param("i", $tmdb_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

echo json_encode($row ? ['exists' => true, 'id' => $row['id']] : ['exists' => false]);

$conn->close();
