<?php
// ============================================================
// PLANTILLA DE CONFIGURACIÓN
// Copia este archivo como "config.local.php" (en esta misma
// carpeta) y pon tus datos reales. config.local.php NO se sube
// a GitHub (está en .gitignore).
// ============================================================

// ── Base de datos ───────────────────────────────────────────
define('DB_HOST',     'localhost');
define('DB_USER',     'TU_USUARIO_BD');
define('DB_PASSWORD', 'TU_PASSWORD_BD');
define('DB_NAME',     'movies_db');

// ── APIs externas ──────────────────────────────────────────
define('TMDB_API_KEY',    'TU_CLAVE_TMDB');
define('OMDB_API_KEY',    'TU_CLAVE_OMDB');
define('YOUTUBE_API_KEY', 'TU_CLAVE_YOUTUBE');

// ── Email (PHPMailer / Brevo) ───────────────────────────────
define('MAIL_HOST',      'smtp-relay.brevo.com');
define('MAIL_PORT',      587);
define('MAIL_USER',      'TU_USUARIO_SMTP');
define('MAIL_PASSWORD',  'TU_PASSWORD_SMTP');
define('MAIL_FROM',      'tu_correo@dominio.com');
define('MAIL_FROM_NAME', 'MOVIES DB');
define('MAIL_TO',        'correo_donde_recibes_contacto@dominio.com');

// ── App ─────────────────────────────────────────────────────
// URL pública sin barra final (se usa en el enlace de recuperar contraseña)
define('APP_URL', 'https://moviesdb.artblau.net');

// true solo en tu ordenador para ver errores PHP. En el servidor: false
define('APP_DEBUG', false);
