<?php

require_once 'conexion.php';

header('Content-Type: application/json');


$pelicula_id = $_GET['id'] ?? 0;

if ($pelicula_id) {
    $stmt = $conn->prepare("SELECT id FROM favoritos WHERE pelicula_id = ?");
    $stmt->bind_param("i", $pelicula_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $esFavorito = $result->num_rows > 0;

    echo json_encode(['esFavorito' => $esFavorito]);
} else {
    echo json_encode(['esFavorito' => false]);
}

$conn->close();
?>