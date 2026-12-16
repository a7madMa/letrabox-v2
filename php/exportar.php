<?php
// ============================================================
// EXPORTAR MIS DATOS (CSV compatible con el importador de Letterboxd)
//   GET exportar.php?tipo=vistas | pendientes | favoritas
// Tus datos son tuyos: te los puedes llevar cuando quieras.
// ============================================================
require_once __DIR__ . '/conexion.php';

if (!estaLogueado()) {
    header('Location: ../html/login.html');
    exit;
}

$uid  = usuarioActual();
$tipo = $_GET['tipo'] ?? 'vistas';

switch ($tipo) {
    case 'pendientes':
        $sql = "SELECT p.tmdb_id, p.titulo, NULL AS nota, w.fecha, NULL AS resena
                FROM watchlist w JOIN peliculas p ON p.id = w.pelicula_id
                WHERE w.usuario_id = ? ORDER BY w.fecha";
        break;
    case 'favoritas':
        $sql = "SELECT p.tmdb_id, p.titulo, NULLIF(p.puntuacion, 0) AS nota, f.fecha_agregado AS fecha, NULL AS resena
                FROM favoritos f JOIN peliculas p ON p.id = f.pelicula_id
                WHERE f.usuario_id = ? ORDER BY f.fecha_agregado";
        break;
    default:
        $tipo = 'vistas';
        // Colección + películas reseñadas, con la reseña si existe
        $sql = "SELECT t.tmdb_id, MAX(t.titulo) AS titulo, MAX(t.nota) AS nota, MIN(t.fecha) AS fecha, MAX(t.resena) AS resena FROM (
                    SELECT p.tmdb_id, p.titulo, NULLIF(p.puntuacion, 0) AS nota, p.fecha_creacion AS fecha, NULL AS resena
                    FROM peliculas p
                    WHERE p.usuario_id = ? AND p.tmdb_id IS NOT NULL
                      AND COALESCE(p.comentario, '') NOT IN ('', 'Favorito', 'Añadida desde reseña')
                    UNION ALL
                    SELECT p.tmdb_id, p.titulo, r.puntuacion, r.fecha, r.comentario
                    FROM reviews r JOIN peliculas p ON p.id = r.pelicula_id
                    WHERE r.usuario_id = ?
                ) t GROUP BY t.tmdb_id ORDER BY fecha";
}

$stmt = $conn->prepare($sql);
if ($tipo === 'vistas') $stmt->bind_param("ii", $uid, $uid);
else $stmt->bind_param("i", $uid);
$stmt->execute();
$filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="moviesdb-' . $tipo . '-' . date('Y-m-d') . '.csv"');

$salida = fopen('php://output', 'w');
fwrite($salida, "\xEF\xBB\xBF");   // para que Excel lea bien los acentos
// Cabeceras que entiende el importador de Letterboxd
fputcsv($salida, ['tmdbID', 'Title', 'Rating10', 'WatchedDate', 'Review']);
foreach ($filas as $f) {
    // Evitar que Excel ejecute fórmulas escritas en un título o reseña
    $seguro = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;
    fputcsv($salida, [
        $f['tmdb_id'],
        $seguro($f['titulo']),
        $f['nota'] ?? '',
        $tipo === 'pendientes' ? '' : substr((string) $f['fecha'], 0, 10),
        $seguro($f['resena'] ?? ''),
    ]);
}
fclose($salida);
