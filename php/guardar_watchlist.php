<?php
require_once 'conexion.php';
header('Content-Type: application/json');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'Sesión no iniciada']);
    exit;
}

$usuario_id = usuarioActual();
$data = json_decode(file_get_contents('php://input'), true);

$tmdb_id = $data['id'] ?? $data['tmdb_id'] ?? null;
$titulo = trim($data['titulo'] ?? '');
$poster = $data['posterUrl'] ?? '';
$accion = $data['accion'] ?? 'agregar';

if (!$tmdb_id) {
    echo json_encode(['success' => false, 'error' => 'El ID de la película es necesario']);
    exit;
}

try {
    // PASO 1: Buscar la película en la tabla peliculas
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? LIMIT 1");
    $stmt->bind_param("i", $tmdb_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $pelicula_id_interno = $res->fetch_assoc()['id'];
    } else if ($accion === 'agregar') {
        $stmt = $conn->prepare("INSERT INTO peliculas (titulo, poster, tmdb_id, usuario_id, puntuacion) VALUES (?, ?, ?, ?, 0)");
        $stmt->bind_param("ssii", $titulo, $poster, $tmdb_id, $usuario_id);
        $stmt->execute();
        $pelicula_id_interno = $conn->insert_id;
    } else {
        echo json_encode(['success' => false, 'error' => 'Película no encontrada']);
        exit;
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

    } else if ($accion === 'quitar') {
        $stmt = $conn->prepare("DELETE FROM watchlist WHERE usuario_id = ? AND pelicula_id = ?");
        $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Eliminada de la Watchlist']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al eliminar']);
        }
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>