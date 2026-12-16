<?php


require_once 'conexion.php';

echo "<h2>🎮 Creando tablas para el juego 'Cine a Ciegas'</h2>";

// 1. Tabla para estadísticas del juego
$sql1 = "CREATE TABLE IF NOT EXISTS juego_cine_ciegas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    pelicula_id INT NOT NULL,
    acertado BOOLEAN DEFAULT FALSE,
    intentos INT DEFAULT 0,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
)";

if ($conn->query($sql1) === TRUE) {
    echo "✅ Tabla 'juego_cine_ciegas' creada correctamente.<br>";
} else {
    echo "❌ Error al crear tabla 'juego_cine_ciegas': " . $conn->error . "<br>";
}

// 2. Tabla para ranking
$sql2 = "CREATE TABLE IF NOT EXISTS ranking_cine_ciegas (
    usuario_id INT PRIMARY KEY,
    puntos INT DEFAULT 0,
    racha INT DEFAULT 0,
    partidas_jugadas INT DEFAULT 0,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
)";

if ($conn->query($sql2) === TRUE) {
    echo "✅ Tabla 'ranking_cine_ciegas' creada correctamente.<br>";
} else {
    echo "❌ Error al crear tabla 'ranking_cine_ciegas': " . $conn->error . "<br>";
}

// Verificar que las tablas se crearon
echo "<br>🔍 Verificando tablas creadas:<br>";

$tables = ['juego_cine_ciegas', 'ranking_cine_ciegas'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✅ Tabla '$table' existe<br>";

        // Mostrar estructura
        $columns = $conn->query("DESCRIBE $table");
        echo "<div style='margin-left:20px; font-size:0.9em; color:#666;'>";
        echo "Campos: ";
        $campos = [];
        while ($col = $columns->fetch_assoc()) {
            $campos[] = $col['Field'];
        }
        echo implode(', ', $campos);
        echo "</div>";
    } else {
        echo "❌ Tabla '$table' NO existe<br>";
    }
}

$conn->close();

echo "<br><hr>";
echo "<h3 style='color: green;'>✅ TABLAS CREADAS CORRECTAMENTE</h3>";
echo "<p>Ya puedes usar el juego 'Cine a Ciegas'</p>";
echo "<p><a href='../html/cine_a_ciegas.html' style='color: #0078d7;'>Ir al juego →</a></p>";
?>