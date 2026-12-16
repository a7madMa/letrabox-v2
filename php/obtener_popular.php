<?php
require_once __DIR__ . '/seguridad.php';
header('Content-Type: application/json; charset=utf-8');

$TMDB_API_KEY = TMDB_API_KEY;


$trendingUrl = "https://api.themoviedb.org/3/trending/movie/week?api_key={$TMDB_API_KEY}&language=es";
$trending    = peticionHTTP($trendingUrl);

$popularUrl  = "https://api.themoviedb.org/3/movie/popular?api_key={$TMDB_API_KEY}&language=es&page=1";
$popular     = peticionHTTP($popularUrl);

$upcomingUrl = "https://api.themoviedb.org/3/movie/upcoming?api_key={$TMDB_API_KEY}&language=es&page=1";
$upcoming    = peticionHTTP($upcomingUrl);

$topRatedUrl = "https://api.themoviedb.org/3/movie/top_rated?api_key={$TMDB_API_KEY}&language=es&page=1";
$topRated    = peticionHTTP($topRatedUrl);

function formatearPeliculas($peliculas, $limite = 10) {
    $result = [];
    if (isset($peliculas['results'])) {
        foreach (array_slice($peliculas['results'], 0, $limite) as $peli) {
            $result[] = [
                'id'          => $peli['id'],
                'titulo'      => $peli['title'],
                'poster'      => $peli['poster_path']   ? 'https://image.tmdb.org/t/p/w500'  . $peli['poster_path']   : POSTER_POR_DEFECTO,
                'backdrop'    => $peli['backdrop_path'] ? 'https://image.tmdb.org/t/p/w1280' . $peli['backdrop_path'] : null,
                'rating'      => round($peli['vote_average'], 1),
                'year'        => substr($peli['release_date'] ?? '', 0, 4),
                'descripcion' => $peli['overview'] ?? ''
            ];
        }
    }
    return $result;
}

echo json_encode([
    'trending'  => formatearPeliculas($trending,  10),
    'popular'   => formatearPeliculas($popular,   10),
    'upcoming'  => formatearPeliculas($upcoming,  10),
    'top_rated' => formatearPeliculas($topRated,  10)
]);