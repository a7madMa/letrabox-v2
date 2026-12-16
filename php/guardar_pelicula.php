<?php

require_once 'conexion.php';

header('Content-Type: application/json');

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

    $titulo = trim($data['titulo']);
    $puntuacion = $data['puntuacion'] ?? 0;
    $comentario = trim($data['comentario'] ?? '');
    $poster = $data['posterUrl'] ?? 'https://via.placeholder.com/300x450?text=Sin+Portada';
    
  
    $tmdb_id = $data['id'] ?? $data['tmdb_id'] ?? null;

    if (!$tmdb_id) {
        throw new Exception('El ID de la película es obligatorio para evitar duplicados');
    }

    // 1. Verificar si este usuario YA tiene esta película específicamente
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $tmdb_id, $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'error' => 'Ya tienes esta película en tu colección'
        ]);
        exit;
    }

    // 2. Insertar la película (siempre con tmdb_id)
    $stmt = $conn->prepare("INSERT INTO peliculas (titulo, puntuacion, comentario, poster, usuario_id, tmdb_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sissii", $titulo, $puntuacion, $comentario, $poster, $usuario_id, $tmdb_id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Película añadida a tu colección'
        ]);
    } else {
        throw new Exception('Error al guardar en la base de datos');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?>