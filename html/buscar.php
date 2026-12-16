<?php include '../includes/head.php'; ?>
<link rel="stylesheet" href="../css/busquedaAvanzada.css">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main class="search-advanced-container">

        <div class="search-header">
            <h2>🔍 Búsqueda Avanzada</h2>
            <p>Busca por título, actor o director y combina filtros para encontrar exactamente lo que buscas.</p>
        </div>

        <div class="search-filters">

            <div class="search-input-container">
                <span class="search-icon">🔎</span>
                <input type="text" id="search-input"
                    placeholder="Escribe para buscar películas, actores, directores...">
                <div id="autocomplete-list"></div>
            </div>

            <div class="filters-grid">
                <div class="filter-group">
                    <label>Género</label>
                    <select id="genre-filter">
                        <option value="">Todos los géneros</option>
                        <option value="28">Acción</option>
                        <option value="12">Aventura</option>
                        <option value="16">Animación</option>
                        <option value="35">Comedia</option>
                        <option value="80">Crimen</option>
                        <option value="99">Documental</option>
                        <option value="18">Drama</option>
                        <option value="10751">Familiar</option>
                        <option value="14">Fantasía</option>
                        <option value="36">Historia</option>
                        <option value="27">Terror</option>
                        <option value="10402">Música</option>
                        <option value="9648">Misterio</option>
                        <option value="10749">Romance</option>
                        <option value="878">Ciencia ficción</option>
                        <option value="10770">TV Movie</option>
                        <option value="53">Suspense</option>
                        <option value="10752">Bélica</option>
                        <option value="37">Western</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Año desde</label>
                    <select id="year-from">
                        <option value="">Cualquier año</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Año hasta</label>
                    <select id="year-to">
                        <option value="">Cualquier año</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Puntuación mínima</label>
                    <select id="rating-min">
                        <option value="0">Cualquier puntuación</option>
                        <option value="7">⭐ 7+</option>
                        <option value="8">⭐ 8+</option>
                        <option value="9">⭐ 9+</option>
                    </select>
                </div>
            </div>

            <div class="filters-bottom">
                <div class="active-filters" id="active-filters"></div>
                <div class="search-buttons">
                    <button class="btn-search" onclick="buscarConFiltros()">🔍 Buscar</button>
                    <button class="btn-reset" onclick="resetearFiltros()">✕ Limpiar</button>
                </div>
            </div>
        </div>

        <div class="results-bar">
            <div class="results-count" id="results-count"></div>
        </div>

        <div class="movies-grid" id="movies-grid">
            <div class="loading">Escribe algo para comenzar a buscar...</div>
        </div>

    </main>

    <?php include '../includes/footer.php'; ?>
    <script src="../js/modoOscuroClaro.js"></script>
    <script src="../js/auth.js"></script>
    <script src="../js/buscar.js"></script>
</body>

</html>