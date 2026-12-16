// ============================================================
// Elegir película en grupo
// ============================================================
(function () {
    const API = '../php/sala.php';
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

    let codigo = null, token = null, estado = null, sondeo = null;
    let matchesVistos = new Set();
    let pendientes = [];

    function guardarToken(c, t) {
        try { localStorage.setItem('sala_' + c, t); localStorage.setItem('apodo', apodoActual()); } catch (_) {}
    }
    function leerToken(c) {
        try { return localStorage.getItem('sala_' + c); } catch (_) { return null; }
    }
    function apodoActual() {
        return ($('crear-apodo')?.value || $('unirse-apodo')?.value || '').trim();
    }
    function avisar(msg, tipo = 'success') {
        if (typeof window.showToast === 'function') window.showToast(msg, tipo); else alert(msg);
    }
    function mostrarError(msg) {
        const e = $('grupo-error'); e.textContent = msg; e.hidden = !msg;
    }
    function mostrarVista(nombre) {
        ['crear', 'unirse', 'votar'].forEach(v => $('vista-' + v).hidden = v !== nombre);
    }

    async function post(accion, cuerpo) {
        const res = await fetch(`${API}?accion=${accion}`, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(cuerpo)
        });
        return res.json();
    }

    // ── Crear ───────────────────────────────────────────────
    async function cargarFiltros() {
        try {
            const conf = await (await fetch('../php/obtener_config_publica.php')).json();
            const clave = conf.tmdb;
            if (!clave) return;
            const [generos, plataformas] = await Promise.all([
                fetch(`https://api.themoviedb.org/3/genre/movie/list?api_key=${clave}&language=es-ES`).then(r => r.json()),
                fetch(`https://api.themoviedb.org/3/watch/providers/movie?api_key=${clave}&language=es-ES&watch_region=ES`).then(r => r.json()),
            ]);
            $('crear-genero').innerHTML += (generos.genres || []).map(g => `<option value="${g.id}">${esc(g.name)}</option>`).join('');
            const top = (plataformas.results || [])
                .filter(p => p.display_priorities && p.display_priorities.ES !== undefined)
                .sort((a, b) => a.display_priorities.ES - b.display_priorities.ES)
                .slice(0, 15);
            $('crear-plataforma').innerHTML += top.map(p => `<option value="${p.provider_id}">${esc(p.provider_name)}</option>`).join('');
        } catch (_) { /* los filtros son opcionales */ }
    }

    async function crearSala(e) {
        e.preventDefault();
        const boton = e.submitter || e.target.querySelector('button');
        boton.disabled = true; boton.textContent = 'Preparando películas…';
        try {
            const d = await post('crear', {
                apodo: $('crear-apodo').value, genero: $('crear-genero').value, plataforma: $('crear-plataforma').value
            });
            if (!d.success) { mostrarError(d.error); return; }
            guardarToken(d.codigo, d.token);
            history.replaceState(null, '', `grupo.php?c=${d.codigo}`);
            entrarEnSala(d.codigo, d.token);
            setTimeout(invitar, 400);
        } catch (_) {
            mostrarError('No se pudo crear la sala. Inténtalo otra vez.');
        } finally {
            boton.disabled = false; boton.textContent = '🎬 Crear sala';
        }
    }

    // ── Unirse ──────────────────────────────────────────────
    async function unirse(e) {
        e.preventDefault();
        const d = await post('unirse', { codigo, apodo: $('unirse-apodo').value });
        if (!d.success) { mostrarError(d.error); return; }
        guardarToken(d.codigo, d.token);
        entrarEnSala(d.codigo, d.token);
    }

    // ── Votar ───────────────────────────────────────────────
    function entrarEnSala(c, t) {
        codigo = c; token = t;
        mostrarError('');
        mostrarVista('votar');
        $('sala-codigo').textContent = c;
        actualizar(true);
        clearInterval(sondeo);
        sondeo = setInterval(() => { if (!document.hidden) actualizar(false); }, 4000);
    }

    async function actualizar(primeraVez) {
        try {
            const res = await fetch(`${API}?accion=estado&codigo=${encodeURIComponent(codigo)}&token=${encodeURIComponent(token)}`, { credentials: 'same-origin' });
            const d = await res.json();
            if (!d.success) { mostrarError(d.error); clearInterval(sondeo); return; }
            if (primeraVez && !d.soy) {
                // El enlace guardado ya no vale: hay que volver a entrar con un nombre
                try { localStorage.removeItem('sala_' + codigo); } catch (_) {}
                clearInterval(sondeo);
                mostrarVista('unirse');
                $('unirse-titulo').textContent = `Entrar en la sala ${codigo}`;
                return;
            }
            const antes = estado;
            estado = d;
            if (primeraVez || !antes) {
                pendientes = d.peliculas.filter(p => !(String(p.id) in d.mis_votos));
                pintarTarjeta();
                d.matches.forEach(m => matchesVistos.add(m.id));
            } else {
                d.matches.forEach(m => {
                    if (!matchesVistos.has(m.id)) { matchesVistos.add(m.id); avisar(`¡Match! 🎉 Todos queréis ver «${m.titulo}»`); }
                });
            }
            pintarLateral();
        } catch (_) { /* reintenta en el siguiente sondeo */ }
    }

    function pintarTarjeta() {
        $('sala-nombre').textContent = estado.nombre;
        const tarjeta = $('tarjeta');
        const p = pendientes[0];
        $('botones-voto').hidden = !p;
        if (!p) {
            tarjeta.className = 'grupo-tarjeta grupo-tarjeta--fin';
            tarjeta.innerHTML = `<div><p class="grupo-fin-titulo">¡Ya has votado todas! 🍿</p><p>Esperando a que voten los demás. Los matches aparecerán aquí al lado.</p></div>`;
            return;
        }
        tarjeta.className = 'grupo-tarjeta';
        tarjeta.style.transform = '';
        tarjeta.innerHTML = `
            <img src="${esc(p.poster)}" alt="Póster de ${esc(p.titulo)}" draggable="false">
            <div class="grupo-tarjeta-info">
                <h2>${esc(p.titulo)} <span>${esc(p.anio)}</span></h2>
                <p class="grupo-nota">⭐ ${esc(p.nota)}</p>
                <p class="grupo-sinopsis">${esc(p.sinopsis || 'Sin sinopsis')}</p>
                <a href="pelicula.html?id=${encodeURIComponent(p.id)}" target="_blank" rel="noopener">Ver ficha ↗</a>
            </div>
            <span class="grupo-sello grupo-sello--si">ME APETECE</span>
            <span class="grupo-sello grupo-sello--no">PASO</span>`;
    }

    function pintarLateral() {
        $('lista-participantes').innerHTML = estado.participantes.map(p => `
            <li class="${p.apodo === estado.soy ? 'yo' : ''}">${esc(p.apodo)} <span>${p.votadas}/${estado.peliculas.length}</span></li>`).join('');

        $('lista-matches').innerHTML = estado.matches.length
            ? estado.matches.map(m => `
                <li><a href="pelicula.html?id=${encodeURIComponent(m.id)}">
                    <img src="${esc(m.poster)}" alt=""><span>${esc(m.titulo)} <small>${esc(m.anio)}</small></span></a></li>`).join('')
            : `<li class="grupo-vacio">${estado.participantes.length < 2 ? 'Invita al menos a otra persona para que haya matches.' : 'Todavía no hay ninguna película que os guste a todos.'}</li>`;

        $('lista-ranking').innerHTML = estado.ranking.length
            ? estado.ranking.map(r => `<li>${esc(r.titulo)} <span>${r.si}/${estado.participantes.length} ♥</span></li>`).join('')
            : '<li class="grupo-vacio">Aún no hay votos.</li>';
    }

    async function votar(siONo) {
        const p = pendientes[0];
        if (!p) return;
        const tarjeta = $('tarjeta');
        tarjeta.classList.add(siONo ? 'sale-derecha' : 'sale-izquierda');
        pendientes.shift();
        setTimeout(pintarTarjeta, 220);
        try {
            const d = await post('votar', { codigo, token, tmdb_id: p.id, voto: siONo });
            if (d.success) {
                estado = d;
                d.matches.forEach(m => {
                    if (!matchesVistos.has(m.id)) { matchesVistos.add(m.id); avisar(`¡Match! 🎉 Todos queréis ver «${m.titulo}»`); }
                });
                pintarLateral();
            } else {
                avisar(d.error || 'No se pudo guardar el voto', 'error');
            }
        } catch (_) {
            avisar('Sin conexión: el voto no se ha guardado', 'error');
        }
    }

    // Deslizar con el dedo o el ratón
    function activarDeslizar() {
        const tarjeta = $('tarjeta');
        let inicioX = null, dx = 0;
        tarjeta.addEventListener('pointerdown', e => {
            if (!pendientes.length || e.target.closest('a')) return;
            inicioX = e.clientX; dx = 0; tarjeta.setPointerCapture(e.pointerId);
            tarjeta.classList.add('arrastrando');
        });
        tarjeta.addEventListener('pointermove', e => {
            if (inicioX === null) return;
            dx = e.clientX - inicioX;
            tarjeta.style.transform = `translateX(${dx}px) rotate(${dx / 18}deg)`;
            tarjeta.classList.toggle('tira-si', dx > 40);
            tarjeta.classList.toggle('tira-no', dx < -40);
        });
        const soltar = () => {
            if (inicioX === null) return;
            tarjeta.classList.remove('arrastrando', 'tira-si', 'tira-no');
            if (Math.abs(dx) > 100) votar(dx > 0);
            else tarjeta.style.transform = '';
            inicioX = null;
        };
        tarjeta.addEventListener('pointerup', soltar);
        tarjeta.addEventListener('pointercancel', soltar);
    }

    async function invitar() {
        const enlace = new URL(`grupo.php?c=${codigo}`, window.location.href).href;
        const texto = `🎬 ¿Qué vemos esta noche? Entra y vota en MOVIES DB (código ${codigo}):`;
        try {
            if (navigator.share) { await navigator.share({ title: 'MOVIES DB', text: texto, url: enlace }); return; }
            await navigator.clipboard.writeText(`${texto} ${enlace}`);
            avisar('Enlace copiado. ¡Pégalo en el grupo de WhatsApp!');
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            window.prompt('Copia este enlace y compártelo:', enlace);
        }
    }

    // ── Inicio ──────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', () => {
        const params = new URLSearchParams(location.search);
        const c = (params.get('c') || '').toUpperCase();
        try {
            const apodo = localStorage.getItem('apodo') || JSON.parse(localStorage.getItem('usuario') || 'null')?.nombre_usuario || '';
            if ($('crear-apodo')) $('crear-apodo').value = apodo;
            if ($('unirse-apodo')) $('unirse-apodo').value = apodo;
        } catch (_) {}

        $('form-crear').addEventListener('submit', crearSala);
        $('form-unirse').addEventListener('submit', unirse);
        $('form-codigo').addEventListener('submit', e => {
            e.preventDefault();
            const cod = $('codigo-manual').value.trim().toUpperCase();
            if (/^[A-Z2-9]{6}$/.test(cod)) location.href = `grupo.php?c=${cod}`;
            else mostrarError('El código tiene 6 letras o números');
        });
        $('btn-si').addEventListener('click', () => votar(true));
        $('btn-no').addEventListener('click', () => votar(false));
        $('btn-invitar').addEventListener('click', invitar);
        document.addEventListener('keydown', e => {
            if ($('vista-votar').hidden || e.target.matches('input, select, textarea')) return;
            if (e.key === 'ArrowRight') votar(true);
            if (e.key === 'ArrowLeft') votar(false);
        });
        activarDeslizar();

        if (/^[A-Z2-9]{6}$/.test(c)) {
            codigo = c;
            const t = leerToken(c);
            if (t) { entrarEnSala(c, t); }
            else { mostrarVista('unirse'); $('unirse-titulo').textContent = `Entrar en la sala ${c}`; }
        } else {
            mostrarVista('crear');
            cargarFiltros();
        }
    });
})();
