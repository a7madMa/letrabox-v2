<!DOCTYPE html>
<html lang="es">
<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/watchlist.css">


<body>
    <!-- HEADER CON BUSCADOR FUNCIONAL -->
    <?php include '../includes/header.php'; ?>

    <main>
        <!-- CABECERA DE FAVORITOS -->
        <div class="watchlist-header">
            <h1>❤️ MIS FAVORITOS</h1>
            <p>Tus películas favoritas guardadas</p>
            <div class="watchlist-stats">
                <span id="favorites-count">0</span> películas guardadas
            </div>
        </div>

        <!-- LISTA DE FAVORITOS -->
        <div id="favorite-movie-list" class="watchlist-grid">
            <div class="loading">Cargando tus favoritos...</div>
        </div>
    </main>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/autocompletado.js"></script>
    <script src="../js/favoritos.js"></script>
</body>

</html>