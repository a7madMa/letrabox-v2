<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/minijuego.css">

<body>
    <!-- HEADER CON BUSCADOR FUNCIONAL -->
    <?php include '../includes/header.php'; ?>


    <main class="juego-container">
        <div class="juego-header">
            <h1>🎭 CINE A CIEGAS</h1>
            <p>¿Podrás adivinar la película solo con la sinopsis?</p>
        </div>

        <div id="juego-card" class="juego-card">
            <div class="sinopsis-container">
                <h2>📖 Sinopsis</h2>
                <div id="sinopsis" class="sinopsis-texto">
                    <div class="loading">Cargando película misteriosa</div>
                </div>
            </div>

            <div class="pistas-container">
                <button class="pista-btn" onclick="mostrarPista('year')" id="pista-year">
                    <span>📅</span> Año
                </button>
                <button class="pista-btn" onclick="mostrarPista('genero')" id="pista-genero">
                    <span>🎬</span> Género
                </button>
                <button class="pista-btn" onclick="mostrarPista('letra')" id="pista-letra">
                    <span>🔤</span> Primera letra
                </button>
                <button class="pista-btn" onclick="mostrarPista('popularidad')" id="pista-popularidad">
                    <span>📊</span> Popularidad
                </button>
            </div>

            <div id="pista-info" class="pista-info"></div>

            <div class="input-container">
                <input type="text" id="respuesta-input" placeholder="Escribe el título de la película...">
                <button class="btn-enviar" onclick="comprobarRespuesta()">Adivinar</button>
            </div>

            <div id="mensaje-resultado" class="mensaje-resultado"></div>
        </div>

        <div class="stats-juego" id="stats-juego">
            <div class="stat-item">
                <div class="stat-value" id="puntos">0</div>
                <div class="stat-label">Puntos</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" id="racha">0</div>
                <div class="stat-label">Racha</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" id="partidas">0</div>
                <div class="stat-label">Jugadas</div>
            </div>
        </div>

        <button class="btn-nueva" onclick="nuevaPartida()">
            🎲 NUEVA PELÍCULA
        </button>
    </main>

    <div id="imageModal" class="modal">
        <span class="close" onclick="document.getElementById('imageModal').style.display='none'">&times;</span>
        <div class="modal-content">
            <img id="modalImage" src="" alt="">
        </div>
    </div>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/minijuego.js"></script>
</body>

</html>