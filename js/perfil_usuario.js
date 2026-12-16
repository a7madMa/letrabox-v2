const _phpBase = window.location.pathname.includes('/html/')
    ? '../php/'
    : 'php/';

document.addEventListener('DOMContentLoaded', async () => {
    const params = new URLSearchParams(window.location.search);
    const userId   = params.get('id');
    const username = params.get('username');

    if (!userId && !username) {
        document.getElementById('profile-container').innerHTML =
            '<div class="error">No se especificó ningún usuario.</div>';
        return;
    }

    const query = userId ? `usuario_id=${userId}` : `username=${encodeURIComponent(username)}`;

    try {
        const res  = await fetch(`${_phpBase}obtener_perfil_publico.php?${query}`);
        const data = await res.json();

        if (!data.success) {
            document.getElementById('profile-container').innerHTML =
                `<div class="error">❌ ${data.error || 'Usuario no encontrado'}</div>`;
            return;
        }

        // Si es mi propio perfil, redirigir a perfil.php
        if (data.soy_yo) {
            window.location.href = 'perfil.php';
            return;
        }

        renderizarPerfil(data);

    } catch (e) {
        console.error('Error perfil_usuario:', e);
        document.getElementById('profile-container').innerHTML =
            `<div class="error">Error al cargar el perfil: ${e.message}</div>`;
    }
});

function renderizarPerfil(data) {
    const { usuario, stats, peliculas, favoritos, yo_le_sigo } = data;

    const avatarSrc = usuario.avatar
        ? `../assets/${usuario.avatar}`
        : `https://ui-avatars.com/api/?name=${encodeURIComponent(usuario.nombre_usuario)}&background=0078d7&color=fff&size=150`;

    const fechaRegistro = usuario.fecha_registro
        ? new Date(usuario.fecha_registro).toLocaleDateString('es-ES', { year: 'numeric', month: 'long' })
        : '';

    const btnSeguirHTML = `
        <button
            id="btn-seguir"
            class="${yo_le_sigo ? 'btn-siguiendo' : 'btn-seguir'}"
            onclick="toggleSeguir(${usuario.id})">
            ${yo_le_sigo ? '✓ Siguiendo' : '+ Seguir'}
        </button>`;

    document.getElementById('profile-container').innerHTML = `
        <!-- Cabecera -->
        <div class="profile-header">
            <div class="profile-avatar">
                <div class="avatar-wrapper">
                    <img id="profile-avatar-img"
                         src="${avatarSrc}"
                         alt="${escapeHTML(usuario.nombre_usuario)}"
                         onerror="this.src='https://via.placeholder.com/150x150?text=Usuario'">
                </div>
            </div>

            <div class="profile-info">
                <div class="profile-name-row">
                    <h2 id="profile-username">${escapeHTML(usuario.nombre_usuario)}</h2>
                    ${btnSeguirHTML}
                </div>

                <p id="profile-bio" class="profile-bio">
                    ${escapeHTML(usuario.bio || 'Este usuario no tiene biografía todavía.')}
                </p>

                ${fechaRegistro ? `<p class="profile-date">Miembro desde: <span>${fechaRegistro}</span></p>` : ''}

                <div class="profile-stats">
                    <div class="stat-item">
                        <span class="stat-value" id="stat-peliculas">${stats.peliculas}</span>
                        <span class="stat-label">Películas</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value">${stats.favoritos}</span>
                        <span class="stat-label">Favoritas</span>
                    </div>
                    <div class="stat-item" style="cursor:pointer;" title="Ver seguidores"
                         onclick="abrirModalUsuarios('seguidores', ${usuario.id})">
                        <span class="stat-value" id="stat-seguidores">${stats.seguidores}</span>
                        <span class="stat-label">Seguidores</span>
                    </div>
                    <div class="stat-item" style="cursor:pointer;" title="Ver siguiendo"
                         onclick="abrirModalUsuarios('siguiendo', ${usuario.id})">
                        <span class="stat-value">${stats.siguiendo}</span>
                        <span class="stat-label">Siguiendo</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pestañas -->
        <div class="profile-tabs">
            <button class="tab-btn active" onclick="mostrarTab('peliculas', this)">Películas</button>
            <button class="tab-btn" onclick="mostrarTab('favoritos', this)">Favoritas</button>
        </div>

        <!-- Películas -->
        <div id="tab-peliculas" class="profile-tab-content active">
            <h3>Películas de ${escapeHTML(usuario.nombre_usuario)}</h3>
            <div class="movies-grid">
                ${peliculas.length === 0
                    ? '<p class="no-items">Este usuario no ha añadido películas aún.</p>'
                    : peliculas.map(p => tarjetaPelicula(p)).join('')}
            </div>
        </div>

        <!-- Favoritos -->
        <div id="tab-favoritos" class="profile-tab-content" style="display:none;">
            <h3>Favoritas de ${escapeHTML(usuario.nombre_usuario)}</h3>
            <div class="movies-grid">
                ${favoritos.length === 0
                    ? '<p class="no-items">Este usuario no tiene favoritas todavía.</p>'
                    : favoritos.map(p => tarjetaPelicula(p)).join('')}
            </div>
        </div>
    `;
}

function tarjetaPelicula(peli) {
    const url    = `pelicula.html?id=${peli.tmdb_id}`;
    const poster = peli.poster || 'https://via.placeholder.com/200x300';
    return `
        <div class="movie-card" onclick="window.location.href='${url}'" style="cursor:pointer;">
            <img src="${poster}" alt="${escapeHTML(peli.titulo)}"
                 onerror="this.src='https://via.placeholder.com/200x300'">
            <div class="info">
                <h4>${escapeHTML(peli.titulo)}</h4>
            </div>
        </div>`;
}

function mostrarTab(nombre, btn) {
    // Ocultar todos
    document.querySelectorAll('.profile-tab-content').forEach(t => t.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    // Mostrar el seleccionado
    document.getElementById(`tab-${nombre}`).style.display = 'block';
    btn.classList.add('active');
}

async function toggleSeguir(usuarioId) {
    const btn = document.getElementById('btn-seguir');
    if (!btn) return;

    // Comprobar si hay sesión
    const usuario = JSON.parse(localStorage.getItem('usuario') || 'null');
    if (!usuario) {
        window.location.href = 'login.html';
        return;
    }

    btn.disabled = true;
    btn.textContent = '...';

    try {
        const res  = await fetch(`${_phpBase}seguidores_toggle.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ usuario_id: usuarioId })
        });
        const data = await res.json();

        if (data.success) {
            btn.textContent  = data.siguiendo ? '✓ Siguiendo' : '+ Seguir';
            btn.className    = data.siguiendo ? 'btn-siguiendo' : 'btn-seguir';
            btn.disabled     = false;

            // Actualizar contador de seguidores del perfil que estás viendo
            const contEl = document.getElementById('stat-seguidores');
            if (contEl) contEl.textContent = data.seguidores;

            showToast(data.mensaje, 'success');

            // Animación en el botón
            btn.style.transform = 'scale(1.1)';
            setTimeout(() => { btn.style.transform = ''; }, 200);

            // Guardar en sessionStorage para que perfil.php lo recoja al volver
            // y actualice el contador de "Siguiendo" sin esperar al siguiente fetch
            try {
                const storedUser = JSON.parse(localStorage.getItem('usuario') || 'null');
                if (storedUser) {
                    sessionStorage.setItem('_siguiendoActualizado', '1');
                }
            } catch(_) {}
        } else {
            showToast(data.error || 'Error', 'error');
            btn.disabled = false;
            btn.textContent = data.siguiendo ? '✓ Siguiendo' : '+ Seguir';
        }
    } catch {
        showToast('Error de conexión', 'error');
        btn.disabled = false;
    }
}

function escapeHTML(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
              .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon">${type === 'success' ? '✓' : '✕'}</div>
        <div class="toast-message">${message}</div>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('hiding');
        setTimeout(() => toast.remove(), 500);
    }, 3500);
}


async function abrirModalUsuarios(tipo, usuarioId) {
    let modal = document.getElementById('modal-usuarios');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'modal-usuarios';
        modal.style.cssText = `
            position:fixed; inset:0; z-index:10000;
            display:flex; align-items:center; justify-content:center;
            background:rgba(0,0,0,0.7); backdrop-filter:blur(4px);
        `;
        modal.innerHTML = `
            <div style="
                background:var(--bg-card,#1a1a1a); border:1px solid var(--border-color,#333);
                border-radius:16px; padding:24px; width:90%; max-width:420px;
                max-height:80vh; display:flex; flex-direction:column;
                box-shadow:0 20px 60px rgba(0,0,0,0.5);
            ">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                    <h3 id="modal-usuarios-titulo" style="color:var(--color-primary,#0078d7);margin:0;font-size:1.1em;"></h3>
                    <button onclick="document.getElementById('modal-usuarios').style.display='none'"
                            style="background:none;border:none;color:var(--text-muted,#888);font-size:1.4em;cursor:pointer;">✕</button>
                </div>
                <div id="modal-usuarios-lista" style="overflow-y:auto;flex:1;display:flex;flex-direction:column;gap:10px;"></div>
            </div>`;
        modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });
        document.body.appendChild(modal);
    } else {
        modal.style.display = 'flex';
    }

    document.getElementById('modal-usuarios-titulo').textContent = tipo === 'seguidores' ? 'Seguidores' : 'Siguiendo';
    document.getElementById('modal-usuarios-lista').innerHTML =
        '<p style="color:var(--text-muted,#888);text-align:center;padding:20px;">Cargando...</p>';

    try {
        const res  = await fetch(`${_phpBase}obtener_seguidores_lista.php?tipo=${tipo}&usuario_id=${usuarioId}`);
        const data = await res.json();

        if (!data.success || data.usuarios.length === 0) {
            document.getElementById('modal-usuarios-lista').innerHTML =
                `<p style="color:var(--text-muted,#888);text-align:center;padding:30px;">
                    ${tipo === 'seguidores' ? 'Nadie sigue a este usuario aún' : 'Este usuario no sigue a nadie aún'}
                </p>`;
            return;
        }

        document.getElementById('modal-usuarios-lista').innerHTML = data.usuarios.map(u => {
            const avatar = u.avatar
                ? `../assets/${u.avatar}`
                : `https://ui-avatars.com/api/?name=${encodeURIComponent(u.nombre_usuario)}&background=0078d7&color=fff&size=80`;
            return `
                <div onclick="window.location.href='perfil_usuario.php?id=${u.id}'"
                     style="display:flex; align-items:center; gap:14px; padding:12px 14px;
                            border-radius:10px; cursor:pointer; transition:all 0.2s;
                            border:1px solid var(--border-color,#2a2a2a); background:transparent;"
                     onmouseover="this.style.background='rgba(0,120,215,0.08)'; this.style.borderColor='rgba(0,120,215,0.4)'; this.style.transform='translateX(3px)'"
                     onmouseout="this.style.background='transparent'; this.style.borderColor='var(--border-color,#2a2a2a)'; this.style.transform='translateX(0)'">
                    <img src="${avatar}"
                         onerror="this.src='https://ui-avatars.com/api/?name=U&background=0078d7&color=fff&size=80'"
                         style="width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid rgba(0,120,215,0.3);">
                    <span style="color:var(--text-primary,#fff);font-weight:600;font-size:0.95em;flex:1;">
                        ${escapeHTML(u.nombre_usuario)}
                    </span>
                    <span style="
                        background:rgba(0,120,215,0.12);
                        color:#0078d7;
                        border:1px solid rgba(0,120,215,0.3);
                        border-radius:20px;
                        padding:4px 12px;
                        font-size:0.78em;
                        font-weight:600;
                        white-space:nowrap;
                        flex-shrink:0;
                    ">Ver perfil →</span>
                </div>`;
        }).join('');
    } catch(e) {
        document.getElementById('modal-usuarios-lista').innerHTML =
            '<p style="color:#f44336;text-align:center;padding:20px;">Error al cargar</p>';
    }
}

window.toggleSeguir = toggleSeguir;