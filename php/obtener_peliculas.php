<?php
// Películas de la colección del usuario que ha iniciado sesión
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON([]);
}

$usuario_id = usuarioActual();
$stmt = $conn->prepare("SELECT id, tmdb_id, titulo, puntuacion, comentario, poster FROM peliculas WHERE usuario_id = ? ORDER BY fecha_creacion DESC");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();

echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));

$conn->close();
