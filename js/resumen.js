// ============================================================
// "Tu año en cine"
// ============================================================
(function () {
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    const MAX_DETALLES = 80;   // películas que se consultan en TMDB como mucho

    let claveTMDB = '';
    let resumen = null;

    async function detallesTMDB(ids) {
        const resultado = new Map();
        const cola = ids.slice(0, MAX_DETALLES);
        async function trabajador() {
            while (cola.length) {
                const id = cola.shift();
                try {
                    const d = await (await fetch(`https://api.themoviedb.org/3/movie/${id}?api_key=${claveTMDB}&language=es-ES&append_to_response=credits`)).json();
                    if (d && d.id) resultado.set(id, d);
                } catch (_) { /* se salta esa película */ }
            }
        }
        await Promise.all(Array.from({ length: 6 }, trabajador));
        return resultado;
    }

    function masRepetidos(lista, n) {
        const cuenta = new Map();
        lista.forEach(x => { if (x) cuenta.set(x, (cuenta.get(x) || 0) + 1); });
        return [...cuenta.entries()].sort((a, b) => b[1] - a[1]).slice(0, n);
    }

    async function cargar(anio) {
        const caja = $('resumen-contenido');
        caja.innerHTML = '<p class="resumen-cargando">Preparando tu resumen…</p>';

        const res = await fetch(`../php/resumen_anual.php?anio=${anio}`, { credentials: 'same-origin' });
        const datos = await res.json();
        if (!datos.success) {
            caja.innerHTML = `<div class="resumen-vacio"><p>${esc(datos.error)}</p>
                <p><a class="btn-hero btn-hero--principal" href="login.html">Iniciar sesión</a></p></div>`;
            return;
        }

        $('resumen-anio').innerHTML = datos.anios.map(a => `<option value="${a}" ${a === datos.anio ? 'selected' : ''}>${a}</option>`).join('');
        $('resumen-anio-titulo').textContent = datos.anio;
        document.title = `Tu ${datos.anio} en cine - MOVIES DB`;

        if (!datos.vistas.length) {
            caja.innerHTML = `<div class="resumen-vacio">
                <p class="resumen-vacio-titulo">Todavía no hay películas en tu ${datos.anio} 🍿</p>
                <p>Añade a tu colección las que veas (botón "Añadir a mi colección" en cada ficha) o escribe reseñas, y aquí aparecerá tu resumen.</p>
                <p>¿Vienes de Letterboxd? <a href="importar.php">Importa tu historial en un minuto</a>.</p></div>`;
            return;
        }

        const detalles = await detallesTMDB(datos.vistas.map(v => v.tmdb_id));
        const conDatos = datos.vistas.map(v => ({ ...v, d: detalles.get(v.tmdb_id) }));

        const minutos = conDatos.reduce((s, v) => s + (v.d?.runtime || 0), 0);
        const generos = masRepetidos(conDatos.flatMap(v => (v.d?.genres || []).map(g => g.name)), 3);
        const directores = masRepetidos(conDatos.map(v => v.d?.credits?.crew?.find(c => c.job === 'Director')?.name), 3);
        const actores = masRepetidos(conDatos.flatMap(v => (v.d?.credits?.cast || []).slice(0, 5).map(a => a.name)), 3);
        const decadas = masRepetidos(conDatos.map(v => v.d?.release_date ? v.d.release_date.slice(0, 3) + '0s' : null), 3);
        const mejores = conDatos.filter(v => v.nota).sort((a, b) => b.nota - a.nota).slice(0, 5);
        const maxMes = Math.max(1, ...datos.por_mes);

        resumen = {
            usuario: datos.usuario, anio: datos.anio, peliculas: datos.vistas.length,
            horas: Math.round(minutos / 60), resenas: datos.resenas, nota: datos.nota_media,
            genero: generos[0]?.[0], director: directores[0]?.[0], actor: actores[0]?.[0],
            decada: decadas[0]?.[0], mejor: mejores[0] ? (mejores[0].d?.title || mejores[0].titulo) : null, reto: datos.reto
        };

        caja.innerHTML = `
            <section class="resumen-cifras">
                <div><strong>${datos.vistas.length}</strong><span>películas vistas</span></div>
                <div><strong>${resumen.horas}</strong><span>horas de cine</span></div>
                <div><strong>${datos.resenas}</strong><span>reseñas escritas</span></div>
                <div><strong>${datos.nota_media ?? '–'}</strong><span>nota media</span></div>
            </section>

            <section class="resumen-rejilla">
                ${bloqueTop('🎭 Géneros favoritos', generos)}
                ${bloqueTop('🎬 Directores más vistos', directores)}
                ${bloqueTop('⭐ Actores que más has visto', actores)}
                ${bloqueTop('📼 Tus décadas', decadas)}
            </section>

            <section class="resumen-bloque">
                <h2>📈 Películas por mes</h2>
                <div class="resumen-meses">
                    ${datos.por_mes.map((n, i) => `
                        <div class="resumen-mes" title="${n} en ${MESES[i]}">
                            <div class="resumen-mes-barra" style="height:${Math.round(n * 100 / maxMes)}%"><span>${n || ''}</span></div>
                            <small>${MESES[i]}</small>
                        </div>`).join('')}
                </div>
            </section>

            ${mejores.length ? `
            <section class="resumen-bloque">
                <h2>🏆 Tus mejor valoradas</h2>
                <div class="resumen-posters">
                    ${mejores.map(v => `
                        <a href="pelicula.html?id=${encodeURIComponent(v.tmdb_id)}">
                            <img src="${esc(v.d?.poster_path ? 'https://image.tmdb.org/t/p/w342' + v.d.poster_path : v.poster)}" alt="${esc(v.titulo)}" loading="lazy">
                            <span>${esc(v.d?.title || v.titulo)} · ${v.nota}/10</span>
                        </a>`).join('')}
                </div>
            </section>` : ''}

            <section class="resumen-bloque resumen-compartir">
                <h2>📲 Compártelo</h2>
                <p>Una imagen lista para Instagram o WhatsApp.</p>
                <canvas id="resumen-lienzo" width="1080" height="1920" aria-label="Imagen de tu resumen"></canvas>
                <div class="resumen-acciones">
                    <button type="button" id="btn-compartir-imagen" class="btn-hero btn-hero--principal">📤 Compartir imagen</button>
                    <button type="button" id="btn-descargar-imagen" class="btn-hero btn-hero--secundario">⬇ Descargar</button>
                </div>
            </section>`;

        dibujarImagen();
        $('btn-descargar-imagen').addEventListener('click', descargar);
        $('btn-compartir-imagen').addEventListener('click', compartirImagen);
    }

    function bloqueTop(titulo, lista) {
        return `<div class="resumen-bloque">
            <h2>${titulo}</h2>
            ${lista.length ? `<ol>${lista.map(([nombre, n]) => `<li><span>${esc(nombre)}</span><b>${n}</b></li>`).join('')}</ol>` : '<p class="resumen-sin">Sin datos suficientes</p>'}
        </div>`;
    }

    // ── Imagen para stories (solo texto: así no depende de imágenes externas) ──
    function dibujarImagen() {
        const lienzo = $('resumen-lienzo');
        const c = lienzo.getContext('2d');
        const W = lienzo.width, H = lienzo.height;

        const fondo = c.createLinearGradient(0, 0, W, H);
        fondo.addColorStop(0, '#000428');
        fondo.addColorStop(1, '#004e92');
        c.fillStyle = fondo;
        c.fillRect(0, 0, W, H);

        // Brillo decorativo
        const brillo = c.createRadialGradient(W * 0.85, H * 0.12, 0, W * 0.85, H * 0.12, 600);
        brillo.addColorStop(0, 'rgba(0,184,255,0.35)');
        brillo.addColorStop(1, 'rgba(0,184,255,0)');
        c.fillStyle = brillo;
        c.fillRect(0, 0, W, H);

        const fuente = (peso, tam) => `${peso} ${tam}px Roboto, Arial, sans-serif`;
        c.fillStyle = '#00b8ff';
        c.font = fuente(700, 44);
        c.fillText('🎬 MOVIES DB', 90, 150);

        c.fillStyle = '#ffffff';
        c.font = fuente(800, 120);
        c.fillText(`Mi ${resumen.anio}`, 90, 330);
        c.fillText('en cine', 90, 460);

        c.font = fuente(400, 40);
        c.fillStyle = 'rgba(255,255,255,0.75)';
        c.fillText('@' + resumen.usuario, 90, 540);

        const cifras = [
            [resumen.peliculas, 'películas'],
            [resumen.horas, 'horas'],
            [resumen.resenas, 'reseñas'],
            [resumen.nota ?? '–', 'nota media'],
        ];
        cifras.forEach(([valor, texto], i) => {
            const x = 90 + (i % 2) * 460, y = 700 + Math.floor(i / 2) * 230;
            c.fillStyle = 'rgba(255,255,255,0.08)';
            redondeado(c, x, y - 120, 420, 190, 28);
            c.fillStyle = '#ffffff';
            c.font = fuente(800, 96);
            c.fillText(String(valor), x + 36, y + 6);
            c.fillStyle = 'rgba(255,255,255,0.7)';
            c.font = fuente(400, 36);
            c.fillText(texto, x + 36, y + 52);
        });

        const filas = [
            ['Género favorito', resumen.genero],
            ['Director', resumen.director],
            ['Actor', resumen.actor],
            ['Década', resumen.decada],
            ['Mejor valorada', resumen.mejor],
        ].filter(f => f[1]);
        let y = 1170;
        filas.forEach(([etiqueta, valor]) => {
            c.fillStyle = '#00b8ff';
            c.font = fuente(700, 34);
            c.fillText(etiqueta.toUpperCase(), 90, y);
            c.fillStyle = '#ffffff';
            c.font = fuente(700, 52);
            c.fillText(recortar(c, String(valor), W - 180), 90, y + 62);
            y += 122;
        });

        c.fillStyle = 'rgba(255,255,255,0.6)';
        c.font = fuente(400, 34);
        c.fillText('Haz el tuyo gratis en MOVIES DB', 90, H - 90);
    }

    function redondeado(c, x, y, w, h, r) {
        c.beginPath();
        c.moveTo(x + r, y);
        c.arcTo(x + w, y, x + w, y + h, r);
        c.arcTo(x + w, y + h, x, y + h, r);
        c.arcTo(x, y + h, x, y, r);
        c.arcTo(x, y, x + w, y, r);
        c.closePath();
        c.fill();
    }

    function recortar(c, texto, ancho) {
        if (c.measureText(texto).width <= ancho) return texto;
        while (texto.length > 1 && c.measureText(texto + '…').width > ancho) texto = texto.slice(0, -1);
        return texto + '…';
    }

    function blobImagen() {
        return new Promise(r => $('resumen-lienzo').toBlob(r, 'image/png'));
    }

    async function descargar() {
        const blob = await blobImagen();
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `mi-${resumen.anio}-en-cine.png`;
        a.click();
        setTimeout(() => URL.revokeObjectURL(a.href), 2000);
    }

    async function compartirImagen() {
        const blob = await blobImagen();
        const archivo = new File([blob], `mi-${resumen.anio}-en-cine.png`, { type: 'image/png' });
        if (navigator.canShare && navigator.canShare({ files: [archivo] })) {
            try { await navigator.share({ files: [archivo], text: `Mi ${resumen.anio} en cine 🎬` }); } catch (_) {}
        } else {
            descargar();
        }
    }

    document.addEventListener('DOMContentLoaded', async () => {
        try {
            const conf = await (await fetch('../php/obtener_config_publica.php')).json();
            claveTMDB = conf.tmdb || '';
        } catch (_) {}
        const anio = parseInt(new URLSearchParams(location.search).get('anio'), 10) || new Date().getFullYear();
        $('resumen-anio').addEventListener('change', e => {
            history.replaceState(null, '', `resumen.php?anio=${e.target.value}`);
            cargar(e.target.value);
        });
        if (document.fonts && document.fonts.ready) await document.fonts.ready;
        cargar(anio).catch(() => {
            $('resumen-contenido').innerHTML = '<p class="resumen-cargando">No se pudo cargar tu resumen. Inténtalo más tarde.</p>';
        });
    });
})();
