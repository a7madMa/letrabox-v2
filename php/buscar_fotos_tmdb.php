<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$YOUTUBE_API_KEY = YOUTUBE_API_KEY;

$pelicula = $_GET['titulo'] ?? '';

if (!$pelicula) {
    echo json_encode(['error' => 'No se especificó película']);
    exit;
}

// Buscar trailer en YouTube
$query = urlencode($pelicula . ' official trailer');
$url = "https://www.googleapis.com/youtube/v3/search?part=snippet&q={$query}&key={$YOUTUBE_API_KEY}&maxResults=1&type=video";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (isset($data['items'][0])) {
    $videoId = $data['items'][0]['id']['videoId'];
    echo json_encode([
        'success' => true,
        'videoId' => $videoId,
        'title' => $data['items'][0]['snippet']['title'],
        'thumbnail' => $data['items'][0]['snippet']['thumbnails']['high']['url']
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'No se encontró trailer']);
}
?>