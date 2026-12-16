let _personaApiKey = '';

async function _initPersonaKey() {
    if (_personaApiKey) return;
    try {
        const res = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _personaApiKey = conf.tmdb;
        }
    } catch (_) {
        _personaApiKey = window.TMDB_API_KEY || '';
    }
}

document.addEventListener('DOMContentLoaded', async function () {
    await _initPersonaKey();
    const urlParams = new URLSearchParams(window.location.search);
    const personId = urlParams.get('id');
    if (!personId) { mostrarError('No se especificó ninguna persona'); return; }
    await cargarPersona(personId);
});

async function cargarPersona(personId) {
    try {
        const [personData, creditsData] = await Promise.all([
            fetch(`https://api.themoviedb.org/3/person/${personId}?api_key=${_personaApiKey}&language=es&append_to_response=images`).then(r => r.json()),
            fetch(`https://api.themoviedb.org/3/person/${personId}/combined_credits?api_key=${_personaApiKey}&language=es`).then(r => r.json())
        ]);
        mostrarPersona(personData, creditsData);
    } catch (error) {
        console.error('Error:', error);
        mostrarError('Error al cargar la información');
    }
}

function mostrarPersona(persona, creditos) {
    document.getElementById('loading').style.display = 'none';
    const contentDiv = document.getElementById('person-content');
    contentDiv.style.display = 'block';

    const profileImage = persona.profile_path
        ? `https://image.tmdb.org/t/p/w500${persona.profile_path}`
        : 'https://via.placeholder.com/500x750?text=Sin+Imagen';

    const birthDate = persona.birthday ? new Date(persona.birthday).toLocaleDateString('es-ES') : 'Desconocida';
    const deathDate = persona.deathday ? new Date(persona.deathday).toLocaleDateString('es-ES') : null;

    let edad = '';
    if (persona.birthday) {
        const birth = new Date(persona.birthday);
        let age;
        if (persona.deathday) {
            const death = new Date(persona.deathday);
            age = death.getFullYear() - birth.getFullYear();
            const m = death.getMonth() - birth.getMonth();
            if (m < 0 || (m === 0 && death.getDate() < birth.getDate())) age--;
            edad = `(${age} años, fallecido)`;
        } else {
            const today = new Date();
            age = today.getFullYear() - birth.getFullYear();
            const m = today.getMonth() - birth.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
            edad = `(${age} años)`;
        }
    }

    const peliculas = (creditos.cast?.filter(i =>
        i.media_type === 'movie' &&
        i.poster_path &&
        !i.video &&
        (i.vote_count || 0) > 50
    ) || []).sort((a, b) => {
        const scoreA = (a.popularity || 0) * 1.5 + (a.vote_count || 0) * (a.vote_average || 0) / 1000;
        const scoreB = (b.popularity || 0) * 1.5 + (b.vote_count || 0) * (b.vote_average || 0) / 1000;
        return scoreB - scoreA;
    });

    contentDiv.innerHTML = `
        <div class="person-header">
            <div class="person-profile">
                <img src="${profileImage}" alt="${persona.name}">
            </div>
            <div class="person-info">
                <h1>${persona.name}</h1>
                <div class="person-birth">
                    <strong>Nacimiento:</strong> ${birthDate} ${edad}<br>
                    ${persona.place_of_birth ? `<strong>Lugar:</strong> ${persona.place_of_birth}` : ''}
                    ${persona.deathday ? `<br><strong>Fallecimiento:</strong> ${deathDate}` : ''}
                </div>
                <div class="person-biography">
                    <h2>Biografía</h2>
                    <p>${persona.biography || 'No hay biografía disponible.'}</p>
                </div>
                <div class="person-details">
                    <div class="detail-item">
                        <span class="detail-label">Conocido por</span>
                        <span class="detail-value">${persona.known_for_department || 'Actor/Actriz'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Películas</span>
                        <span class="detail-value">${peliculas.length}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Popularidad</span>
                        <span class="detail-value">⭐ ${persona.popularity ? persona.popularity.toFixed(1) : 'N/A'}</span>
                    </div>
                </div>
            </div>
        </div>

        <h2 class="section-title">🎬 Películas destacadas</h2>
        <div class="movies-grid" id="movies-grid">
            ${peliculas.slice(0, 20).map(peli => {
        const poster = `https://image.tmdb.org/t/p/w500${peli.poster_path}`;
        const year = peli.release_date ? peli.release_date.substring(0, 4) : 'N/A';
        const character = peli.character ? `como ${peli.character}` : '';
        const rating = peli.vote_average ? `⭐ ${peli.vote_average.toFixed(1)}` : '';
        return `
                    <div class="movie-card" onclick="window.location.href='pelicula.html?id=${peli.id}'">
                        <img src="${poster}" alt="${peli.title || peli.name}"
                             onerror="this.src='https://via.placeholder.com/500x750'">
                        <div class="movie-info">
                            <h3>${peli.title || peli.name}</h3>
                            ${character ? `<div class="character" style="color:var(--text-muted);font-size:0.8em;font-style:italic;">${character}</div>` : ''}
                            <div style="display:flex;justify-content:space-between;margin-top:4px;">
                                <span class="year" style="color:var(--text-muted);font-size:0.85em;">${year}</span>
                                <span style="color:var(--color-warning);font-size:0.85em;">${rating}</span>
                            </div>
                        </div>
                    </div>`;
    }).join('')}
        </div>`;
}

function mostrarError(mensaje) {
    document.getElementById('loading').style.display = 'none';
    const contentDiv = document.getElementById('person-content');
    contentDiv.innerHTML = `
        <div class="error">
            <p>❌ ${mensaje}</p>
            <a href="buscar.php" style="color:var(--color-primary);text-decoration:none;margin-top:20px;display:inline-block;">Volver a buscar</a>
        </div>`;
    contentDiv.style.display = 'block';
}