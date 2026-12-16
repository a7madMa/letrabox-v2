<!DOCTYPE html>
<html lang="es">

<?php include '../includes/head.php'; ?>

<body>
  <?php include '../includes/header.php'; ?>

  <main>
    <section class="hero hero--portada" id="hero">
      <div class="hero-contenido">
        <span class="hero-etiqueta">🎬 Tu diario de cine</span>
        <h1>Tu colección de películas personal</h1>
        <p>Descubre qué ver esta noche, guarda tus favoritas, apunta las pendientes y comparte tus reseñas con otros cinéfilos.</p>
        <div class="hero-acciones">
          <button type="button" class="btn-hero btn-hero--principal" onclick="mostrarSorpresa()">🎲 No sé qué ver</button>
          <a href="registro.html" class="btn-hero btn-hero--secundario" id="hero-cta">Crear cuenta gratis</a>
        </div>
      </div>
      <a href="#" class="hero-destacada" id="hero-destacada" hidden>🔥 En tendencia: <strong id="hero-destacada-titulo"></strong> →</a>
    </section>

    <section class="featured-section">
      <div id="trending-carrusel" class="carousel-container">
        <div class="carousel-header">
          <h2>🔥 Tendencias</h2>
          <a href="tendencias.php?tipo=trending" class="btn-ver-todos">Ver todos →</a>
        </div>
        <div class="carousel" id="trending-carousel"></div>
        <div class="carousel-nav prev" onclick="desplazarCarrusel('trending-carousel', -300)">‹</div>
        <div class="carousel-nav next" onclick="desplazarCarrusel('trending-carousel', 300)">›</div>
      </div>

      <div id="popular-carrusel" class="carousel-container">
        <div class="carousel-header">
          <h2>⭐ Populares</h2>
          <a href="tendencias.php?tipo=popular" class="btn-ver-todos">Ver más →</a>
        </div>
        <div class="carousel" id="popular-carousel"></div>
        <div class="carousel-nav prev" onclick="desplazarCarrusel('popular-carousel', -300)">‹</div>
        <div class="carousel-nav next" onclick="desplazarCarrusel('popular-carousel', 300)">›</div>
      </div>

      <div id="top-carrusel" class="carousel-container">
        <div class="carousel-header">
          <h2>🏆 Mejor valoradas</h2>
          <a href="tendencias.php?tipo=top" class="btn-ver-todos">Ver ranking →</a>
        </div>
        <div class="carousel" id="top-carousel"></div>
        <div class="carousel-nav prev" onclick="desplazarCarrusel('top-carousel', -300)">‹</div>
        <div class="carousel-nav next" onclick="desplazarCarrusel('top-carousel', 300)">›</div>
      </div>

      <div id="upcoming-carrusel" class="carousel-container">
        <div class="carousel-header">
          <h2>🚀 Próximos estrenos</h2>
          <a href="tendencias.php?tipo=upcoming" class="btn-ver-todos">Ver calendario →</a>
        </div>
        <div class="carousel" id="upcoming-carousel"></div>
        <div class="carousel-nav prev" onclick="desplazarCarrusel('upcoming-carousel', -300)">‹</div>
        <div class="carousel-nav next" onclick="desplazarCarrusel('upcoming-carousel', 300)">›</div>
      </div>

      <div id="modal-sorpresa" class="modal-sorpresa" style="display: none;">
        <div class="modal-sorpresa-content">
          <span class="close-sorpresa" onclick="cerrarModalSorpresa()">&times;</span>
          <div id="sorpresa-content">
            <div class="loading">Buscando tu próxima película...</div>
          </div>
          <div class="modal-sorpresa-buttons">
            <button class="btn-ver" onclick="irAPelicula()">🎬 Ver detalles</button>
            <button class="btn-otra" onclick="mostrarSorpresa()">🎲 Otra</button>
          </div>
        </div>
      </div>
    </section>

    <div id="login-message" class="info-message" style="display: none;">
      <p>🔐 Inicia sesión para poder añadir películas a tu colección</p>
      <p><a href="../html/login.html">Iniciar sesión</a> | <a href="../html/registro.html">Registrarse</a></p>
    </div>
  </main>

  <?php include '../includes/footer.php'; ?>

  <script src="../js/modoOscuroClaro.js"></script>
  <script src="../js/auth.js"></script>
  <script src="../js/script.js"></script>
  <script src="../js/carrusel.js"></script>
  <script src="../js/formulario.js"></script>
  <script src="../js/favoritos.js"></script>
  <script src="../js/pelirandom.js"></script>
</body>

</html>