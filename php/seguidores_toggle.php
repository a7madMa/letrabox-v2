<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión']);
    exit;
}

$yo = usuarioActual();
$data = json_decode(file_get_contents('php://input'), true);
$objetivo = intval($data['usuario_id'] ?? 0);

if (!$objetivo || $objetivo === $yo) {
    echo json_encode(['success' => false, 'error' => 'ID inválido']);
    exit;
}

try {
    // ¿Ya le sigo?
    $stmt = $conn->prepare("SELECT id FROM seguidores WHERE usuario_id = ? AND seguidor_id = ?");
    $stmt->bind_param("ii", $objetivo, $yo);
    $stmt->execute();
    $existe = $stmt->get_result()->num_rows > 0;

    if ($existe) {
        // Dejar de seguir
        $stmt = $conn->prepare("DELETE FROM seguidores WHERE usuario_id = ? AND seguidor_id = ?");
        $stmt->bind_param("ii", $objetivo, $yo);
        $stmt->execute();
        $siguiendo = false;
        $mensaje   = 'Has dejado de seguir a este usuario';
    } else {
        // Seguir
        $stmt = $conn->prepare("INSERT INTO seguidores (usuario_id, seguidor_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $objetivo, $yo);
        $stmt->execute();
        $siguiendo = true;
        $mensaje   = '¡Ahora sigues a este usuario!';
    }

    // Contar seguidores actuales del objetivo
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE usuario_id = ?");
    $stmt->bind_param("i", $objetivo);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];

    echo json_encode([
        'success'    => true,
        'siguiendo'  => $siguiendo,
        'mensaje'    => $mensaje,
        'seguidores' => $total
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();