<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$TMDB_API_KEY = TMDB_API_KEY;

$titulo = $_GET['titulo'] ?? '';
$ano = $_GET['ano'] ?? '';

if (!$titulo) {
    echo json_encode(['error' => 'No se especificó película']);
    exit;
}

// Función para hacer peticiones CURL
function hacerPeticion($url)
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

// 1. Buscar la película en TMDB (en español)
$query = urlencode($titulo . ' ' . $ano);
$searchUrl = "https://api.themoviedb.org/3/search/movie?api_key={$TMDB_API_KEY}&query={$query}&language=es";
$searchData = hacerPeticion($searchUrl);

if (!isset($searchData['results'][0])) {
    // Si no encuentra con año, buscar solo por título
    $query = urlencode($titulo);
    $searchUrl = "https://api.themoviedb.org/3/search/movie?api_key={$TMDB_API_KEY}&query={$query}&language=es";
    $searchData = hacerPeticion($searchUrl);

    if (!isset($searchData['results'][0])) {
        echo json_encode(['success' => false, 'error' => 'Película no encontrada']);
        exit;
    }
}

$movieId = $searchData['results'][0]['id'];

// 2. Obtener detalles de la película en español
$detailsUrl = "https://api.themoviedb.org/3/movie/{$movieId}?api_key={$TMDB_API_KEY}&language=es";
$detailsData = hacerPeticion($detailsUrl);

// 3. Devolver la sinopsis en español
if (isset($detailsData['overview']) && !empty($detailsData['overview'])) {
    echo json_encode([
        'success' => true,
        'sinopsis' => $detailsData['overview'],
        'titulo_original' => $detailsData['original_title'],
        'titulo_espanol' => $detailsData['title']
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Sinopsis no disponible en español']);
}
?>