<?php
// Carga la configuración real desde config.local.php
// (ese archivo no se sube a GitHub, ver config.example.php)

if (defined('DB_HOST')) {
    return;
}

$archivoLocal = __DIR__ . '/config.local.php';

if (!file_exists($archivoLocal)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode(['success' => false, 'error' => 'Falta php/config.local.php (copia config.example.php y rellénalo)']));
}

require_once $archivoLocal;

if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', false);
}

// En producción no se muestran errores al usuario (se guardan en el log del servidor)
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Madrid');
