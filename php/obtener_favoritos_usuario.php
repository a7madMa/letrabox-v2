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
            p.id            AS id_interno,
            p.tmdb_id,
            p.titulo,
            p.poster,
            p.puntuacion,
            p.comentario
        FROM favoritos f
        INNER JOIN peliculas p ON p.id = f.pelicula_id
        WHERE f.usuario_id = ?
        GROUP BY p.tmdb_id          -- elimina duplicados por tmdb_id
        ORDER BY f.id DESC          -- más reciente primero
    ");

    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $favoritos = [];
    while ($row = $result->fetch_assoc()) {
        $row['tmdb_id'] = intval($row['tmdb_id']);
        $favoritos[] = $row;
    }

    echo json_encode($favoritos);

} catch (Exception $e) {
    echo json_encode(['error' => errorInterno($e)]);
}

$conn->close();
?>