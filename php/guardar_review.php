<?php

require_once 'conexion.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión']);
    exit;
}

$usuario_id = usuarioActual();

try {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        throw new Exception('Datos no válidos');
    }

    $id_recibido = $data['pelicula_id'];
    $puntuacion = intval($data['puntuacion']);
    $comentario = trim($data['comentario']);

    if ($puntuacion < 1 || $puntuacion > 10) {
        throw new Exception('La puntuación debe ser entre 1 y 10');
    }

    if (empty($comentario)) {
        throw new Exception('El comentario no puede estar vacío');
    }

    // Verificar si la película existe en la BD
    // Buscar por tmdb_id o por id local
    $stmt = $conn->prepare("SELECT id, titulo FROM peliculas WHERE tmdb_id = ? OR id = ?");
    $stmt->bind_param("ii", $id_recibido, $id_recibido);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {

        $titulo = $data['titulo'] ?? 'Película ' . $id_recibido;
        $poster = $data['poster'] ?? 'https://via.placeholder.com/300x450';

        $stmt = $conn->prepare("INSERT INTO peliculas (titulo, puntuacion, comentario, poster, tmdb_id, usuario_id) VALUES (?, 0, 'Añadida desde reseña', ?, ?, ?)");
        $stmt->bind_param("ssii", $titulo, $poster, $id_recibido, $usuario_id);

        if (!$stmt->execute()) {
            throw new Exception('Error al crear la película: ' . $conn->error);
        }

        $pelicula_id_local = $conn->insert_id;
    } else {
        $pelicula = $result->fetch_assoc();
        $pelicula_id_local = $pelicula['id'];
    }

    // Verificar si ya existe una reseña de este usuario para esta película
    $stmt = $conn->prepare("SELECT id FROM reviews WHERE pelicula_id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $pelicula_id_local, $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Actualizar reseña existente
        $stmt = $conn->prepare("UPDATE reviews SET puntuacion = ?, comentario = ?, fecha = NOW() WHERE pelicula_id = ? AND usuario_id = ?");
        $stmt->bind_param("isii", $puntuacion, $comentario, $pelicula_id_local, $usuario_id);
        $mensaje = 'Reseña actualizada correctamente';
    } else {
        // Insertar nueva reseña
        $stmt = $conn->prepare("INSERT INTO reviews (pelicula_id, usuario_id, puntuacion, comentario) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $pelicula_id_local, $usuario_id, $puntuacion, $comentario);
        $mensaje = 'Reseña guardada correctamente';
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => $mensaje]);
    } else {
        throw new Exception('Error al guardar la reseña');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>