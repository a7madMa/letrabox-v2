<?php

require_once 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON(['success' => false, 'error' => 'No autorizado'], 401);
}

$usuario_id = usuarioActual();
const TAMANO_MAXIMO = 2 * 1024 * 1024; // 2 MB

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    responderJSON(['success' => false, 'error' => 'No se subió ningún archivo']);
}

$archivo = $_FILES['avatar'];

if ($archivo['size'] > TAMANO_MAXIMO) {
    responderJSON(['success' => false, 'error' => 'La imagen no puede pesar más de 2 MB']);
}

// Se comprueba el contenido real del archivo, no solo la extensión
$tiposPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
$info = @getimagesize($archivo['tmp_name']);
$mime = $info['mime'] ?? '';

if (!isset($tiposPermitidos[$mime])) {
    responderJSON(['success' => false, 'error' => 'Formato no permitido (usa JPG, PNG, GIF o WEBP)']);
}

$carpeta = __DIR__ . '/../assets/avatares/';
if (!is_dir($carpeta)) {
    mkdir($carpeta, 0755, true);
}

// Nombre generado por el servidor (nunca el que manda el usuario)
$nombre_archivo = 'avatar_' . $usuario_id . '_' . time() . '.' . $tiposPermitidos[$mime];

if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre_archivo)) {
    responderJSON(['success' => false, 'error' => 'Error al subir archivo']);
}

try {
    // Borrar el avatar anterior para no acumular archivos
    $stmt = $conn->prepare("SELECT avatar FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $anterior = $stmt->get_result()->fetch_assoc()['avatar'] ?? '';
    if (preg_match('#^avatares/avatar_' . $usuario_id . '_\d+\.(jpg|jpeg|png|gif|webp)$#', $anterior)) {
        @unlink(__DIR__ . '/../assets/' . $anterior);
    }

    $ruta_bd = 'avatares/' . $nombre_archivo;
    $stmt = $conn->prepare("UPDATE usuarios SET avatar = ? WHERE id = ?");
    $stmt->bind_param("si", $ruta_bd, $usuario_id);
    $stmt->execute();

    echo json_encode(['success' => true, 'avatar' => $ruta_bd]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e, 'Error al guardar el avatar')]);
}

$conn->close();
