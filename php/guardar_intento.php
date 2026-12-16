<?php
require_once 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

// Verificar sesión
if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'Debes iniciar sesión']);
    exit;
}

$usuario_id = usuarioActual();

// Obtener datos del POST
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Verificar que llegaron datos
if (!$data) {
    echo json_encode(['success' => false, 'error' => 'No se recibieron datos']);
    exit;
}

// Verificar que los campos existen
if (!isset($data['pelicula_id']) || !isset($data['acertado'])) {
    echo json_encode(['success' => false, 'error' => 'Faltan datos requeridos']);
    exit;
}

$pelicula_id = intval($data['pelicula_id']);
$acertado = $data['acertado'] ? 1 : 0;

// Registrar intento en juego_cine_ciegas
$stmt = $conn->prepare("INSERT INTO juego_cine_ciegas (usuario_id, pelicula_id, acertado) VALUES (?, ?, ?)");
$stmt->bind_param("iii", $usuario_id, $pelicula_id, $acertado);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'error' => 'Error al guardar intento: ' . $conn->error]);
    exit;
}

// Actualizar ranking
// Verificar si ya existe un registro para este usuario
$check = $conn->prepare("SELECT * FROM ranking_cine_ciegas WHERE usuario_id = ?");
$check->bind_param("i", $usuario_id);
$check->execute();
$result = $check->get_result();

$puntos_a_sumar = $acertado ? 10 : 0;

if ($result->num_rows > 0) {
    // Actualizar existente
    $row = $result->fetch_assoc();
    $nueva_racha = $acertado ? ($row['racha'] + 1) : 0;

    $update = $conn->prepare("UPDATE ranking_cine_ciegas 
                              SET puntos = puntos + ?, 
                                  racha = ?, 
                                  partidas_jugadas = partidas_jugadas + 1 
                              WHERE usuario_id = ?");
    $update->bind_param("iii", $puntos_a_sumar, $nueva_racha, $usuario_id);
    $update->execute();
} else {
    // Insertar nuevo
    $racha_inicial = $acertado ? 1 : 0;
    $insert = $conn->prepare("INSERT INTO ranking_cine_ciegas (usuario_id, puntos, racha, partidas_jugadas) 
                              VALUES (?, ?, ?, 1)");
    $insert->bind_param("iii", $usuario_id, $puntos_a_sumar, $racha_inicial);
    $insert->execute();
}

echo json_encode(['success' => true, 'message' => 'Intento guardado correctamente']);

$conn->close();
?>