<?php
header("Content-Type: application/json");
require_once "conexion.php";


$sql = "SELECT id, titulo, puntuacion, comentario, poster FROM peliculas ORDER BY fecha_creacion DESC";
$result = $conn->query($sql);

$peliculas = [];

while ($row = $result->fetch_assoc()) {
    $peliculas[] = $row;
}

echo json_encode($peliculas);

$conn->close();
?>