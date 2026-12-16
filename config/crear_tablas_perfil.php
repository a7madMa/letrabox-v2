<?php

$host = "localhost";
$user = "root";
$password = "";
$dbname = "movies_db";

// Conectar a MySQL
$conn = new mysqli($host, $user, $password);

if ($conn->connect_error) {
    die("❌ Error de conexión: " . $conn->connect_error);
}

echo "✅ Conectado a MySQL<br>";

// Seleccionar la base de datos
if (!$conn->select_db($dbname)) {
    die("❌ La base de datos '$dbname' no existe. Ejecuta primero crear_bd.php");
}

echo "✅ Base de datos '$dbname' seleccionada<br><br>";

// Array con todas las consultas SQL
$queries = [
    // 1. Crear tabla de usuarios
    "CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre_usuario VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        avatar VARCHAR(500) DEFAULT 'default-avatar.png',
        bio TEXT,
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        ultima_conexion TIMESTAMP NULL,
        es_admin BOOLEAN DEFAULT FALSE
    )",

    // 2. Crear tabla de seguidores
    "CREATE TABLE IF NOT EXISTS seguidores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        seguidor_id INT NOT NULL,
        fecha_seguimiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        FOREIGN KEY (seguidor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        UNIQUE KEY unique_seguimiento (usuario_id, seguidor_id)
    )",

    // 3. Añadir columna usuario_id a peliculas (si no existe)
    "ALTER TABLE peliculas ADD COLUMN IF NOT EXISTS usuario_id INT NULL",

    // 4. Añadir foreign key a peliculas
    "ALTER TABLE peliculas ADD FOREIGN KEY IF NOT EXISTS fk_peliculas_usuario (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL",

    // 5. Añadir columna usuario_id a favoritos
    "ALTER TABLE favoritos ADD COLUMN IF NOT EXISTS usuario_id INT NULL",

    // 6. Añadir foreign key a favoritos
    "ALTER TABLE favoritos ADD FOREIGN KEY IF NOT EXISTS fk_favoritos_usuario (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL",

    // 7. Crear tabla de logros
    "CREATE TABLE IF NOT EXISTS logros (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        descripcion TEXT,
        icono VARCHAR(50),
        condicion VARCHAR(50)
    )",

    // 8. Crear tabla de logros de usuarios
    "CREATE TABLE IF NOT EXISTS usuario_logros (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT NOT NULL,
        logro_id INT NOT NULL,
        fecha_obtenido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        FOREIGN KEY (logro_id) REFERENCES logros(id) ON DELETE CASCADE,
        UNIQUE KEY unique_logro (usuario_id, logro_id)
    )",

    // 9. Insertar logros iniciales (solo si no existen)
    "INSERT IGNORE INTO logros (nombre, descripcion, icono, condicion) VALUES
        ('Principiante', 'Agrega tu primera película', '🎬', 'pelicula_1'),
        ('Cinéfilo', 'Agrega 10 películas', '📀', 'peliculas_10'),
        ('Master del Cine', 'Agrega 50 películas', '🏆', 'peliculas_50'),
        ('Fanático', 'Tienes 5 películas favoritas', '❤️', 'favoritos_5'),
        ('Coleccionista', 'Tienes 20 películas favoritas', '💎', 'favoritos_20'),
        ('Crítico', 'Deja 10 comentarios en películas', '✍️', 'comentarios_10')"
];

// Ejecutar cada consulta
$successCount = 0;
$errorCount = 0;

echo "<h3>📦 Creando tablas y estructuras...</h3>";

foreach ($queries as $index => $query) {
    if ($conn->query($query) === TRUE) {
        $successCount++;
        echo "✅ Consulta " . ($index + 1) . " ejecutada correctamente<br>";
    } else {
        // Ignorar errores de "duplicado" o "ya existe"
        if (
            strpos($conn->error, 'Duplicate') === false &&
            strpos($conn->error, 'already exists') === false &&
            strpos($conn->error, 'Duplicate key name') === false
        ) {
            echo "❌ Error en consulta " . ($index + 1) . ": " . $conn->error . "<br>";
            $errorCount++;
        } else {
            echo "⚠️ Consulta " . ($index + 1) . " ya existía (ignorado)<br>";
            $successCount++;
        }
    }
}

echo "<br><h2>📊 RESUMEN FINAL:</h2>";
echo "✅ Consultas exitosas: $successCount<br>";
if ($errorCount > 0) {
    echo "❌ Consultas con error: $errorCount<br>";
}

// Verificar que las tablas se crearon
echo "<br><h3>🔍 Verificando tablas creadas:</h3>";

$tables = ['usuarios', 'seguidores', 'logros', 'usuario_logros'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✅ Tabla '$table' existe<br>";

        // Mostrar estructura básica
        $columns = $conn->query("DESCRIBE $table");
        echo "<div style='margin-left: 20px; font-size: 0.9em; color: #666;'>";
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

// Verificar columnas añadidas
echo "<br><h3>🔍 Verificando columnas añadidas:</h3>";

// Verificar columna usuario_id en peliculas
$result = $conn->query("SHOW COLUMNS FROM peliculas LIKE 'usuario_id'");
if ($result->num_rows > 0) {
    echo "✅ Columna 'usuario_id' existe en tabla 'peliculas'<br>";
} else {
    echo "❌ Columna 'usuario_id' NO existe en 'peliculas'<br>";
}

// Verificar columna usuario_id en favoritos
$result = $conn->query("SHOW COLUMNS FROM favoritos LIKE 'usuario_id'");
if ($result->num_rows > 0) {
    echo "✅ Columna 'usuario_id' existe en tabla 'favoritos'<br>";
} else {
    echo "❌ Columna 'usuario_id' NO existe en 'favoritos'<br>";
}

// Verificar logros insertados
$result = $conn->query("SELECT COUNT(*) as total FROM logros");
if ($result) {
    $row = $result->fetch_assoc();
    echo "<br>📊 Total de logros en la base de datos: " . $row['total'] . "<br>";
}

$conn->close();

echo "<br><br>";
echo "<hr>";
echo "<h3 style='color: #4CAF50;'>✅ ¡TODAS LAS TABLAS DE PERFIL HAN SIDO CREADAS!</h3>";
echo "<p>Ahora puedes:</p>";
echo "<ul>";
echo "<li>👉 Usar el registro de usuarios</li>";
echo "<li>👉 Iniciar sesión</li>";
echo "<li>👉 Tener perfiles personalizados</li>";
echo "<li>👉 Ganar logros al agregar películas</li>";
echo "<li>👉 Seguir a otros usuarios</li>";
echo "</ul>";
echo "<p><a href='../html/login.html' style='color: #0078d7;'>Ir a la página de login →</a></p>";
?>