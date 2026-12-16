<?php
require_once __DIR__ . '/seguridad.php';
header('Content-Type: application/json; charset=utf-8');

$TMDB_API_KEY = TMDB_API_KEY;


$pagina = max(1, min(500, intval($_GET['pagina'] ?? 1)));

$url  = "https://api.themoviedb.org/3/movie/top_rated?api_key={$TMDB_API_KEY}&language=es&page={$pagina}";
$data = peticionHTTP($url);

$peliculas = [];
if (isset($data['results'])) {
    foreach ($data['results'] as $index => $peli) {
        $numero_global = (($pagina - 1) * 20) + $index + 1;
        $peliculas[] = [
            'id'              => $peli['id'],
            'titulo'          => $peli['title'],
            'titulo_original' => $peli['original_title'],
            'poster'          => $peli['poster_path']   ? 'https://image.tmdb.org/t/p/w500'  . $peli['poster_path']   : POSTER_POR_DEFECTO,
            'backdrop'        => $peli['backdrop_path'] ? 'https://image.tmdb.org/t/p/w1280' . $peli['backdrop_path'] : null,
            'rating'          => round($peli['vote_average'], 1),
            'votos'           => $peli['vote_count'],
            'year'            => substr($peli['release_date'] ?? '', 0, 4),
            'descripcion'     => $peli['overview'] ?? '',
            'numero'          => $numero_global
        ];
    }
}

echo json_encode([
    'pagina'          => $data['page'] ?? $pagina,
    'total_paginas'   => $data['total_pages'] ?? 0,
    'total_peliculas' => $data['total_results'] ?? 0,
    'peliculas'       => $peliculas
]);