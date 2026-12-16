const addMovieFormContainer = document.getElementById("add-movie-form-container");
const movieList             = document.getElementById("movie-list");

let _scriptOmdbKey = '';

async function _initScriptKey() {
    if (_scriptOmdbKey) return;
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _scriptOmdbKey = conf.omdb;
        }
    } catch (_) {
        _scriptOmdbKey = window.OMDB_API_KEY || '';
    }
}

async function fetchMovieData(titulo) {
    if (!_scriptOmdbKey) await _initScriptKey();
    const response = await fetch(`https://www.omdbapi.com/?t=${encodeURIComponent(titulo)}&apikey=${_scriptOmdbKey}`);
    return response.json();
}

// ===== FORMULARIO AÑADIR PELÍCULA =====
const addMovieForm = document.getElementById("add-movie-form");
if (addMovieForm) {
    addMovieForm.addEventListener("submit", async (event) => {
        event.preventDefault();

        const titulo     = document.getElementById("movie-titulo").value.trim();
        const puntuacion = document.getElementById("movie-puntuacion").value.trim();
        const comentario = document.getElementById("movie-comentario").value.trim();

        if (!titulo || !puntuacion || !comentario) {
            showToast('Por favor, completa todos los campos.', 'error');
            return;
        }

        const movieData = await fetchMovieData(titulo);
        const posterUrl = (movieData?.Poster && movieData.Poster !== "N/A")
            ? movieData.Poster
            : "../assets/img/sin-poster.svg";

        const response = await fetch("../php/guardar_pelicula.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ titulo, puntuacion, comentario, posterUrl })
        });

        const result = await response.json();

        if (result.success) {
            showToast('✅ ' + result.message, 'success');
            displayMovie({ titulo, puntuacion, comentario, posterUrl });
            addMovieForm.reset();
            if (typeof loadMoviesFromDB === 'function') loadMoviesFromDB();
        } else {
            showToast('❌ ' + result.error, 'error');
        }
    });
}

function displayMovie(movie) {
    const movieDiv  = document.createElement("div");
    movieDiv.classList.add("movie");
    const poster    = movie.poster || movie.posterUrl || "../assets/img/sin-poster.svg";

    movieDiv.innerHTML = `
        <img src="${poster}" alt="Portada de ${movie.titulo}" class="movie-poster">
        <div class="movie-info">
            <h3>${movie.titulo}</h3>
            <p>Puntuación: <span class="movie-puntuacion">${movie.puntuacion || 'N/A'}</span></p>
            <p>Comentario: <span class="movie-comentario">${movie.comentario || 'N/A'}</span></p>
            <button class="favorite-btn">Añadir a Favoritos</button>
            <button class="delete-btn">Eliminar</button>
        </div>`;

    const moviePoster = movieDiv.querySelector("img.movie-poster");
    if (moviePoster) moviePoster.addEventListener("click", () => openModal(movie));

    const favBtn = movieDiv.querySelector(".favorite-btn");
    if (favBtn && window.configurarBotonFavorito) window.configurarBotonFavorito(favBtn, movie);

    const deleteBtn = movieDiv.querySelector(".delete-btn");
    if (deleteBtn) {
        deleteBtn.addEventListener("click", async () => {
            try {
                const response = await fetch("../php/peliculas/eliminar_pelicula.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ id: movie.id, tmdb_id: movie.tmdb_id, titulo: movie.titulo })
                });
                const result = await response.json();
                if (result.success) {
                    movieDiv.remove();
                    showToast('Película eliminada', 'success');
                } else {
                    showToast('Error: ' + (result.error || 'Desconocido'), 'error');
                }
            } catch (error) {
                showToast('No se pudo conectar con el servidor', 'error');
            }
        });
    }

    if (movieList) movieList.prepend(movieDiv);
}

function filterMovies(searchTerm) {
    document.querySelectorAll(".movie").forEach((movieEl) => {
        const titulo = movieEl.querySelector("h3")?.textContent.toLowerCase() || "";
        movieEl.style.display = titulo.includes(searchTerm) ? "block" : "none";
    });
}

async function openModal(movie) {
    const modalTitulo  = document.getElementById("modal-titulo");
    const modalDirector = document.getElementById("modal-director");
    const modalActors  = document.getElementById("modal-actors");
    const modalPlot    = document.getElementById("modal-plot");
    const movieModal   = document.getElementById("movieModal");

    if (!modalTitulo || !movieModal) return;

    const movieData = await fetchMovieData(movie.titulo);
    modalTitulo.innerText   = movie.titulo;
    modalDirector.innerText = movieData.Director || "No disponible";
    modalActors.innerText   = movieData.Actors   || "No disponible";
    modalPlot.innerText     = movieData.Plot     || "No disponible";
    movieModal.style.display = "flex";
}

function closeModal() {
    const movieModal   = document.getElementById("movieModal");
    const modalTrailer = document.getElementById("modal-trailer");
    if (movieModal)   movieModal.style.display = "none";
    if (modalTrailer) modalTrailer.src = "";
}

window.addEventListener("click", (event) => {
    const modal = document.getElementById("movieModal");
    if (modal && event.target === modal) closeModal();
});

async function loadMoviesFromDB() {
    if (!movieList) return;
    try {
        const response = await fetch("../php/obtener_peliculas.php");
        const movies   = await response.json();
        movieList.innerHTML = "";
        if (Array.isArray(movies)) movies.forEach(displayMovie);
    } catch (error) {
        console.error("Error al cargar películas:", error);
    }
}

function showToast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? '✓' : '✕'}</div>
        <div class="toast-message">${message}</div>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 500);
    }, 3000);
}

window.displayMovie     = displayMovie;
window.loadMoviesFromDB = loadMoviesFromDB;
window.fetchMovieData   = fetchMovieData;
window.openModal        = openModal;
window.closeModal       = closeModal;
window.showToast        = window.showToast || showToast;

if (movieList) window.addEventListener("load", loadMoviesFromDB);

// Inicializar key al cargar
_initScriptKey();