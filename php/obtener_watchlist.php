<?php

require_once 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$usuario_id = usuarioActual();

try {
    $stmt = $conn->prepare("
        SELECT p.*, w.fecha as fecha_agregado
        FROM watchlist w
        JOIN peliculas p ON w.pelicula_id = p.id
        WHERE w.usuario_id = ?
        ORDER BY w.fecha DESC
    ");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $watchlist = [];
    while ($row = $result->fetch_assoc()) {
        $watchlist[] = $row;
    }

    echo json_encode($watchlist);

} catch (Exception $e) {
    echo json_encode(['error' => errorInterno($e)]);
}

$conn->close();
?>