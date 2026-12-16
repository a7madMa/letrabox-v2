<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/watchlist.css">

<body>
    <!-- HEADER CON BUSCADOR FUNCIONAL -->
    <?php include '../includes/header.php'; ?>
    <main>
        <div class="watchlist-header">
            <h1>⏰ WATCHLIST</h1>
            <p>Películas que tienes pendientes para ver en el futuro</p>
            <div class="watchlist-stats">
                <span id="watchlist-count">0</span> películas en tu lista
            </div>
        </div>

        <div id="watchlist-grid" class="watchlist-grid">
            <div class="loading">Cargando tu lista...</div>
        </div>
    </main>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>


    <!-- SCRIPTS -->
    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/autocompletado.js"></script>
    <script src="../js/watchlist.js"></script>
</body>

</html>