<!-- includes/header.php -->
<header class="main-header">
    <div class="header-container">
        <div class="logo-area">
            <a href="index.php" class="logo">🎬 MOVIES DB</a>
        </div>

        <form class="search-box" action="buscar.php" method="get" role="search">
            <input type="text" id="search-bar" name="q" placeholder="Buscar películas..." aria-label="Buscar películas">
            <button type="submit">🔍 Buscar</button>
        </form>

        <div class="user-menu">
            <button id="toggle-mode-btn" class="mode-btn" title="Modo oscuro/claro">🌙</button>
            <div id="logged-in" style="display: none; align-items: center; gap: 12px;">
                <div id="user-info">
                    <a href="perfil.php">👤 <span id="user-name-display">Mi Perfil</span></a>
                </div>
                <a href="../php/logout.php" id="logout-btn" class="logout-btn">🚪 Salir</a>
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
            <li><a href="reto.php" class="nav-link">🎯 Reto diario</a></li>
            <li><a href="grupo.php" class="nav-link">👥 Ver en grupo</a></li>
            <li><a href="cadena.php" class="nav-link">🔗 La Cadena</a></li>
            <li><a href="favoritos.php" class="nav-link">❤️ Favoritos</a></li>
            <li><a href="watchlist.php" class="nav-link">⏰ Por ver</a></li>
            <li><a href="perfil.php" class="nav-link">👤 Perfil</a></li>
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
                const menu = link.closest('.nav-menu');
                if (menu && menu.scrollWidth > menu.clientWidth) {
                    menu.scrollLeft = link.offsetLeft - menu.clientWidth / 2 + link.offsetWidth / 2;
                }
            }
        });
    });
</script>