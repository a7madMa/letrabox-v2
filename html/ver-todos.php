<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>

<!-- Usamos el CSS de tendencias ya que la estructura es la misma -->
<link rel="stylesheet" href="../css/tendencias.css">

<body>
    <!-- HEADER -->
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <div class="page-header">
            <!-- El JS llenará estos dos campos según el parámetro 'tipo' de la URL -->
            <h1 id="titulo-pagina">Cargando...</h1>
            <span class="categoria-badge" id="categoria-badge">...</span>
        </div>

        <!-- Aquí se cargarán las películas mediante tendencias.js -->
        <div id="movies-grid" class="movies-grid">
            <div class="loading">Cargando películas...</div>
        </div>

        <!-- Aquí se cargará la numeración de páginas -->
        <div id="pagination" class="pagination"></div>
    </main>

    <!-- FOOTER -->
    <?php include '../includes/footer.php'; ?>

    <!-- SCRIPTS -->
    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <!-- IMPORTANTE: Este es el script que contiene la lógica que me pasaste arriba -->
    <script src="../js/tendencias.js"></script>
</body>

</html>