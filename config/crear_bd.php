<?php

$host = "localhost";
$user = "root";
$password = "";


$conn = new mysqli($host, $user, $password);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}


$sql_db = "CREATE DATABASE IF NOT EXISTS movies_db 
           CHARACTER SET utf8mb4 
           COLLATE utf8mb4_general_ci";

if ($conn->query($sql_db) === TRUE) {
    echo "Base de datos creada correctamente.<br>";
} else {
    die("Error creando la base de datos: " . $conn->error);
}


$conn->select_db("movies_db");


$sql_table = "CREATE TABLE IF NOT EXISTS peliculas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    puntuacion INT NOT NULL,
    comentario TEXT NOT NULL,
    poster VARCHAR(500),
    tmdb_id INT NULL,  /* ← NUEVA COLUMNA para el ID de TMDB */
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql_table) === TRUE) {
    echo "✅ Tabla 'peliculas' creada correctamente con tmdb_id.<br>";
} else {
    echo "❌ Error creando la tabla: " . $conn->error;
}


$sql_table_favoritos = "CREATE TABLE IF NOT EXISTS favoritos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelicula_id INT NOT NULL,
    usuario_id INT NULL,
    fecha_agregado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorito (pelicula_id, usuario_id)
)";

if ($conn->query($sql_table_favoritos) === TRUE) {
    echo "✅ Tabla 'favoritos' creada correctamente.<br>";
} else {
    echo "❌ Error creando la tabla 'favoritos': " . $conn->error . "<br>";
}


$sql_table_usuarios = "CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_usuario VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(500) DEFAULT 'default-avatar.png',
    bio TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_conexion TIMESTAMP NULL
)";

if ($conn->query($sql_table_usuarios) === TRUE) {
    echo "✅ Tabla 'usuarios' creada correctamente.<br>";
} else {
    echo "❌ Error creando la tabla 'usuarios': " . $conn->error . "<br>";
}

echo "<br>🎬 ¡Base de datos actualizada correctamente! Ahora la tabla 'peliculas' tiene la columna 'tmdb_id'.";

$conn->close();

?>