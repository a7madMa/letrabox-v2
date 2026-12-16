let _buscarTimeout;
let currentResults = [];
let _buscarApiKey = '';

async function _initBuscarKey() {
    if (_buscarApiKey) return;
    try {
        const res = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _buscarApiKey = conf.tmdb;
        }
    } catch (_) {
        _buscarApiKey = window.TMDB_API_KEY || '';
    }
}

document.addEventListener('DOMContentLoaded', async function () {
    await _initBuscarKey();
    const yearFrom = document.getElementById('year-from');
    const yearTo = document.getElementById('year-to');
    const currentYear = new Date().getFullYear();
    for (let year = currentYear; year >= 1900; year--) {
        const opt = document.createElement('option');
        opt.value = year;
        opt.textContent = year;
        yearFrom.appendChild(opt.cloneNode(true));
        yearTo.appendChild(opt);
    }
});

document.getElementById('search-input').addEventListener('input', function (e) {
    clearTimeout(_buscarTimeout);
    const query = e.target.value.trim();
    if (query.length < 2) {
        document.getElementById('autocomplete-list').style.display = 'none';
        return;
    }
    _buscarTimeout = setTimeout(() => buscarAutocompleteCompleto(query), 400);
});

// Buscar al pulsar Enter
document.getElementById('search-input').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
        document.getElementById('autocomplete-list').style.display = 'none';
        buscarConFiltros();
    }
});

async function buscarAutocompleteCompleto(query) {
    if (!_buscarApiKey) await _initBuscarKey();
    try {
        const [movieData, personData] = await Promise.all([
            fetch(`https://api.themoviedb.org/3/search/movie?api_key=${_buscarApiKey}&query=${encodeURIComponent(query)}&language=es&page=1`).then(r => r.json()),
            fetch(`https://api.themoviedb.org/3/search/person?api_key=${_buscarApiKey}&query=${encodeURIComponent(query)}&language=es&page=1`).then(r => r.json())
        ]);

        let html = '';

        if (movieData.results?.length > 0) {
            html += '<div class="autocomplete-section"><div class="autocomplete-section-title">🎬 Películas</div>';
            movieData.results.slice(0, 5).forEach(peli => {
                const year = peli.release_date ? peli.release_date.substring(0, 4) : 'Año desconocido';
                const poster = peli.poster_path
                    ? `https://image.tmdb.org/t/p/w92${peli.poster_path}`
                    : 'https://via.placeholder.com/36x54?text=N/A';
                html += `
                    <div class="autocomplete-item" onclick="seleccionarPelicula('${peli.title.replace(/'/g, "\\'")}', '${peli.id}')">
                        <img src="${poster}" alt="${peli.title}">
                        <div class="autocomplete-item-info">
                            <h4>${peli.title}</h4>
                            <p>${year}</p>
                            <span class="badge movie">🎬 Película</span>
                        </div>
                    </div>`;
            });
            html += '</div>';
        }

        if (personData.results?.length > 0) {
            html += '<div class="autocomplete-section"><div class="autocomplete-section-title">👤 Personas</div>';
            personData.results.slice(0, 4).forEach(person => {
                const knownFor = person.known_for_department || 'Actor/Actriz';
                const profile = person.profile_path
                    ? `https://image.tmdb.org/t/p/w92${person.profile_path}`
                    : 'https://via.placeholder.com/38x38?text=?';
                const movies = person.known_for ? person.known_for.slice(0, 2).map(m => m.title).join(', ') : '';
                html += `
                    <div class="autocomplete-item person" onclick="seleccionarPersona('${person.name.replace(/'/g, "\\'")}', '${person.id}')">
                        <img src="${profile}" alt="${person.name}">
                        <div class="autocomplete-item-info">
                            <h4>${person.name}</h4>
                            <p>${knownFor}${movies ? ' · ' + movies : ''}</p>
                            <span class="badge person">👤 Artista</span>
                        </div>
                    </div>`;
            });
            html += '</div>';
        }

        const list = document.getElementById('autocomplete-list');
        if (html) { list.innerHTML = html; list.style.display = 'block'; }
        else list.style.display = 'none';

    } catch (error) {
        console.error('Error en autocompletado:', error);
    }
}

function seleccionarPelicula(titulo, id) {
    document.getElementById('search-input').value = titulo;
    document.getElementById('autocomplete-list').style.display = 'none';
    window.location.href = `pelicula.html?id=${id}`;
}

function seleccionarPersona(nombre, id) {
    document.getElementById('search-input').value = nombre;
    document.getElementById('autocomplete-list').style.display = 'none';
    window.location.href = `persona.html?id=${id}`;
}

async function buscarConFiltros() {
    if (!_buscarApiKey) await _initBuscarKey();

    const query     = document.getElementById('search-input').value.trim();
    const genre     = document.getElementById('genre-filter').value;
    const yearFrom  = document.getElementById('year-from').value;
    const yearTo    = document.getElementById('year-to').value;
    const ratingMin = document.getElementById('rating-min').value;

    const moviesGrid = document.getElementById('movies-grid');
    moviesGrid.innerHTML = '<div class="loading">Buscando películas...</div>';
    document.getElementById('results-count').innerHTML = '';

    let url;
    if (query) {
        url = `https://api.themoviedb.org/3/search/movie?api_key=${_buscarApiKey}&query=${encodeURIComponent(query)}&language=es&page=1`;
        if (genre)     url += `&with_genres=${genre}`;
        if (yearFrom)  url += `&primary_release_date.gte=${yearFrom}-01-01`;
        if (yearTo)    url += `&primary_release_date.lte=${yearTo}-12-31`;
        if (ratingMin && ratingMin !== '0') url += `&vote_average.gte=${ratingMin}`;
    } else {
        url = `https://api.themoviedb.org/3/discover/movie?api_key=${_buscarApiKey}&language=es&sort_by=popularity.desc&include_adult=false&page=1`;
        if (genre)     url += `&with_genres=${genre}`;
        if (yearFrom)  url += `&primary_release_date.gte=${yearFrom}-01-01`;
        if (yearTo)    url += `&primary_release_date.lte=${yearTo}-12-31`;
        if (ratingMin && ratingMin !== '0') url += `&vote_average.gte=${ratingMin}`;
    }

    try {
        const data = await fetch(url).then(r => r.json());

        if (data.total_results) {
            document.getElementById('results-count').innerHTML =
                `<strong>${data.total_results.toLocaleString()}</strong> resultados encontrados`;
        }

        if (data.results?.length > 0) {
            moviesGrid.innerHTML = data.results.map(peli => {
                const poster = peli.poster_path
                    ? `https://image.tmdb.org/t/p/w500${peli.poster_path}`
                    : 'https://via.placeholder.com/500x750?text=Sin+imagen';
                const year   = peli.release_date ? peli.release_date.substring(0, 4) : 'N/A';
                const rating = peli.vote_average ? peli.vote_average.toFixed(1) : 'N/A';
                return `
                    <div class="movie-card" onclick="window.location.href='pelicula.html?id=${peli.id}'">
                        <img src="${poster}" alt="${peli.title}" loading="lazy">
                        <h3>${peli.title}</h3>
                        <div class="movie-info">
                            <span class="year">${year}</span>
                            <span class="rating">⭐ ${rating}</span>
                        </div>
                    </div>`;
            }).join('');
            currentResults = data.results;
            actualizarFiltrosActivos();
        } else {
            moviesGrid.innerHTML = '<div class="no-results">No se encontraron películas con esos criterios.<br>Prueba a cambiar los filtros.</div>';
        }
    } catch (error) {
        moviesGrid.innerHTML = '<div class="no-results">Error al realizar la búsqueda. Inténtalo de nuevo.</div>';
        console.error(error);
    }
}

function actualizarFiltrosActivos() {
    const filters = [];
    const genre = document.getElementById('genre-filter');
    if (genre.value) filters.push(
        `<span class="filter-tag">${genre.options[genre.selectedIndex].text} <button onclick="quitarFiltro('genre')">×</button></span>`
    );
    const yf = document.getElementById('year-from').value;
    if (yf) filters.push(
        `<span class="filter-tag">Desde ${yf} <button onclick="quitarFiltro('year-from')">×</button></span>`
    );
    const yt = document.getElementById('year-to').value;
    if (yt) filters.push(
        `<span class="filter-tag">Hasta ${yt} <button onclick="quitarFiltro('year-to')">×</button></span>`
    );
    const rt = document.getElementById('rating-min').value;
    if (rt && rt !== '0') filters.push(
        `<span class="filter-tag">⭐ ${rt}+ <button onclick="quitarFiltro('rating')">×</button></span>`
    );
    document.getElementById('active-filters').innerHTML = filters.join('');
}

function quitarFiltro(tipo) {
    if (tipo === 'genre')     document.getElementById('genre-filter').value = '';
    if (tipo === 'year-from') document.getElementById('year-from').value = '';
    if (tipo === 'year-to')   document.getElementById('year-to').value = '';
    if (tipo === 'rating')    document.getElementById('rating-min').value = '0';
    buscarConFiltros();
}

function resetearFiltros() {
    document.getElementById('search-input').value = '';
    document.getElementById('genre-filter').value = '';
    document.getElementById('year-from').value = '';
    document.getElementById('year-to').value = '';
    document.getElementById('rating-min').value = '0';
    document.getElementById('active-filters').innerHTML = '';
    document.getElementById('results-count').innerHTML = '';
    document.getElementById('movies-grid').innerHTML = '<div class="loading">Escribe algo para comenzar a buscar...</div>';
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.search-input-container')) {
        document.getElementById('autocomplete-list').style.display = 'none';
    }
});