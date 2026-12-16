<?php
require_once 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$usuario_id = usuarioActual();

try {
    $stmt = $conn->prepare("SELECT * FROM peliculas WHERE usuario_id = ? ORDER BY fecha_creacion DESC");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $peliculas = [];
    while ($row = $result->fetch_assoc()) {
        $peliculas[] = $row;
    }

    echo json_encode($peliculas);

} catch (Exception $e) {
    echo json_encode(['error' => errorInterno($e)]);
}

$conn->close();
?>