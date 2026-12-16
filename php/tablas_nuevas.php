<?php
// Crea las tablas de las funciones nuevas si todavía no existen.
// Así no hace falta volver a importar database.sql en una base de datos que ya está en marcha.

function asegurarTablasNuevas(mysqli $conn) {
    static $hecho = false;
    if ($hecho) return;
    $hecho = true;

    $sentencias = [
        "CREATE TABLE IF NOT EXISTS reto_diario (
            fecha DATE PRIMARY KEY,
            numero INT NOT NULL,
            tmdb_id INT NOT NULL,
            datos JSON NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS reto_resultados (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            fecha DATE NOT NULL,
            intentos INT NOT NULL,
            acertado BOOLEAN NOT NULL,
            creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unico_reto (usuario_id, fecha),
            CONSTRAINT fk_reto_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS salas (
            codigo CHAR(6) PRIMARY KEY,
            nombre VARCHAR(80) NOT NULL,
            peliculas JSON NOT NULL,
            creada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS sala_participantes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            sala CHAR(6) NOT NULL,
            token CHAR(32) NOT NULL,
            apodo VARCHAR(30) NOT NULL,
            terminado BOOLEAN DEFAULT FALSE,
            unido TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unico_participante (sala, token),
            CONSTRAINT fk_participante_sala FOREIGN KEY (sala) REFERENCES salas(codigo) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        "CREATE TABLE IF NOT EXISTS sala_votos (
            participante_id INT NOT NULL,
            tmdb_id INT NOT NULL,
            voto BOOLEAN NOT NULL,
            PRIMARY KEY (participante_id, tmdb_id),
            CONSTRAINT fk_voto_participante FOREIGN KEY (participante_id) REFERENCES sala_participantes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ];

    foreach ($sentencias as $sql) {
        $conn->query($sql);
    }
}
