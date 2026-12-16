<?php

require_once 'config.php';

if (ob_get_level()) ob_clean();

header('Content-Type: application/json');
header('Cache-Control: public, max-age=3600');

echo json_encode([
    'tmdb' => TMDB_API_KEY,
    'omdb' => OMDB_API_KEY
]);
exit;