<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/grupo.css">

<body>
    <?php include '../includes/header.php'; ?>

    <main class="grupo">
        <!-- 1. Crear sala -->
        <section id="vista-crear" class="grupo-panel" hidden>
            <span class="hero-etiqueta">👥 Ver en grupo</span>
            <h1>¿Qué vemos esta noche?</h1>
            <p class="grupo-intro">Crea una sala, manda el enlace por WhatsApp y que cada uno vote desde su móvil. Cuando a todos os guste la misma película, hay <strong>match</strong>. Sin instalar nada y sin cuenta.</p>

            <form id="form-crear" class="grupo-form">
                <label>Tu nombre
                    <input type="text" id="crear-apodo" maxlength="30" placeholder="Ej: Ahmad" required>
                </label>
                <label>Género (opcional)
                    <select id="crear-genero"><option value="">Cualquiera</option></select>
                </label>
                <label>Solo de esta plataforma (opcional)
                    <select id="crear-plataforma"><option value="">Cualquiera</option></select>
                </label>
                <button type="submit" class="btn-hero btn-hero--principal">🎬 Crear sala</button>
            </form>

            <form id="form-codigo" class="grupo-form grupo-form--fila">
                <label>¿Te han pasado un código?
                    <input type="text" id="codigo-manual" maxlength="6" placeholder="ABC123" autocapitalize="characters">
                </label>
                <button type="submit" class="btn-hero btn-hero--secundario">Entrar</button>
            </form>
        </section>

        <!-- 2. Unirse a una sala -->
        <section id="vista-unirse" class="grupo-panel" hidden>
            <span class="hero-etiqueta">👥 Te han invitado</span>
            <h1 id="unirse-titulo">Entrar en la sala</h1>
            <p class="grupo-intro">Vota sí o no a cada película. Cuando a todos os guste la misma, hay match.</p>
            <form id="form-unirse" class="grupo-form">
                <label>Tu nombre
                    <input type="text" id="unirse-apodo" maxlength="30" placeholder="Ej: Laura" required>
                </label>
                <button type="submit" class="btn-hero btn-hero--principal">Entrar y votar</button>
            </form>
        </section>

        <!-- 3. Votar -->
        <section id="vista-votar" hidden>
            <div class="grupo-barra">
                <div>
                    <h1 id="sala-nombre" class="grupo-sala-nombre">Sala</h1>
                    <p class="grupo-codigo">Código: <strong id="sala-codigo"></strong></p>
                </div>
                <button type="button" id="btn-invitar" class="btn-hero btn-hero--principal">📲 Invitar</button>
            </div>

            <ul id="lista-participantes" class="grupo-participantes" aria-label="Participantes"></ul>

            <div class="grupo-cuerpo">
                <div class="grupo-mazo">
                    <div id="tarjeta" class="grupo-tarjeta" aria-live="polite"></div>
                    <div id="botones-voto" class="grupo-botones">
                        <button type="button" id="btn-no" class="grupo-voto grupo-voto--no" aria-label="No me apetece">✕</button>
                        <button type="button" id="btn-si" class="grupo-voto grupo-voto--si" aria-label="Me apetece">♥</button>
                    </div>
                    <p class="grupo-ayuda">También puedes deslizar la tarjeta o usar las flechas ← →</p>
                </div>

                <aside class="grupo-lateral">
                    <h2>🎉 Matches</h2>
                    <ul id="lista-matches" class="grupo-matches"></ul>
                    <h2 class="grupo-subtitulo">📊 Las que más gustan</h2>
                    <ul id="lista-ranking" class="grupo-ranking"></ul>
                </aside>
            </div>
        </section>

        <p id="grupo-error" class="grupo-error" hidden></p>
    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/grupo.js"></script>
</body>

</html>
