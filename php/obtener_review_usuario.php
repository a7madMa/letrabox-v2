<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$usuario_id  = usuarioActual();
$pelicula_id = intval($_GET['pelicula_id'] ?? 0);
$tmdb_id     = intval($_GET['tmdb_id']     ?? 0);

if (!$pelicula_id && !$tmdb_id) {
    echo json_encode(['success' => false, 'error' => 'Falta el ID de película']);
    exit;
}

try {

    if ($pelicula_id) {
        $stmt = $conn->prepare("SELECT id FROM peliculas WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $pelicula_id);
    } else {
        $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? LIMIT 1");
        $stmt->bind_param("i", $tmdb_id);
    }
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if (!$res) {
        // La película no tiene reseñas todavía
        echo json_encode(['success' => true, 'review' => null]);
        exit;
    }

    $id_local = $res['id'];

    $stmt = $conn->prepare("
        SELECT puntuacion, comentario, fecha
        FROM reviews
        WHERE pelicula_id = ? AND usuario_id = ?
        LIMIT 1
    ");
    $stmt->bind_param("ii", $id_local, $usuario_id);
    $stmt->execute();
    $review = $stmt->get_result()->fetch_assoc();

    echo json_encode([
        'success' => true,
        'review'  => $review ?? null
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();