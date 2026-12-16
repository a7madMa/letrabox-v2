<?php

require_once __DIR__ . '/../conexion.php';

echo "<h2>🔍 Verificando tabla 'reviews'</h2>";

// Verificar si la tabla existe
$result = $conn->query("SHOW TABLES LIKE 'reviews'");

if ($result->num_rows > 0) {
    echo "✅ La tabla 'reviews' EXISTE.<br>";
    
    // Mostrar estructura
    echo "<h3>📋 Estructura:</h3>";
    $columns = $conn->query("DESCRIBE reviews");
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Por defecto</th></tr>";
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
    $count = $conn->query("SELECT COUNT(*) as total FROM reviews");
    $total = $count->fetch_assoc()['total'];
    echo "<p>📊 Total de reseñas: <strong>$total</strong></p>";
    
    if ($total > 0) {
        // Mostrar algunas reseñas de ejemplo
        $reviews = $conn->query("SELECT r.*, u.nombre_usuario, p.titulo 
                                 FROM reviews r
                                 JOIN usuarios u ON r.usuario_id = u.id
                                 JOIN peliculas p ON r.pelicula_id = p.id
                                 ORDER BY r.fecha DESC LIMIT 5");
        
        echo "<h3>📝 Últimas 5 reseñas:</h3>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Película</th><th>Usuario</th><th>Puntuación</th><th>Comentario</th><th>Fecha</th></tr>";
        while ($row = $reviews->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$row['titulo']}</td>";
            echo "<td>{$row['nombre_usuario']}</td>";
            echo "<td>{$row['puntuacion']}/10</td>";
            echo "<td>" . substr($row['comentario'], 0, 50) . "...</td>";
            echo "<td>{$row['fecha']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} else {
    echo "❌ La tabla 'reviews' NO existe.<br>";
    echo "<p><a href='crear_tabla_reviews.php' style='color: #0078d7;'>Crear tabla ahora</a></p>";
}

$conn->close();
?>