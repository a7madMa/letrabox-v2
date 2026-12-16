<?php

require_once 'conexion.php';

header('Content-Type: application/json');

$tmdb_id = $_GET['tmdb_id'] ?? 0;

if (!$tmdb_id) {
    echo json_encode(['exists' => false]);
    exit;
}

$stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ?");
$stmt->bind_param("i", $tmdb_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'exists' => true,
        'id' => $row['id']
    ]);
} else {
    echo json_encode(['exists' => false]);
}

$conn->close();
?>