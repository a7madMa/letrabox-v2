<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/stylesCartelera.css">

<body>
    <?php include '../includes/header.php'; ?>

    <!-- CONTENIDO PRINCIPAL -->
    <main>
        <div class="page-title">
            <h1>🎬 PRÓXIMOS ESTRENOS</h1>
            <p>Las películas que llegarán pronto a los cines</p>
        </div>

        <div class="movie-container" id="movies">
            <div class="loading">Cargando películas...</div>
        </div>

        <div id="trailerModal" class="modal-trailer" style="display: none;">
            <div class="modal-trailer-content">
                <span class="modal-trailer-close" onclick="closeTrailer()">&times;</span>
                <div id="modalVideoContainer"></div>
            </div>
        </div>
    </main>
    </main>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

    <!-- SCRIPTS -->
    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/autocompletado.js"></script>
    <script src="../js/cartelera.js"></script>
</body>

</html>