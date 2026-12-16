<!-- includes/header.php -->
<header class="main-header">
    <div class="header-container">
        <div class="logo-area">
            <a href="index.php" class="logo">🎬 MOVIES DB</a>
        </div>

        <div class="search-box">
            <input type="text" id="search-bar" placeholder="Buscar películas...">
            <button type="button"
                onclick="window.location.href='buscar.php?q='+document.getElementById('search-bar').value">
                🔍 Buscar
            </button>
        </div>

        <div class="user-menu">
            <button id="toggle-mode-btn" class="mode-btn" title="Modo oscuro/claro">🌙</button>
            <div id="logged-in" style="display: none; align-items: center; gap: 12px;">
                <div id="user-info">
                    <a href="perfil.php">👤 <span id="user-name-display">Mi Perfil</span></a>
                </div>
                <a href="#" id="logout-btn" class="logout-btn">🚪 Salir</a>
            </div>
            <div id="not-logged-in" style="display: flex; gap: 10px;">
                <a href="login.html" class="login-btn">🔑 Iniciar sesión</a>
                <a href="registro.html" class="register-btn">📝 Registrarse</a>
            </div>
        </div>
    </div>
</header>

<nav class="main-nav">
    <div class="nav-container">
        <ul class="nav-menu">
            <li><a href="index.php" class="nav-link">🏠 Inicio</a></li>
            <li><a href="cartelera.php" class="nav-link">🎬 Cartelera</a></li>
            <li><a href="top250.php" class="nav-link">⭐ Top 250</a></li>
            <li><a href="favoritos.php" class="nav-link">❤️ Favoritos</a></li>
            <li><a href="watchlist.php" class="nav-link">⏰ Por ver</a></li>
            <li><a href="miniJuego.php" class="nav-link">🎮 Mini Juego</a></li>
            <li><a href="perfil.php" class="nav-link">👤 Perfil</a></li>
            <li><a href="contacto.php" class="nav-link">📬 Contacto</a></li>
        </ul>
    </div>
</nav>

<div id="toast-container" class="toast-container"></div>

<script>
    // Marca automáticamente el nav-link de la página actual
    document.addEventListener('DOMContentLoaded', () => {
        const current = window.location.pathname.split('/').pop();
        document.querySelectorAll('.nav-link').forEach(link => {
            if (link.getAttribute('href') === current) {
                link.classList.add('active');
            }
        });
    });
</script>