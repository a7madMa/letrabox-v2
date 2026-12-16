<?php
// ============================================================
// LA CADENA: recomendaciones que pasan de persona en persona.
// Cada persona ve la última película, le pone nota y añade la siguiente.
//   GET  cadena.php?accion=ver&c=CODIGO
//   GET  cadena.php?accion=listar&tipo=largas|recientes|mias
//   POST cadena.php?accion=crear   {"titulo","tmdb_id","mensaje"}
//   POST cadena.php?accion=anadir  {"c","tmdb_id","mensaje","nota_anterior"}
// ============================================================
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/tablas_nuevas.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_ESLABONES = 200;

asegurarTablasNuevas($conn);
$accion = $_GET['accion'] ?? 'ver';

function codigoCadenaValido($c) {
    return preg_match('/^[A-Za-z0-9]{8}$/', (string) $c) === 1;
}

function nuevoCodigoCadena(mysqli $conn) {
    $letras = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $c = '';
        for ($i = 0; $i < 8; $i++) $c .= $letras[random_int(0, strlen($letras) - 1)];
        $stmt = $conn->prepare("SELECT 1 FROM cadenas WHERE codigo = ?");
        $stmt->bind_param("s", $c);
        $stmt->execute();
    } while ($stmt->get_result()->num_rows > 0);
    return $c;
}

// Datos oficiales de la película (así nadie puede inventarse títulos o pósters)
function peliculaDeTMDB(int $id): ?array {
    if ($id <= 0) return null;
    $p = peticionHTTP(TMDB_API_BASE . "/movie/{$id}?api_key=" . TMDB_API_KEY . "&language=es-ES");
    if (empty($p['id']) || empty($p['title'])) return null;
    return [
        'tmdb_id' => (int) $p['id'],
        'titulo'  => mb_substr($p['title'], 0, 255),
        'anio'    => substr($p['release_date'] ?? '', 0, 4),
        'poster'  => !empty($p['poster_path']) ? 'https://image.tmdb.org/t/p/w342' . $p['poster_path'] : null,
    ];
}

function datosCadena(mysqli $conn, string $codigo): ?array {
    $stmt = $conn->prepare("
        SELECT c.id, c.codigo, c.titulo, c.creada, u.nombre_usuario AS creador
        FROM cadenas c JOIN usuarios u ON u.id = c.creador_id
        WHERE c.codigo = ?");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    $cadena = $stmt->get_result()->fetch_assoc();
    if (!$cadena) return null;

    $stmt = $conn->prepare("
        SELECT e.posicion, e.tmdb_id, e.titulo, e.anio, e.poster, e.mensaje, e.nota_anterior, e.creado,
               e.usuario_id, u.nombre_usuario, u.avatar
        FROM cadena_eslabones e JOIN usuarios u ON u.id = e.usuario_id
        WHERE e.cadena_id = ?
        ORDER BY e.posicion");
    $stmt->bind_param("i", $cadena['id']);
    $stmt->execute();
    $eslabones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $notas = array_filter(array_map(fn($e) => $e['nota_anterior'], $eslabones), fn($n) => $n !== null);
    $personas = count(array_unique(array_column($eslabones, 'usuario_id')));

    // ¿Puede añadir el siguiente eslabón el usuario actual?
    $yo = usuarioActual();
    $puede = false; $motivo = 'login';
    if ($yo) {
        $ultimo = end($eslabones);
        $yaParticipo = in_array($yo, array_map('intval', array_column($eslabones, 'usuario_id')), true);
        if (count($eslabones) >= MAX_ESLABONES) $motivo = 'completa';
        elseif ($ultimo && (int) $ultimo['usuario_id'] === $yo) $motivo = 'ultimo';
        elseif ($yaParticipo) $motivo = 'participado';
        else { $puede = true; $motivo = ''; }
    }

    foreach ($eslabones as &$e) {
        $e['posicion']      = (int) $e['posicion'];
        $e['tmdb_id']       = (int) $e['tmdb_id'];
        $e['nota_anterior'] = $e['nota_anterior'] !== null ? (int) $e['nota_anterior'] : null;
        unset($e['usuario_id']);
    }
    unset($e);

    return [
        'codigo'     => $cadena['codigo'],
        'titulo'     => $cadena['titulo'],
        'creador'    => $cadena['creador'],
        'creada'     => $cadena['creada'],
        'eslabones'  => $eslabones,
        'personas'   => $personas,
        'nota_media' => $notas ? round(array_sum($notas) / count($notas), 1) : null,
        'puede_anadir' => $puede,
        'motivo'     => $motivo,
    ];
}

function insertarEslabon(mysqli $conn, int $cadenaId, int $uid, array $peli, string $mensaje, ?int $notaAnterior) {
    // La posición se calcula dentro de una transacción para que dos personas
    // a la vez no se pisen: si coinciden, una de las dos recibe un aviso.
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("SELECT COALESCE(MAX(posicion), 0) + 1 AS siguiente FROM cadena_eslabones WHERE cadena_id = ? FOR UPDATE");
        $stmt->bind_param("i", $cadenaId);
        $stmt->execute();
        $pos = (int) $stmt->get_result()->fetch_assoc()['siguiente'];

        $stmt = $conn->prepare("INSERT INTO cadena_eslabones (cadena_id, posicion, usuario_id, tmdb_id, titulo, anio, poster, mensaje, nota_anterior)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiissssi", $cadenaId, $pos, $uid, $peli['tmdb_id'], $peli['titulo'], $peli['anio'], $peli['poster'], $mensaje, $notaAnterior);
        $stmt->execute();
        $conn->query("UPDATE cadenas SET actualizada = NOW() WHERE id = " . (int) $cadenaId);
        $conn->commit();
        return $pos;
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        if ($e->getCode() === 1062) {   // clave duplicada
            if (strpos($e->getMessage(), 'unica_pelicula') !== false) {
                responderJSON(['success' => false, 'error' => 'Esa película ya está en la cadena. Elige otra.']);
            }
            responderJSON(['success' => false, 'error' => 'Alguien ha añadido un eslabón justo ahora. Recarga y vuelve a intentarlo.']);
        }
        throw $e;
    }
}

try {
    // ── VER ─────────────────────────────────────────────────
    if ($accion === 'ver') {
        $codigo = $_GET['c'] ?? '';
        $datos  = codigoCadenaValido($codigo) ? datosCadena($conn, $codigo) : null;
        if (!$datos) responderJSON(['success' => false, 'error' => 'Esta cadena no existe'], 404);
        responderJSON(['success' => true, 'logueado' => estaLogueado()] + $datos);
    }

    // ── LISTAR ──────────────────────────────────────────────
    if ($accion === 'listar') {
        $tipo = $_GET['tipo'] ?? 'largas';
        $base = "SELECT c.codigo, c.titulo, COUNT(e.id) AS eslabones, COUNT(DISTINCT e.usuario_id) AS personas,
                        MAX(e.creado) AS ultima,
                        SUBSTRING_INDEX(GROUP_CONCAT(e.poster ORDER BY e.posicion DESC SEPARATOR '|'), '|', 4) AS posters
                 FROM cadenas c JOIN cadena_eslabones e ON e.cadena_id = c.id";
        if ($tipo === 'mias') {
            if (!estaLogueado()) responderJSON(['success' => true, 'cadenas' => []]);
            $uid  = usuarioActual();
            $stmt = $conn->prepare("$base WHERE c.id IN (SELECT cadena_id FROM cadena_eslabones WHERE usuario_id = ?)
                                    GROUP BY c.id ORDER BY ultima DESC LIMIT 12");
            $stmt->bind_param("i", $uid);
        } elseif ($tipo === 'recientes') {
            $stmt = $conn->prepare("$base GROUP BY c.id ORDER BY ultima DESC LIMIT 12");
        } else {
            $stmt = $conn->prepare("$base GROUP BY c.id ORDER BY eslabones DESC, ultima DESC LIMIT 12");
        }
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($filas as &$f) {
            $f['eslabones'] = (int) $f['eslabones'];
            $f['personas']  = (int) $f['personas'];
            $f['posters']   = array_values(array_filter(explode('|', (string) $f['posters'])));
        }
        unset($f);
        responderJSON(['success' => true, 'cadenas' => $filas]);
    }

    // A partir de aquí hace falta cuenta
    if (!estaLogueado()) responderJSON(['success' => false, 'error' => 'Inicia sesión para participar en una cadena'], 401);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
    $uid  = usuarioActual();
    $data = leerJSON();
    $mensaje = limpiarTexto($data['mensaje'] ?? '', 220);

    // ── CREAR ───────────────────────────────────────────────
    if ($accion === 'crear') {
        $creadasHoy = $conn->prepare("SELECT COUNT(*) AS n FROM cadenas WHERE creador_id = ? AND creada > NOW() - INTERVAL 1 DAY");
        $creadasHoy->bind_param("i", $uid);
        $creadasHoy->execute();
        if ((int) $creadasHoy->get_result()->fetch_assoc()['n'] >= 10) {
            responderJSON(['success' => false, 'error' => 'Ya has empezado 10 cadenas hoy. ¡Deja que crezcan!']);
        }

        $peli = peliculaDeTMDB(intval($data['tmdb_id'] ?? 0));
        if (!$peli) responderJSON(['success' => false, 'error' => 'Elige una película de la lista']);
        if ($mensaje === '') responderJSON(['success' => false, 'error' => 'Escribe por qué la recomiendas']);

        $titulo = limpiarTexto($data['titulo'] ?? '', 120) ?: 'Cadena de ' . ($_SESSION['usuario_nombre'] ?? 'cine');
        $codigo = nuevoCodigoCadena($conn);
        $stmt = $conn->prepare("INSERT INTO cadenas (codigo, titulo, creador_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $codigo, $titulo, $uid);
        $stmt->execute();
        insertarEslabon($conn, $conn->insert_id, $uid, $peli, $mensaje, null);

        responderJSON(['success' => true, 'codigo' => $codigo]);
    }

    // ── AÑADIR ESLABÓN ──────────────────────────────────────
    if ($accion === 'anadir') {
        $codigo = $data['c'] ?? '';
        $datos  = codigoCadenaValido($codigo) ? datosCadena($conn, $codigo) : null;
        if (!$datos) responderJSON(['success' => false, 'error' => 'Esta cadena no existe'], 404);

        $avisos = [
            'ultimo'      => 'El último eslabón es tuyo: pásale la cadena a otra persona.',
            'participado' => 'Ya has añadido una película a esta cadena. ¡Pásala para que siga creciendo!',
            'completa'    => 'Esta cadena ya está completa.',
        ];
        if (!$datos['puede_anadir']) responderJSON(['success' => false, 'error' => $avisos[$datos['motivo']] ?? 'No puedes añadir a esta cadena']);

        $nota = intval($data['nota_anterior'] ?? 0);
        if ($nota < 1 || $nota > 10) responderJSON(['success' => false, 'error' => 'Ponle nota (del 1 al 10) a la película anterior']);
        if ($mensaje === '') responderJSON(['success' => false, 'error' => 'Escribe por qué recomiendas tu película']);

        $peli = peliculaDeTMDB(intval($data['tmdb_id'] ?? 0));
        if (!$peli) responderJSON(['success' => false, 'error' => 'Elige una película de la lista']);

        $stmt = $conn->prepare("SELECT id FROM cadenas WHERE codigo = ?");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
        $cadenaId = (int) $stmt->get_result()->fetch_assoc()['id'];

        insertarEslabon($conn, $cadenaId, $uid, $peli, $mensaje, $nota);
        responderJSON(['success' => true, 'logueado' => true] + datosCadena($conn, $codigo));
    }

    responderJSON(['success' => false, 'error' => 'Acción no válida'], 400);

} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e, 'Error en la cadena')], 500);
}
