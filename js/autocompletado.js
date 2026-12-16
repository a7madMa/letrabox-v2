if (window._autocompleteLoaded) {
    // ya cargado, salir
} else {
window._autocompleteLoaded = true;

// Cargar API key desde el servidor
async function _initAutocompleteKey() {
    if (window.TMDB_API_KEY && !window.TMDB_API_KEY.startsWith('09c')) return;
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            window.TMDB_API_KEY = conf.tmdb;
        }
    } catch (_) {
        // fallback silencioso — la key ya está en window.TMDB_API_KEY si pelicula.js la cargó antes
    }
}

let _autocompleteTimeout;

document.addEventListener('DOMContentLoaded', async function () {
    await _initAutocompleteKey();

    const headerSearch = document.querySelector('.main-header .search-box input');
    if (!headerSearch) return;

    console.log('✅ Autocompletado inicializado en el header');

    const searchBox = headerSearch.closest('.search-box');
    if (document.getElementById('autocomplete-header')) return;

    const autocompleteDiv = document.createElement('div');
    autocompleteDiv.id = 'autocomplete-header';
    autocompleteDiv.style.cssText = `
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: #1a1a1a;
        border: 1px solid #333;
        border-radius: 10px;
        margin-top: 5px;
        max-height: 400px;
        overflow-y: auto;
        z-index: 9999;
        display: none;
        box-shadow: 0 4px 20px rgba(0,0,0,0.5);
    `;

    searchBox.style.position = 'relative';
    searchBox.appendChild(autocompleteDiv);

    headerSearch.addEventListener('input', function (e) {
        clearTimeout(_autocompleteTimeout);
        const query = e.target.value.trim();
        const autocomplete = document.getElementById('autocomplete-header');
        if (query.length < 2) {
            if (autocomplete) autocomplete.style.display = 'none';
            return;
        }
        _autocompleteTimeout = setTimeout(() => buscarAutocompleteCompleto(query), 400);
    });
});

async function buscarAutocompleteCompleto(query) {
    try {
        const key = window.TMDB_API_KEY;
        const movieUrl  = `https://api.themoviedb.org/3/search/movie?api_key=${key}&query=${encodeURIComponent(query)}&language=es&page=1`;
        const personUrl = `https://api.themoviedb.org/3/search/person?api_key=${key}&query=${encodeURIComponent(query)}&language=es&page=1`;

        const [movieData, personData] = await Promise.all([
            fetch(movieUrl).then(r => r.json()),
            fetch(personUrl).then(r => r.json())
        ]);

        const autocomplete = document.getElementById('autocomplete-header');
        if (!autocomplete) return;

        let html = '';

        if (movieData.results?.length > 0) {
            html += '<div style="padding:8px 15px;background:#0078d7;color:white;font-weight:bold;">🎬 PELÍCULAS</div>';
            movieData.results.slice(0, 3).forEach(peli => {
                const year   = peli.release_date ? peli.release_date.substring(0, 4) : 'N/A';
                const poster = peli.poster_path
                    ? `https://image.tmdb.org/t/p/w92${peli.poster_path}`
                    : 'https://via.placeholder.com/92x138';
                html += `
                    <div onclick="window.location.href='pelicula.html?id=${peli.id}'"
                         style="display:flex;align-items:center;gap:10px;padding:8px 15px;cursor:pointer;border-bottom:1px solid #333;background:#1a1a1a;"
                         onmouseover="this.style.background='#ffc107'" onmouseout="this.style.background='#1a1a1a'">
                        <img src="${poster}" style="width:40px;height:60px;object-fit:cover;border-radius:4px;">
                        <div>
                            <div style="color:white;font-weight:bold;">${peli.title}</div>
                            <div style="color:#888;font-size:0.85em;">${year} • Película</div>
                        </div>
                    </div>`;
            });
        }

        if (personData.results?.length > 0) {
            html += '<div style="padding:8px 15px;background:#ffc107;color:black;font-weight:bold;">👤 PERSONAS</div>';
            personData.results.slice(0, 3).forEach(person => {
                const knownFor     = person.known_for_department || 'Artista';
                const profile      = person.profile_path
                    ? `https://image.tmdb.org/t/p/w92${person.profile_path}`
                    : 'https://via.placeholder.com/92x92';
                const knownForText = person.known_for?.slice(0, 2).map(i => i.title || i.name).join(', ') || '';
                html += `
                    <div onclick="window.location.href='persona.html?id=${person.id}'"
                         style="display:flex;align-items:center;gap:10px;padding:8px 15px;cursor:pointer;border-bottom:1px solid #333;background:#1a1a1a;"
                         onmouseover="this.style.background='#ffc107'" onmouseout="this.style.background='#1a1a1a'">
                        <img src="${profile}" style="width:40px;height:40px;object-fit:cover;border-radius:50%;">
                        <div>
                            <div style="color:white;font-weight:bold;">${person.name}</div>
                            <div style="color:#888;font-size:0.85em;">${knownFor} • ${knownForText}</div>
                        </div>
                    </div>`;
            });
        }

        if (html) {
            autocomplete.innerHTML = html;
            autocomplete.style.display = 'block';
        } else {
            autocomplete.style.display = 'none';
        }
    } catch (error) {
        console.error('Error en autocompletado:', error);
    }
}

document.addEventListener('click', function (e) {
    const autocomplete = document.getElementById('autocomplete-header');
    const searchBox    = document.querySelector('.main-header .search-box');
    if (autocomplete && searchBox && !searchBox.contains(e.target)) {
        autocomplete.style.display = 'none';
    }
});

} // end guard