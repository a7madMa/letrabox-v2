<?php
// Devuelve una película al azar (botón "NO SÉ QUÉ VER")
require_once __DIR__ . '/seguridad.php';
header('Content-Type: application/json; charset=utf-8');

$opciones  = ['popular', 'top_rated', 'upcoming'];
$categoria = $opciones[array_rand($opciones)];

$data = peticionHTTP("https://api.themoviedb.org/3/movie/{$categoria}?api_key=" . TMDB_API_KEY . "&language=es&page=" . rand(1, 5));

if (empty($data['results'])) {
    responderJSON(['success' => false]);
}

$p = $data['results'][array_rand($data['results'])];

echo json_encode([
    'success'  => true,
    'id'       => $p['id'],
    'titulo'   => $p['title'] ?? '',
    'year'     => substr($p['release_date'] ?? '', 0, 4) ?: 'N/A',
    'poster'   => !empty($p['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $p['poster_path'] : POSTER_POR_DEFECTO,
    'rating'   => isset($p['vote_average']) ? number_format($p['vote_average'], 1) : 'N/A',
    'sinopsis' => $p['overview'] ?: 'Sinopsis no disponible'
]);
