<?php

require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$objetivo = intval($_GET['usuario_id'] ?? 0);

if (!$objetivo) {
    echo json_encode(['siguiendo' => false, 'seguidores' => 0]);
    exit;
}

$yo = usuarioActual();


$siguiendo = false;
if ($yo) {
    $stmt = $conn->prepare("SELECT id FROM seguidores WHERE usuario_id = ? AND seguidor_id = ?");
    $stmt->bind_param("ii", $objetivo, $yo);
    $stmt->execute();
    $siguiendo = $stmt->get_result()->num_rows > 0;
}

// Total seguidores
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE usuario_id = ?");
$stmt->bind_param("i", $objetivo);
$stmt->execute();
$seguidores = $stmt->get_result()->fetch_assoc()['total'];

// Total siguiendo
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM seguidores WHERE seguidor_id = ?");
$stmt->bind_param("i", $objetivo);
$stmt->execute();
$siguiendo_count = $stmt->get_result()->fetch_assoc()['total'];

echo json_encode([
    'siguiendo'       => $siguiendo,
    'seguidores'      => $seguidores,
    'siguiendo_count' => $siguiendo_count
]);

$conn->close();