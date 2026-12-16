<?php
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');

$tipo       = $_GET['tipo']       ?? 'seguidores';
$usuario_id = intval($_GET['usuario_id'] ?? usuarioActual() ?? 0);

if (!$usuario_id) {
    echo json_encode(['success' => false, 'error' => 'Falta usuario_id']);
    exit;
}

try {
    if ($tipo === 'seguidores') {
        // Quien me sigue a mí
        $stmt = $conn->prepare("
            SELECT u.id, u.nombre_usuario, u.avatar
            FROM seguidores s
            JOIN usuarios u ON u.id = s.seguidor_id
            WHERE s.usuario_id = ?
            ORDER BY s.fecha_seguimiento DESC
        ");
    } else {
        // A quien sigo yo
        $stmt = $conn->prepare("
            SELECT u.id, u.nombre_usuario, u.avatar
            FROM seguidores s
            JOIN usuarios u ON u.id = s.usuario_id
            WHERE s.seguidor_id = ?
            ORDER BY s.fecha_seguimiento DESC
        ");
    }

    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $usuarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode(['success' => true, 'usuarios' => $usuarios, 'total' => count($usuarios)]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}

$conn->close();