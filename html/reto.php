<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/reto.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main class="reto">
        <header class="reto-cabecera">
            <span class="hero-etiqueta">🎯 Reto diario</span>
            <h1>Cine a Ciegas <span id="reto-numero" class="reto-numero"></span></h1>
            <p>Una película al día, la misma para todos. Adivínala con la sinopsis: cada fallo te da una pista nueva. Tienes 6 intentos.</p>
        </header>

        <section class="reto-tablero" aria-live="polite">
            <ol id="reto-intentos" class="reto-intentos" aria-label="Tus intentos"></ol>

            <div id="reto-final" class="reto-final" hidden></div>

            <div id="reto-pistas" class="reto-pistas">
                <div class="reto-cargando">Cargando el reto de hoy…</div>
            </div>

            <form id="reto-formulario" class="reto-formulario" autocomplete="off" hidden>
                <div class="reto-buscador">
                    <input type="text" id="reto-entrada" placeholder="Escribe el título de la película…" aria-label="Título de la película" aria-autocomplete="list" aria-controls="reto-sugerencias">
                    <ul id="reto-sugerencias" class="reto-sugerencias" role="listbox" hidden></ul>
                </div>
                <button type="submit" class="btn-hero btn-hero--principal">Adivinar</button>
                <button type="button" id="reto-saltar" class="btn-hero btn-hero--secundario" title="Pasar y ver la siguiente pista">Saltar ⏭</button>
            </form>

        </section>

        <section id="reto-estadisticas" class="reto-estadisticas" hidden></section>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/reto.js"></script>
</body>

</html>
