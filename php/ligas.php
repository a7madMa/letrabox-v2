<?php
// ============================================================
// LIGAS DE "CINE A CIEGAS"
// Grupos de amigos que compiten en el reto diario.
// Puntos por reto: 6 si aciertas al primer intento, 5 al segundo... 1 al sexto, 0 si fallas.
// Los retos del archivo no cuentan (solo vale jugar el mismo día).
//   GET  ligas.php?accion=mias
//   GET  ligas.php?accion=ver&c=CODIGO
//   POST ligas.php?accion=crear  {"nombre"}
//   POST ligas.php?accion=unirse {"c"}
//   POST ligas.php?accion=salir  {"c"}
// ============================================================
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/tablas_nuevas.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MAX_MIEMBROS = 50;
const MAX_LIGAS_POR_USUARIO = 20;

asegurarTablasNuevas($conn);
$accion = $_GET['accion'] ?? 'mias';

function codigoLigaValido($c) {
    return preg_match('/^[A-Z2-9]{6}$/', (string) $c) === 1;
}

function ligaPorCodigo(mysqli $conn, string $codigo): ?array {
    $stmt = $conn->prepare("SELECT l.id, l.codigo, l.nombre, l.creada, u.nombre_usuario AS creador
                            FROM ligas l JOIN usuarios u ON u.id = l.creador_id WHERE l.codigo = ?");
    $stmt->bind_param("s", $codigo);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

// Lunes de la semana de una fecha
function lunesDe(string $fecha): string {
    return date('Y-m-d', strtotime($fecha . ' -' . (date('N', strtotime($fecha)) - 1) . ' days'));
}

function clasificacion(mysqli $conn, int $ligaId, string $desde, string $hasta): array {
    $stmt = $conn->prepare("
        SELECT u.id, u.nombre_usuario, u.avatar,
               COALESCE(SUM(CASE WHEN r.acertado = 1 THEN 7 - r.intentos ELSE 0 END), 0) AS puntos,
               COUNT(r.id) AS jugados,
               COALESCE(SUM(r.acertado), 0) AS acertados
        FROM liga_miembros m
        JOIN usuarios u ON u.id = m.usuario_id
        LEFT JOIN reto_resultados r ON r.usuario_id = u.id AND r.archivo = 0 AND r.fecha BETWEEN ? AND ?
        WHERE m.liga_id = ?
        GROUP BY u.id, u.nombre_usuario, u.avatar
        ORDER BY puntos DESC, acertados DESC, u.nombre_usuario");
    $stmt->bind_param("ssi", $desde, $hasta, $ligaId);
    $stmt->execute();
    return array_map(fn($f) => [
        'id' => (int) $f['id'], 'nombre' => $f['nombre_usuario'], 'avatar' => $f['avatar'],
        'puntos' => (int) $f['puntos'], 'jugados' => (int) $f['jugados'], 'acertados' => (int) $f['acertados'],
    ], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));
}

function esMiembro(mysqli $conn, int $ligaId, ?int $uid): bool {
    if (!$uid) return false;
    $stmt = $conn->prepare("SELECT 1 FROM liga_miembros WHERE liga_id = ? AND usuario_id = ?");
    $stmt->bind_param("ii", $ligaId, $uid);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

try {
    $hoy = date('Y-m-d');
    $uid = usuarioActual();

    // ── VER UNA LIGA ────────────────────────────────────────
    if ($accion === 'ver') {
        $codigo = strtoupper(trim($_GET['c'] ?? ''));
        $liga = codigoLigaValido($codigo) ? ligaPorCodigo($conn, $codigo) : null;
        if (!$liga) responderJSON(['success' => false, 'error' => 'Esa liga no existe'], 404);
        $id = (int) $liga['id'];

        $lunes         = lunesDe($hoy);
        $lunesAnterior = date('Y-m-d', strtotime($lunes . ' -7 days'));
        $domingoAnt    = date('Y-m-d', strtotime($lunes . ' -1 day'));

        // Resultado de hoy de cada miembro (sin enseñar la respuesta)
        $stmt = $conn->prepare("
            SELECT u.id, u.nombre_usuario, r.intentos, r.acertado
            FROM liga_miembros m JOIN usuarios u ON u.id = m.usuario_id
            LEFT JOIN reto_resultados r ON r.usuario_id = u.id AND r.fecha = ? AND r.archivo = 0
            WHERE m.liga_id = ?
            ORDER BY r.acertado DESC, r.intentos IS NULL, r.intentos, u.nombre_usuario");
        $stmt->bind_param("si", $hoy, $id);
        $stmt->execute();
        $hoyFilas = array_map(fn($f) => [
            'id' => (int) $f['id'], 'nombre' => $f['nombre_usuario'],
            'jugado' => $f['intentos'] !== null,
            'intentos' => $f['intentos'] !== null ? (int) $f['intentos'] : null,
            'acertado' => (bool) $f['acertado'],
        ], $stmt->get_result()->fetch_all(MYSQLI_ASSOC));

        $semanaPasada = clasificacion($conn, $id, $lunesAnterior, $domingoAnt);
        $campeon = ($semanaPasada && $semanaPasada[0]['puntos'] > 0) ? $semanaPasada[0] : null;

        responderJSON([
            'success'  => true,
            'codigo'   => $liga['codigo'],
            'nombre'   => $liga['nombre'],
            'creador'  => $liga['creador'],
            'logueado' => (bool) $uid,
            'yo'       => $uid,
            'soy_miembro' => esMiembro($conn, $id, $uid),
            'hoy'      => $hoyFilas,
            'semana'   => clasificacion($conn, $id, $lunes, $hoy),
            'total'    => clasificacion($conn, $id, '2000-01-01', $hoy),
            'campeon_semana_pasada' => $campeon,
            'desde_semana' => $lunes,
        ]);
    }

    if (!$uid) responderJSON(['success' => false, 'error' => 'Inicia sesión para usar las ligas', 'logueado' => false], 401);

    // ── MIS LIGAS ───────────────────────────────────────────
    if ($accion === 'mias') {
        $lunes = lunesDe($hoy);
        $stmt = $conn->prepare("
            SELECT l.id, l.codigo, l.nombre, (SELECT COUNT(*) FROM liga_miembros x WHERE x.liga_id = l.id) AS miembros
            FROM ligas l JOIN liga_miembros m ON m.liga_id = l.id
            WHERE m.usuario_id = ? ORDER BY l.nombre");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $ligas = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $l) {
            $clas = clasificacion($conn, (int) $l['id'], $lunes, $hoy);
            $pos = array_search($uid, array_column($clas, 'id'), true);
            $ligas[] = [
                'codigo' => $l['codigo'], 'nombre' => $l['nombre'], 'miembros' => (int) $l['miembros'],
                'mi_posicion' => $pos === false ? null : $pos + 1,
                'lider' => $clas && $clas[0]['puntos'] > 0 ? $clas[0]['nombre'] : null,
            ];
        }
        responderJSON(['success' => true, 'ligas' => $ligas]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') responderJSON(['success' => false, 'error' => 'Método no permitido'], 405);
    $data = leerJSON();

    // ── CREAR ───────────────────────────────────────────────
    if ($accion === 'crear') {
        $nombre = limpiarTexto($data['nombre'] ?? '', 60);
        if (mb_strlen($nombre) < 2) responderJSON(['success' => false, 'error' => 'Ponle un nombre a la liga']);

        $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM liga_miembros WHERE usuario_id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        if ((int) $stmt->get_result()->fetch_assoc()['n'] >= MAX_LIGAS_POR_USUARIO) {
            responderJSON(['success' => false, 'error' => 'Estás en demasiadas ligas (máximo ' . MAX_LIGAS_POR_USUARIO . ')']);
        }

        $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $codigo = '';
            for ($i = 0; $i < 6; $i++) $codigo .= $letras[random_int(0, strlen($letras) - 1)];
        } while (ligaPorCodigo($conn, $codigo));

        $stmt = $conn->prepare("INSERT INTO ligas (codigo, nombre, creador_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $codigo, $nombre, $uid);
        $stmt->execute();
        $ligaId = $conn->insert_id;
        $stmt = $conn->prepare("INSERT INTO liga_miembros (liga_id, usuario_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $ligaId, $uid);
        $stmt->execute();
        responderJSON(['success' => true, 'codigo' => $codigo]);
    }

    $codigo = strtoupper(trim($data['c'] ?? ''));
    $liga = codigoLigaValido($codigo) ? ligaPorCodigo($conn, $codigo) : null;
    if (!$liga) responderJSON(['success' => false, 'error' => 'Esa liga no existe']);
    $ligaId = (int) $liga['id'];

    // ── UNIRSE ──────────────────────────────────────────────
    if ($accion === 'unirse') {
        if (esMiembro($conn, $ligaId, $uid)) responderJSON(['success' => true, 'codigo' => $codigo]);
        $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM liga_miembros WHERE liga_id = ?");
        $stmt->bind_param("i", $ligaId);
        $stmt->execute();
        if ((int) $stmt->get_result()->fetch_assoc()['n'] >= MAX_MIEMBROS) responderJSON(['success' => false, 'error' => 'La liga está llena']);
        $stmt = $conn->prepare("INSERT IGNORE INTO liga_miembros (liga_id, usuario_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $ligaId, $uid);
        $stmt->execute();
        responderJSON(['success' => true, 'codigo' => $codigo]);
    }

    // ── SALIR ───────────────────────────────────────────────
    if ($accion === 'salir') {
        $stmt = $conn->prepare("DELETE FROM liga_miembros WHERE liga_id = ? AND usuario_id = ?");
        $stmt->bind_param("ii", $ligaId, $uid);
        $stmt->execute();
        // Una liga sin nadie se borra
        $conn->query("DELETE FROM ligas WHERE id = $ligaId AND NOT EXISTS (SELECT 1 FROM liga_miembros WHERE liga_id = $ligaId)");
        responderJSON(['success' => true]);
    }

    responderJSON(['success' => false, 'error' => 'Acción no válida'], 400);

} catch (Throwable $e) {
    responderJSON(['success' => false, 'error' => errorInterno($e, 'Error en la liga')], 500);
}
