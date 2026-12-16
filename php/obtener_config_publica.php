<?php

require_once __DIR__ . '/config.php';

// Solo claves pensadas para usarse en el navegador (TMDB y OMDb son de solo lectura).
// La de YouTube y las del correo NUNCA se mandan al navegador.

if (ob_get_level()) ob_clean();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

echo json_encode([
    'tmdb' => TMDB_API_KEY,
    'omdb' => OMDB_API_KEY
]);
exit;