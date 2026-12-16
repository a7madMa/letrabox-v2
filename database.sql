-- ============================================================
-- MOVIES DB - estructura completa de la base de datos
-- Importar en phpMyAdmin (pestaña "Importar") o con:
--   mysql -u USUARIO -p movies_db < database.sql
-- Solo crea las tablas que no existan: no borra datos.
-- ============================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(500) DEFAULT NULL,
    bio TEXT,
    reset_token VARCHAR(64) DEFAULT NULL,
    token_expira DATETIME DEFAULT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultima_conexion TIMESTAMP NULL DEFAULT NULL,
    es_admin BOOLEAN DEFAULT FALSE,
    INDEX idx_reset_token (reset_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS peliculas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    puntuacion INT NOT NULL DEFAULT 0,
    comentario TEXT NOT NULL,
    poster VARCHAR(500),
    tmdb_id INT NULL,
    usuario_id INT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tmdb (tmdb_id),
    INDEX idx_usuario (usuario_id),
    CONSTRAINT fk_peliculas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS favoritos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelicula_id INT NOT NULL,
    usuario_id INT NULL,
    fecha_agregado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorito (pelicula_id, usuario_id),
    CONSTRAINT fk_favoritos_pelicula FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE,
    CONSTRAINT fk_favoritos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS watchlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    pelicula_id INT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_watchlist (usuario_id, pelicula_id),
    CONSTRAINT fk_watchlist_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_watchlist_pelicula FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelicula_id INT NOT NULL,
    usuario_id INT NOT NULL,
    puntuacion INT NOT NULL CHECK (puntuacion BETWEEN 1 AND 10),
    comentario TEXT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_review (pelicula_id, usuario_id),
    CONSTRAINT fk_reviews_pelicula FOREIGN KEY (pelicula_id) REFERENCES peliculas(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS seguidores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    seguidor_id INT NOT NULL,
    fecha_seguimiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_seguimiento (usuario_id, seguidor_id),
    CONSTRAINT fk_seguidores_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_seguidores_seguidor FOREIGN KEY (seguidor_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS juego_cine_ciegas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    pelicula_id INT NOT NULL,
    acertado BOOLEAN DEFAULT FALSE,
    intentos INT DEFAULT 0,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_juego_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS ranking_cine_ciegas (
    usuario_id INT PRIMARY KEY,
    puntos INT DEFAULT 0,
    racha INT DEFAULT 0,
    partidas_jugadas INT DEFAULT 0,
    CONSTRAINT fk_ranking_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ── Funciones nuevas: reto diario y salas para ver en grupo ──
-- (si no las importas, php/tablas_nuevas.php las crea solas la primera vez)

CREATE TABLE IF NOT EXISTS reto_diario (
    fecha DATE PRIMARY KEY,
    numero INT NOT NULL,
    tmdb_id INT NOT NULL,
    datos JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reto_resultados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    fecha DATE NOT NULL,
    intentos INT NOT NULL,
    acertado BOOLEAN NOT NULL,
    archivo BOOLEAN NOT NULL DEFAULT FALSE,
    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unico_reto (usuario_id, fecha),
    CONSTRAINT fk_reto_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS salas (
    codigo CHAR(6) PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    peliculas JSON NOT NULL,
    creada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sala_participantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sala CHAR(6) NOT NULL,
    token CHAR(32) NOT NULL,
    apodo VARCHAR(30) NOT NULL,
    terminado BOOLEAN DEFAULT FALSE,
    unido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unico_participante (sala, token),
    CONSTRAINT fk_participante_sala FOREIGN KEY (sala) REFERENCES salas(codigo) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sala_votos (
    participante_id INT NOT NULL,
    tmdb_id INT NOT NULL,
    voto BOOLEAN NOT NULL,
    PRIMARY KEY (participante_id, tmdb_id),
    CONSTRAINT fk_voto_participante FOREIGN KEY (participante_id) REFERENCES sala_participantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── La Cadena ──

CREATE TABLE IF NOT EXISTS cadenas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo CHAR(8) NOT NULL UNIQUE,
    titulo VARCHAR(120) NOT NULL,
    creador_id INT NOT NULL,
    creada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cadena_creador FOREIGN KEY (creador_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cadena_eslabones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cadena_id INT NOT NULL,
    posicion INT NOT NULL,
    usuario_id INT NOT NULL,
    tmdb_id INT NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    anio VARCHAR(4) DEFAULT '',
    poster VARCHAR(500) DEFAULT NULL,
    mensaje VARCHAR(220) NOT NULL DEFAULT '',
    nota_anterior TINYINT NULL,
    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unica_posicion (cadena_id, posicion),
    UNIQUE KEY unica_pelicula (cadena_id, tmdb_id),
    CONSTRAINT fk_eslabon_cadena FOREIGN KEY (cadena_id) REFERENCES cadenas(id) ON DELETE CASCADE,
    CONSTRAINT fk_eslabon_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Reto: patrocinios y ligas ──

CREATE TABLE IF NOT EXISTS reto_patrocinios (
    fecha DATE PRIMARY KEY,
    marca VARCHAR(80) NOT NULL,
    enlace VARCHAR(300) DEFAULT NULL,
    texto VARCHAR(160) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ligas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo CHAR(6) NOT NULL UNIQUE,
    nombre VARCHAR(60) NOT NULL,
    creador_id INT NOT NULL,
    creada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_liga_creador FOREIGN KEY (creador_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS liga_miembros (
    liga_id INT NOT NULL,
    usuario_id INT NOT NULL,
    unido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (liga_id, usuario_id),
    CONSTRAINT fk_miembro_liga FOREIGN KEY (liga_id) REFERENCES ligas(id) ON DELETE CASCADE,
    CONSTRAINT fk_miembro_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Columna para los retos jugados desde el archivo (no cuentan para racha ni ligas)
-- (php/tablas_nuevas.php la añade sola si falta)
-- ALTER TABLE reto_resultados ADD COLUMN archivo BOOLEAN NOT NULL DEFAULT FALSE;

