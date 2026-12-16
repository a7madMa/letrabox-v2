<?php

$host = "localhost";
$user = "root";
$password = "";
$dbname = "movies_db";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("❌ Error de conexión: " . $conn->connect_error);
}

echo "<h2>🔍 VERIFICACIÓN DE TABLAS DE PERFIL</h2>";

// Lista de tablas a verificar
$tablas = [
    'usuarios' => 'Tabla de usuarios',
    'seguidores' => 'Tabla de seguidores',
    'logros' => 'Tabla de logros',
    'usuario_logros' => 'Tabla de logros de usuarios'
];

foreach ($tablas as $tabla => $descripcion) {
    echo "<h3>$descripcion ($tabla):</h3>";

    // Verificar si existe
    $result = $conn->query("SHOW TABLES LIKE '$tabla'");
    if ($result->num_rows == 0) {
        echo "❌ La tabla '$tabla' NO existe<br><br>";
        continue;
    }

    echo "✅ La tabla existe<br>";

    // Mostrar estructura
    $columns = $conn->query("DESCRIBE $tabla");
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse; margin-bottom: 20px;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Defecto</th></tr>";
    while ($col = $columns->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Mostrar número de registros
    $count = $conn->query("SELECT COUNT(*) as total FROM $tabla");
    $row = $count->fetch_assoc();
    echo "📊 Total registros: " . $row['total'] . "<br><br>";
}

// Verificar columnas añadidas a peliculas
echo "<h3>Verificando columnas en tabla 'peliculas':</h3>";
$result = $conn->query("SHOW COLUMNS FROM peliculas");
$tieneUsuarioId = false;
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>Campo</th><th>Tipo</th></tr>";
while ($col = $result->fetch_assoc()) {
    echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td></tr>";
    if ($col['Field'] == 'usuario_id') {
        $tieneUsuarioId = true;
    }
}
echo "</table>";

if ($tieneUsuarioId) {
    echo "<br>✅ La columna 'usuario_id' existe en peliculas";
} else {
    echo "<br>❌ La columna 'usuario_id' NO existe en peliculas";
}

// Verificar columnas añadidas a favoritos
echo "<h3>Verificando columnas en tabla 'favoritos':</h3>";
$result = $conn->query("SHOW COLUMNS FROM favoritos");
$tieneUsuarioId = false;
echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
echo "<tr><th>Campo</th><th>Tipo</th></tr>";
while ($col = $result->fetch_assoc()) {
    echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td></tr>";
    if ($col['Field'] == 'usuario_id') {
        $tieneUsuarioId = true;
    }
}
echo "</table>";

if ($tieneUsuarioId) {
    echo "<br>✅ La columna 'usuario_id' existe en favoritos";
} else {
    echo "<br>❌ La columna 'usuario_id' NO existe en favoritos";
}

// Verificar logros
echo "<h3>🏆 Logros disponibles:</h3>";
$logros = $conn->query("SELECT * FROM logros");
if ($logros->num_rows > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Descripción</th><th>Icono</th><th>Condición</th></tr>";
    while ($logro = $logros->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$logro['id']}</td>";
        echo "<td>{$logro['nombre']}</td>";
        echo "<td>{$logro['descripcion']}</td>";
        echo "<td>{$logro['icono']}</td>";
        echo "<td>{$logro['condicion']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "No hay logros insertados";
}

$conn->close();

echo "<br><br>";
echo "<hr>";
echo "<h2>✅ VERIFICACIÓN COMPLETADA</h2>";
?>