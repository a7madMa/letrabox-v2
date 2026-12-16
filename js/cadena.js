// ============================================================
// La Cadena: recomendaciones que viajan de persona en persona
// ============================================================
(function () {
    const API = '../php/cadena.php';
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const POSTER = '../assets/img/sin-poster.svg';

    let claveTMDB = '';
    let cadena = null;
    const elegidas = {};   // película elegida en cada buscador: { crear: {...}, anadir: {...} }

    function avisar(msg, tipo = 'success') {
        if (typeof window.showToast === 'function') window.showToast(msg, tipo); else alert(msg);
    }
    function error(msg) { const e = $('cadena-error'); e.textContent = msg || ''; e.hidden = !msg; }

    async function post(accion, cuerpo) {
        const r = await fetch(`${API}?accion=${accion}`, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(cuerpo)
        });
        return r.json();
    }

    // ── Buscador de películas reutilizable ─────────────────
    function activarBuscador(caja) {
        const destino = caja.dataset.destino;
        const entrada = caja.querySelector('input');
        const lista = caja.querySelector('.buscador-sugerencias');
        let temporizador = null;

        entrada.addEventListener('input', () => {
            clearTimeout(temporizador);
            const texto = entrada.value.trim();
            temporizador = setTimeout(async () => {
                if (texto.length < 2 || !claveTMDB) { lista.hidden = true; return; }
                try {
                    const d = await (await fetch(`https://api.themoviedb.org/3/search/movie?api_key=${claveTMDB}&language=es-ES&include_adult=false&query=${encodeURIComponent(texto)}`)).json();
                    const pelis = (d.results || []).slice(0, 6);
                    lista.innerHTML = pelis.map(p => `
                        <li tabindex="-1" data-id="${p.id}" data-titulo="${esc(p.title)}" data-anio="${esc((p.release_date || '').slice(0, 4))}"
                            data-poster="${p.poster_path ? esc('https://image.tmdb.org/t/p/w92' + p.poster_path) : ''}">
                            <img src="${p.poster_path ? esc('https://image.tmdb.org/t/p/w92' + p.poster_path) : POSTER}" alt="">
                            <span>${esc(p.title)} <small>${esc((p.release_date || '').slice(0, 4))}</small></span>
                        </li>`).join('');
                    lista.hidden = !pelis.length;
                } catch (_) { lista.hidden = true; }
            }, 250);
        });
        const elegir = li => {
            elegidas[destino] = { id: parseInt(li.dataset.id, 10), titulo: li.dataset.titulo, anio: li.dataset.anio, poster: li.dataset.poster };
            lista.hidden = true;
            entrada.value = '';
            caja.hidden = true;
            const vista = $(`${destino}-elegida`);
            vista.hidden = false;
            vista.innerHTML = `
                <img src="${esc(li.dataset.poster || POSTER)}" alt="">
                <span><strong>${esc(li.dataset.titulo)}</strong> ${esc(li.dataset.anio)}</span>
                <button type="button" class="peli-cambiar">Cambiar</button>`;
            vista.querySelector('.peli-cambiar').addEventListener('click', () => {
                delete elegidas[destino];
                vista.hidden = true; caja.hidden = false; entrada.focus();
            });
        };
        lista.addEventListener('click', e => { const li = e.target.closest('li'); if (li) elegir(li); });
        lista.addEventListener('keydown', e => {
            const li = e.target.closest('li'); if (!li) return;
            if (e.key === 'Enter') { e.preventDefault(); elegir(li); }
            if (e.key === 'ArrowDown') { e.preventDefault(); (li.nextElementSibling || li).focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); (li.previousElementSibling || entrada).focus(); }
        });
        entrada.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { const p = lista.querySelector('li'); if (p) { e.preventDefault(); p.focus(); } }
            if (e.key === 'Escape') lista.hidden = true;
            if (e.key === 'Enter') { e.preventDefault(); const p = lista.querySelector('li'); if (p && !lista.hidden) elegir(p); }
        });
        document.addEventListener('click', e => { if (!caja.contains(e.target)) lista.hidden = true; });
    }

    // ── Portada: crear y listados ──────────────────────────
    async function cargarLista(tipo) {
        document.querySelectorAll('.cadena-pestanas button').forEach(b => b.classList.toggle('activa', b.dataset.tipo === tipo));
        const caja = $('lista-cadenas');
        caja.innerHTML = '<p class="cadena-vacio">Cargando…</p>';
        try {
            const d = await (await fetch(`${API}?accion=listar&tipo=${tipo}`, { credentials: 'same-origin' })).json();
            if (!d.cadenas || !d.cadenas.length) {
                caja.innerHTML = `<p class="cadena-vacio">${tipo === 'mias' ? 'Todavía no estás en ninguna cadena.' : 'Aún no hay cadenas. ¡Empieza la primera!'}</p>`;
                return;
            }
            caja.innerHTML = d.cadenas.map(c => `
                <a class="cadena-tarjeta" href="cadena.php?c=${encodeURIComponent(c.codigo)}">
                    <div class="cadena-mini-posters">${c.posters.map(p => `<img src="${esc(p)}" alt="" loading="lazy">`).join('')}</div>
                    <strong>${esc(c.titulo)}</strong>
                    <span>🔗 ${c.eslabones} eslabones · 👥 ${c.personas} personas</span>
                </a>`).join('');
        } catch (_) { caja.innerHTML = '<p class="cadena-vacio">No se pudieron cargar las cadenas.</p>'; }
    }

    async function crear(e) {
        e.preventDefault();
        if (!elegidas.crear) { avisar('Elige una película de la lista', 'error'); return; }
        const boton = e.submitter || e.target.querySelector('button[type=submit]');
        boton.disabled = true;
        try {
            const d = await post('crear', { titulo: $('crear-titulo').value, tmdb_id: elegidas.crear.id, mensaje: $('crear-mensaje').value });
            if (!d.success) { avisar(d.error, 'error'); return; }
            location.href = `cadena.php?c=${encodeURIComponent(d.codigo)}&nueva=1`;
        } finally { boton.disabled = false; }
    }

    // ── Vista de una cadena ────────────────────────────────
    function pintarCadena() {
        document.title = `${cadena.titulo} · La Cadena - MOVIES DB`;
        $('cadena-titulo').textContent = cadena.titulo;
        $('cadena-subtitulo').textContent = `Empezada por ${cadena.creador}. Cada persona ve la última película, le pone nota y añade la siguiente.`;
        $('cifra-eslabones').textContent = cadena.eslabones.length;
        $('cifra-personas').textContent = cadena.personas;
        $('cifra-nota').textContent = cadena.nota_media ?? '–';

        $('eslabones').innerHTML = cadena.eslabones.map((e, i) => `
            <li class="eslabon ${i === cadena.eslabones.length - 1 ? 'eslabon--ultimo' : ''}">
                <span class="eslabon-numero">${e.posicion}</span>
                <a class="eslabon-poster" href="pelicula.html?id=${encodeURIComponent(e.tmdb_id)}">
                    <img src="${esc(e.poster || POSTER)}" alt="Póster de ${esc(e.titulo)}" loading="lazy">
                </a>
                <div class="eslabon-texto">
                    ${e.nota_anterior ? `<p class="eslabon-nota">Le dio un <b>${e.nota_anterior}/10</b> a la anterior</p>` : '<p class="eslabon-nota">Empezó la cadena</p>'}
                    <h3><a href="pelicula.html?id=${encodeURIComponent(e.tmdb_id)}">${esc(e.titulo)}</a> <small>${esc(e.anio)}</small></h3>
                    <p class="eslabon-mensaje">“${esc(e.mensaje)}”</p>
                    <p class="eslabon-autor">— ${esc(e.nombre_usuario)} · ${new Date(e.creado.replace(' ', 'T')).toLocaleDateString('es-ES', { day: 'numeric', month: 'short' })}</p>
                </div>
            </li>`).join('');

        pintarZonaAnadir();
    }

    function pintarZonaAnadir() {
        const zona = $('zona-anadir');
        const ultima = cadena.eslabones[cadena.eslabones.length - 1];
        const volver = encodeURIComponent(`cadena.php?c=${cadena.codigo}`);

        if (!cadena.logueado) {
            zona.innerHTML = `
                <h2>¿Te han pasado esta cadena?</h2>
                <p>Mira <strong>${esc(ultima.titulo)}</strong>, ponle nota y añade tu película para que siga creciendo.</p>
                <div class="cadena-botones">
                    <a class="btn-hero btn-hero--principal" href="registro.html?volver=${volver}">Crear cuenta gratis</a>
                    <a class="btn-hero btn-hero--secundario" href="login.html?volver=${volver}">Ya tengo cuenta</a>
                </div>`;
            return;
        }
        if (!cadena.puede_anadir) {
            const textos = {
                ultimo: '¡El último eslabón es tuyo! Ahora pásale la cadena a alguien para que siga.',
                participado: 'Ya has añadido tu película a esta cadena. Pásala para que llegue más lejos.',
                completa: 'Esta cadena ya está completa. ¡Empieza una nueva!',
            };
            zona.innerHTML = `
                <h2>🔗 Tu turno ya ha pasado</h2>
                <p>${textos[cadena.motivo] || ''}</p>
                <div class="cadena-botones">
                    <button type="button" class="btn-hero btn-hero--principal" data-accion="pasar">📲 Pasar la cadena</button>
                    <a class="btn-hero btn-hero--secundario" href="cadena.php">Empezar otra cadena</a>
                </div>`;
            zona.querySelector('[data-accion=pasar]').addEventListener('click', pasar);
            return;
        }

        zona.innerHTML = `
            <h2>Te toca: añade el eslabón ${cadena.eslabones.length + 1}</h2>
            <form id="form-anadir" autocomplete="off">
                <div class="cadena-campo">
                    <span>1. ¿Qué nota le das a <strong>${esc(ultima.titulo)}</strong>?</span>
                    <div class="cadena-notas" role="radiogroup" aria-label="Nota de 1 a 10">
                        ${Array.from({ length: 10 }, (_, i) => `<label><input type="radio" name="nota" value="${i + 1}"><span>${i + 1}</span></label>`).join('')}
                    </div>
                    <a class="cadena-ver-ficha" href="pelicula.html?id=${encodeURIComponent(ultima.tmdb_id)}" target="_blank" rel="noopener">¿Aún no la has visto? Ver ficha y dónde verla ↗</a>
                </div>
                <div class="cadena-campo">
                    <span>2. Tu película (inspirada en la anterior)</span>
                    <div class="buscador-peli" data-destino="anadir">
                        <input type="text" placeholder="Busca una película…" aria-label="Busca una película">
                        <ul class="buscador-sugerencias" hidden></ul>
                    </div>
                    <div class="peli-elegida" id="anadir-elegida" hidden></div>
                </div>
                <label>3. ¿Por qué la recomiendas?
                    <textarea id="anadir-mensaje" maxlength="220" rows="2" placeholder="Ej: Si te gustó esa, esta te va a dejar igual" required></textarea>
                </label>
                <button type="submit" class="btn-hero btn-hero--principal">🔗 Añadir mi eslabón</button>
            </form>`;
        activarBuscador(zona.querySelector('.buscador-peli'));
        $('form-anadir').addEventListener('submit', anadir);
    }

    async function anadir(e) {
        e.preventDefault();
        const nota = document.querySelector('input[name=nota]:checked');
        if (!nota) { avisar('Ponle nota a la película anterior', 'error'); return; }
        if (!elegidas.anadir) { avisar('Elige tu película de la lista', 'error'); return; }
        const boton = e.submitter || e.target.querySelector('button[type=submit]');
        boton.disabled = true;
        try {
            const d = await post('anadir', {
                c: cadena.codigo, tmdb_id: elegidas.anadir.id,
                mensaje: $('anadir-mensaje').value, nota_anterior: parseInt(nota.value, 10)
            });
            if (!d.success) { avisar(d.error, 'error'); if (/recarga/i.test(d.error)) cargarCadena(cadena.codigo); return; }
            cadena = d;
            delete elegidas.anadir;
            pintarCadena();
            avisar('¡Eslabón añadido! Ahora pásale la cadena a alguien 🔗');
            setTimeout(pasar, 600);
        } finally { boton.disabled = false; }
    }

    async function pasar() {
        const enlace = new URL(`cadena.php?c=${cadena.codigo}`, location.href).href;
        const ultima = cadena.eslabones[cadena.eslabones.length - 1];
        const texto = `🔗 Te paso una cadena de pelis en MOVIES DB: ve «${ultima.titulo}», ponle nota y añade la tuya (ya vamos por ${cadena.eslabones.length}).`;
        try {
            if (navigator.share) { await navigator.share({ title: cadena.titulo, text: texto, url: enlace }); return; }
            await navigator.clipboard.writeText(`${texto} ${enlace}`);
            avisar('Enlace copiado. ¡Pásaselo a alguien por WhatsApp!');
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            window.prompt('Copia el enlace y pásalo:', enlace);
        }
    }

    async function cargarCadena(codigo) {
        try {
            const d = await (await fetch(`${API}?accion=ver&c=${encodeURIComponent(codigo)}`, { credentials: 'same-origin' })).json();
            if (!d.success) { error(d.error); return; }
            cadena = d;
            $('vista-cadena').hidden = false;
            pintarCadena();
        } catch (_) { error('No se pudo cargar la cadena.'); }
    }

    document.addEventListener('DOMContentLoaded', async () => {
        try { claveTMDB = (await (await fetch('../php/obtener_config_publica.php')).json()).tmdb || ''; } catch (_) {}
        const params = new URLSearchParams(location.search);
        const codigo = params.get('c');

        if (codigo) {
            await cargarCadena(codigo);
            $('btn-pasar').addEventListener('click', pasar);
            if (params.get('nueva') && cadena) {
                avisar('¡Cadena creada! Pásasela a la primera persona 🔗');
                setTimeout(pasar, 700);
            }
            return;
        }

        $('vista-inicio').hidden = false;
        activarBuscador(document.querySelector('#form-crear .buscador-peli'));
        $('form-crear').addEventListener('submit', crear);
        document.querySelectorAll('.cadena-pestanas button').forEach(b => b.addEventListener('click', () => cargarLista(b.dataset.tipo)));
        cargarLista('largas');
        try {
            const sesion = await (await fetch('../php/auth.php?action=check', { credentials: 'same-origin' })).json();
            if (!sesion.logueado) {
                $('crear-login').hidden = false;
                $('form-crear').querySelector('button[type=submit]').disabled = true;
            }
        } catch (_) {}
    });
})();
