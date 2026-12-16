<?php
require_once __DIR__ . '/../conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
}

$usuario_id = usuarioActual();
$data = leerJSON();

$id      = intval($data['id'] ?? 0);
$tmdb_id = intval($data['tmdb_id'] ?? 0);
$titulo  = trim($data['titulo'] ?? '');

try {
    // Elimina solo películas del usuario actual. Se prefiere el ID (el título puede repetirse)
    if ($id) {
        $stmt = $conn->prepare("DELETE FROM peliculas WHERE id = ? AND usuario_id = ?");
        $stmt->bind_param("ii", $id, $usuario_id);
    } elseif ($tmdb_id) {
        $stmt = $conn->prepare("DELETE FROM peliculas WHERE tmdb_id = ? AND usuario_id = ?");
        $stmt->bind_param("ii", $tmdb_id, $usuario_id);
    } elseif ($titulo !== '') {
        $stmt = $conn->prepare("DELETE FROM peliculas WHERE titulo = ? AND usuario_id = ?");
        $stmt->bind_param("si", $titulo, $usuario_id);
    } else {
        responderJSON(['success' => false, 'error' => 'No se recibió la película']);
    }
    $stmt->execute();
    echo json_encode(['success' => $stmt->affected_rows > 0, 'error' => $stmt->affected_rows > 0 ? null : 'Película no encontrada']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();
