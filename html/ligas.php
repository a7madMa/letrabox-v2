<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/ligas.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main class="ligas">
        <!-- Mis ligas -->
        <section id="vista-mias" hidden>
            <header class="ligas-cabecera">
                <span class="hero-etiqueta">🏆 Ligas</span>
                <h1>Compite con tus amigos</h1>
                <p>Cada día jugáis el mismo <a href="reto.php">Cine a Ciegas</a>. Acertar al primer intento da 6 puntos, al segundo 5… y al sexto 1. Cada lunes empieza una semana nueva y se corona a un campeón.</p>
            </header>

            <div id="ligas-login" class="ligas-panel" hidden>
                <p>Para crear o unirte a una liga <a href="login.html?volver=ligas.php">inicia sesión</a> o <a href="registro.html?volver=ligas.php">crea una cuenta gratis</a>.</p>
            </div>

            <div id="ligas-contenido">
                <div id="ligas-lista" class="ligas-lista"></div>

                <div class="ligas-formularios">
                    <form id="form-crear-liga" class="ligas-panel">
                        <h2>Crear una liga</h2>
                        <input type="text" id="liga-nombre" maxlength="60" placeholder="Ej: Los del curro" required aria-label="Nombre de la liga">
                        <button type="submit" class="btn-hero btn-hero--principal">🏆 Crear liga</button>
                    </form>
                    <form id="form-unirse-liga" class="ligas-panel">
                        <h2>Unirse con un código</h2>
                        <input type="text" id="liga-codigo" maxlength="6" placeholder="ABC123" autocapitalize="characters" required aria-label="Código de la liga">
                        <button type="submit" class="btn-hero btn-hero--secundario">Unirme</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Una liga -->
        <section id="vista-liga" hidden>
            <header class="ligas-cabecera">
                <span class="hero-etiqueta">🏆 Liga</span>
                <h1 id="liga-titulo"></h1>
                <p>Código: <strong id="liga-codigo-texto" class="ligas-codigo"></strong></p>
                <div class="ligas-acciones" id="liga-acciones"></div>
            </header>

            <div id="liga-campeon" class="ligas-campeon" hidden></div>

            <div class="ligas-pestanas" role="tablist">
                <button type="button" class="activa" data-vista="hoy" role="tab">📅 Hoy</button>
                <button type="button" data-vista="semana" role="tab">🗓️ Esta semana</button>
                <button type="button" data-vista="total" role="tab">♾️ Total</button>
            </div>
            <div id="liga-tabla" class="ligas-panel"></div>
            <p class="ligas-nota">Solo cuentan los retos jugados el mismo día (el archivo no suma). <a href="reto.php">Jugar el reto de hoy →</a></p>
        </section>

        <p id="ligas-error" class="ligas-error" hidden></p>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/ligas.js"></script>
</body>

</html>
