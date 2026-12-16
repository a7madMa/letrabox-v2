<?php

require_once __DIR__ . '/config.php';

session_start();

$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die(json_encode(['error' => 'Error de conexión a la base de datos']));
}

$conn->set_charset("utf8mb4");

function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

function usuarioActual() {
    return $_SESSION['usuario_id'] ?? null;
}

function obtenerUsuarioActual() {
    global $conn;
    if (!estaLogueado()) return null;
    $id = $_SESSION['usuario_id'];
    $stmt = $conn->prepare("SELECT id, nombre_usuario, email, avatar, bio, fecha_registro FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}