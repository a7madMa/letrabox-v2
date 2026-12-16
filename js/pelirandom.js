// Pide la clave pública de TMDB al servidor (solo hace falta si el PHP no manda la sinopsis)
async function obtenerClaveTMDB() {
    const res  = await fetch('../php/obtener_config_publica.php');
    const conf = await res.json();
    return conf.tmdb || '';
}

let peliculaActual = null;

async function mostrarSorpresa() {
    const modal = document.getElementById('modal-sorpresa');
    const content = document.getElementById('sorpresa-content');

    modal.style.display = 'flex';
    content.innerHTML = '<div class="loading">Buscando tu próxima película...</div>';

    try {
        const response = await fetch('../php/pelicula_aleatoria.php');
        const data = await response.json();

        if (data.success) {
            peliculaActual = data;

            if (data.sinopsis) {
                mostrarPeliculaEnModal(data);
            } else {
                const detalleResponse = await fetch(`https://api.themoviedb.org/3/movie/${data.id}?api_key=${await obtenerClaveTMDB()}&language=es`);
                const detalleData = await detalleResponse.json();

                peliculaActual = {
                    id: data.id,
                    titulo: detalleData.title,
                    year: detalleData.release_date ? detalleData.release_date.substring(0, 4) : 'N/A',
                    poster: detalleData.poster_path ? `https://image.tmdb.org/t/p/w500${detalleData.poster_path}` : 'https://via.placeholder.com/300x450',
                    rating: detalleData.vote_average ? detalleData.vote_average.toFixed(1) : 'N/A',
                    sinopsis: detalleData.overview || 'Sinopsis no disponible'
                };

                mostrarPeliculaEnModal(peliculaActual);
            }
        } else {
            content.innerHTML = '<p style="color: #ff6b6b;">No se pudo encontrar una película. Intenta de nuevo.</p>';
        }
    } catch (error) {
        console.error('Error:', error);
        content.innerHTML = '<p style="color: #ff6b6b;">Error al buscar película</p>';
    }
}

function mostrarPeliculaEnModal(peli) {
    const content = document.getElementById('sorpresa-content');

    content.innerHTML = `
        <img src="${peli.poster}" alt="${peli.titulo}" id="sorpresa-poster">
        <h2 id="sorpresa-titulo">${peli.titulo}</h2>
        <div id="sorpresa-year">${peli.year}</div>
        <div id="sorpresa-rating">⭐ ${peli.rating}/10</div>
        <p id="sorpresa-sinopsis">${peli.sinopsis}</p>
    `;
}

function irAPelicula() {
    if (peliculaActual) {
        window.location.href = `pelicula.html?id=${peliculaActual.id}`;
    }
}

function cerrarModalSorpresa() {
    document.getElementById('modal-sorpresa').style.display = 'none';
}

window.onclick = function (event) {
    const modal = document.getElementById('modal-sorpresa');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
};