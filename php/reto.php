<?php
// ============================================================
// RETO DIARIO "CINE A CIEGAS"
// La misma película para todo el mundo cada día. El servidor guarda
// la solución y solo manda las pistas que tocan, así no se puede hacer trampa.
// Los viernes es "Reto de estreno": una película que se estrena esa semana en España.
//   GET  reto.php?accion=estado[&fecha=AAAA-MM-DD]     (sin fecha = hoy; con fecha = archivo)
//   POST reto.php?accion=adivinar[&fecha=...]  {"tmdb_id":123,"titulo":"..."}
//   POST reto.php?accion=saltar[&fecha=...]
//   GET  reto.php?accion=estadisticas
//   GET  reto.php?accion=archivo
// ============================================================

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/tablas_nuevas.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_INTENTOS = 6;
const FECHA_INICIO_RETO = '2026-12-01';

asegurarTablasNuevas($conn);

$hoy    = date('Y-m-d');
$accion = $_GET['accion'] ?? 'estado';

// Fecha que se juega: hoy, o un día anterior del archivo
$fecha = $_GET['fecha'] ?? $hoy;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || $fecha > $hoy) $fecha = $hoy;
$esArchivo = $fecha !== $hoy;

function esViernes(string $fecha): bool {
    return date('N', strtotime($fecha)) === '5';
}

// ── Película del día ────────────────────────────────────────
function cargarReto(mysqli $conn, string $fecha): ?array {
    $stmt = $conn->prepare("SELECT fecha, numero, tmdb_id, datos FROM reto_diario WHERE fecha = ?");
    $stmt->bind_param("s", $fecha);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    if (!$fila) return null;
    $fila['datos'] = json_decode($fila['datos'], true);
    return $fila;
}

function crearRetoDeHoy(mysqli $conn, string $hoy): array {
    $usadas = [];
    $res = $conn->query("SELECT tmdb_id FROM reto_diario");
    while ($r = $res->fetch_assoc()) $usadas[(int) $r['tmdb_id']] = true;

    $semilla = crc32('moviesdb-' . $hoy);
    $datos   = null;

    // Viernes: película estrenada en cines de España esta semana
    if (esViernes($hoy)) {
        $desde = date('Y-m-d', strtotime($hoy . ' -6 days'));
        $lista = peticionHTTP(TMDB_API_BASE . "/discover/movie?api_key=" . TMDB_API_KEY
            . "&language=es-ES&region=ES&with_release_type=3|2&release_date.gte={$desde}&release_date.lte={$hoy}"
            . "&sort_by=popularity.desc&include_adult=false");
        foreach ($lista['results'] ?? [] as $p) {
            if (isset($usadas[(int) $p['id']]) || empty($p['overview'])) continue;
            $datos = prepararDatosPelicula((int) $p['id']);
            if ($datos) { $datos['estreno'] = true; break; }
        }
    }

    // Resto de días (o si no hay estreno con sinopsis): una de las mejor valoradas
    for ($i = 0; $i < 8 && !$datos; $i++) {
        $pagina = (($semilla >> 3) + $i * 7) % 15 + 1;
        $lista  = peticionHTTP(TMDB_API_BASE . "/movie/top_rated?api_key=" . TMDB_API_KEY . "&language=es-ES&page={$pagina}");
        $candidatas = array_values(array_filter($lista['results'] ?? [], function ($p) use ($usadas) {
            return !isset($usadas[(int) $p['id']]) && !empty($p['overview']) && empty($p['adult']);
        }));
        if (!$candidatas) continue;
        $elegida = $candidatas[($semilla + $i) % count($candidatas)];
        $datos   = prepararDatosPelicula((int) $elegida['id']);
    }

    if (!$datos) throw new RuntimeException('No se pudo preparar el reto de hoy (TMDB no responde)');

    $numero = (int) floor((strtotime($hoy) - strtotime(FECHA_INICIO_RETO)) / 86400) + 1;
    $json   = json_encode($datos, JSON_UNESCAPED_UNICODE);
    $stmt   = $conn->prepare("INSERT IGNORE INTO reto_diario (fecha, numero, tmdb_id, datos) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siis", $hoy, $numero, $datos['id'], $json);
    $stmt->execute();

    return cargarReto($conn, $hoy);   // si otra petición lo creó a la vez, se usa el guardado
}

function prepararDatosPelicula(int $id): ?array {
    $p = peticionHTTP(TMDB_API_BASE . "/movie/{$id}?api_key=" . TMDB_API_KEY . "&language=es-ES&append_to_response=credits,images&include_image_language=null");
    if (empty($p['id']) || empty($p['overview'])) return null;

    $director = '';
    foreach ($p['credits']['crew'] ?? [] as $c) {
        if (($c['job'] ?? '') === 'Director') { $director = $c['name']; break; }
    }
    $reparto   = array_slice(array_map(fn($a) => $a['name'], $p['credits']['cast'] ?? []), 0, 2);
    $fotograma = $p['images']['backdrops'][1]['file_path'] ?? $p['images']['backdrops'][0]['file_path'] ?? $p['backdrop_path'] ?? null;

    return [
        'id'        => (int) $p['id'],
        'titulo'    => $p['title'],
        'original'  => $p['original_title'],
        'anio'      => substr($p['release_date'] ?? '', 0, 4),
        'generos'   => array_map(fn($g) => $g['name'], $p['genres'] ?? []),
        'sinopsis'  => $p['overview'],
        'director'  => $director,
        'reparto'   => $reparto,
        'lema'      => $p['tagline'] ?? '',
        'poster'    => $p['poster_path'] ? 'https://image.tmdb.org/t/p/w500' . $p['poster_path'] : null,
        'fotograma' => $fotograma ? 'https://image.tmdb.org/t/p/w780' . $fotograma : null,
        'estreno'   => false,
    ];
}

function patrocinio(mysqli $conn, string $fecha): ?array {
    $stmt = $conn->prepare("SELECT marca, enlace, texto FROM reto_patrocinios WHERE fecha = ?");
    $stmt->bind_param("s", $fecha);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) return null;
    if ($p['enlace'] && !preg_match('#^https?://#i', $p['enlace'])) $p['enlace'] = null;
    return $p;
}

// Oculta en la sinopsis las palabras del título
function ocultarTitulo(string $texto, array $titulos): string {
    foreach ($titulos as $t) {
        foreach (preg_split('/[\s:,.\-]+/u', $t) as $palabra) {
            if (mb_strlen($palabra) >= 4) {
                $texto = preg_replace('/\b' . preg_quote($palabra, '/') . '\b/iu', '▇▇▇', $texto);
            }
        }
    }
    return $texto;
}

function normalizar(string $t): string {
    $t = mb_strtolower(trim($t));
    $t = strtr($t, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
    return preg_replace('/[^a-z0-9]/', '', $t);
}

function pistasVisibles(array $d, int $intentos, bool $terminado): array {
    $nivel  = $terminado ? MAX_INTENTOS : min(MAX_INTENTOS, $intentos + 1);
    $pistas = [['tipo' => 'sinopsis', 'texto' => ocultarTitulo($d['sinopsis'], [$d['titulo'], $d['original']])]];
    if ($nivel >= 2) $pistas[] = ['tipo' => 'anio',     'texto' => trim($d['anio'] . ' · ' . implode(', ', array_slice($d['generos'], 0, 3)), ' ·')];
    if ($nivel >= 3) $pistas[] = ['tipo' => 'director', 'texto' => $d['director'] ?: 'Desconocido'];
    if ($nivel >= 4) $pistas[] = ['tipo' => 'reparto',  'texto' => implode(' y ', $d['reparto']) ?: 'Desconocido'];
    if ($nivel >= 5) {
        $palabras = count(preg_split('/\s+/u', trim($d['titulo'])));
        $pistas[] = ['tipo' => 'titulo', 'texto' => 'Empieza por «' . mb_strtoupper(mb_substr($d['titulo'], 0, 1)) . '» y tiene ' . $palabras . ($palabras === 1 ? ' palabra' : ' palabras')];
    }
    if ($nivel >= 6 && $d['fotograma']) $pistas[] = ['tipo' => 'fotograma', 'url' => $d['fotograma']];
    return $pistas;
}

// Progreso de cada día en la sesión (si hay cuenta, también en la BD)
function &progreso(string $fecha): array {
    if (!isset($_SESSION['retos']) || !is_array($_SESSION['retos'])) $_SESSION['retos'] = [];
    if (!isset($_SESSION['retos'][$fecha])) {
        $_SESSION['retos'][$fecha] = ['intentos' => [], 'terminado' => false, 'acertado' => false];
        // No guardar en la sesión más de 40 días
        if (count($_SESSION['retos']) > 40) {
            ksort($_SESSION['retos']);
            $_SESSION['retos'] = array_slice($_SESSION['retos'], -40, null, true);
        }
    }
    return $_SESSION['retos'][$fecha];
}

function respuestaEstado(mysqli $conn, array $reto, array $prog, bool $esArchivo): array {
    $d = $reto['datos'];
    $r = [
        'success'      => true,
        'numero'       => (int) $reto['numero'],
        'fecha'        => $reto['fecha'],
        'archivo'      => $esArchivo,
        'estreno'      => !empty($d['estreno']),
        'patrocinio'   => patrocinio($conn, $reto['fecha']),
        'max_intentos' => MAX_INTENTOS,
        'intentos'     => $prog['intentos'],
        'terminado'    => $prog['terminado'],
        'acertado'     => $prog['acertado'],
        'pistas'       => pistasVisibles($d, count($prog['intentos']), $prog['terminado']),
    ];
    if ($prog['terminado']) {
        $r['solucion'] = ['id' => $d['id'], 'titulo' => $d['titulo'], 'anio' => $d['anio'], 'poster' => $d['poster']];
    }
    return $r;
}

function guardarResultado(mysqli $conn, string $fecha, array $prog, bool $esArchivo) {
    if (!estaLogueado() || !$prog['terminado']) return;
    $uid = usuarioActual();
    $n   = count($prog['intentos']);
    $ok  = $prog['acertado'] ? 1 : 0;
    $arc = $esArchivo ? 1 : 0;
    $stmt = $conn->prepare("INSERT IGNORE INTO reto_resultados (usuario_id, fecha, intentos, acertado, archivo) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isiii", $uid, $fecha, $n, $ok, $arc);
    $stmt->execute();
}

try {
    // ── ESTADÍSTICAS (solo retos jugados el mismo día) ──────
    if ($accion === 'estadisticas') {
        if (!estaLogueado()) responderJSON(['success' => true, 'logueado' => false]);
        $uid  = usuarioActual();
        $stmt = $conn->prepare("SELECT fecha, intentos, acertado FROM reto_resultados WHERE usuario_id = ? AND archivo = 0 ORDER BY fecha");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $ganadas = 0; $racha = 0; $mejor = 0; $anterior = null; $anteriorGanada = false;
        $distribucion = array_fill(1, MAX_INTENTOS, 0);
        foreach ($filas as $f) {
            $consecutivo = $anterior && (strtotime($f['fecha']) - strtotime($anterior)) === 86400;
            if ($f['acertado']) {
                $ganadas++;
                $distribucion[(int) $f['intentos']]++;
                $racha = ($consecutivo && $anteriorGanada) ? $racha + 1 : 1;
            } else {
                $racha = 0;
            }
            $mejor = max($mejor, $racha);
            $anterior = $f['fecha'];
            $anteriorGanada = (bool) $f['acertado'];
        }
        if ($anterior && $anterior !== $hoy && $anterior !== date('Y-m-d', strtotime($hoy . ' -1 day'))) $racha = 0;

        responderJSON([
            'success' => true, 'logueado' => true,
            'jugadas' => count($filas), 'ganadas' => $ganadas,
            'racha' => $racha, 'mejor_racha' => $mejor, 'distribucion' => $distribucion,
        ]);
    }

    // ── ARCHIVO: retos anteriores ───────────────────────────
    if ($accion === 'archivo') {
        $stmt = $conn->prepare("SELECT fecha, numero, datos FROM reto_diario WHERE fecha < ? ORDER BY fecha DESC LIMIT 60");
        $stmt->bind_param("s", $hoy);
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $misResultados = [];
        if (estaLogueado()) {
            $uid  = usuarioActual();
            $stmt = $conn->prepare("SELECT fecha, intentos, acertado FROM reto_resultados WHERE usuario_id = ?");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $misResultados[$r['fecha']] = $r;
        }
        foreach ($_SESSION['retos'] ?? [] as $f => $p) {
            if (!isset($misResultados[$f]) && !empty($p['terminado'])) {
                $misResultados[$f] = ['intentos' => count($p['intentos']), 'acertado' => $p['acertado'] ? 1 : 0];
            }
        }

        responderJSON(['success' => true, 'retos' => array_map(function ($f) use ($misResultados) {
            $d = json_decode($f['datos'], true);
            $r = $misResultados[$f['fecha']] ?? null;
            return [
                'fecha'     => $f['fecha'],
                'numero'    => (int) $f['numero'],
                'estreno'   => !empty($d['estreno']),
                'resultado' => $r ? ['intentos' => (int) $r['intentos'], 'acertado' => (bool) $r['acertado']] : null,
            ];
        }, $filas)]);
    }

    $reto = cargarReto($conn, $fecha);
    if (!$reto) {
        if ($esArchivo) responderJSON(['success' => false, 'error' => 'Ese día no hubo reto'], 404);
        $reto = crearRetoDeHoy($conn, $hoy);
    }
    $prog = &progreso($fecha);

    // Si ya lo jugó con su cuenta (por ejemplo desde otro dispositivo)
    if (estaLogueado() && !$prog['terminado']) {
        $uid  = usuarioActual();
        $stmt = $conn->prepare("SELECT intentos, acertado FROM reto_resultados WHERE usuario_id = ? AND fecha = ?");
        $stmt->bind_param("is", $uid, $fecha);
        $stmt->execute();
        if ($hecho = $stmt->get_result()->fetch_assoc()) {
            $prog['terminado'] = true;
            $prog['acertado']  = (bool) $hecho['acertado'];
            if (!$prog['intentos']) {
                $prog['intentos'] = array_fill(0, (int) $hecho['intentos'], ['titulo' => '·', 'correcto' => false]);
                if ($hecho['acertado']) $prog['intentos'][count($prog['intentos']) - 1]['correcto'] = true;
            }
        }
    }

    if ($accion === 'estado') {
        responderJSON(respuestaEstado($conn, $reto, $prog, $esArchivo));
    }

    if (!in_array($accion, ['adivinar', 'saltar'], true)) responderJSON(['success' => false, 'error' => 'Acción no válida'], 400);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
    if ($prog['terminado']) responderJSON(respuestaEstado($conn, $reto, $prog, $esArchivo));

    $d = $reto['datos'];
    if ($accion === 'saltar') {
        $prog['intentos'][] = ['titulo' => 'Saltado', 'correcto' => false, 'saltado' => true];
    } else {
        $data      = leerJSON();
        $idElegido = intval($data['tmdb_id'] ?? 0);
        $titulo    = limpiarTexto($data['titulo'] ?? '', 150);
        if (!$idElegido && $titulo === '') responderJSON(['success' => false, 'error' => 'Escribe una película']);
        $correcto = ($idElegido && $idElegido === (int) $d['id'])
            || (!$idElegido && in_array(normalizar($titulo), [normalizar($d['titulo']), normalizar($d['original'])], true));
        $prog['intentos'][] = ['titulo' => $titulo ?: ('#' . $idElegido), 'correcto' => $correcto];
        if ($correcto) { $prog['terminado'] = true; $prog['acertado'] = true; }
    }

    if (count($prog['intentos']) >= MAX_INTENTOS) $prog['terminado'] = true;
    guardarResultado($conn, $fecha, $prog, $esArchivo);

    responderJSON(respuestaEstado($conn, $reto, $prog, $esArchivo));

} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e, 'No se pudo cargar el reto')], 500);
}
