<?php
require_once 'conexion.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'Sesión no iniciada']);
    exit;
}

$usuario_id = usuarioActual();
$data = json_decode(file_get_contents('php://input'), true);

$tmdb_id = $data['id']       ?? null;
$titulo  = trim($data['titulo']   ?? '');
$poster  = $data['posterUrl'] ?? '';
$accion  = $data['accion']   ?? 'agregar';

if (!$tmdb_id || !$titulo) {
    echo json_encode(['success' => false, 'error' => 'Faltan datos (ID o Título)']);
    exit;
}

try {
    // PASO 1: Buscar la película por tmdb_id (de cualquier usuario)
    // Usamos LIMIT 1 para coger la primera que exista y evitar duplicados
    $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? LIMIT 1");
    $stmt->bind_param("i", $tmdb_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $pelicula_id_interno = $res->fetch_assoc()['id'];
    } elseif ($accion === 'agregar') {
        $stmt = $conn->prepare("
            INSERT INTO peliculas (titulo, poster, tmdb_id, usuario_id, puntuacion, comentario)
            VALUES (?, ?, ?, ?, 0, 'Favorito')
        ");
        $stmt->bind_param("ssii", $titulo, $poster, $tmdb_id, $usuario_id);
        $stmt->execute();
        $pelicula_id_interno = $conn->insert_id;
    } else {
        echo json_encode(['success' => false, 'error' => 'Película no encontrada']);
        exit;
    }

    // PASO 2: Agregar o quitar de favoritos
    if ($accion === 'agregar') {
        // Comprobar si ya está en favoritos de este usuario
        $stmt = $conn->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND pelicula_id = ?");
        $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO favoritos (usuario_id, pelicula_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);
            $stmt->execute();
            echo json_encode(['success' => true, 'message' => '¡Añadida a favoritos! ❤️']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Ya está en tus favoritos']);
        }

    } elseif ($accion === 'quitar') {
        $stmt = $conn->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND pelicula_id = ?");
        $stmt->bind_param("ii", $usuario_id, $pelicula_id_interno);
        $stmt->execute()
            ? json_encode(['success' => true,  'message' => 'Eliminado de favoritos'])
            : json_encode(['success' => false, 'error'   => 'Error al eliminar']);
        echo $stmt->affected_rows >= 0
            ? json_encode(['success' => true,  'message' => 'Eliminado de favoritos'])
            : json_encode(['success' => false, 'error'   => 'Error al eliminar']);
    }

    $stmt->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>