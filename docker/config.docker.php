<?php
// Configuración para Docker: los valores salen del archivo .env
define('DB_HOST',     getenv('DB_HOST') ?: 'db');
define('DB_USER',     getenv('DB_USER') ?: 'moviesdb');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: 'moviesdb');
define('DB_NAME',     getenv('DB_NAME') ?: 'movies_db');

define('TMDB_API_KEY',    getenv('TMDB_API_KEY') ?: '');
define('OMDB_API_KEY',    getenv('OMDB_API_KEY') ?: '');
define('YOUTUBE_API_KEY', getenv('YOUTUBE_API_KEY') ?: '');

define('MAIL_HOST',      getenv('MAIL_HOST') ?: 'smtp-relay.brevo.com');
define('MAIL_PORT',      (int) (getenv('MAIL_PORT') ?: 587));
define('MAIL_USER',      getenv('MAIL_USER') ?: '');
define('MAIL_PASSWORD',  getenv('MAIL_PASSWORD') ?: '');
define('MAIL_FROM',      getenv('MAIL_FROM') ?: 'no-reply@localhost');
define('MAIL_FROM_NAME', 'MOVIES DB');
define('MAIL_TO',        getenv('MAIL_TO') ?: 'no-reply@localhost');

define('APP_URL',   getenv('APP_URL') ?: 'http://localhost:8080');
define('APP_DEBUG', getenv('APP_DEBUG') === 'true');
