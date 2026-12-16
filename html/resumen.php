<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/resumen.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main class="resumen">
        <header class="resumen-cabecera">
            <span class="hero-etiqueta">📅 Resumen anual</span>
            <h1>Tu <span id="resumen-anio-titulo"></span> en cine</h1>
            <p>Gratis y todo el año: lo que has visto, tus directores y géneros favoritos, y una imagen para compartir en stories.</p>
            <label class="resumen-selector">Año
                <select id="resumen-anio"></select>
            </label>
        </header>

        <div id="resumen-contenido" class="resumen-contenido">
            <p class="resumen-cargando">Preparando tu resumen…</p>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/resumen.js"></script>
</body>

</html>
