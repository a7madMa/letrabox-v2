<?php
// Configuración para Docker: los valores salen del archivo .env

// Lee una variable del .env. Si por error se escribió "NOMBRE=NOMBRE=valor",
// se quita el nombre repetido para que la clave siga funcionando.
function variableEntorno(string $nombre, string $porDefecto = ''): string {
    $valor = trim((string) getenv($nombre));
    while (strpos($valor, $nombre . '=') === 0) {
        $valor = substr($valor, strlen($nombre) + 1);
    }
    $valor = trim($valor, " \t\"'");
    return $valor !== '' ? $valor : $porDefecto;
}
define('DB_HOST',     variableEntorno('DB_HOST', 'db'));
define('DB_USER',     variableEntorno('DB_USER', 'moviesdb'));
define('DB_PASSWORD', variableEntorno('DB_PASSWORD', 'moviesdb'));
define('DB_NAME',     variableEntorno('DB_NAME', 'movies_db'));

define('TMDB_API_KEY',    variableEntorno('TMDB_API_KEY', ''));
define('OMDB_API_KEY',    variableEntorno('OMDB_API_KEY', ''));
define('YOUTUBE_API_KEY', variableEntorno('YOUTUBE_API_KEY', ''));

define('MAIL_HOST',      variableEntorno('MAIL_HOST', 'smtp-relay.brevo.com'));
define('MAIL_PORT',      (int) variableEntorno('MAIL_PORT', '587'));
define('MAIL_USER',      variableEntorno('MAIL_USER', ''));
define('MAIL_PASSWORD',  variableEntorno('MAIL_PASSWORD', ''));
define('MAIL_FROM',      variableEntorno('MAIL_FROM', 'no-reply@localhost'));
define('MAIL_FROM_NAME', 'MOVIES DB');
define('MAIL_TO',        variableEntorno('MAIL_TO', 'no-reply@localhost'));

define('APP_URL',   variableEntorno('APP_URL', 'http://localhost:8080'));
define('APP_DEBUG', variableEntorno('APP_DEBUG') === 'true');
