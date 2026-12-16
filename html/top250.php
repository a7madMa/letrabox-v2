<!DOCTYPE html>
<html lang="es">
<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/top250html.css">

<body>
    <!-- HEADER CON BUSCADOR FUNCIONAL -->
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <div class="page-header">
            <h1>🎬 TOP 250 PELÍCULAS</h1>
            <p>Las mejores películas de todos los tiempos según la comunidad</p>
        </div>

        <div id="stats-container" class="top250-stats">
            <div class="stat-item">
                <span class="stat-value" id="total-peliculas">250</span>
                <span class="stat-label">Películas</span>
            </div>
            <div class="stat-item">
                <span class="stat-value" id="rating-medio">8.5</span>
                <span class="stat-label">Rating medio</span>
            </div>
            <div class="stat-item">
                <span class="stat-value" id="pagina-actual">1</span>
                <span class="stat-label">Página actual</span>
            </div>
        </div>

        <div id="top250-container" class="top250-grid">
            <div class="loading">Cargando las mejores películas...</div>
        </div>

        <div id="pagination" class="pagination"></div>
    </main>
    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/top250.js"></script>
</body>

</html>