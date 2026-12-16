// Escapa texto antes de meterlo en innerHTML (evita XSS)
function escapeHTML(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

// pelicula.js

let API_KEY      = '';
let TMDB_API_KEY = '';

// Carga las API keys públicas desde el servidor (php/obtener_config_publica.php)
async function inicializarConfig() {
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const conf = await res.json();
        API_KEY      = conf.omdb || '';
        TMDB_API_KEY = conf.tmdb || '';
    } catch (e) {
        console.error('No se pudo cargar la configuración del servidor', e);
    }
}

document.addEventListener('DOMContentLoaded', async function () {
    await inicializarConfig();

    const urlParams = new URLSearchParams(window.location.search);
    const movieId   = urlParams.get('id');

    if (!movieId) { mostrarError('No se especificó ninguna película'); return; }
    await cargarDetalles(movieId);
});

async function cargarDetalles(movieId) {
    try {
        if (movieId.toString().startsWith('tt')) {
            await cargarDesdeIMDb(movieId);
        } else {
            await cargarDesdeTMDB(movieId);
        }
    } catch (error) {
        console.error('❌ Error:', error);
        mostrarError('Película no encontrada');
    }
}

async function cargarDesdeTMDB(movieId) {
    try {
        const tmdbUrl  = `https://api.themoviedb.org/3/movie/${movieId}?api_key=${TMDB_API_KEY}&language=es&append_to_response=credits,images,videos&include_video_language=es,en,null&include_image_language=null,es,en`;
        const tmdbResp = await fetch(tmdbUrl);
        if (!tmdbResp.ok) throw new Error('Error en TMDB: ' + tmdbResp.status);
        const tmdbData = await tmdbResp.json();

        const providers = await obtenerStreamingProviders(movieId);

        let id_local = null;
        try {
            const check = await (await fetch(`../php/peliculas/buscar_pelicula_por_tmdb.php?tmdb_id=${movieId}`)).json();
            if (check.exists) id_local = check.id;
        } catch (_) {}

        let peliculasSimilares = [];
        try {
            const sim = await (await fetch(`https://api.themoviedb.org/3/movie/${movieId}/similar?api_key=${TMDB_API_KEY}&language=es&page=1`)).json();
            peliculasSimilares = sim.results || [];
        } catch (_) {}

        let trailerUrl = null;
        if (tmdbData.videos?.results) {
            // Prioridad: tráiler en español, luego cualquier tráiler, luego teaser
            const videos = tmdbData.videos.results.filter(v => v.site === 'YouTube');
            const t = videos.find(v => v.type === 'Trailer' && v.iso_639_1 === 'es')
                   || videos.find(v => v.type === 'Trailer')
                   || videos.find(v => v.type === 'Teaser');
            if (t) trailerUrl = `https://www.youtube.com/embed/${t.key}`;
        }

        let fotos = [];
        if (tmdbData.images?.backdrops) {
            fotos = tmdbData.images.backdrops.slice(0, 6).map(i => `https://image.tmdb.org/t/p/original${i.file_path}`);
        }
        if (!fotos.length && tmdbData.poster_path) {
            fotos = Array(3).fill(`https://image.tmdb.org/t/p/original${tmdbData.poster_path}`);
        }

        let castList = [];
        if (tmdbData.credits?.cast) {
            castList = tmdbData.credits.cast.slice(0, 12).map(a => ({
                id: a.id, name: a.name, character: a.character,
                photo: a.profile_path ? `https://image.tmdb.org/t/p/w185${a.profile_path}` : '../assets/img/sin-foto.svg'
            }));
        }

        mostrarDetalles({
            id: tmdbData.id, id_local,
            titulo: tmdbData.title,
            year: tmdbData.release_date ? tmdbData.release_date.substring(0, 4) : 'N/A',
            poster: tmdbData.poster_path ? `https://image.tmdb.org/t/p/w500${tmdbData.poster_path}` : '../assets/img/sin-poster.svg',
            rating: tmdbData.vote_average ? tmdbData.vote_average.toFixed(1) : 'N/A',
            votos: tmdbData.vote_count ? tmdbData.vote_count.toLocaleString() : 'N/A',
            duracion: tmdbData.runtime ? tmdbData.runtime + ' min' : 'N/A',
            genero: tmdbData.genres ? tmdbData.genres.map(g => g.name).join(', ') : 'N/A',
            sinopsis: tmdbData.overview || 'Sinopsis no disponible',
            director: tmdbData.credits?.crew?.find(p => p.job === 'Director')?.name || 'No disponible',
            trailerUrl, fotos, cast: castList, similares: peliculasSimilares, providers
        });
    } catch (error) {
        console.error('❌ Error en cargarDesdeTMDB:', error);
        mostrarError('Error al cargar la película');
    }
}

async function cargarDesdeIMDb(imdbId) {
    try {
        const omdbData = await (await fetch(`https://www.omdbapi.com/?i=${imdbId}&apikey=${API_KEY}&plot=full`)).json();
        let trailerUrl = null;
        let castList = [];

        try {
            const searchData = await (await fetch(`https://api.themoviedb.org/3/search/movie?api_key=${TMDB_API_KEY}&query=${encodeURIComponent(omdbData.Title)}&year=${omdbData.Year}`)).json();
            if (searchData.results?.[0]) {
                const tmdbId = searchData.results[0].id;
                const videosData = await (await fetch(`https://api.themoviedb.org/3/movie/${tmdbId}/videos?api_key=${TMDB_API_KEY}&language=es`)).json();
                const trailer = videosData.results?.find(v => (v.type === 'Trailer' || v.type === 'Teaser') && v.site === 'YouTube');
                if (trailer) trailerUrl = `https://www.youtube.com/embed/${trailer.key}`;
                const creditsData = await (await fetch(`https://api.themoviedb.org/3/movie/${tmdbId}/credits?api_key=${TMDB_API_KEY}&language=es`)).json();
                if (creditsData.cast) {
                    castList = creditsData.cast.slice(0, 12).map(a => ({
                        id: a.id, name: a.name, character: a.character,
                        photo: a.profile_path ? `https://image.tmdb.org/t/p/w185${a.profile_path}` : '../assets/img/sin-foto.svg'
                    }));
                }
            }
        } catch (_) {}

        mostrarDetalles({
            id: imdbId,
            titulo: omdbData.Title, year: omdbData.Year,
            poster: omdbData.Poster !== 'N/A' ? omdbData.Poster : '../assets/img/sin-poster.svg',
            rating: omdbData.imdbRating !== 'N/A' ? omdbData.imdbRating : 'N/A',
            votos: omdbData.imdbVotes !== 'N/A' ? omdbData.imdbVotes : 'N/A',
            duracion: omdbData.Runtime !== 'N/A' ? omdbData.Runtime : 'N/A',
            genero: omdbData.Genre !== 'N/A' ? omdbData.Genre : 'N/A',
            sinopsis: omdbData.Plot !== 'N/A' ? omdbData.Plot : 'Sinopsis no disponible',
            director: omdbData.Director !== 'N/A' ? omdbData.Director : 'No disponible',
            trailerUrl, fotos: [omdbData.Poster, omdbData.Poster, omdbData.Poster], cast: castList
        });
    } catch (error) { mostrarError('Error al cargar la película'); }
}

async function obtenerStreamingProviders(movieId) {
    try {
        const data = await (await fetch(`https://api.themoviedb.org/3/movie/${movieId}/watch/providers?api_key=${TMDB_API_KEY}`)).json();
        const providers = data.results?.ES || data.results?.US;
        if (!providers) return null;
        return { flatrate: providers.flatrate || [], rent: providers.rent || [], buy: providers.buy || [], link: providers.link };
    } catch { return null; }
}

/* =============================================
   RESEÑAS CON PAGINACIÓN
   ============================================= */

let _paginaReviews = 1;
let _peliculaIdReviews = null;

async function cargarReviews(peliculaId, pagina = 1) {
    _peliculaIdReviews = peliculaId;
    _paginaReviews     = pagina;

    try {
        const response = await fetch(`../php/obtener_reviews.php?pelicula_id=${peliculaId}&pagina=${pagina}`);
        const data = await response.json();
        if (!data.success) return;

        // Stats
        const statsDiv = document.getElementById('reviews-stats');
        if (statsDiv && pagina === 1) {
            const media  = parseFloat(data.media) || 0;
            const filled = Math.round(media / 2);
            const stars  = '★'.repeat(filled) + '☆'.repeat(5 - filled);
            statsDiv.innerHTML = `
                <div class="reviews-stats-inner">
                    <div class="reviews-score">
                        <span class="reviews-score-value">${data.total > 0 ? media.toFixed(1) : '–'}</span>
                        <span class="reviews-score-max">/10</span>
                    </div>
                    <div class="reviews-score-right">
                        <div class="reviews-stars">${stars}</div>
                        <div class="reviews-count">${data.total} ${data.total === 1 ? 'reseña' : 'reseñas'}</div>
                    </div>
                </div>`;
        }

        const usuario  = JSON.parse(localStorage.getItem('usuario') || 'null');
        const userReview = usuario ? data.reviews.find(r => r.usuario_id === usuario.id) : null;

        const reviewFormContainer = document.getElementById('review-form-container');
        if (reviewFormContainer && pagina === 1) {
            if (!usuario) {
                reviewFormContainer.innerHTML = `<div class="review-cta">¿Has visto esta película? <a href="login.html">Inicia sesión</a> para dejar tu reseña.</div>`;
            } else if (!userReview) {
                reviewFormContainer.innerHTML = `<button class="btn-write-review" onclick="mostrarFormularioReview(${peliculaId}, false)">✍️ Escribir una reseña</button>`;
            } else {
                reviewFormContainer.innerHTML = '';
            }
        }

        const reviewsList = document.getElementById('reviews-list');
        if (!reviewsList) return;

        if (data.total === 0) {
            reviewsList.innerHTML = `
                <div class="no-reviews">
                    <div class="no-reviews-icon">🎬</div>
                    <p>Aún no hay reseñas para esta película.</p>
                    <span>¡Sé el primero en compartir tu opinión!</span>
                </div>`;
            return;
        }

        // Renderizar reseñas
        const reviewsHTML = data.reviews.map(review => {
            const isOwn      = usuario && review.usuario_id === usuario.id;
            const avatarSrc  = review.avatar
                ? `../assets/${review.avatar}`
                : `https://ui-avatars.com/api/?name=${encodeURIComponent(review.nombre_usuario)}&background=0078d7&color=fff&size=80`;
            const score      = parseFloat(review.puntuacion);
            const scoreColor = score >= 7 ? '#4caf50' : score >= 5 ? '#ffc107' : '#f44336';

            return `
                <div class="review-card${isOwn ? ' review-card--own' : ''}">
                    <div class="review-card-header">
                        <img src="${escapeHTML(avatarSrc)}" alt="${escapeHTML(review.nombre_usuario)}" class="review-card-avatar"
                             onerror="this.src='https://ui-avatars.com/api/?name=U&background=0078d7&color=fff&size=80'">
                        <div class="review-card-meta">
                            <div class="review-card-user">
                                ${isOwn
                                    ? `<span>${escapeHTML(review.nombre_usuario)}</span>`
                                    : `<a href="perfil_usuario.php?id=${parseInt(review.usuario_id, 10)}"
                                           style="color:var(--color-primary);text-decoration:none;font-weight:600;"
                                           onclick="event.stopPropagation();">${escapeHTML(review.nombre_usuario)}</a>`
                                }
                                ${isOwn ? '<span class="review-badge-own">Tu reseña</span>' : ''}
                            </div>
                            <div class="review-card-date">
                                ${new Date(review.fecha).toLocaleDateString('es-ES', { day: 'numeric', month: 'long', year: 'numeric' })}
                            </div>
                        </div>
                        <div class="review-card-score" style="color:${scoreColor}">
                            ${parseInt(review.puntuacion, 10)}<span>/10</span>
                        </div>
                    </div>
                    <div class="review-card-body">${escapeHTML(review.comentario)}</div>
                    ${isOwn ? `
                        <div class="review-card-actions">
                            <button class="btn-edit-review" onclick="mostrarFormularioReview(${peliculaId}, true)">✏️ Editar reseña</button>
                        </div>` : ''}
                </div>`;
        }).join('');

        // Paginación
        let paginacionHTML = '';
        if (data.paginas > 1) {
            paginacionHTML = `<div class="reviews-pagination">`;
            if (pagina > 1) {
                paginacionHTML += `<button class="reviews-page-btn" onclick="cargarReviews(${peliculaId}, ${pagina - 1})">‹ Anterior</button>`;
            }
            paginacionHTML += `<span class="reviews-page-info">Página ${pagina} de ${data.paginas}</span>`;
            if (pagina < data.paginas) {
                paginacionHTML += `<button class="reviews-page-btn" onclick="cargarReviews(${peliculaId}, ${pagina + 1})">Siguiente ›</button>`;
            }
            paginacionHTML += `</div>`;
        }

        reviewsList.innerHTML = reviewsHTML + paginacionHTML;

    } catch (error) {
        console.error('Error cargando reseñas:', error);
    }
}

/* ── Selector de estrellas JS puro ── */
let _selectedRating = 0;

function mostrarFormularioReview(peliculaId, editando = false) {
    const container = document.getElementById('review-form-container');
    if (!container) return;
    _selectedRating = 0;

    container.innerHTML = `
        <div class="review-form-card">
            <div class="review-form-header">
                <h3>${editando ? '✏️ Editar tu reseña' : '✍️ Escribe tu reseña'}</h3>
                <button class="btn-cancel-review" onclick="cargarReviews(${peliculaId})">✕ Cancelar</button>
            </div>
            <div class="review-form-body">
                <div class="form-group">
                    <label class="form-label">Puntuación</label>
                    <div class="score-picker">
                        <div class="score-stars" id="score-stars">
                            ${Array.from({length: 10}, (_, i) => `
                                <button type="button" class="score-star" data-value="${i + 1}"
                                    onmouseenter="previewStars(${i + 1})"
                                    onmouseleave="resetStars()"
                                    onclick="selectStar(${i + 1})">★</button>
                            `).join('')}
                        </div>
                        <span class="score-label" id="score-label">— / 10</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="review-comment">Comentario</label>
                    <textarea id="review-comment" class="review-textarea" rows="5"
                        placeholder="¿Qué te pareció la película? Comparte tu opinión..."></textarea>
                </div>
                <button class="btn-submit-review" onclick="guardarReview(event, ${peliculaId})">
                    ${editando ? '💾 Guardar cambios' : '📤 Publicar reseña'}
                </button>
            </div>
        </div>`;

    if (editando) {
        fetch(`../php/obtener_reviews.php?pelicula_id=${peliculaId}&pagina=1`)
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;
                const usuario   = JSON.parse(localStorage.getItem('usuario') || 'null');
                const userReview = usuario ? data.reviews.find(r => r.usuario_id === usuario.id) : null;
                if (userReview) {
                    _selectedRating = parseInt(userReview.puntuacion);
                    resetStars();
                    const ta = document.getElementById('review-comment');
                    if (ta) ta.value = userReview.comentario;
                }
            }).catch(() => {});
    }
}

function previewStars(value) {
    document.querySelectorAll('.score-star').forEach((btn, i) => btn.classList.toggle('active', i < value));
    const lbl = document.getElementById('score-label');
    if (lbl) lbl.textContent = value + ' / 10';
}

function resetStars() {
    document.querySelectorAll('.score-star').forEach((btn, i) => btn.classList.toggle('active', i < _selectedRating));
    const lbl = document.getElementById('score-label');
    if (lbl) lbl.textContent = _selectedRating ? _selectedRating + ' / 10' : '— / 10';
}

function selectStar(value) { _selectedRating = value; resetStars(); }

async function guardarReview(event, peliculaId) {
    event.preventDefault();
    if (!_selectedRating) { showToast('Por favor selecciona una puntuación', 'error'); return; }
    const comentario = document.getElementById('review-comment')?.value?.trim();
    if (!comentario) { showToast('Escribe un comentario antes de publicar', 'error'); return; }

    const peliculaActual = window.peliculaActual;
    try {
        const response = await fetch('../php/guardar_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pelicula_id: peliculaId, puntuacion: _selectedRating, comentario, titulo: peliculaActual?.titulo, poster: peliculaActual?.poster })
        });
        const data = await response.json();
        if (data.success) { showToast('Reseña guardada correctamente', 'success'); cargarReviews(peliculaId); }
        else showToast(data.error || 'Error al guardar', 'error');
    } catch { showToast('Error de conexión', 'error'); }
}

/* =============================================
   MOSTRAR DETALLES
   ============================================= */

function mostrarDetalles(pelicula) {
    window.peliculaActual = pelicula;
    document.title = `${pelicula.titulo} (${pelicula.year}) - MOVIES DB`;
    const metaDesc = document.querySelector('meta[name="description"]');
    if (metaDesc && pelicula.sinopsis) metaDesc.setAttribute('content', pelicula.sinopsis.substring(0, 155));

    // Si TMDB no tiene tráiler, se ofrece buscarlo en YouTube (el reproductor de búsqueda ya no existe)
    const busquedaYoutube = `https://www.youtube.com/results?search_query=${encodeURIComponent(pelicula.titulo + ' ' + pelicula.year + ' tráiler')}`;
    const trailerHTML = pelicula.trailerUrl
        ? `<div class="trailer-container"><iframe src="${pelicula.trailerUrl}" title="Tráiler de ${escapeHTML(pelicula.titulo)}" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe></div>`
        : `<div class="trailer-vacio"><p>No hay tráiler disponible en TMDB para esta película.</p><a class="btn-hero btn-hero--secundario" href="${busquedaYoutube}" target="_blank" rel="noopener">▶ Buscar el tráiler en YouTube</a></div>`;
    document.getElementById('loading').style.display = 'none';
    const contentDiv = document.getElementById('movie-content');
    contentDiv.style.display = 'block';

    contentDiv.innerHTML = `
        <div class="movie-header">
            <img src="${pelicula.poster}" alt="${pelicula.titulo}" class="movie-poster"
                onclick="abrirFoto('${pelicula.poster}')"
                style="width:260px;min-width:260px;height:auto;object-fit:contain;border-radius:10px;box-shadow:0 8px 30px rgba(0,0,0,0.6);cursor:pointer;transition:transform 0.3s ease;"
                onmouseover="this.style.transform='scale(1.03)'"
                onmouseout="this.style.transform='scale(1)'">
            <div class="movie-title-section">
                <h1>${pelicula.titulo} <span class="movie-year">(${pelicula.year})</span></h1>
                <div class="movie-rating">
                    <span class="stars">${getStars(pelicula.rating)}</span>
                    <span class="rating-value">${pelicula.rating}/10</span>
                    <span class="rating-votes">(${pelicula.votos} votos)</span>
                </div>
                <div class="movie-metadata">
                    <div class="metadata-item"><span class="metadata-label">Duración</span><span class="metadata-value">${pelicula.duracion}</span></div>
                    <div class="metadata-item"><span class="metadata-label">Género</span><span class="metadata-value">${pelicula.genero}</span></div>
                    <div class="metadata-item"><span class="metadata-label">Director</span><span class="metadata-value">${pelicula.director}</span></div>
                </div>
                <div class="movie-actions">
                    <button class="btn-add" onclick="añadirAColeccion('${pelicula.titulo.replace(/'/g,"\\'")}', '${pelicula.year}', '${pelicula.poster}', '${pelicula.id}')">➕ AÑADIR A MI COLECCIÓN</button>
                    <button class="btn-fav" onclick="añadirAFavoritos('${pelicula.titulo.replace(/'/g,"\\'")}', '${pelicula.poster}', '${pelicula.rating}', '${pelicula.id}')">❤️ AÑADIR A FAVORITOS</button>
                    <button class="btn-watchlist" onclick="añadirAWatchlist('${pelicula.titulo.replace(/'/g,"\\'")}', '${pelicula.poster}', '${pelicula.year}', '${pelicula.id}')">⏰ VER DESPUÉS</button>
                </div>
            </div>
        </div>

        <div class="trailer-section">
            <h2>▶️ TRAILER</h2>
            ${trailerHTML}
        </div>

        <div class="sinopsis-section">
            <h2>📝 SINOPSIS</h2>
            <p>${pelicula.sinopsis}</p>
        </div>

        <div class="cast-section">
            <h2>👥 REPARTO</h2>
            <div class="cast-grid">
                ${pelicula.cast.map(a => `
                    <div class="cast-card" onclick="window.location.href='persona.html?id=${a.id}'" style="cursor:pointer;">
                        <img src="${a.photo}" alt="${a.name}" class="cast-photo">
                        <div class="cast-name">${a.name}</div>
                        <div class="cast-character">${a.character}</div>
                    </div>`).join('')}
            </div>
        </div>

        <div class="photos-section">
            <h2>📸 IMÁGENES</h2>
            <div class="photos-grid">
                ${pelicula.fotos.map((f, i) => `
                    <div class="photo-item" onclick="abrirFoto('${f}')">
                        <img src="${f}" alt="Foto ${i + 1}">
                    </div>`).join('')}
            </div>
        </div>

        ${pelicula.similares?.filter(p => p.poster_path).length ? `
            <div class="similares-container">
                <div class="similares-header">
                    <h2>🎬 Películas similares</h2>
                </div>
                <div class="similares-carousel" id="similares-carousel">
                    ${pelicula.similares.filter(p => p.poster_path).slice(0,20).map(p => {
                        const poster = `https://image.tmdb.org/t/p/w500${p.poster_path}`;
                        const year   = p.release_date ? p.release_date.substring(0,4) : 'N/A';
                        const rating = p.vote_average ? p.vote_average.toFixed(1) : 'N/A';
                        return `<div class="similares-item" onclick="window.location.href='pelicula.html?id=${p.id}'">
                            <img src="${poster}" alt="${p.title}" onerror="this.closest('.similares-item').remove()">
                            <div class="similares-item-info">
                                <h3>${p.title}</h3>
                                <div style="display:flex;justify-content:space-between;margin-top:4px;">
                                    <div class="year">${year}</div>
                                    <div style="color:var(--color-warning);font-size:0.85em;">⭐ ${rating}</div>
                                </div>
                            </div>
                        </div>`;
                    }).join('')}
                </div>
                <div class="similares-nav prev" onclick="document.getElementById('similares-carousel').scrollLeft-=300">‹</div>
                <div class="similares-nav next" onclick="document.getElementById('similares-carousel').scrollLeft+=300">›</div>
            </div>` : ''}

        ${pelicula.providers ? `
            <div class="streaming-section">
                <h2>📺 Dónde ver</h2>
                ${pelicula.providers.flatrate.length ? `<h3 style="color:#ffc107;margin-bottom:15px;">📱 Suscripción</h3>
                    <div class="providers-grid">${pelicula.providers.flatrate.map(p => `
                        <div class="provider-card" onclick="window.open('${pelicula.providers.link}','_blank')">
                            <img src="https://image.tmdb.org/t/p/original${p.logo_path}" alt="${p.provider_name}" class="provider-logo" onerror="this.src='../assets/img/sin-poster.svg'">
                            <div class="provider-name">${p.provider_name}</div>
                            <div class="provider-type">Suscripción</div>
                        </div>`).join('')}</div>` : ''}
                ${pelicula.providers.rent.length ? `<h3 style="color:#ffc107;margin:25px 0 15px;">💶 Alquilar</h3>
                    <div class="providers-grid">${pelicula.providers.rent.map(p => `
                        <div class="provider-card" onclick="window.open('${pelicula.providers.link}','_blank')">
                            <img src="https://image.tmdb.org/t/p/original${p.logo_path}" alt="${p.provider_name}" class="provider-logo" onerror="this.src='../assets/img/sin-poster.svg'">
                            <div class="provider-name">${p.provider_name}</div>
                            <div class="provider-type">Alquiler</div>
                        </div>`).join('')}</div>` : ''}
                ${pelicula.providers.buy.length ? `<h3 style="color:#ffc107;margin:25px 0 15px;">💰 Comprar</h3>
                    <div class="providers-grid">${pelicula.providers.buy.map(p => `
                        <div class="provider-card" onclick="window.open('${pelicula.providers.link}','_blank')">
                            <img src="https://image.tmdb.org/t/p/original${p.logo_path}" alt="${p.provider_name}" class="provider-logo" onerror="this.src='../assets/img/sin-poster.svg'">
                            <div class="provider-name">${p.provider_name}</div>
                            <div class="provider-type">Compra</div>
                        </div>`).join('')}</div>` : ''}
                <div class="provider-note">ℹ️ Información proporcionada por <a href="${pelicula.providers.link}" target="_blank">JustWatch</a></div>
            </div>` : `
            <div class="streaming-section">
                <h2>📺 Dónde ver</h2>
                <div class="streaming-empty">No hay información de streaming disponible para esta película</div>
            </div>`}

        <div class="reviews-section">
            <h2>📝 RESEÑAS</h2>
            <div class="reviews-stats" id="reviews-stats"></div>
            <div id="review-form-container"></div>
            <div id="reviews-list" class="reviews-list">
                <p class="no-reviews">Cargando reseñas...</p>
            </div>
        </div>`;

    const reviewId = pelicula.id_local || pelicula.id;
    cargarReviews(reviewId);
}

/* ─── helpers ─── */
function getStars(rating) {
    if (!rating || rating === 'N/A') return '☆☆☆☆☆';
    const n = parseFloat(rating);
    return '★'.repeat(Math.floor(n / 2)) + '☆'.repeat(5 - Math.floor(n / 2));
}

function abrirFoto(url) {
    document.getElementById('modalImage').src = url;
    document.getElementById('imageModal').style.display = 'flex';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('imageModal');
        if (modal && modal.style.display === 'flex') {
            modal.style.display = 'none';
            document.getElementById('modalImage').src = '';
        }
    }
});

function mostrarError(msg) {
    document.getElementById('loading').style.display = 'none';
    document.getElementById('movie-content').innerHTML = `
        <div class="error"><p>❌ ${msg}</p>
        <a href="buscar.php" style="color:#0078d7;text-decoration:none;margin-top:20px;display:inline-block;">Volver a buscar</a></div>`;
    document.getElementById('movie-content').style.display = 'block';
}

async function añadirAColeccion(titulo, year, poster, idTMDB) {
    if (!idTMDB || idTMDB === 'undefined') { showToast('Error: No se detectó el ID', 'error'); return; }
    if (!localStorage.getItem('usuario')) { showToast('Inicia sesión para guardar películas', 'error'); return; }
    try {
        const result = await (await fetch('../php/guardar_pelicula.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ titulo, posterUrl: poster, id: idTMDB, puntuacion: 0, comentario: 'Añadida desde detalles' })
        })).json();
        result.success ? showToast('Añadida a tu colección 🎬', 'success') : showToast(result.error || 'Error al añadir', 'error');
    } catch { showToast('Error de conexión', 'error'); }
}

async function añadirAFavoritos(titulo, poster, rating, tmdbId) {
    if (!tmdbId || tmdbId.toString().startsWith('tt')) { showToast('Solo disponible desde TMDB', 'error'); return; }
    if (!localStorage.getItem('usuario')) { showToast('Debes iniciar sesión primero', 'error'); return; }
    try {
        const data = await (await fetch('../php/guardar_favoritos.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: tmdbId, titulo, posterUrl: poster, accion: 'agregar' })
        })).json();
        data.success ? showToast(data.message, 'success') : showToast(data.error, 'error');
    } catch { showToast('Error de conexión', 'error'); }
}

async function añadirAWatchlist(titulo, poster, year, idTMDB) {
    if (!idTMDB || idTMDB === 'undefined') { showToast('Error: ID no válido', 'error'); return; }
    if (!localStorage.getItem('usuario')) { showToast('Debes iniciar sesión primero', 'error'); return; }
    try {
        const result = await (await fetch('../php/guardar_watchlist.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ titulo, posterUrl: poster, id: idTMDB, accion: 'agregar' })
        })).json();
        result.success ? showToast(result.message, 'success') : showToast(result.error, 'error');
    } catch { showToast('Error de conexión', 'error'); }
}

function showToast(mensaje, tipo = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    toast.className = `toast ${tipo}`;
    toast.innerHTML = `<span>${tipo === 'success' ? '✅' : '❌'}</span> ${mensaje}`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}