let _minijuegoApiKey = '';
let peliculaActual   = null;
let timeoutId        = null;
let pistasUsadas     = { year: false, genero: false, letra: false, popularidad: false };

async function _initMinijuegoKey() {
    if (_minijuegoApiKey) return;
    try {
        const res  = await fetch('../php/obtener_config_publica.php');
        const text = await res.text();
        if (text.trim().startsWith('{')) {
            const conf = JSON.parse(text);
            _minijuegoApiKey = conf.tmdb;
        }
    } catch (_) {
        _minijuegoApiKey = window.TMDB_API_KEY || '';
    }
}

document.addEventListener('DOMContentLoaded', async () => {
    await _initMinijuegoKey();
    nuevaPartida();
    cargarEstadisticas();

    const input = document.getElementById('respuesta-input');
    if (input) {
        input.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); comprobarRespuesta(); }
        });
    }
});

async function nuevaPartida() {
    if (timeoutId) { clearTimeout(timeoutId); timeoutId = null; }

    const sinopsisDiv = document.getElementById('sinopsis');
    sinopsisDiv.innerHTML = '<div class="loading">Buscando película misteriosa</div>';

    pistasUsadas = { year: false, genero: false, letra: false, popularidad: false };
    document.querySelectorAll('.pista-btn').forEach(btn => btn.disabled = false);
    document.getElementById('respuesta-input').value = '';
    document.getElementById('mensaje-resultado').className = 'mensaje-resultado';
    document.getElementById('pista-info').className = 'pista-info';

    try {
        let sinopsisValida = false;
        let intentos = 0;

        while (!sinopsisValida && intentos < 10) {
            intentos++;
            const pagina   = Math.floor(Math.random() * 20) + 1;
            const response = await fetch(`https://api.themoviedb.org/3/movie/popular?api_key=${_minijuegoApiKey}&language=es&page=${pagina}`);
            const data     = await response.json();

            if (data.results?.length > 0) {
                const peli          = data.results[Math.floor(Math.random() * data.results.length)];
                const detalleRes    = await fetch(`https://api.themoviedb.org/3/movie/${peli.id}?api_key=${_minijuegoApiKey}&language=es`);
                const detalleData   = await detalleRes.json();

                if (detalleData.overview?.trim().length > 20) {
                    peliculaActual = {
                        id:          peli.id,
                        titulo:      detalleData.title,
                        sinopsis:    detalleData.overview,
                        year:        detalleData.release_date ? detalleData.release_date.substring(0, 4) : 'N/A',
                        genero:      detalleData.genres?.[0]?.name || 'Desconocido',
                        popularidad: Math.round(peli.popularity || 0)
                    };
                    sinopsisDiv.innerHTML = `<p>${peliculaActual.sinopsis}</p>`;
                    sinopsisValida = true;
                }
            }
        }

        if (!sinopsisValida) throw new Error('No se encontró película con sinopsis válida');

    } catch (error) {
        console.error('Error:', error);
        sinopsisDiv.innerHTML = '<p style="color:#f44336;">Error al cargar. Intenta de nuevo.</p>';
    }
}

function mostrarPista(tipo) {
    if (pistasUsadas[tipo] || !peliculaActual) return;
    const textos = {
        year:        `📅 Año: ${peliculaActual.year}`,
        genero:      `🎬 Género: ${peliculaActual.genero}`,
        letra:       `🔤 Primera letra: "${peliculaActual.titulo[0].toUpperCase()}"`,
        popularidad: `📊 Popularidad: ${peliculaActual.popularidad}`
    };
    document.getElementById('pista-info').textContent = textos[tipo];
    document.getElementById('pista-info').className = 'pista-info visible';
    pistasUsadas[tipo] = true;
    document.getElementById(`pista-${tipo}`).disabled = true;
}

async function comprobarRespuesta() {
    const respuesta = document.getElementById('respuesta-input').value.trim();
    if (!respuesta)    { showToast('Escribe una respuesta', 'error'); return; }
    if (!peliculaActual) { showToast('Primero carga una película', 'error'); return; }

    function normalizar(texto) {
        return texto.toLowerCase()
            .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .replace(/[^\w\s]/g, '').replace(/\s+/g, ' ').trim();
    }

    const ignorar       = ['el','la','los','las','un','una','unos','unas','y','e','de','del','a','en','con','por','para'];
    const respNorm      = normalizar(respuesta);
    const titNorm       = normalizar(peliculaActual.titulo);
    const palabrasResp  = respNorm.split(' ').filter(p => !ignorar.includes(p) && p.length > 2);
    const palabrasTit   = titNorm.split(' ').filter(p => !ignorar.includes(p) && p.length > 2);
    const coincidencias = palabrasResp.filter(p => palabrasTit.some(t => t.includes(p) || p.includes(t))).length;
    const porcentaje    = palabrasTit.length > 0 ? coincidencias / palabrasTit.length : 0;
    const acertado      = respNorm === titNorm || titNorm.includes(respNorm) || respNorm.includes(titNorm) || porcentaje >= 0.7;

    const mensajeDiv = document.getElementById('mensaje-resultado');
    if (acertado) {
        mensajeDiv.className = 'mensaje-resultado acertado';
        mensajeDiv.textContent = `✅ ¡CORRECTO! La película es "${peliculaActual.titulo}"`;
    } else {
        mensajeDiv.className = 'mensaje-resultado fallo';
        mensajeDiv.textContent = porcentaje > 0.3
            ? `❌ Casi... Era "${peliculaActual.titulo}" (${Math.round(porcentaje * 100)}% coincidencia)`
            : `❌ Incorrecto. Era "${peliculaActual.titulo}"`;
    }

    document.querySelectorAll('.pista-btn').forEach(btn => btn.disabled = true);
    await actualizarEstadisticas(acertado);
    iniciarTemporizadorNuevaPartida(mensajeDiv);
}

function iniciarTemporizadorNuevaPartida(mensajeDiv) {
    if (timeoutId) clearTimeout(timeoutId);
    const textoOriginal = mensajeDiv.innerHTML;
    let segundos = 5;
    mensajeDiv.innerHTML += `<br><span style="font-size:0.9em;opacity:0.8;">⏳ Nueva película en ${segundos} segundos...</span>`;

    const intervalo = setInterval(() => {
        segundos--;
        if (segundos > 0) {
            mensajeDiv.innerHTML = textoOriginal + `<br><span style="font-size:0.9em;opacity:0.8;">⏳ Nueva película en ${segundos} segundos...</span>`;
        }
    }, 1000);

    timeoutId = setTimeout(() => { clearInterval(intervalo); nuevaPartida(); timeoutId = null; }, 5000);
}

async function actualizarEstadisticas(acertado) {
    if (!peliculaActual) return;

    const puntosSpan   = document.getElementById('puntos');
    const rachaSpan    = document.getElementById('racha');
    const partidasSpan = document.getElementById('partidas');

    const puntosActuales   = parseInt(puntosSpan.textContent)   || 0;
    const rachaActual      = parseInt(rachaSpan.textContent)     || 0;
    const partidasActuales = parseInt(partidasSpan.textContent)  || 0;

    const nuevosPuntos = acertado ? puntosActuales + 10 : puntosActuales;
    const nuevaRacha   = acertado ? rachaActual + 1 : 0;
    const nuevasPartidas = partidasActuales + 1;

    puntosSpan.textContent   = nuevosPuntos;
    rachaSpan.textContent    = nuevaRacha;
    partidasSpan.textContent = nuevasPartidas;

    localStorage.setItem('cineCiegasStats', JSON.stringify({
        puntos: nuevosPuntos, racha: nuevaRacha, partidas: nuevasPartidas
    }));

    fetch('../php/guardar_intento.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pelicula_id: peliculaActual.id, acertado })
    }).catch(err => console.error('Error guardando intento:', err));
}

async function cargarEstadisticas() {
    try {
        const response = await fetch('../php/obtener_ranking_usuario.php');
        const data     = await response.json();
        if (data.success) {
            document.getElementById('puntos').textContent   = data.puntos          || 0;
            document.getElementById('racha').textContent    = data.racha           || 0;
            document.getElementById('partidas').textContent = data.partidas_jugadas || 0;
            localStorage.setItem('cineCiegasStats', JSON.stringify({
                puntos: data.puntos || 0, racha: data.racha || 0, partidas: data.partidas_jugadas || 0
            }));
            return;
        }
    } catch (_) {}

    const stats = JSON.parse(localStorage.getItem('cineCiegasStats')) || { puntos: 0, racha: 0, partidas: 0 };
    document.getElementById('puntos').textContent   = stats.puntos;
    document.getElementById('racha').textContent    = stats.racha;
    document.getElementById('partidas').textContent = stats.partidas;
}

window.nuevaPartida        = nuevaPartida;
window.mostrarPista        = mostrarPista;
window.comprobarRespuesta  = comprobarRespuesta;

function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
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