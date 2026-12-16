<?php
require_once 'conexion.php';
header('Content-Type: application/json');

$TMDB_API_KEY = TMDB_API_KEY;

$opciones = ['popular', 'top_rated', 'upcoming'];
$categoria = $opciones[array_rand($opciones)];

$url = "https://api.themoviedb.org/3/movie/{$categoria}?api_key={$TMDB_API_KEY}&language=es&page=" . rand(1, 5);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (isset($data['results']) && count($data['results']) > 0) {
    $pelicula = $data['results'][array_rand($data['results'])];
    echo json_encode([
        'success' => true,
        'id'      => $pelicula['id'],
        'titulo'  => $pelicula['title']
    ]);
} else {
    echo json_encode(['success' => false]);
}