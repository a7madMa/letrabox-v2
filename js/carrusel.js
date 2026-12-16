let _carruselApiKey = '';

async function _initCarruselKey() {
    if (_carruselApiKey) return;
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _carruselApiKey = conf.tmdb;
        }
    } catch (_) {
        _carruselApiKey = window.TMDB_API_KEY || '';
    }
}

document.addEventListener('DOMContentLoaded', async function () {
    await _initCarruselKey();
    try {
        const [tendencias] = await Promise.all([
            cargarCarrusel('trending/movie/week', 'trending-carousel'),
            cargarCarrusel('movie/popular',       'popular-carousel'),
            cargarCarrusel('movie/top_rated',     'top-carousel'),
            cargarCarrusel('movie/upcoming',      'upcoming-carousel'),
        ]);
        prepararPortada(tendencias);
    } catch (error) {
        console.error('Error cargando carruseles:', error);
    }
});

async function cargarCarrusel(endpoint, carouselId) {
    const carousel = document.getElementById(carouselId);
    if (!carousel) return;

    const [data1, data2] = await Promise.all([
        fetch(`https://api.themoviedb.org/3/${endpoint}?api_key=${_carruselApiKey}&language=es&page=1`).then(r => r.json()),
        fetch(`https://api.themoviedb.org/3/${endpoint}?api_key=${_carruselApiKey}&language=es&page=2`).then(r => r.json()),
    ]);

    const peliculas = [...(data1.results || []), ...(data2.results || [])];
    carousel.innerHTML = crearItemsCarrusel(peliculas);
    return peliculas;
}

// Pone de fondo de la portada la película más en tendencia
function prepararPortada(peliculas) {
    const hero = document.getElementById('hero');
    if (!hero) return;

    // Botón según si hay sesión iniciada
    const cta = document.getElementById('hero-cta');
    if (cta && localStorage.getItem('usuario')) {
        cta.href = 'watchlist.php';
        cta.textContent = '⏰ Mi lista de pendientes';
    }

    const destacada = (peliculas || []).find(p => p.backdrop_path);
    if (!destacada) return;

    const img = new Image();
    img.onload = () => {
        hero.style.setProperty('--hero-fondo', `url("${img.src}")`);
        hero.classList.add('hero--con-fondo');
    };
    img.src = `https://image.tmdb.org/t/p/w1280${destacada.backdrop_path}`;

    const enlace = document.getElementById('hero-destacada');
    const titulo = document.getElementById('hero-destacada-titulo');
    if (enlace && titulo) {
        titulo.textContent = destacada.title;
        enlace.href = `pelicula.html?id=${encodeURIComponent(destacada.id)}`;
        enlace.hidden = false;
    }
}

function crearItemsCarrusel(peliculas) {
    return peliculas.map(peli => {
        const poster = peli.poster_path
            ? `https://image.tmdb.org/t/p/w500${peli.poster_path}`
            : '../assets/img/sin-poster.svg';
        const rating = peli.vote_average ? peli.vote_average.toFixed(1) : 'N/A';
        const year   = peli.release_date ? peli.release_date.substring(0, 4) : 'N/A';
        return `
            <div class="carousel-item" onclick="window.location.href='pelicula.html?id=${peli.id}'">
                <img src="${poster}" alt="${peli.title}" loading="lazy">
                <div class="carousel-item-info">
                    <h3>${peli.title}</h3>
                    <div class="rating">
                        <span>⭐</span>
                        <span>${rating}</span>
                        <span class="year">${year}</span>
                    </div>
                </div>
            </div>`;
    }).join('');
}

window.desplazarCarrusel = function (carouselId, cantidad) {
    const carousel = document.getElementById(carouselId);
    if (carousel) carousel.scrollBy({ left: cantidad, behavior: 'smooth' });
};