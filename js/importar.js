// ============================================================
// Importar el historial de Letterboxd (ZIP o CSV)
// El ZIP se lee en el navegador; al servidor solo van títulos, años, notas y reseñas.
// ============================================================
(function () {
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const TAM_LOTE = 25;
    let peliculas = [];

    // ── Lector de ZIP mínimo (sin librerías) ────────────────
    async function leerZip(archivo) {
        const buf = new Uint8Array(await archivo.arrayBuffer());
        const vista = new DataView(buf.buffer);
        // Buscar el final del directorio central
        let fin = -1;
        for (let i = buf.length - 22; i >= Math.max(0, buf.length - 65557); i--) {
            if (vista.getUint32(i, true) === 0x06054b50) { fin = i; break; }
        }
        if (fin < 0) throw new Error('El archivo no parece un ZIP válido');
        const total = vista.getUint16(fin + 10, true);
        let p = vista.getUint32(fin + 16, true);
        const archivos = {};
        const decoder = new TextDecoder('utf-8');

        for (let n = 0; n < total; n++) {
            if (vista.getUint32(p, true) !== 0x02014b50) break;
            const metodo = vista.getUint16(p + 10, true);
            const tamComprimido = vista.getUint32(p + 20, true);
            const lenNombre = vista.getUint16(p + 28, true);
            const lenExtra = vista.getUint16(p + 30, true);
            const lenComent = vista.getUint16(p + 32, true);
            const offsetLocal = vista.getUint32(p + 42, true);
            const nombre = decoder.decode(buf.subarray(p + 46, p + 46 + lenNombre));
            p += 46 + lenNombre + lenExtra + lenComent;

            const base = nombre.split('/').pop().toLowerCase();
            const enCarpeta = nombre.includes('/');
            if (!['watched.csv', 'ratings.csv', 'reviews.csv', 'watchlist.csv', 'diary.csv'].includes(base) || enCarpeta) continue;

            const inicio = offsetLocal + 30 + vista.getUint16(offsetLocal + 26, true) + vista.getUint16(offsetLocal + 28, true);
            const datos = buf.subarray(inicio, inicio + tamComprimido);
            let texto;
            if (metodo === 0) {
                texto = decoder.decode(datos);
            } else if (metodo === 8) {
                if (typeof DecompressionStream === 'undefined') throw new Error('Tu navegador no puede abrir el ZIP. Descomprímelo y sube los .csv');
                const flujo = new Blob([datos]).stream().pipeThrough(new DecompressionStream('deflate-raw'));
                texto = await new Response(flujo).text();
            } else {
                continue;
            }
            archivos[base] = texto;
        }
        return archivos;
    }

    // ── CSV (con comillas, comas y saltos de línea dentro) ──
    function leerCSV(texto) {
        texto = texto.replace(/^﻿/, '');
        const filas = []; let fila = []; let campo = ''; let comillas = false;
        for (let i = 0; i < texto.length; i++) {
            const c = texto[i];
            if (comillas) {
                if (c === '"' && texto[i + 1] === '"') { campo += '"'; i++; }
                else if (c === '"') comillas = false;
                else campo += c;
            } else if (c === '"') comillas = true;
            else if (c === ',') { fila.push(campo); campo = ''; }
            else if (c === '\n' || c === '\r') {
                if (c === '\r' && texto[i + 1] === '\n') i++;
                fila.push(campo); filas.push(fila); fila = []; campo = '';
            } else campo += c;
        }
        if (campo !== '' || fila.length) { fila.push(campo); filas.push(fila); }
        const cab = (filas.shift() || []).map(h => h.trim());
        return filas.filter(f => f.length > 1).map(f => Object.fromEntries(cab.map((h, i) => [h, (f[i] ?? '').trim()])));
    }

    // ── Juntar todos los archivos en una lista de películas ──
    function combinar(archivos) {
        const mapa = new Map();
        const clave = f => (f['Letterboxd URI'] || '') || `${f.Name}|${f.Year}`;
        const obtener = f => {
            const k = clave(f);
            if (!mapa.has(k)) mapa.set(k, { nombre: f.Name, anio: f.Year, nota: 0, vista: false, pendiente: false, resena: '', fecha: '' });
            const p = mapa.get(k);
            // Fecha en que la vio (para que el resumen anual salga en el año correcto)
            const fecha = f['Watched Date'] || f.Date || '';
            if (/^\d{4}-\d{2}-\d{2}$/.test(fecha) && (!p.fecha || fecha < p.fecha)) p.fecha = fecha;
            return p;
        };
        const nota10 = r => { const n = parseFloat(r); return isNaN(n) ? 0 : Math.round(n * 2); };

        ['watched.csv', 'diary.csv'].forEach(n => (archivos[n] ? leerCSV(archivos[n]) : []).forEach(f => {
            if (!f.Name) return;
            const p = obtener(f); p.vista = true;
            if (f.Rating) p.nota = Math.max(p.nota, nota10(f.Rating));
        }));
        (archivos['ratings.csv'] ? leerCSV(archivos['ratings.csv']) : []).forEach(f => {
            if (!f.Name) return;
            const p = obtener(f); p.vista = true; p.nota = nota10(f.Rating) || p.nota;
        });
        (archivos['reviews.csv'] ? leerCSV(archivos['reviews.csv']) : []).forEach(f => {
            if (!f.Name) return;
            const p = obtener(f); p.vista = true;
            if (f.Rating) p.nota = nota10(f.Rating) || p.nota;
            if (f.Review) p.resena = f.Review.slice(0, 2000);
        });
        (archivos['watchlist.csv'] ? leerCSV(archivos['watchlist.csv']) : []).forEach(f => {
            if (!f.Name) return;
            const p = obtener(f); if (!p.vista) p.pendiente = true;
        });
        return [...mapa.values()];
    }

    async function procesarArchivos(lista) {
        $('resultado').hidden = true;
        try {
            let archivos = {};
            for (const a of lista) {
                if (a.name.toLowerCase().endsWith('.zip')) Object.assign(archivos, await leerZip(a));
                else archivos[a.name.toLowerCase().split(/[\\/]/).pop()] = await a.text();
            }
            peliculas = combinar(archivos);
            if (!peliculas.length) throw new Error('No he encontrado películas. ¿Es el archivo de exportación de Letterboxd?');

            const vistas = peliculas.filter(p => p.vista).length;
            const notas = peliculas.filter(p => p.nota).length;
            const resenas = peliculas.filter(p => p.resena).length;
            const pend = peliculas.filter(p => p.pendiente).length;
            $('vista-previa').hidden = false;
            $('vista-previa').innerHTML = `
                <div class="datos-cifras">
                    <div><strong>${vistas}</strong><span>vistas</span></div>
                    <div><strong>${notas}</strong><span>con nota</span></div>
                    <div><strong>${resenas}</strong><span>reseñas</span></div>
                    <div><strong>${pend}</strong><span>por ver</span></div>
                </div>
                <button type="button" id="btn-importar" class="btn-hero btn-hero--principal">🚀 Importar ${peliculas.length} películas</button>
                <p class="datos-nota">Las reseñas se publican en la ficha de cada película, igual que en Letterboxd.</p>`;
            $('btn-importar').addEventListener('click', importar);
        } catch (e) {
            $('vista-previa').hidden = false;
            $('vista-previa').innerHTML = `<p class="datos-error">${esc(e.message)}</p>`;
        }
    }

    async function importar() {
        $('btn-importar').disabled = true;
        $('progreso').hidden = false;
        const total = { importadas: 0, pendientes: 0, resenas: 0, ya_estaban: 0, no_encontradas: [] };
        for (let i = 0; i < peliculas.length; i += TAM_LOTE) {
            const lote = peliculas.slice(i, i + TAM_LOTE);
            $('progreso-texto').textContent = `Importando ${Math.min(i + TAM_LOTE, peliculas.length)} de ${peliculas.length}…`;
            try {
                const res = await fetch('../php/importar_letterboxd.php', {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ peliculas: lote })
                });
                const d = await res.json();
                if (res.status === 401) { $('progreso-texto').textContent = 'Tu sesión ha caducado. Vuelve a iniciar sesión.'; return; }
                ['importadas', 'pendientes', 'resenas', 'ya_estaban'].forEach(k => total[k] += d[k] || 0);
                total.no_encontradas.push(...(d.no_encontradas || []));
            } catch (_) {
                total.no_encontradas.push(...lote.map(p => p.nombre + ' (error de conexión)'));
            }
            $('progreso-barra').style.width = `${Math.round(Math.min(i + TAM_LOTE, peliculas.length) * 100 / peliculas.length)}%`;
        }
        $('progreso-texto').textContent = '¡Hecho!';
        $('resultado').hidden = false;
        $('resultado').innerHTML = `
            <p class="datos-ok">✅ ${total.importadas} películas vistas · ${total.resenas} reseñas · ${total.pendientes} por ver${total.ya_estaban ? ` · ${total.ya_estaban} ya las tenías` : ''}</p>
            <div class="datos-botones">
                <a class="btn-hero btn-hero--principal" href="resumen.php">📅 Ver mi año en cine</a>
                <a class="btn-hero btn-hero--secundario" href="perfil.php">👤 Ir a mi perfil</a>
            </div>
            ${total.no_encontradas.length ? `<details><summary>${total.no_encontradas.length} no se han encontrado en TMDB</summary>
                <ul>${total.no_encontradas.map(n => `<li>${esc(n)}</li>`).join('')}</ul></details>` : ''}`;
    }

    document.addEventListener('DOMContentLoaded', () => {
        fetch('../php/auth.php?action=check', { credentials: 'same-origin' }).then(r => r.json()).then(d => {
            const dentro = !!d.logueado;
            $('bloque-sesion').hidden = dentro;
            $('bloque-importar').hidden = !dentro;
            $('bloque-exportar').hidden = !dentro;
        }).catch(() => {});

        const zona = $('zona-archivo');
        $('archivo-letterboxd').addEventListener('change', e => { if (e.target.files.length) procesarArchivos([...e.target.files]); });
        ['dragenter', 'dragover'].forEach(ev => zona.addEventListener(ev, e => { e.preventDefault(); zona.classList.add('activa'); }));
        ['dragleave', 'drop'].forEach(ev => zona.addEventListener(ev, e => { e.preventDefault(); zona.classList.remove('activa'); }));
        zona.addEventListener('drop', e => { if (e.dataTransfer.files.length) procesarArchivos([...e.dataTransfer.files]); });
    });
})();
