<?php
// ============================================================
// RETO DIARIO "CINE A CIEGAS"
// La misma película para todo el mundo cada día. El servidor guarda
// la solución y solo manda las pistas que tocan, así no se puede hacer trampa.
//   GET  reto.php?accion=estado
//   POST reto.php?accion=adivinar   {"tmdb_id":123,"titulo":"..."}
//   POST reto.php?accion=saltar
//   GET  reto.php?accion=estadisticas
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

// ── Película del día ────────────────────────────────────────
function obtenerRetoDeHoy(mysqli $conn, string $hoy): array {
    $stmt = $conn->prepare("SELECT numero, tmdb_id, datos FROM reto_diario WHERE fecha = ?");
    $stmt->bind_param("s", $hoy);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    if ($fila) {
        $fila['datos'] = json_decode($fila['datos'], true);
        return $fila;
    }

    // Películas ya usadas (para no repetir)
    $usadas = [];
    $res = $conn->query("SELECT tmdb_id FROM reto_diario");
    while ($r = $res->fetch_assoc()) $usadas[(int) $r['tmdb_id']] = true;

    // Elección "aleatoria" pero igual para todos ese día
    $semilla = crc32('moviesdb-' . $hoy);
    $datos   = null;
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

    if (!$datos) {
        throw new RuntimeException('No se pudo preparar el reto de hoy (TMDB no responde)');
    }

    $numero = (int) floor((strtotime($hoy) - strtotime(FECHA_INICIO_RETO)) / 86400) + 1;
    $json   = json_encode($datos, JSON_UNESCAPED_UNICODE);
    $stmt   = $conn->prepare("INSERT IGNORE INTO reto_diario (fecha, numero, tmdb_id, datos) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siis", $hoy, $numero, $datos['id'], $json);
    $stmt->execute();

    // Si otra petición lo ha creado a la vez, se usa el que quedó guardado
    return obtenerRetoDeHoy($conn, $hoy);
}

function prepararDatosPelicula(int $id): ?array {
    $p = peticionHTTP(TMDB_API_BASE . "/movie/{$id}?api_key=" . TMDB_API_KEY . "&language=es-ES&append_to_response=credits,images&include_image_language=null");
    if (empty($p['id']) || empty($p['overview'])) return null;

    $director = '';
    foreach ($p['credits']['crew'] ?? [] as $c) {
        if (($c['job'] ?? '') === 'Director') { $director = $c['name']; break; }
    }
    $reparto = array_slice(array_map(fn($a) => $a['name'], $p['credits']['cast'] ?? []), 0, 2);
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
    ];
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

// Pistas que se ven según los intentos gastados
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

// Progreso del jugador (en la sesión; si ha iniciado sesión también en la BD)
function &progresoDeHoy(string $hoy): array {
    if (!isset($_SESSION['reto']) || ($_SESSION['reto']['fecha'] ?? '') !== $hoy) {
        $_SESSION['reto'] = ['fecha' => $hoy, 'intentos' => [], 'terminado' => false, 'acertado' => false];
    }
    return $_SESSION['reto'];
}

function respuestaEstado(array $reto, array $prog): array {
    $d = $reto['datos'];
    $r = [
        'success'      => true,
        'numero'       => (int) $reto['numero'],
        'fecha'        => date('Y-m-d'),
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

function guardarResultado(mysqli $conn, string $hoy, array $prog) {
    if (!estaLogueado() || !$prog['terminado']) return;
    $uid = usuarioActual();
    $n   = count($prog['intentos']);
    $ok  = $prog['acertado'] ? 1 : 0;
    $stmt = $conn->prepare("INSERT IGNORE INTO reto_resultados (usuario_id, fecha, intentos, acertado) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isii", $uid, $hoy, $n, $ok);
    $stmt->execute();
}

try {
    if ($accion === 'estadisticas') {
        if (!estaLogueado()) responderJSON(['success' => true, 'logueado' => false]);
        $uid  = usuarioActual();
        $stmt = $conn->prepare("SELECT fecha, intentos, acertado FROM reto_resultados WHERE usuario_id = ? ORDER BY fecha");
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
        // La racha se pierde si el último reto jugado no fue ni hoy ni ayer
        if ($anterior && $anterior !== $hoy && $anterior !== date('Y-m-d', strtotime($hoy . ' -1 day'))) {
            $racha = 0;
        }

        responderJSON([
            'success' => true, 'logueado' => true,
            'jugadas' => count($filas), 'ganadas' => $ganadas,
            'racha' => $racha, 'mejor_racha' => $mejor,
            'distribucion' => $distribucion,
        ]);
    }

    $reto = obtenerRetoDeHoy($conn, $hoy);
    $prog = &progresoDeHoy($hoy);

    // Si ya lo jugó hoy con su cuenta (por ejemplo desde otro dispositivo)
    if (estaLogueado() && !$prog['terminado']) {
        $uid  = usuarioActual();
        $stmt = $conn->prepare("SELECT intentos, acertado FROM reto_resultados WHERE usuario_id = ? AND fecha = ?");
        $stmt->bind_param("is", $uid, $hoy);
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
        responderJSON(respuestaEstado($reto, $prog));
    }

    if (!in_array($accion, ['adivinar', 'saltar'], true)) {
        responderJSON(['success' => false, 'error' => 'Acción no válida'], 400);
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
    }
    if ($prog['terminado']) {
        responderJSON(respuestaEstado($reto, $prog));
    }

    $d = $reto['datos'];
    if ($accion === 'saltar') {
        $prog['intentos'][] = ['titulo' => 'Saltado', 'correcto' => false, 'saltado' => true];
    } else {
        $data    = leerJSON();
        $idElegido = intval($data['tmdb_id'] ?? 0);
        $titulo  = limpiarTexto($data['titulo'] ?? '', 150);
        if (!$idElegido && $titulo === '') {
            responderJSON(['success' => false, 'error' => 'Escribe una película']);
        }
        $correcto = ($idElegido && $idElegido === (int) $d['id'])
            || (!$idElegido && in_array(normalizar($titulo), [normalizar($d['titulo']), normalizar($d['original'])], true));
        $prog['intentos'][] = ['titulo' => $titulo ?: ('#' . $idElegido), 'correcto' => $correcto];
        if ($correcto) {
            $prog['terminado'] = true;
            $prog['acertado']  = true;
        }
    }

    if (count($prog['intentos']) >= MAX_INTENTOS) {
        $prog['terminado'] = true;
    }
    guardarResultado($conn, $hoy, $prog);

    responderJSON(respuestaEstado($reto, $prog));

} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e, 'No se pudo cargar el reto de hoy')], 500);
}
