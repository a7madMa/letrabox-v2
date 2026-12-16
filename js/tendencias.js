let _tendenciasApiKey = '';

async function _initTendenciasKey() {
    if (_tendenciasApiKey) return;
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _tendenciasApiKey = conf.tmdb;
        }
    } catch (_) {
        _tendenciasApiKey = window.TMDB_API_KEY || '';
    }
}

const urlParams = new URLSearchParams(window.location.search);
const tipo      = urlParams.get('tipo') || 'trending';
const pagina    = parseInt(urlParams.get('page')) || 1;

// Config se construye dinámicamente una vez que tenemos la key
function getConfig() {
    return {
        trending: {
            titulo:   'Tendencias',
            endpoint: `/trending/movie/week?api_key=${_tendenciasApiKey}&language=es&page=`,
            badge:    '🔥 Tendencias'
        },
        popular: {
            titulo:   'Películas Populares',
            endpoint: `/movie/popular?api_key=${_tendenciasApiKey}&language=es&page=`,
            badge:    '⭐ Populares'
        },
        top: {
            titulo:   'Mejor Valoradas',
            endpoint: `/movie/top_rated?api_key=${_tendenciasApiKey}&language=es&page=`,
            badge:    '🏆 Mejor valoradas'
        },
        upcoming: {
            titulo:   'Próximos Estrenos',
            endpoint: `/movie/upcoming?api_key=${_tendenciasApiKey}&language=es&page=`,
            badge:    '🚀 Próximos estrenos'
        }
    };
}

document.addEventListener('DOMContentLoaded', async () => {
    await _initTendenciasKey();
    const config = getConfig();
    document.getElementById('titulo-pagina').textContent  = config[tipo].titulo;
    document.getElementById('categoria-badge').textContent = config[tipo].badge;
    await cargarPagina(pagina);
});

async function cargarPagina(page) {
    const grid = document.getElementById('movies-grid');
    grid.innerHTML = '<div class="loading">Cargando películas...</div>';

    try {
        const config   = getConfig();
        const url      = `https://api.themoviedb.org/3${config[tipo].endpoint}${page}`;
        const response = await fetch(url);
        const data     = await response.json();

        if (data.results?.length > 0) {
            grid.innerHTML = data.results.map(peli => {
                const poster = peli.poster_path
                    ? `https://image.tmdb.org/t/p/w500${peli.poster_path}`
                    : 'https://via.placeholder.com/500x750';
                const rating = peli.vote_average ? peli.vote_average.toFixed(1) : 'N/A';
                const year   = peli.release_date ? peli.release_date.substring(0, 4) : 'N/A';
                return `
                    <div class="movie-card" onclick="window.location.href='pelicula.html?id=${peli.id}'">
                        <img src="${poster}" alt="${peli.title}">
                        <div class="movie-info">
                            <h3>${peli.title}</h3>
                            <div class="rating">
                                <span>⭐</span>
                                <span>${rating}</span>
                                <span class="year">${year}</span>
                            </div>
                        </div>
                    </div>`;
            }).join('');
            crearPaginacion(data.total_pages, page);
        } else {
            grid.innerHTML = '<div class="no-results">No hay películas disponibles</div>';
        }
    } catch (error) {
        console.error('Error:', error);
        grid.innerHTML = '<div class="no-results">Error al cargar películas</div>';
    }
}

function crearPaginacion(totalPages, currentPage) {
    const pagination = document.getElementById('pagination');
    const maxPages   = Math.min(totalPages, 20);
    let html = '';

    if (currentPage > 1) {
        html += `<button onclick="cambiarPagina(${currentPage - 1})">‹ Anterior</button>`;
    }

    for (let i = 1; i <= maxPages; i++) {
        if (i === 1 || i === maxPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
            html += `<button onclick="cambiarPagina(${i})" class="${i === currentPage ? 'active' : ''}">${i}</button>`;
        } else if (i === currentPage - 3 || i === currentPage + 3) {
            html += `<button disabled>...</button>`;
        }
    }

    if (currentPage < maxPages) {
        html += `<button onclick="cambiarPagina(${currentPage + 1})">Siguiente ›</button>`;
    }

    pagination.innerHTML = html;
}

function cambiarPagina(nuevaPagina) {
    window.location.href = `./ver-todos.php?tipo=${tipo}&page=${nuevaPagina}`;
}