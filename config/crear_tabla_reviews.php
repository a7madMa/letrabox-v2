<?php

require_once '/conexion.php';


$sql = "CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelicula_id INT NOT NULL,
    usuario_id INT NOT NULL,
    puntuacion INT NOT NULL CHECK (puntuacion BETWEEN 1 AND 10),
    comentario TEXT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (pelicula_id, usuario_id)
)";

if ($conn->query($sql) === TRUE) {
    echo "✅ Tabla 'reviews' creada correctamente.<br>";


    $result = $conn->query("SHOW TABLES LIKE 'reviews'");
    if ($result->num_rows > 0) {
        echo "✅ La tabla 'reviews' existe en la base de datos.<br>";

        // Mostrar estructura de la tabla
        $columns = $conn->query("DESCRIBE reviews");
        echo "<br>📋 Estructura de la tabla:<br>";
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th></tr>";
        while ($col = $columns->fetch_assoc()) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} else {
    echo "❌ Error al crear la tabla: " . $conn->error . "<br>";
}

$conn->close();
?>