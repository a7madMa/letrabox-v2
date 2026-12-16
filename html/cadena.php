<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/cadena.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main class="cadena">
        <!-- Portada de La Cadena -->
        <section id="vista-inicio" hidden>
            <header class="cadena-cabecera">
                <span class="hero-etiqueta">🔗 La Cadena</span>
                <h1>Recomendaciones que viajan</h1>
                <p>Empieza con una película y pásala. Quien la recibe la ve, le pone nota y añade la siguiente. Así, de persona en persona, se forma una lista que nadie habría hecho solo.</p>
            </header>

            <ol class="cadena-pasos">
                <li><strong>1. Empiezas</strong><span>Eliges una película y dices por qué.</span></li>
                <li><strong>2. La pasas</strong><span>Mandas el enlace a alguien.</span></li>
                <li><strong>3. Sigue creciendo</strong><span>Esa persona la puntúa, añade otra y la pasa.</span></li>
            </ol>

            <form id="form-crear" class="cadena-form" autocomplete="off">
                <h2>Empieza una cadena</h2>
                <label>Nombre de la cadena (opcional)
                    <input type="text" id="crear-titulo" maxlength="120" placeholder="Ej: Pelis que te vuelan la cabeza">
                </label>
                <div class="cadena-campo">
                    <span>Tu película</span>
                    <div class="buscador-peli" data-destino="crear">
                        <input type="text" placeholder="Busca una película…" aria-label="Busca una película">
                        <ul class="buscador-sugerencias" hidden></ul>
                    </div>
                    <div class="peli-elegida" id="crear-elegida" hidden></div>
                </div>
                <label>¿Por qué la recomiendas?
                    <textarea id="crear-mensaje" maxlength="220" rows="2" placeholder="Ej: Si te vuela la cabeza, sigue tú" required></textarea>
                </label>
                <button type="submit" class="btn-hero btn-hero--principal">🔗 Empezar la cadena</button>
                <p id="crear-login" class="cadena-aviso" hidden>Para empezar una cadena <a href="login.html?volver=cadena.php">inicia sesión</a> o <a href="registro.html?volver=cadena.php">crea una cuenta gratis</a>.</p>
            </form>

            <section class="cadena-listas">
                <div class="cadena-pestanas" role="tablist">
                    <button type="button" class="activa" data-tipo="largas" role="tab">🏆 Más largas</button>
                    <button type="button" data-tipo="recientes" role="tab">🕒 Recientes</button>
                    <button type="button" data-tipo="mias" role="tab">👤 En las que estoy</button>
                </div>
                <div id="lista-cadenas" class="cadena-rejilla"></div>
            </section>
        </section>

        <!-- Una cadena concreta -->
        <section id="vista-cadena" hidden>
            <header class="cadena-cabecera">
                <span class="hero-etiqueta">🔗 La Cadena</span>
                <h1 id="cadena-titulo"></h1>
                <p id="cadena-subtitulo"></p>
                <div class="cadena-cifras">
                    <div><strong id="cifra-eslabones">0</strong><span>eslabones</span></div>
                    <div><strong id="cifra-personas">0</strong><span>personas</span></div>
                    <div><strong id="cifra-nota">–</strong><span>nota media</span></div>
                </div>
                <button type="button" id="btn-pasar" class="btn-hero btn-hero--principal">📲 Pasar la cadena</button>
            </header>

            <ol id="eslabones" class="cadena-eslabones"></ol>

            <div id="zona-anadir" class="cadena-form"></div>
        </section>

        <p id="cadena-error" class="cadena-error" hidden></p>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/cadena.js"></script>
</body>

</html>
