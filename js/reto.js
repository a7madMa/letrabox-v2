// ============================================================
// Reto diario "Cine a Ciegas"
// ============================================================
(function () {
    const API = '../php/reto.php';
    const FECHA = (new URLSearchParams(location.search).get('fecha') || '').match(/^\d{4}-\d{2}-\d{2}$/)?.[0] || '';
    let estado = null;
    let claveTMDB = '';
    let seleccion = null;          // { id, titulo } elegido en las sugerencias
    let temporizadorBusqueda = null;

    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

    const ICONOS_PISTA = { sinopsis: '📖', anio: '📅', director: '🎬', reparto: '🎭', titulo: '🔤', fotograma: '🖼️' };
    const NOMBRES_PISTA = { sinopsis: 'Sinopsis', anio: 'Año y género', director: 'Director', reparto: 'Protagonistas', titulo: 'El título', fotograma: 'Un fotograma' };

    async function peticion(accion, cuerpo) {
        const opciones = { credentials: 'same-origin' };
        if (cuerpo !== undefined) {
            opciones.method = 'POST';
            opciones.headers = { 'Content-Type': 'application/json' };
            opciones.body = JSON.stringify(cuerpo);
        }
        const conFecha = FECHA && accion !== 'estadisticas' && accion !== 'archivo' ? `&fecha=${FECHA}` : '';
        const res = await fetch(`${API}?accion=${accion}${conFecha}`, opciones);
        return res.json();
    }

    // ── Pintar ──────────────────────────────────────────────
    function fechaBonita(f) {
        return new Date(f + 'T12:00:00').toLocaleDateString('es-ES', { weekday: 'long', day: 'numeric', month: 'long' });
    }

    function pintarAvisos() {
        const avisos = [];
        if (estado.archivo) {
            avisos.push(`<div class="reto-aviso reto-aviso--archivo">📚 Reto del archivo: ${esc(fechaBonita(estado.fecha))}. No cuenta para tu racha ni para las ligas. <a href="reto.php">Ir al reto de hoy →</a></div>`);
        }
        if (estado.estreno) {
            avisos.push(`<div class="reto-aviso reto-aviso--estreno">🍿 <strong>Reto de estreno:</strong> es una película que se ha estrenado esta semana en los cines de España.</div>`);
        }
        if (estado.patrocinio) {
            const p = estado.patrocinio;
            const marca = p.enlace
                ? `<a href="${esc(p.enlace)}" target="_blank" rel="sponsored noopener">${esc(p.marca)}</a>`
                : `<strong>${esc(p.marca)}</strong>`;
            avisos.push(`<div class="reto-aviso reto-aviso--patrocinio">El reto de hoy lo trae ${marca}${p.texto ? ` · ${esc(p.texto)}` : ''}</div>`);
        }
        $('reto-avisos').innerHTML = avisos.join('');
    }

    function pintar() {
        $('reto-numero').textContent = `#${estado.numero}`;
        pintarAvisos();

        // Casillas de intentos
        const casillas = [];
        for (let i = 0; i < estado.max_intentos; i++) {
            const it = estado.intentos[i];
            let clase = 'vacio', texto = '';
            if (it) {
                clase = it.correcto ? 'correcto' : (it.saltado ? 'saltado' : 'fallo');
                texto = it.correcto ? '✓ ' + it.titulo : (it.saltado ? 'Saltado' : '✗ ' + it.titulo);
            }
            casillas.push(`<li class="reto-intento reto-intento--${clase}">${esc(texto)}</li>`);
        }
        $('reto-intentos').innerHTML = casillas.join('');

        // Pistas
        $('reto-pistas').innerHTML = estado.pistas.map((p, i) => `
            <article class="reto-pista ${i === estado.pistas.length - 1 && !estado.terminado ? 'reto-pista--nueva' : ''}">
                <h2>${ICONOS_PISTA[p.tipo] || '💡'} ${NOMBRES_PISTA[p.tipo] || 'Pista'}</h2>
                ${p.tipo === 'fotograma'
                    ? `<img src="${esc(p.url)}" alt="Fotograma de la película" class="reto-fotograma" loading="lazy">`
                    : `<p>${esc(p.texto)}</p>`}
            </article>`).join('');

        $('reto-formulario').hidden = estado.terminado;
        if (estado.terminado) pintarFinal();
    }

    function pintarFinal() {
        const s = estado.solucion || {};
        const usados = estado.intentos.length;
        const titular = estado.acertado
            ? `¡La has adivinado en ${usados} ${usados === 1 ? 'intento' : 'intentos'}! 🎉`
            : 'Hoy no ha podido ser 😅';
        $('reto-final').hidden = false;
        $('reto-final').innerHTML = `
            <div class="reto-solucion">
                ${s.poster ? `<img src="${esc(s.poster)}" alt="Póster de ${esc(s.titulo)}">` : ''}
                <div>
                    <p class="reto-titular">${titular}</p>
                    <p>La película era <a href="pelicula.html?id=${encodeURIComponent(s.id)}"><strong>${esc(s.titulo)}</strong> (${esc(s.anio)})</a></p>
                    ${estado.estreno ? '<p class="reto-en-cines">🎟️ ¡Está en cines esta semana! Mira en la ficha dónde verla.</p>' : ''}
                    <div class="reto-acciones">
                        <button type="button" id="reto-compartir" class="btn-hero btn-hero--principal">📤 Compartir resultado</button>
                        <a class="btn-hero btn-hero--secundario" href="pelicula.html?id=${encodeURIComponent(s.id)}">Ver ficha</a>
                    </div>
                    ${estado.archivo
                        ? '<p class="reto-siguiente"><a href="reto.php">Jugar el reto de hoy →</a></p>'
                        : '<p class="reto-siguiente">Siguiente reto en <strong id="reto-cuenta-atras">--:--:--</strong></p>'}
                </div>
            </div>`;
        $('reto-compartir').addEventListener('click', compartir);
        if (!estado.archivo) iniciarCuentaAtras();
        cargarEstadisticas();
        cargarLigas();
        cargarArchivo();
    }

    function textoParaCompartir() {
        const cuadros = estado.intentos.map(i => i.correcto ? '🟩' : (i.saltado ? '⬛' : '🟥')).join('');
        const marcador = estado.acertado ? `${estado.intentos.length}/${estado.max_intentos}` : `X/${estado.max_intentos}`;
        const enlace = new URL(estado.archivo ? `reto.php?fecha=${estado.fecha}` : 'reto.php', window.location.href).href;
        const extra = estado.archivo ? ' (archivo)' : (estado.estreno ? ' 🍿 Estreno' : '');
        return `🎬 MOVIES DB · Cine a Ciegas #${estado.numero}${extra} ${marcador}\n${cuadros}\n${enlace}`;
    }

    async function compartir() {
        const texto = textoParaCompartir();
        try {
            if (navigator.share) {
                await navigator.share({ text: texto });
                return;
            }
            await navigator.clipboard.writeText(texto);
            avisar('Resultado copiado. ¡Pégalo en WhatsApp o en redes!');
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            window.prompt('Copia tu resultado:', texto);
        }
    }

    function avisar(mensaje, tipo = 'success') {
        if (typeof window.showToast === 'function') window.showToast(mensaje, tipo);
        else alert(mensaje);
    }

    function iniciarCuentaAtras() {
        const el = $('reto-cuenta-atras');
        const tick = () => {
            const ahora = new Date();
            const manana = new Date(ahora); manana.setHours(24, 0, 0, 0);
            const s = Math.max(0, Math.floor((manana - ahora) / 1000));
            const h = String(Math.floor(s / 3600)).padStart(2, '0');
            const m = String(Math.floor(s % 3600 / 60)).padStart(2, '0');
            const sg = String(s % 60).padStart(2, '0');
            if (el) el.textContent = `${h}:${m}:${sg}`;
        };
        tick();
        setInterval(tick, 1000);
    }

    async function cargarEstadisticas() {
        const caja = $('reto-estadisticas');
        try {
            const d = await peticion('estadisticas');
            caja.hidden = false;
            if (!d.logueado) {
                caja.innerHTML = `<p>💾 <a href="registro.html">Crea una cuenta gratis</a> o <a href="login.html">inicia sesión</a> para guardar tu racha y tus estadísticas.</p>`;
                return;
            }
            const pct = d.jugadas ? Math.round(d.ganadas * 100 / d.jugadas) : 0;
            const maximo = Math.max(1, ...Object.values(d.distribucion));
            caja.innerHTML = `
                <h2>Tus estadísticas</h2>
                <div class="reto-cifras">
                    <div><strong>${d.jugadas}</strong><span>Jugados</span></div>
                    <div><strong>${pct}%</strong><span>Acertados</span></div>
                    <div><strong>${d.racha}</strong><span>Racha 🔥</span></div>
                    <div><strong>${d.mejor_racha}</strong><span>Mejor racha</span></div>
                </div>
                <div class="reto-distribucion">
                    ${Object.entries(d.distribucion).map(([n, v]) => `
                        <div class="reto-barra"><span>${n}</span><div style="width:${Math.max(6, v * 100 / maximo)}%">${v}</div></div>`).join('')}
                </div>`;
        } catch (_) { /* sin estadísticas */ }
    }

    // ── Tus ligas ───────────────────────────────────────────
    async function cargarLigas() {
        const caja = $('reto-ligas-lista');
        try {
            const r = await fetch('../php/ligas.php?accion=mias', { credentials: 'same-origin' });
            if (r.status === 401) {
                caja.innerHTML = '<p class="reto-suave">Para competir en ligas con tus amigos <a href="login.html?volver=reto.php">inicia sesión</a>.</p>';
                return;
            }
            const d = await r.json();
            if (!d.success || !d.ligas.length) {
                caja.innerHTML = '<p class="reto-suave">Aún no estás en ninguna liga. <a href="ligas.php">Crea una</a> y pasa el código a tus amigos.</p>';
                return;
            }
            caja.innerHTML = `<ul class="reto-ligas">${d.ligas.map(l => `
                <li><a href="ligas.php?c=${encodeURIComponent(l.codigo)}">
                    <strong>${esc(l.nombre)}</strong>
                    <span>${l.mi_posicion ? `Vas ${l.mi_posicion}º de ${l.miembros}` : `${l.miembros} miembros`}${l.lider ? ` · líder: ${esc(l.lider)}` : ''}</span>
                </a></li>`).join('')}</ul>`;
        } catch (_) { /* sin ligas */ }
    }

    // ── Archivo ─────────────────────────────────────────────
    async function cargarArchivo() {
        const caja = $('reto-archivo');
        try {
            const d = await (await fetch(`${API}?accion=archivo`, { credentials: 'same-origin' })).json();
            if (!d.success || !d.retos.length) { caja.innerHTML = '<p class="reto-suave">Todavía no hay retos anteriores.</p>'; return; }
            caja.innerHTML = d.retos.map(r => {
                const res = r.resultado;
                const icono = !res ? '▶' : (res.acertado ? `✓ ${res.intentos}/6` : '✗');
                const clase = !res ? 'pendiente' : (res.acertado ? 'acertado' : 'fallado');
                return `<a class="reto-dia reto-dia--${clase} ${r.fecha === FECHA ? 'actual' : ''}" href="reto.php?fecha=${r.fecha}" title="${esc(fechaBonita(r.fecha))}">
                    <strong>#${r.numero}</strong>${r.estreno ? '<em>🍿</em>' : ''}<span>${icono}</span></a>`;
            }).join('');
        } catch (_) { caja.innerHTML = ''; }
    }

    // ── Buscador con sugerencias (TMDB) ─────────────────────
    async function buscarSugerencias(texto) {
        const lista = $('reto-sugerencias');
        if (texto.length < 2 || !claveTMDB) { lista.hidden = true; return; }
        try {
            const url = `https://api.themoviedb.org/3/search/movie?api_key=${claveTMDB}&language=es-ES&query=${encodeURIComponent(texto)}&include_adult=false`;
            const datos = await (await fetch(url)).json();
            const pelis = (datos.results || []).slice(0, 6);
            if (!pelis.length) { lista.hidden = true; return; }
            lista.innerHTML = pelis.map(p => `
                <li role="option" tabindex="-1" data-id="${p.id}" data-titulo="${esc(p.title)}">
                    ${esc(p.title)} <span>${esc((p.release_date || '').slice(0, 4))}</span>
                </li>`).join('');
            lista.hidden = false;
        } catch (_) { lista.hidden = true; }
    }

    function elegirSugerencia(li) {
        seleccion = { id: parseInt(li.dataset.id, 10), titulo: li.dataset.titulo };
        $('reto-entrada').value = li.dataset.titulo;
        $('reto-sugerencias').hidden = true;
    }

    async function enviarIntento(e) {
        e.preventDefault();
        const entrada = $('reto-entrada');
        const texto = entrada.value.trim();
        if (!texto) return;

        // Si no ha elegido sugerencia, se usa la primera que coincide
        if (!seleccion || seleccion.titulo !== texto) {
            const primera = $('reto-sugerencias').querySelector('li');
            seleccion = primera && !$('reto-sugerencias').hidden
                ? { id: parseInt(primera.dataset.id, 10), titulo: primera.dataset.titulo }
                : { id: 0, titulo: texto };
        }

        const ya = estado.intentos.some(i => i.titulo === seleccion.titulo && !i.saltado);
        if (ya) { avisar('Ya has probado con esa película', 'error'); return; }

        const d = await peticion('adivinar', { tmdb_id: seleccion.id, titulo: seleccion.titulo });
        if (!d.success) { avisar(d.error || 'Error', 'error'); return; }
        estado = d;
        entrada.value = '';
        seleccion = null;
        $('reto-sugerencias').hidden = true;
        pintar();
        if (!estado.terminado) avisar('No es esa… ¡tienes una pista nueva!', 'error');
    }

    async function saltar() {
        const d = await peticion('saltar', {});
        if (d.success) { estado = d; pintar(); }
    }

    // ── Inicio ──────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', async () => {
        try {
            const conf = await (await fetch('../php/obtener_config_publica.php')).json();
            claveTMDB = conf.tmdb || '';
        } catch (_) {}

        const entrada = $('reto-entrada');
        entrada.addEventListener('input', () => {
            seleccion = null;
            clearTimeout(temporizadorBusqueda);
            temporizadorBusqueda = setTimeout(() => buscarSugerencias(entrada.value.trim()), 250);
        });
        entrada.addEventListener('keydown', ev => {
            const items = [...$('reto-sugerencias').querySelectorAll('li')];
            if (ev.key === 'ArrowDown' && items.length) { ev.preventDefault(); items[0].focus(); }
            if (ev.key === 'Escape') $('reto-sugerencias').hidden = true;
        });
        $('reto-sugerencias').addEventListener('click', ev => {
            const li = ev.target.closest('li'); if (li) elegirSugerencia(li);
        });
        $('reto-sugerencias').addEventListener('keydown', ev => {
            const li = ev.target.closest('li'); if (!li) return;
            if (ev.key === 'Enter') { ev.preventDefault(); elegirSugerencia(li); entrada.focus(); }
            if (ev.key === 'ArrowDown') { ev.preventDefault(); (li.nextElementSibling || li).focus(); }
            if (ev.key === 'ArrowUp') { ev.preventDefault(); (li.previousElementSibling || entrada).focus(); }
        });
        document.addEventListener('click', ev => {
            if (!ev.target.closest('.reto-buscador')) $('reto-sugerencias').hidden = true;
        });
        $('reto-formulario').addEventListener('submit', enviarIntento);
        $('reto-saltar').addEventListener('click', saltar);

        try {
            const d = await peticion('estado');
            if (!d.success) throw new Error(d.error);
            estado = d;
            pintar();
            if (!estado.terminado) { cargarLigas(); cargarArchivo(); }
        } catch (e) {
            $('reto-pistas').innerHTML = `<div class="reto-cargando">No se pudo cargar el reto de hoy. Inténtalo en un rato.</div>`;
        }
    });
})();
