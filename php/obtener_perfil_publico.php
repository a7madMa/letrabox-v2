<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$usuario_id = intval($_GET['usuario_id'] ?? 0);
$username   = trim($_GET['username'] ?? '');

if (!$usuario_id && !$username) {
    echo json_encode(['success' => false, 'error' => 'Falta el ID o nombre de usuario']);
    exit;
}

try {
    // Buscar usuario
    if ($usuario_id) {
        $stmt = $conn->prepare("SELECT id, nombre_usuario, avatar, bio, fecha_registro FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $usuario_id);
    } else {
        $stmt = $conn->prepare("SELECT id, nombre_usuario, avatar, bio, fecha_registro FROM usuarios WHERE nombre_usuario = ?");
        $stmt->bind_param("s", $username);
    }
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc();

    if (!$usuario) {
        echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
        exit;
    }

    $uid = $usuario['id'];

    // Estadísticas públicas
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM peliculas WHERE usuario_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stats['peliculas'] = $stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM favoritos WHERE usuario_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stats['favoritos'] = $stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE usuario_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stats['seguidores'] = $stmt->get_result()->fetch_assoc()['total'];

    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE seguidor_id = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stats['siguiendo'] = $stmt->get_result()->fetch_assoc()['total'];

    // ¿Le sigo yo?
    $yo_le_sigo = false;
    $soy_yo     = false;
    if (estaLogueado()) {
        $yo = usuarioActual();
        $soy_yo = ($yo === $uid);
        if (!$soy_yo) {
            $stmt = $conn->prepare("SELECT id FROM seguidores WHERE usuario_id = ? AND seguidor_id = ?");
            $stmt->bind_param("ii", $uid, $yo);
            $stmt->execute();
            $yo_le_sigo = $stmt->get_result()->num_rows > 0;
        }
    }

    // Películas públicas del usuario
    $stmt = $conn->prepare("
        SELECT titulo, poster, tmdb_id
        FROM peliculas
        WHERE usuario_id = ? AND tmdb_id IS NOT NULL
        ORDER BY fecha_creacion DESC
        LIMIT 12
    ");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $peliculas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Favoritos públicos
    $stmt = $conn->prepare("
        SELECT p.titulo, p.poster, p.tmdb_id
        FROM favoritos f
        JOIN peliculas p ON p.id = f.pelicula_id
        WHERE f.usuario_id = ? AND p.tmdb_id IS NOT NULL
        ORDER BY f.id DESC
        LIMIT 12
    ");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $favoritos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'success'    => true,
        'usuario'    => $usuario,
        'stats'      => $stats,
        'peliculas'  => $peliculas,
        'favoritos'  => $favoritos,
        'yo_le_sigo' => $yo_le_sigo,
        'soy_yo'     => $soy_yo
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();