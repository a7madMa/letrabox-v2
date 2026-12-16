let _carteleraApiKey = '';

async function _initCarteleraKey() {
    if (_carteleraApiKey) return;
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _carteleraApiKey = conf.tmdb;
        }
    } catch (_) {
        _carteleraApiKey = window.TMDB_API_KEY || '';
    }
}

const BASE_URL  = 'https://api.themoviedb.org/3';
const movieList = document.getElementById("movies");

async function fetchUpcomingMovies() {
    try {
        const res  = await fetch(`${BASE_URL}/movie/upcoming?api_key=${_carteleraApiKey}&language=es-ES&page=1`);
        const data = await res.json();
        return data.results;
    } catch (error) {
        console.error("Error obteniendo películas:", error);
        return [];
    }
}

async function getMovieTrailer(movieId) {
    try {
        const res    = await fetch(`${BASE_URL}/movie/${movieId}/videos?api_key=${_carteleraApiKey}&language=es-ES`);
        const data   = await res.json();
        const trailer = data.results.find(v => v.type === "Trailer" && v.site === "YouTube");
        return trailer ? `https://www.youtube.com/embed/${trailer.key}` : null;
    } catch (error) {
        console.error("Error obteniendo el trailer:", error);
        return null;
    }
}

async function displayMovies() {
    const movies = await fetchUpcomingMovies();
    movieList.innerHTML = "";
    movies.forEach((movie) => {
        const movieCard = document.createElement('div');
        movieCard.classList.add('movie-card');
        movieCard.innerHTML = `
            <img src="https://image.tmdb.org/t/p/w500/${movie.poster_path}"
                 alt="${movie.title}"
                 onclick="showTrailer('${movie.id}')"
                 style="cursor:pointer;">
            <h3>${movie.title}</h3>`;
        movieList.appendChild(movieCard);
    });
}

async function showTrailer(movieId) {
    const modal     = document.getElementById('trailerModal');
    const container = document.getElementById('modalVideoContainer');
    container.innerHTML = "<p style='color:#fff;text-align:center;'>Buscando tráiler...</p>";
    modal.style.display = "flex";
    const trailerUrl = await getMovieTrailer(movieId);
    container.innerHTML = trailerUrl
        ? `<iframe src="${trailerUrl}?autoplay=1" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>`
        : "<p style='color:#ff4444;text-align:center;'>⚠️ Tráiler no disponible</p>";
}

function closeTrailer() {
    document.getElementById('modalVideoContainer').innerHTML = "";
    document.getElementById('trailerModal').style.display = "none";
}

window.addEventListener('click', (e) => {
    if (e.target === document.getElementById('trailerModal')) closeTrailer();
});

window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeTrailer();
});

document.addEventListener('DOMContentLoaded', async () => {
    await _initCarteleraKey();
    displayMovies();
});