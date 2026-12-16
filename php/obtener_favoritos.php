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
        SELECT 
            p.id AS id_interno, 
            p.tmdb_id, 
            p.titulo, 
            p.poster, 
            p.puntuacion, 
            p.comentario 
        FROM peliculas p
        INNER JOIN favoritos f ON p.id = f.pelicula_id
        WHERE f.usuario_id = ?
    ");
    
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $favoritos = [];
    while ($row = $result->fetch_assoc()) {
        // Aseguramos que el tmdb_id sea un número para el JS
        $row['tmdb_id'] = intval($row['tmdb_id']);
        $favoritos[] = $row;
    }

    echo json_encode($favoritos);

} catch (Exception $e) {
    echo json_encode(['error' => errorInterno($e)]);
}

$conn->close();
?>