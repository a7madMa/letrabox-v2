<?php

require_once 'conexion.php';

header('Content-Type: application/json');

if (!estaLogueado()) {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$usuario_id = usuarioActual();

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No se subió ningún archivo']);
    exit;
}

$archivo = $_FILES['avatar'];
$extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
$extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($extension, $extensiones_permitidas)) {
    echo json_encode(['success' => false, 'error' => 'Formato no permitido']);
    exit;
}

// Crear nombre único
$nombre_archivo = 'avatar_' . $usuario_id . '_' . time() . '.' . $extension;
$ruta_destino = '../assets/avatares/' . $nombre_archivo;

// Crear carpeta si no existe
if (!file_exists('../assets/avatares/')) {
    mkdir('../assets/avatares/', 0777, true);
}

if (move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
    $ruta_bd = 'avatares/' . $nombre_archivo;
    $stmt = $conn->prepare("UPDATE usuarios SET avatar = ? WHERE id = ?");
    $stmt->bind_param("si", $ruta_bd, $usuario_id);
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'avatar' => $ruta_bd
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Error al subir archivo']);
}

$conn->close();
?>