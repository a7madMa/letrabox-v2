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

    $id_recibido = intval($data['pelicula_id'] ?? 0);
    $puntuacion  = intval($data['puntuacion'] ?? 0);
    $comentario  = limpiarTexto($data['comentario'] ?? '', 2000);

    if (!$id_recibido) {
        throw new InvalidArgumentException('Falta la película');
    }
    if ($puntuacion < 1 || $puntuacion > 10) {
        throw new InvalidArgumentException('La puntuación debe ser entre 1 y 10');
    }
    if ($comentario === '') {
        throw new InvalidArgumentException('El comentario no puede estar vacío');
    }

    // Buscar la película: primero por tmdb_id y si no por id local
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? ORDER BY id LIMIT 1");
    $stmt->bind_param("i", $id_recibido);
    $stmt->execute();
    $pelicula = $stmt->get_result()->fetch_assoc();

    if (!$pelicula) {
        $stmt = $conn->prepare("SELECT id FROM peliculas WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id_recibido);
        $stmt->execute();
        $pelicula = $stmt->get_result()->fetch_assoc();
    }

    if ($pelicula) {
        $pelicula_id_local = $pelicula['id'];
    } else {
        $titulo = limpiarTexto($data['titulo'] ?? '', 255) ?: 'Película ' . $id_recibido;
        $poster = limpiarPoster($data['poster'] ?? '');

        $stmt = $conn->prepare("INSERT INTO peliculas (titulo, puntuacion, comentario, poster, tmdb_id, usuario_id) VALUES (?, 0, 'Añadida desde reseña', ?, ?, ?)");
        $stmt->bind_param("ssii", $titulo, $poster, $id_recibido, $usuario_id);
        $stmt->execute();
        $pelicula_id_local = $conn->insert_id;
    }

    // ¿Ya existe una reseña de este usuario para esta película?
    $stmt = $conn->prepare("SELECT id FROM reviews WHERE pelicula_id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $pelicula_id_local, $usuario_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE reviews SET puntuacion = ?, comentario = ?, fecha = NOW() WHERE pelicula_id = ? AND usuario_id = ?");
        $stmt->bind_param("isii", $puntuacion, $comentario, $pelicula_id_local, $usuario_id);
        $mensaje = 'Reseña actualizada correctamente';
    } else {
        $stmt = $conn->prepare("INSERT INTO reviews (pelicula_id, usuario_id, puntuacion, comentario) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $pelicula_id_local, $usuario_id, $puntuacion, $comentario);
        $mensaje = 'Reseña guardada correctamente';
    }
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => $mensaje]);

} catch (InvalidArgumentException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e, 'Error al guardar la reseña')]);
}

$conn->close();
