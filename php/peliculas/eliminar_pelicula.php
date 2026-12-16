<?php
header("Content-Type: application/json");
require_once "conexion.php";

if (!estaLogueado()) {
    echo json_encode(["success" => false, "error" => "Debes iniciar sesión"]);
    exit;
}

$usuario_id = usuarioActual();
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['titulo']) || empty(trim($data['titulo']))) {
    echo json_encode(["success" => false, "error" => "No se recibió el título"]);
    exit;
}

$titulo = trim($data['titulo']);

// Prepared statement — elimina solo las películas del usuario actual
$stmt = $conn->prepare("DELETE FROM peliculas WHERE titulo = ? AND usuario_id = ?");
$stmt->bind_param("si", $titulo, $usuario_id);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => $conn->error]);
}

$conn->close();