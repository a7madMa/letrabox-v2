<?php

require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$usuario_id = usuarioActual();

$stmt = $conn->prepare("SELECT puntos, racha, partidas_jugadas FROM ranking_cine_ciegas WHERE usuario_id = ?");
$stmt->bind_param("i", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'puntos' => $data['puntos'],
        'racha' => $data['racha'],
        'partidas_jugadas' => $data['partidas_jugadas']
    ]);
} else {
    echo json_encode([
        'success' => true,
        'puntos' => 0,
        'racha' => 0,
        'partidas_jugadas' => 0
    ]);
}

$conn->close();
?>