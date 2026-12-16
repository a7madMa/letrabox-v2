// ============================================================
// Ligas de Cine a Ciegas
// ============================================================
(function () {
    const API = '../php/ligas.php';
    const $ = id => document.getElementById(id);
    const esc = s => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    let liga = null;
    let vista = 'hoy';

    function avisar(msg, tipo = 'success') {
        if (typeof window.showToast === 'function') window.showToast(msg, tipo); else alert(msg);
    }
    function error(msg) { const e = $('ligas-error'); e.textContent = msg || ''; e.hidden = !msg; }
    async function post(accion, cuerpo) {
        const r = await fetch(`${API}?accion=${accion}`, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(cuerpo)
        });
        return r.json();
    }

    // ── Mis ligas ───────────────────────────────────────────
    async function cargarMias() {
        $('vista-mias').hidden = false;
        const r = await fetch(`${API}?accion=mias`, { credentials: 'same-origin' });
        if (r.status === 401) {
            $('ligas-login').hidden = false;
            $('ligas-contenido').hidden = true;
            return;
        }
        const d = await r.json();
        $('ligas-lista').innerHTML = d.ligas && d.ligas.length
            ? d.ligas.map(l => `
                <a class="ligas-tarjeta" href="ligas.php?c=${encodeURIComponent(l.codigo)}">
                    <strong>${esc(l.nombre)}</strong>
                    <span>${l.miembros} ${l.miembros === 1 ? 'miembro' : 'miembros'}</span>
                    <span class="ligas-posicion">${l.mi_posicion ? `Vas ${l.mi_posicion}º esta semana` : ''}${l.lider ? ` · líder: ${esc(l.lider)}` : ''}</span>
                </a>`).join('')
            : '<p class="ligas-suave">Todavía no estás en ninguna liga. Crea una y pasa el código por el grupo de WhatsApp.</p>';
    }

    async function crearLiga(e) {
        e.preventDefault();
        const d = await post('crear', { nombre: $('liga-nombre').value });
        if (!d.success) { avisar(d.error, 'error'); return; }
        location.href = `ligas.php?c=${encodeURIComponent(d.codigo)}&nueva=1`;
    }

    function unirseConCodigo(e) {
        e.preventDefault();
        const c = $('liga-codigo').value.trim().toUpperCase();
        if (!/^[A-Z2-9]{6}$/.test(c)) { avisar('El código tiene 6 letras o números', 'error'); return; }
        location.href = `ligas.php?c=${c}`;
    }

    // ── Una liga ────────────────────────────────────────────
    async function cargarLiga(codigo) {
        const d = await (await fetch(`${API}?accion=ver&c=${encodeURIComponent(codigo)}`, { credentials: 'same-origin' })).json();
        if (!d.success) { error(d.error); return; }
        liga = d;
        $('vista-liga').hidden = false;
        document.title = `${d.nombre} · Liga - MOVIES DB`;
        $('liga-titulo').textContent = d.nombre;
        $('liga-codigo-texto').textContent = d.codigo;

        const volver = encodeURIComponent(`ligas.php?c=${d.codigo}`);
        $('liga-acciones').innerHTML = !d.logueado
            ? `<a class="btn-hero btn-hero--principal" href="registro.html?volver=${volver}">Crear cuenta y unirme</a>
               <a class="btn-hero btn-hero--secundario" href="login.html?volver=${volver}">Ya tengo cuenta</a>`
            : d.soy_miembro
                ? `<button type="button" class="btn-hero btn-hero--principal" id="btn-invitar">📲 Invitar amigos</button>
                   <a class="btn-hero btn-hero--secundario" href="reto.php">🎯 Jugar hoy</a>
                   <button type="button" class="ligas-salir" id="btn-salir">Salir de la liga</button>`
                : `<button type="button" class="btn-hero btn-hero--principal" id="btn-unirme">🏆 Unirme a la liga</button>`;
        $('btn-invitar')?.addEventListener('click', invitar);
        $('btn-salir')?.addEventListener('click', salir);
        $('btn-unirme')?.addEventListener('click', unirme);

        const c = d.campeon_semana_pasada;
        $('liga-campeon').hidden = !c;
        if (c) $('liga-campeon').innerHTML = `👑 Campeón de la semana pasada: <strong>${esc(c.nombre)}</strong> con ${c.puntos} puntos`;

        pintarTabla();
    }

    function pintarTabla() {
        document.querySelectorAll('.ligas-pestanas button').forEach(b => b.classList.toggle('activa', b.dataset.vista === vista));
        const caja = $('liga-tabla');
        const medalla = i => ['🥇', '🥈', '🥉'][i] || `${i + 1}º`;

        if (vista === 'hoy') {
            const jugados = liga.hoy.filter(m => m.jugado).length;
            caja.innerHTML = `
                <p class="ligas-suave">${jugados} de ${liga.hoy.length} ya han jugado hoy.</p>
                <ol class="ligas-tabla">${liga.hoy.map(m => `
                    <li class="${m.id === liga.yo ? 'yo' : ''}">
                        <span class="ligas-nombre">${esc(m.nombre)}</span>
                        <span class="ligas-resultado ${!m.jugado ? 'pendiente' : (m.acertado ? 'acertado' : 'fallado')}">
                            ${!m.jugado ? 'Aún no ha jugado' : (m.acertado ? `✓ en ${m.intentos} ${m.intentos === 1 ? 'intento' : 'intentos'} · ${7 - m.intentos} pts` : '✗ No la sacó · 0 pts')}
                        </span>
                    </li>`).join('')}</ol>`;
            return;
        }
        const filas = vista === 'semana' ? liga.semana : liga.total;
        caja.innerHTML = `
            ${vista === 'semana' ? `<p class="ligas-suave">Desde el lunes ${new Date(liga.desde_semana + 'T12:00:00').toLocaleDateString('es-ES', { day: 'numeric', month: 'long' })}.</p>` : ''}
            <ol class="ligas-tabla">${filas.map((m, i) => `
                <li class="${m.id === liga.yo ? 'yo' : ''}">
                    <span class="ligas-puesto">${medalla(i)}</span>
                    <span class="ligas-nombre">${esc(m.nombre)}</span>
                    <span class="ligas-detalle">${m.acertados}/${m.jugados} acertados</span>
                    <span class="ligas-puntos">${m.puntos} pts</span>
                </li>`).join('')}</ol>`;
    }

    async function invitar() {
        const enlace = new URL(`ligas.php?c=${liga.codigo}`, location.href).href;
        const texto = `🏆 Únete a mi liga «${liga.nombre}» de Cine a Ciegas en MOVIES DB: cada día una película, a ver quién la adivina antes (código ${liga.codigo}).`;
        try {
            if (navigator.share) { await navigator.share({ title: liga.nombre, text: texto, url: enlace }); return; }
            await navigator.clipboard.writeText(`${texto} ${enlace}`);
            avisar('Invitación copiada. ¡Pégala en el grupo de WhatsApp!');
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            window.prompt('Copia este enlace:', enlace);
        }
    }

    async function unirme() {
        const d = await post('unirse', { c: liga.codigo });
        if (!d.success) { avisar(d.error, 'error'); return; }
        avisar('¡Ya estás en la liga! Juega el reto de hoy para sumar puntos');
        cargarLiga(liga.codigo);
    }

    async function salir() {
        if (!confirm(`¿Seguro que quieres salir de «${liga.nombre}»?`)) return;
        const d = await post('salir', { c: liga.codigo });
        if (d.success) location.href = 'ligas.php';
    }

    document.addEventListener('DOMContentLoaded', async () => {
        const params = new URLSearchParams(location.search);
        const codigo = (params.get('c') || '').toUpperCase();
        document.querySelectorAll('.ligas-pestanas button').forEach(b => b.addEventListener('click', () => { vista = b.dataset.vista; pintarTabla(); }));
        try {
            if (/^[A-Z2-9]{6}$/.test(codigo)) {
                await cargarLiga(codigo);
                if (params.get('nueva') && liga) { avisar('¡Liga creada! Invita a tus amigos 🏆'); setTimeout(invitar, 600); }
            } else {
                $('form-crear-liga').addEventListener('submit', crearLiga);
                $('form-unirse-liga').addEventListener('submit', unirseConCodigo);
                await cargarMias();
            }
        } catch (_) { error('No se pudo cargar. Inténtalo de nuevo.'); }
    });
})();
