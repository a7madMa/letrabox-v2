<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/importar.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main class="datos">
        <header class="datos-cabecera">
            <span class="hero-etiqueta">🔄 Tus datos son tuyos</span>
            <h1>Trae tu historial de Letterboxd</h1>
            <p>Sube el archivo que te da Letterboxd y en un minuto tendrás aquí tus películas vistas, tus notas, tus reseñas y tu lista de pendientes. Y cuando quieras, te lo llevas: exportar es igual de fácil.</p>
        </header>

        <section class="datos-bloque" id="bloque-sesion" hidden>
            <p>Para importar o exportar tus películas tienes que <a href="login.html">iniciar sesión</a> o <a href="registro.html">crear una cuenta gratis</a>.</p>
        </section>

        <section class="datos-bloque" id="bloque-importar">
            <h2>1. Descarga tus datos de Letterboxd</h2>
            <p>En Letterboxd entra en <strong>Settings → Data → Export your data</strong>. Te descarga un archivo <code>.zip</code>. No hace falta descomprimirlo.</p>

            <h2>2. Súbelo aquí</h2>
            <label id="zona-archivo" class="datos-zona">
                <input type="file" id="archivo-letterboxd" accept=".zip,.csv" multiple hidden>
                <span class="datos-zona-icono">📦</span>
                <span><strong>Arrastra aquí el .zip</strong> o haz clic para elegirlo</span>
                <small>También vale con los .csv sueltos (watched, ratings, reviews, watchlist)</small>
            </label>

            <div id="vista-previa" class="datos-previa" hidden></div>

            <div id="progreso" class="datos-progreso" hidden>
                <div class="datos-barra"><div id="progreso-barra"></div></div>
                <p id="progreso-texto">Importando…</p>
            </div>

            <div id="resultado" class="datos-resultado" hidden></div>
        </section>

        <section class="datos-bloque" id="bloque-exportar">
            <h2>Exportar tus datos</h2>
            <p>Archivos CSV que puedes abrir en Excel o importar en Letterboxd. Sin trucos para que no te vayas.</p>
            <div class="datos-botones">
                <a class="btn-hero btn-hero--secundario" href="../php/exportar.php?tipo=vistas">⬇ Películas vistas y reseñas</a>
                <a class="btn-hero btn-hero--secundario" href="../php/exportar.php?tipo=favoritas">⬇ Favoritas</a>
                <a class="btn-hero btn-hero--secundario" href="../php/exportar.php?tipo=pendientes">⬇ Por ver</a>
            </div>
        </section>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/importar.js"></script>
</body>

</html>
