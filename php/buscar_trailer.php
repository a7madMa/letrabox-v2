<?php
require_once __DIR__ . '/seguridad.php';
header('Content-Type: application/json; charset=utf-8');

$pelicula = limpiarTexto($_GET['titulo'] ?? '', 200);

if ($pelicula === '') {
    responderJSON(['success' => false, 'error' => 'No se especificó película']);
}

$query = urlencode($pelicula . ' official trailer');
$data  = peticionHTTP("https://www.googleapis.com/youtube/v3/search?part=snippet&q={$query}&key=" . YOUTUBE_API_KEY . "&maxResults=1&type=video");

if (isset($data['items'][0]['id']['videoId'])) {
    $item = $data['items'][0];
    echo json_encode([
        'success'   => true,
        'videoId'   => $item['id']['videoId'],
        'title'     => $item['snippet']['title'] ?? '',
        'thumbnail' => $item['snippet']['thumbnails']['high']['url'] ?? ''
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'No se encontró trailer']);
}
