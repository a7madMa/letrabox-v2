<?php
// Números reales de la plataforma para el pie de página
require_once 'conexion.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

try {
    $usuarios  = (int) $conn->query("SELECT COUNT(*) AS n FROM usuarios")->fetch_assoc()['n'];
    $reseñas   = (int) $conn->query("SELECT COUNT(*) AS n FROM reviews")->fetch_assoc()['n'];
    $guardadas = (int) $conn->query("SELECT (SELECT COUNT(*) FROM peliculas WHERE usuario_id IS NOT NULL) + (SELECT COUNT(*) FROM favoritos) + (SELECT COUNT(*) FROM watchlist) AS n")->fetch_assoc()['n'];
    echo json_encode(['success' => true, 'usuarios' => $usuarios, 'resenas' => $reseñas, 'guardadas' => $guardadas]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => errorInterno($e)]);
}
