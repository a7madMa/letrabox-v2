<?php
// ============================================================
// ELEGIR PELÍCULA EN GRUPO
// Alguien crea una sala, comparte el enlace y cada persona vota
// sí/no en su móvil. Hay "match" cuando todos dicen que sí.
//   POST sala.php?accion=crear    {"apodo","genero","plataforma"}
//   POST sala.php?accion=unirse   {"codigo","apodo"}
//   GET  sala.php?accion=estado&codigo=XXXXXX&token=...
//   POST sala.php?accion=votar    {"codigo","token","tmdb_id","voto"}
// ============================================================

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/tablas_nuevas.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_PARTICIPANTES = 12;
const PELICULAS_POR_SALA = 30;

asegurarTablasNuevas($conn);
$accion = $_GET['accion'] ?? '';

function limpiarApodo($apodo) {
    $apodo = limpiarTexto($apodo, 30);
    return $apodo !== '' ? $apodo : 'Invitado';
}

function codigoValido($codigo) {
    return preg_match('/^[A-Z2-9]{6}$/', (string) $codigo) === 1;
}

function nuevoCodigo(mysqli $conn) {
    $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // sin 0/O ni 1/I para no confundir
    do {
        $codigo = '';
        for ($i = 0; $i < 6; $i++) $codigo .= $letras[random_int(0, strlen($letras) - 1)];
        $stmt = $conn->prepare("SELECT 1 FROM salas WHERE codigo = ?");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
    } while ($stmt->get_result()->num_rows > 0);
    return $codigo;
}

function anadirParticipante(mysqli $conn, $codigo, $apodo) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM sala_participantes WHERE sala = ?");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    if ((int) $stmt->get_result()->fetch_assoc()['n'] >= MAX_PARTICIPANTES) {
        responderJSON(['success' => false, 'error' => 'La sala está llena (máximo ' . MAX_PARTICIPANTES . ' personas)']);
    }
    $token = bin2hex(random_bytes(16));
    $stmt = $conn->prepare("INSERT INTO sala_participantes (sala, token, apodo) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $codigo, $token, $apodo);
    $stmt->execute();
    return $token;
}

function participantePorToken(mysqli $conn, $codigo, $token) {
    if (!codigoValido($codigo) || !preg_match('/^[a-f0-9]{32}$/', (string) $token)) return null;
    $stmt = $conn->prepare("SELECT id, apodo FROM sala_participantes WHERE sala = ? AND token = ?");
    $stmt->bind_param("ss", $codigo, $token);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function cargarSala(mysqli $conn, $codigo) {
    $stmt = $conn->prepare("SELECT codigo, nombre, peliculas, creada FROM salas WHERE codigo = ?");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $sala = $stmt->get_result()->fetch_assoc();
    if ($sala) $sala['peliculas'] = json_decode($sala['peliculas'], true);
    return $sala;
}

try {
    // ── CREAR ───────────────────────────────────────────────
    if ($accion === 'crear') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);

        // Freno sencillo: máximo 10 salas por hora desde la misma sesión
        $creadas = array_filter($_SESSION['salas_creadas'] ?? [], fn($t) => $t > time() - 3600);
        if (count($creadas) >= 10) {
            responderJSON(['success' => false, 'error' => 'Has creado muchas salas seguidas. Espera un poco.']);
        }
        $creadas[] = time();
        $_SESSION['salas_creadas'] = array_values($creadas);

        // Limpieza: las salas duran 2 días
        $conn->query("DELETE FROM salas WHERE creada < NOW() - INTERVAL 2 DAY");

        $data       = leerJSON();
        $apodo      = limpiarApodo($data['apodo'] ?? '');
        $genero     = intval($data['genero'] ?? 0);
        $plataforma = intval($data['plataforma'] ?? 0);

        $filtros = '&vote_count.gte=300&include_adult=false&sort_by=popularity.desc';
        if ($genero)     $filtros .= '&with_genres=' . $genero;
        if ($plataforma) $filtros .= '&watch_region=ES&with_watch_providers=' . $plataforma . '&with_watch_monetization_types=flatrate|free|ads';

        $peliculas = [];
        $vistas    = [];
        $paginas   = [random_int(1, 3), random_int(4, 8)];
        foreach ($paginas as $pagina) {
            $res = peticionHTTP(TMDB_API_BASE . "/discover/movie?api_key=" . TMDB_API_KEY . "&language=es-ES&region=ES&page={$pagina}{$filtros}");
            foreach ($res['results'] ?? [] as $p) {
                if (isset($vistas[$p['id']]) || empty($p['poster_path'])) continue;
                $vistas[$p['id']] = true;
                $peliculas[] = [
                    'id'       => (int) $p['id'],
                    'titulo'   => $p['title'],
                    'anio'     => substr($p['release_date'] ?? '', 0, 4),
                    'nota'     => round((float) ($p['vote_average'] ?? 0), 1),
                    'poster'   => 'https://image.tmdb.org/t/p/w500' . $p['poster_path'],
                    'sinopsis' => mb_substr($p['overview'] ?? '', 0, 240),
                ];
            }
        }
        // Si con los filtros salen pocas, se prueba la primera página
        if (count($peliculas) < 10) {
            $res = peticionHTTP(TMDB_API_BASE . "/discover/movie?api_key=" . TMDB_API_KEY . "&language=es-ES&region=ES&page=1{$filtros}");
            foreach ($res['results'] ?? [] as $p) {
                if (isset($vistas[$p['id']]) || empty($p['poster_path'])) continue;
                $vistas[$p['id']] = true;
                $peliculas[] = ['id' => (int) $p['id'], 'titulo' => $p['title'], 'anio' => substr($p['release_date'] ?? '', 0, 4),
                    'nota' => round((float) ($p['vote_average'] ?? 0), 1), 'poster' => 'https://image.tmdb.org/t/p/w500' . $p['poster_path'],
                    'sinopsis' => mb_substr($p['overview'] ?? '', 0, 240)];
            }
        }
        if (count($peliculas) === 0) {
            responderJSON(['success' => false, 'error' => 'Ahora mismo no se pueden cargar películas de TMDB. Inténtalo en un momento.']);
        }
        if (count($peliculas) < 5) {
            responderJSON(['success' => false, 'error' => 'No hay suficientes películas con esos filtros. Prueba con otro género o plataforma.']);
        }

        shuffle($peliculas);
        $peliculas = array_slice($peliculas, 0, PELICULAS_POR_SALA);

        $codigo = nuevoCodigo($conn);
        $nombre = 'Sala de ' . $apodo;
        $json   = json_encode($peliculas, JSON_UNESCAPED_UNICODE);
        $stmt   = $conn->prepare("INSERT INTO salas (codigo, nombre, peliculas) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $codigo, $nombre, $json);
        $stmt->execute();

        $token = anadirParticipante($conn, $codigo, $apodo);
        responderJSON(['success' => true, 'codigo' => $codigo, 'token' => $token]);
    }

    // ── UNIRSE ──────────────────────────────────────────────
    if ($accion === 'unirse') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
        $data   = leerJSON();
        $codigo = strtoupper(trim($data['codigo'] ?? ''));
        if (!codigoValido($codigo) || !cargarSala($conn, $codigo)) {
            responderJSON(['success' => false, 'error' => 'Esa sala no existe o ya ha caducado']);
        }
        $token = anadirParticipante($conn, $codigo, limpiarApodo($data['apodo'] ?? ''));
        responderJSON(['success' => true, 'codigo' => $codigo, 'token' => $token]);
    }

    // ── VOTAR ───────────────────────────────────────────────
    if ($accion === 'votar') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
        $data   = leerJSON();
        $codigo = strtoupper(trim($data['codigo'] ?? ''));
        $yo     = participantePorToken($conn, $codigo, $data['token'] ?? '');
        $sala   = $yo ? cargarSala($conn, $codigo) : null;
        if (!$yo || !$sala) responderJSON(['success' => false, 'error' => 'No estás en esta sala'], 403);

        $tmdb_id = intval($data['tmdb_id'] ?? 0);
        $ids     = array_column($sala['peliculas'], 'id');
        if (!in_array($tmdb_id, $ids, true)) responderJSON(['success' => false, 'error' => 'Película no válida']);

        $voto = !empty($data['voto']) ? 1 : 0;
        $stmt = $conn->prepare("REPLACE INTO sala_votos (participante_id, tmdb_id, voto) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $yo['id'], $tmdb_id, $voto);
        $stmt->execute();
        $_GET['codigo'] = $codigo;
        $_GET['token']  = $data['token'];
        $accion = 'estado';
    }

    // ── ESTADO ──────────────────────────────────────────────
    if ($accion === 'estado') {
        $codigo = strtoupper(trim($_GET['codigo'] ?? ''));
        $sala   = codigoValido($codigo) ? cargarSala($conn, $codigo) : null;
        if (!$sala) responderJSON(['success' => false, 'error' => 'Esa sala no existe o ya ha caducado'], 404);
        $yo = participantePorToken($conn, $codigo, $_GET['token'] ?? '');

        $stmt = $conn->prepare("
            SELECT p.id, p.apodo, COUNT(v.tmdb_id) AS votadas
            FROM sala_participantes p
            LEFT JOIN sala_votos v ON v.participante_id = p.id
            WHERE p.sala = ?
            GROUP BY p.id, p.apodo
            ORDER BY p.id");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
        $participantes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $total = count($participantes);

        $stmt = $conn->prepare("
            SELECT v.tmdb_id, SUM(v.voto) AS si, COUNT(*) AS votos
            FROM sala_votos v JOIN sala_participantes p ON p.id = v.participante_id
            WHERE p.sala = ?
            GROUP BY v.tmdb_id");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
        $recuento = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $recuento[(int) $r['tmdb_id']] = $r;

        $porId = [];
        foreach ($sala['peliculas'] as $p) $porId[$p['id']] = $p;

        // Match = todos los participantes (mínimo 2) han dicho que sí
        $matches = [];
        $ranking = [];
        foreach ($recuento as $id => $r) {
            if (!isset($porId[$id])) continue;
            if ($total >= 2 && (int) $r['si'] === $total) $matches[] = $porId[$id];
            if ((int) $r['si'] > 0) $ranking[] = $porId[$id] + ['si' => (int) $r['si']];
        }
        usort($ranking, fn($a, $b) => $b['si'] <=> $a['si']);

        $misVotos = [];
        if ($yo) {
            $stmt = $conn->prepare("SELECT tmdb_id, voto FROM sala_votos WHERE participante_id = ?");
            $stmt->bind_param("i", $yo['id']);
            $stmt->execute();
            foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $v) $misVotos[(int) $v['tmdb_id']] = (bool) $v['voto'];
        }

        responderJSON([
            'success'       => true,
            'codigo'        => $codigo,
            'nombre'        => $sala['nombre'],
            'soy'           => $yo ? $yo['apodo'] : null,
            'participantes' => array_map(fn($p) => ['apodo' => $p['apodo'], 'votadas' => (int) $p['votadas']], $participantes),
            'peliculas'     => $sala['peliculas'],
            'mis_votos'     => (object) $misVotos,
            'matches'       => $matches,
            'ranking'       => array_slice($ranking, 0, 5),
        ]);
    }

    responderJSON(['success' => false, 'error' => 'Acción no válida'], 400);

} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e, 'Error en la sala')], 500);
}
