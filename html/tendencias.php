<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>

<link rel="stylesheet" href="../css/tendencias.css">


<body>
    <!-- HEADER CON BUSCADOR FUNCIONAL -->
    <?php include '../includes/header.php'; ?>
    <main class="container">
        <div class="page-header">
            <h1 id="titulo-pagina">Cargando...</h1>
            <span class="categoria-badge" id="categoria-badge">Tendencias</span>
        </div>

        <div id="movies-grid" class="movies-grid">
            <div class="loading">Cargando películas...</div>
        </div>

        <div id="pagination" class="pagination"></div>
    </main>
    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/tendencias.js"></script>
</body>

</html>