<?php

require_once 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON(['success' => false, 'error' => 'Debes iniciar sesión'], 401);
}

$usuario_id = usuarioActual();

try {
    $data = leerJSON();
    if (!$data) {
        throw new InvalidArgumentException('Datos no válidos');
    }

    $titulo     = limpiarTexto($data['titulo'] ?? '', 255);
    $puntuacion = max(0, min(10, intval($data['puntuacion'] ?? 0)));
    $comentario = limpiarTexto($data['comentario'] ?? '', 2000) ?: 'Añadida a la colección';
    $poster     = limpiarPoster($data['posterUrl'] ?? '');
    $tmdb_id    = intval($data['id'] ?? $data['tmdb_id'] ?? 0);

    if (!$tmdb_id) {
        throw new InvalidArgumentException('El ID de la película es obligatorio para evitar duplicados');
    }
    if ($titulo === '') {
        throw new InvalidArgumentException('Falta el título de la película');
    }

    // 1. Verificar si este usuario YA tiene esta película
    $stmt = $conn->prepare("SELECT id, comentario FROM peliculas WHERE tmdb_id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $tmdb_id, $usuario_id);
    $stmt->execute();
    $existente = $stmt->get_result()->fetch_assoc();

    if ($existente) {
        // Si la fila la creó "favoritos", "por ver" o una reseña, ahora pasa a la colección
        if (in_array((string) $existente['comentario'], ['', 'Favorito', 'Añadida desde reseña'], true)) {
            $comentarioFinal = $comentario !== '' ? $comentario : 'Añadida a la colección';
            $stmt = $conn->prepare("UPDATE peliculas SET comentario = ?, puntuacion = GREATEST(puntuacion, ?) WHERE id = ?");
            $stmt->bind_param("sii", $comentarioFinal, $puntuacion, $existente['id']);
            $stmt->execute();
            responderJSON(['success' => true, 'message' => 'Película añadida a tu colección']);
        }
        responderJSON(['success' => false, 'error' => 'Ya tienes esta película en tu colección']);
    }

    // 2. Insertar la película
    $stmt = $conn->prepare("INSERT INTO peliculas (titulo, puntuacion, comentario, poster, usuario_id, tmdb_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissii", $titulo, $puntuacion, $comentario, $poster, $usuario_id, $tmdb_id);
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'Película añadida a tu colección']);

} catch (InvalidArgumentException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e, 'Error al guardar en la base de datos')]);
}

$conn->close();
