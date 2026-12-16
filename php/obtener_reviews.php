<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$id_recibido = intval($_GET['pelicula_id'] ?? 0);
$pagina      = max(1, intval($_GET['pagina'] ?? 1));
$por_pagina  = 5; // reseñas por página
$offset      = ($pagina - 1) * $por_pagina;

if (!$id_recibido) {
    echo json_encode(['error' => 'ID de película no especificado']);
    exit;
}

try {
    // Resolver ID local
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? OR id = ? ORDER BY (tmdb_id = ?) DESC, id LIMIT 1");
    $stmt->bind_param("iii", $id_recibido, $id_recibido, $id_recibido);
    $stmt->execute();
    $pelicula = $stmt->get_result()->fetch_assoc();

    if (!$pelicula) {
        echo json_encode(['success' => true, 'reviews' => [], 'media' => 0, 'total' => 0, 'paginas' => 0]);
        exit;
    }

    $pelicula_id_local = $pelicula['id'];

    // Total de reseñas y media
    $stmt = $conn->prepare("SELECT AVG(puntuacion) as media, COUNT(*) as total FROM reviews WHERE pelicula_id = ?");
    $stmt->bind_param("i", $pelicula_id_local);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();

    $total   = intval($stats['total'] ?? 0);
    $paginas = $total > 0 ? ceil($total / $por_pagina) : 0;

    // Reseñas de esta página
    $stmt = $conn->prepare("
        SELECT r.id, r.pelicula_id, r.usuario_id, r.puntuacion, r.comentario, r.fecha, u.nombre_usuario, u.avatar
        FROM reviews r
        JOIN usuarios u ON r.usuario_id = u.id
        WHERE r.pelicula_id = ?
        ORDER BY r.fecha DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bind_param("iii", $pelicula_id_local, $por_pagina, $offset);
    $stmt->execute();
    $result = $stmt->get_result();

    $reviews = [];
    while ($row = $result->fetch_assoc()) {
        $reviews[] = $row;
    }

    echo json_encode([
        'success' => true,
        'reviews' => $reviews,
        'media'   => round($stats['media'] ?? 0, 1),
        'total'   => $total,
        'pagina'  => $pagina,
        'paginas' => $paginas
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();