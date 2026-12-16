<?php
// ============================================================
// "TU AÑO EN CINE": datos del usuario para un año concreto.
// Los detalles de cada película (director, géneros, duración)
// los completa el navegador con TMDB.
//   GET resumen_anual.php?anio=2026
// ============================================================
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/tablas_nuevas.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) {
    responderJSON(['success' => false, 'error' => 'Inicia sesión para ver tu año en cine'], 401);
}

asegurarTablasNuevas($conn);
$uid  = usuarioActual();
$anio = intval($_GET['anio'] ?? date('Y'));
if ($anio < 2000 || $anio > (int) date('Y')) $anio = (int) date('Y');

try {
    $consulta = function ($sql, $tipos, ...$params) use ($conn) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($tipos, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    };

    // Películas de su colección (las que ha visto)
    $coleccion = $consulta("
        SELECT tmdb_id, titulo, poster, puntuacion, fecha_creacion AS fecha
        FROM peliculas
        WHERE usuario_id = ? AND YEAR(fecha_creacion) = ? AND tmdb_id IS NOT NULL
          AND COALESCE(comentario, '') NOT IN ('', 'Favorito', 'Añadida desde reseña')", "ii", $uid, $anio);
    // (las filas con esos comentarios las crean favoritos, "por ver" y reseñas: no son películas vistas)

    // Reseñas escritas
    $resenas = $consulta("
        SELECT p.tmdb_id, p.titulo, p.poster, r.puntuacion, r.fecha
        FROM reviews r JOIN peliculas p ON p.id = r.pelicula_id
        WHERE r.usuario_id = ? AND YEAR(r.fecha) = ?", "ii", $uid, $anio);

    $favoritos = $consulta("
        SELECT p.tmdb_id, p.titulo, p.poster
        FROM favoritos f JOIN peliculas p ON p.id = f.pelicula_id
        WHERE f.usuario_id = ? AND YEAR(f.fecha_agregado) = ?", "ii", $uid, $anio);

    $pendientes = $consulta("
        SELECT COUNT(*) AS n FROM watchlist WHERE usuario_id = ? AND YEAR(fecha) = ?", "ii", $uid, $anio)[0]['n'];

    $reto = $consulta("
        SELECT COUNT(*) AS jugados, COALESCE(SUM(acertado), 0) AS acertados
        FROM reto_resultados WHERE usuario_id = ? AND YEAR(fecha) = ?", "ii", $uid, $anio)[0];

    // "Vistas" = colección + películas reseñadas (sin repetir)
    $vistas = [];
    foreach (array_merge($coleccion, $resenas) as $p) {
        $id = (int) $p['tmdb_id'];
        if (!$id) continue;
        if (!isset($vistas[$id])) {
            $vistas[$id] = ['tmdb_id' => $id, 'titulo' => $p['titulo'], 'poster' => $p['poster'], 'nota' => null, 'mes' => (int) date('n', strtotime($p['fecha']))];
        }
        if ((int) $p['puntuacion'] > 0) $vistas[$id]['nota'] = max((int) $p['puntuacion'], (int) $vistas[$id]['nota']);
    }

    $notas = array_filter(array_column($vistas, 'nota'));
    $porMes = array_fill(1, 12, 0);
    foreach ($vistas as $v) $porMes[$v['mes']]++;

    // Años con actividad (para el selector)
    $anios = array_map('intval', array_column($consulta("
        SELECT DISTINCT YEAR(fecha_creacion) AS a FROM peliculas WHERE usuario_id = ?
        UNION SELECT DISTINCT YEAR(fecha) FROM reviews WHERE usuario_id = ?
        ORDER BY a DESC", "ii", $uid, $uid), 'a'));
    if (!in_array((int) date('Y'), $anios, true)) array_unshift($anios, (int) date('Y'));

    responderJSON([
        'success'    => true,
        'usuario'    => $_SESSION['usuario_nombre'] ?? '',
        'anio'       => $anio,
        'anios'      => $anios,
        'vistas'     => array_values($vistas),
        'resenas'    => count($resenas),
        'favoritos'  => count($favoritos),
        'pendientes' => (int) $pendientes,
        'nota_media' => $notas ? round(array_sum($notas) / count($notas), 1) : null,
        'por_mes'    => array_values($porMes),
        'reto'       => ['jugados' => (int) $reto['jugados'], 'acertados' => (int) $reto['acertados']],
    ]);
} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e)], 500);
}
