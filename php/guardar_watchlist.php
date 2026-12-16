<?php
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON(['success' => false, 'error' => 'Sesión no iniciada'], 401);
}

$usuario_id = usuarioActual();
$data = leerJSON();

$tmdb_id = intval($data['id'] ?? $data['tmdb_id'] ?? 0);
$titulo  = limpiarTexto($data['titulo'] ?? '', 255);
$poster  = limpiarPoster($data['posterUrl'] ?? '');
$accion  = ($data['accion'] ?? 'agregar') === 'quitar' ? 'quitar' : 'agregar';

if (!$tmdb_id) {
    responderJSON(['success' => false, 'error' => 'El ID de la película es necesario']);
}

try {
    // PASO 1: Buscar la película en la tabla peliculas
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? LIMIT 1");
    $stmt->bind_param("i", $tmdb_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $pelicula_id_interno = $res->fetch_assoc()['id'];
    } elseif ($accion === 'agregar') {
        if ($titulo === '') {
            responderJSON(['success' => false, 'error' => 'Falta el título de la película']);
        }
        $stmt = $conn->prepare("INSERT INTO peliculas (titulo, poster, tmdb_id, usuario_id, puntuacion, comentario) VALUES (?, ?, ?, ?, 0, '')");
        $stmt->bind_param("ssii", $titulo, $poster, $tmdb_id, $usuario_id);
        $stmt->execute();
        $pelicula_id_interno = $conn->insert_id;
    } else {
        responderJSON(['success' => false, 'error' => 'Película no encontrada']);
    }

    // PASO 2: Agregar o quitar de watchlist
    if ($accion === 'agregar') {
        $stmt = $conn->prepare("SELECT id FROM watchlist WHERE usuario_id = ? AND pelicula_id = ?");
        $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO watchlist (usuario_id, pelicula_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);
            $stmt->execute();
            echo json_encode(['success' => true, 'message' => '¡Añadida a tu Watchlist!']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Ya está en tu Watchlist']);
        }
    } else {
        $stmt = $conn->prepare("DELETE FROM watchlist WHERE usuario_id = ? AND pelicula_id = ?");
        $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'Eliminada de la Watchlist']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();
