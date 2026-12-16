<?php
// ============================================================
// IMPORTAR DESDE LETTERBOXD
// El navegador lee el ZIP/CSV de Letterboxd y manda las películas
// en lotes pequeños. Aquí se busca cada una en TMDB y se guarda.
//   POST importar_letterboxd.php  {"peliculas":[{"nombre","anio","nota","vista","pendiente","resena"}]}
// ============================================================
require_once __DIR__ . '/conexion.php';
header('Content-Type: application/json; charset=utf-8');

if (!estaLogueado()) responderJSON(['success' => false, 'error' => 'Inicia sesión para importar'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);

const MAX_POR_LOTE = 25;
set_time_limit(60);

$uid  = usuarioActual();
$data = leerJSON();
$filas = array_slice(is_array($data['peliculas'] ?? null) ? $data['peliculas'] : [], 0, MAX_POR_LOTE);
if (!$filas) responderJSON(['success' => false, 'error' => 'No hay películas en el lote']);

// Búsquedas en TMDB en paralelo (más rápido que una a una)
function buscarEnTMDB(array $filas): array {
    $multi = curl_multi_init();
    $manejadores = [];
    foreach ($filas as $i => $f) {
        $q   = urlencode($f['nombre']);
        $url = TMDB_API_BASE . "/search/movie?api_key=" . TMDB_API_KEY . "&language=es-ES&query={$q}"
             . ($f['anio'] ? "&primary_release_year=" . $f['anio'] : '');
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true]);
        curl_multi_add_handle($multi, $ch);
        $manejadores[$i] = $ch;
    }
    do {
        $estado = curl_multi_exec($multi, $activos);
        if ($activos) curl_multi_select($multi, 1.0);
    } while ($activos && $estado === CURLM_OK);

    $resultados = [];
    foreach ($manejadores as $i => $ch) {
        $json = json_decode(curl_multi_getcontent($ch) ?: 'null', true);
        $resultados[$i] = $json['results'][0] ?? null;
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);
    return $resultados;
}

$limpias = [];
foreach ($filas as $f) {
    $nombre = limpiarTexto($f['nombre'] ?? '', 255);
    if ($nombre === '') continue;
    $limpias[] = [
        'nombre'    => $nombre,
        'anio'      => preg_match('/^\d{4}$/', (string) ($f['anio'] ?? '')) ? (string) $f['anio'] : '',
        'nota'      => max(0, min(10, intval($f['nota'] ?? 0))),
        'vista'     => !empty($f['vista']),
        'pendiente' => !empty($f['pendiente']),
        'resena'    => limpiarTexto($f['resena'] ?? '', 2000),
        'fecha'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($f['fecha'] ?? '')) && strtotime($f['fecha']) <= time()
                        ? $f['fecha'] . ' 12:00:00' : date('Y-m-d H:i:s'),
    ];
}

$encontrados = buscarEnTMDB($limpias);
$resultado = ['importadas' => 0, 'pendientes' => 0, 'resenas' => 0, 'no_encontradas' => [], 'ya_estaban' => 0];

try {
    foreach ($limpias as $i => $f) {
        $tmdb = $encontrados[$i] ?? null;
        if (!$tmdb) { $resultado['no_encontradas'][] = $f['nombre'] . ($f['anio'] ? " ({$f['anio']})" : ''); continue; }

        $tmdb_id = (int) $tmdb['id'];
        $titulo  = limpiarTexto($tmdb['title'] ?? $f['nombre'], 255);
        $poster  = !empty($tmdb['poster_path']) ? 'https://image.tmdb.org/t/p/w500' . $tmdb['poster_path'] : POSTER_POR_DEFECTO;

        // ¿Ya tiene una fila suya para esta película?
        $stmt = $conn->prepare("SELECT id, comentario FROM peliculas WHERE tmdb_id = ? AND usuario_id = ? LIMIT 1");
        $stmt->bind_param("ii", $tmdb_id, $uid);
        $stmt->execute();
        $propia = $stmt->get_result()->fetch_assoc();

        if ($f['vista']) {
            if (!$propia) {
                $comentario = 'Importada de Letterboxd';
                $stmt = $conn->prepare("INSERT INTO peliculas (titulo, puntuacion, comentario, poster, usuario_id, tmdb_id, fecha_creacion) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sissiis", $titulo, $f['nota'], $comentario, $poster, $uid, $tmdb_id, $f['fecha']);
                $stmt->execute();
                $pelicula_id = $conn->insert_id;
                $resultado['importadas']++;
            } else {
                $pelicula_id = (int) $propia['id'];
                if (in_array((string) $propia['comentario'], ['', 'Favorito', 'Añadida desde reseña'], true)) {
                    $stmt = $conn->prepare("UPDATE peliculas SET comentario = 'Importada de Letterboxd', puntuacion = GREATEST(puntuacion, ?) WHERE id = ?");
                    $stmt->bind_param("ii", $f['nota'], $pelicula_id);
                    $stmt->execute();
                    $resultado['importadas']++;
                } else {
                    $resultado['ya_estaban']++;
                }
            }

            // Reseña (solo si tiene nota y texto; una por usuario y película)
            if ($f['resena'] !== '' && $f['nota'] >= 1) {
                $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? ORDER BY id LIMIT 1");
                $stmt->bind_param("i", $tmdb_id);
                $stmt->execute();
                $idResena = (int) $stmt->get_result()->fetch_assoc()['id'];
                $stmt = $conn->prepare("INSERT IGNORE INTO reviews (pelicula_id, usuario_id, puntuacion, comentario, fecha) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiiss", $idResena, $uid, $f['nota'], $f['resena'], $f['fecha']);
                $stmt->execute();
                if ($stmt->affected_rows > 0) $resultado['resenas']++;
            }
        } elseif ($f['pendiente']) {
            // "Por ver": se usa la fila de la película que ya exista (de cualquiera) o se crea
            $stmt = $conn->prepare("SELECT id FROM peliculas WHERE tmdb_id = ? ORDER BY id LIMIT 1");
            $stmt->bind_param("i", $tmdb_id);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            if ($fila) {
                $pelicula_id = (int) $fila['id'];
            } else {
                $stmt = $conn->prepare("INSERT INTO peliculas (titulo, puntuacion, comentario, poster, usuario_id, tmdb_id) VALUES (?, 0, '', ?, ?, ?)");
                $stmt->bind_param("ssii", $titulo, $poster, $uid, $tmdb_id);
                $stmt->execute();
                $pelicula_id = $conn->insert_id;
            }
            $stmt = $conn->prepare("INSERT IGNORE INTO watchlist (usuario_id, pelicula_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $uid, $pelicula_id);
            $stmt->execute();
            if ($stmt->affected_rows > 0) $resultado['pendientes']++; else $resultado['ya_estaban']++;
        }
    }
    responderJSON(['success' => true] + $resultado);
} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e, 'Error al importar')] + $resultado, 500);
}
