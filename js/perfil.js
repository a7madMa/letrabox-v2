/** Gestión de perfil, películas, seguidores y notificaciones */

document.addEventListener('DOMContentLoaded', function () {
    cargarPerfil();
    cargarPeliculasUsuario();
    cargarFavoritos();
    initEdicionPerfil();
    initCambioAvatar();
    initAvatarModal();
});


window.addEventListener('pageshow', function(e) {
    
    cargarPerfil();
});

// --- CARGA DE DATOS ---

async function cargarPerfil() {
    try {
        const response = await fetch('../php/perfil.php');

        // Si el servidor devuelve 401 → no hay sesión → redirigir al login
        if (response.status === 401) {
            mostrarPantallaNologueado();
            return;
        }

        const data = await response.json();
        if (data.success) {
            mostrarPerfil(data);
            sessionStorage.removeItem('_siguiendoActualizado');
        } else {
            mostrarPantallaNologueado();
        }
    } catch (error) {
        showToast('Error al cargar el perfil', 'error');
    }
}

function mostrarPantallaNologueado() {
    // Ocultar el contenido del perfil y mostrar pantalla de acceso
    const container = document.querySelector('.profile-container');
    if (!container) return;

    container.innerHTML = `
        <div style="
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 340px;
            text-align: center;
            padding: 60px 20px;
        ">
            <div style="
                width: 80px; height: 80px; border-radius: 50%;
                background: rgba(0,120,215,0.1);
                border: 2px solid rgba(0,120,215,0.3);
                display: flex; align-items: center; justify-content: center;
                font-size: 2.2em; margin-bottom: 24px;
            ">👤</div>

            <h2 style="
                color: var(--color-primary); font-size: 1.6em;
                margin: 0 0 12px; font-weight: 700;
            ">Accede a tu perfil</h2>

            <p style="
                color: var(--text-muted); font-size: 1em;
                max-width: 360px; line-height: 1.6; margin: 0 0 32px;
            ">
                Inicia sesión para ver tu colección de películas, favoritos, reseñas y estadísticas personales.
            </p>

            <div style="display: flex; gap: 14px; flex-wrap: wrap; justify-content: center;">
                <a href="login.html" style="
                    padding: 12px 28px;
                    background: var(--color-primary);
                    color: white;
                    border-radius: 8px;
                    text-decoration: none;
                    font-weight: 600;
                    font-size: 0.95em;
                    transition: all 0.25s ease;
                    display: inline-block;
                " onmouseover="this.style.background='#005fb8';this.style.transform='translateY(-2px)'"
                   onmouseout="this.style.background='var(--color-primary)';this.style.transform='translateY(0)'">
                    🔑 Iniciar sesión
                </a>
                <a href="registro.html" style="
                    padding: 12px 28px;
                    background: transparent;
                    color: var(--color-primary);
                    border: 1px solid rgba(0,120,215,0.5);
                    border-radius: 8px;
                    text-decoration: none;
                    font-weight: 600;
                    font-size: 0.95em;
                    transition: all 0.25s ease;
                    display: inline-block;
                " onmouseover="this.style.background='rgba(0,120,215,0.1)';this.style.transform='translateY(-2px)'"
                   onmouseout="this.style.background='transparent';this.style.transform='translateY(0)'">
                    📝 Crear cuenta
                </a>
            </div>
        </div>
    `;
}

async function cargarPeliculasUsuario() {
    const container = document.getElementById('user-peliculas-list');
    if (!container) return;

    try {
        const response = await fetch('../php/obtener_peliculas_usuario.php');
        const data = await response.json();

        if (!Array.isArray(data)) {
            // Si es 401 (no logueado) ya se maneja en cargarPerfil, no mostrar error
            if (data.error !== 'No autorizado') {
                container.innerHTML = '<p class="error">Error al cargar películas</p>';
            }
            return;
        }
        if (data.length === 0) {
            container.innerHTML = '<p class="no-items">No has agregado películas aún</p>';
            return;
        }

        const peliculasConReseñas = await Promise.all(data.map(async (peli) => {
            try {
                const r = await fetch(`../php/obtener_review_usuario.php?pelicula_id=${peli.id}&tmdb_id=${peli.tmdb_id}`);
                const rd = await r.json();
                if (rd.success && rd.review) return { ...peli, comentario_real: rd.review.comentario };
            } catch (_) {}
            return { ...peli, comentario_real: null };
        }));

        container.innerHTML = peliculasConReseñas.map(p => generarHTMLTarjeta(p, 'pelicula')).join('');
    } catch (error) {
        container.innerHTML = '<p class="error">Error al cargar películas</p>';
    }
}

async function cargarFavoritos() {
    const container = document.getElementById('user-favoritos-list');
    if (!container) return;

    try {
        const response = await fetch('../php/obtener_favoritos_usuario.php');
        const data = await response.json();

        if (!Array.isArray(data)) {
            // No mostrar nada si no hay sesión
            return;
        }
        if (data.length === 0) {
            container.innerHTML = '<p class="no-items">No tienes películas favoritas aún</p>';
            return;
        }

        const peliculasConReseñas = await Promise.all(data.map(async (peli) => {
            try {
                const r = await fetch(`../php/obtener_review_usuario.php?pelicula_id=${peli.id_interno}&tmdb_id=${peli.tmdb_id}`);
                const rd = await r.json();
                if (rd.success && rd.review) return { ...peli, comentario_real: rd.review.comentario };
            } catch (_) {}
            return { ...peli, comentario_real: null };
        }));

        container.innerHTML = peliculasConReseñas.map(p => generarHTMLTarjeta(p, 'favorito')).join('');
    } catch (error) {
        container.innerHTML = '<p class="error">Error al cargar favoritos</p>';
    }
}

// --- INTERFAZ ---

function mostrarPerfil(data) {
    const { usuario, stats } = data;
    // Guardar id del usuario para usarlo en los modales
    window._miUsuarioId = usuario.id;

    document.getElementById('profile-username').textContent = usuario.nombre_usuario;
    document.getElementById('profile-email').textContent = usuario.email;
    document.getElementById('profile-bio').textContent = usuario.bio || 'Sin biografía aún';

    const editBio = document.getElementById('edit-bio');
    if (editBio) editBio.value = usuario.bio || '';

    if (usuario.fecha_registro) {
        document.getElementById('profile-fecha').textContent =
            new Date(usuario.fecha_registro).toLocaleDateString('es-ES');
    }

    const avatarImg = document.getElementById('profile-avatar-img');
    if (avatarImg) {
        avatarImg.src = usuario.avatar
            ? `../assets/${usuario.avatar}`
            : 'https://via.placeholder.com/150x150?text=Usuario';
        avatarImg.onerror = () => { avatarImg.src = 'https://via.placeholder.com/150x150?text=Usuario'; };
    }

    document.getElementById('stat-peliculas').textContent  = stats.peliculas  || '0';
    document.getElementById('stat-favoritos').textContent  = stats.favoritos  || '0';
    document.getElementById('stat-seguidores').textContent = stats.seguidores || '0';
    document.getElementById('stat-siguiendo').textContent  = stats.siguiendo  || '0';

    // Hacer clickables los contadores de seguidores y siguiendo
    const elSeguidores = document.getElementById('stat-seguidores')?.closest('.stat-item');
    const elSiguiendo  = document.getElementById('stat-siguiendo')?.closest('.stat-item');
    if (elSeguidores) {
        elSeguidores.style.cursor = 'pointer';
        elSeguidores.title = 'Ver seguidores';
        elSeguidores.onclick = () => abrirModalUsuarios('seguidores', window._miUsuarioId);
    }
    if (elSiguiendo) {
        elSiguiendo.style.cursor = 'pointer';
        elSiguiendo.title = 'Ver siguiendo';
        elSiguiendo.onclick = () => abrirModalUsuarios('siguiendo', window._miUsuarioId);
    }
}

function generarHTMLTarjeta(peli, tipo = 'pelicula') {
    const url = peli.tmdb_id
        ? `pelicula.html?id=${peli.tmdb_id}`
        : `buscar.php?q=${encodeURIComponent(peli.titulo)}`;

    let comentario = 'Sin comentario';
    const real = peli.comentario_real?.trim();
    const viejo = peli.comentario;
    if (real) {
        comentario = real.length > 80 ? real.substring(0, 80) + '...' : real;
    } else if (viejo && viejo !== 'Sin comentario' && viejo !== 'Añadida desde detalles' && viejo !== 'Favorito') {
        comentario = viejo.length > 80 ? viejo.substring(0, 80) + '...' : viejo;
    }

    return `
        <div class="movie-card" onclick="window.location.href='${url}'" style="cursor:pointer;">
            <img src="${peli.poster || peli.poster_url || 'https://via.placeholder.com/200x300'}"
                 alt="${escapeHTML(peli.titulo)}"
                 onerror="this.src='https://via.placeholder.com/200x300'">
            <div class="info">
                <h4>${escapeHTML(peli.titulo)}</h4>
                <p class="comentario" style="color:#aaa;font-size:12px;margin-top:8px;font-style:${real ? 'normal' : 'italic'}">
                    "${escapeHTML(comentario)}"
                </p>
                ${tipo === 'favorito' ? '<span class="favorito-badge" style="background:#ff4757;color:white;padding:2px 8px;border-radius:12px;font-size:10px;margin-top:8px;display:inline-block;">❤️ Favorita</span>' : ''}
            </div>
        </div>`;
}

function escapeHTML(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
              .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

// --- EDICIÓN DE PERFIL ---

function initEdicionPerfil() {
    const toggleBtn = document.getElementById('toggle-bio-edit');
    const bioEditor = document.getElementById('bio-editor');
    const bioDisplay = document.getElementById('profile-bio');
    const saveBtn    = document.getElementById('save-bio-btn');
    const cancelBtn  = document.getElementById('cancel-bio-btn');
    const editBio    = document.getElementById('edit-bio');

    if (!toggleBtn) return;

    const abrir = () => {
        editBio.value = bioDisplay.textContent === 'Sin biografía aún' ? '' : bioDisplay.textContent;
        bioDisplay.style.display = 'none';
        bioEditor.style.display = 'block';
        editBio.focus();
        toggleBtn.textContent = '✕';
    };
    const cerrar = () => {
        bioEditor.style.display = 'none';
        bioDisplay.style.display = '';
        toggleBtn.textContent = '✏️';
    };

    toggleBtn.addEventListener('click', () => bioEditor.style.display === 'none' ? abrir() : cerrar());
    cancelBtn.addEventListener('click', cerrar);

    saveBtn.addEventListener('click', async () => {
        const bio = editBio.value.trim();
        saveBtn.textContent = 'Guardando...';
        saveBtn.disabled = true;
        try {
            const res = await fetch('../php/actualizar_perfil.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bio })
            });
            const data = await res.json();
            if (data.success) {
                bioDisplay.textContent = bio || 'Sin biografía aún';
                cerrar();
                showToast('Biografía actualizada', 'success');
            } else {
                showToast('Error: ' + (data.error || 'No se pudo actualizar'), 'error');
            }
        } catch { showToast('Error de conexión', 'error'); }
        finally { saveBtn.textContent = 'Guardar'; saveBtn.disabled = false; }
    });
}

// --- AVATAR ---

function initCambioAvatar() {
    const avatarUpload   = document.getElementById('avatar-upload');
    const changeBtn      = document.getElementById('change-avatar-btn');
    const modalChangeBtn = document.getElementById('modal-change-avatar-btn');

    const disparar = (e) => { e.preventDefault(); avatarUpload.click(); };
    if (changeBtn) changeBtn.addEventListener('click', disparar);
    if (modalChangeBtn) modalChangeBtn.addEventListener('click', disparar);
    if (!avatarUpload) return;

    avatarUpload.addEventListener('change', async function () {
        const file = this.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) { showToast('Solo se permiten imágenes', 'error'); return; }
        if (file.size > 2 * 1024 * 1024)     { showToast('Máximo 2MB', 'error'); return; }

        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById('profile-avatar-img').src = e.target.result;
            document.getElementById('avatar-modal-img').src   = e.target.result;
        };
        reader.readAsDataURL(file);

        const formData = new FormData();
        formData.append('avatar', file);

        try {
            const res    = await fetch('../php/subir_avatar.php', { method: 'POST', body: formData });
            const result = await res.json();
            if (result.success) {
                const src = `../assets/${result.avatar}?t=${Date.now()}`;
                document.getElementById('profile-avatar-img').src = src;
                document.getElementById('avatar-modal-img').src   = src;
                showToast('Avatar actualizado', 'success');
                cerrarModal();
            } else {
                showToast('Error: ' + (result.error || 'No se pudo subir'), 'error');
            }
        } catch { showToast('Error de conexión al subir imagen', 'error'); }
    });
}

function initAvatarModal() {
    const modal    = document.getElementById('avatar-modal');
    const modalImg = document.getElementById('avatar-modal-img');
    const closeBtn = document.getElementById('close-avatar-modal');
    const backdrop = document.getElementById('avatar-modal-backdrop');
    const viewBtn  = document.getElementById('view-avatar-btn');

    if (!modal) return;

    const abrir = () => {
        modalImg.src = document.getElementById('profile-avatar-img').src;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.cerrarModal = () => { modal.style.display = 'none'; document.body.style.overflow = ''; };

    if (viewBtn)  viewBtn.addEventListener('click', (e) => { e.stopPropagation(); abrir(); });
    if (closeBtn) closeBtn.addEventListener('click', cerrarModal);
    if (backdrop) backdrop.addEventListener('click', cerrarModal);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') cerrarModal(); });
}

// --- SEGUIDORES ---

async function toggleSeguir(usuarioId) {
    const btn = document.getElementById('btn-seguir');
    if (btn) { btn.disabled = true; btn.textContent = '...'; }

    try {
        const res  = await fetch('../php/seguidores_toggle.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ usuario_id: usuarioId })
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.mensaje, 'success');

            // Actualizar botón
            if (btn) {
                btn.textContent   = data.siguiendo ? '✓ Siguiendo' : '+ Seguir';
                btn.className     = data.siguiendo ? 'btn-siguiendo' : 'btn-seguir';
                btn.disabled      = false;
            }

            // Actualizar contador en la página del otro usuario
            const contadorEl = document.getElementById('stat-seguidores');
            if (contadorEl) contadorEl.textContent = data.seguidores;

            // Recargar las estadísticas de MI perfil para actualizar "Siguiendo"
            cargarPerfil();
        } else {
            showToast(data.error || 'Error', 'error');
            if (btn) { btn.disabled = false; }
        }
    } catch {
        showToast('Error de conexión', 'error');
        if (btn) { btn.disabled = false; }
    }
}

// --- TOASTS Y TABS ---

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

function showProfileTab(tab) {
    document.querySelectorAll('.profile-tabs .tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.profile-tab-content').forEach(c => c.classList.remove('active'));

    const btn = document.querySelector(`[onclick="showProfileTab('${tab}')"]`);
    if (btn) btn.classList.add('active');

    const content = document.getElementById(`profile-${tab}`);
    if (content) content.classList.add('active');

    if (tab === 'favoritos') cargarFavoritos();
    if (tab === 'peliculas') cargarPeliculasUsuario();
}


// ── Modal de seguidores / siguiendo ──────────────────────────

async function abrirModalUsuarios(tipo, usuarioId) {
    // Crear modal si no existe
    let modal = document.getElementById('modal-usuarios');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'modal-usuarios';
        modal.style.cssText = `
            position: fixed; inset: 0; z-index: 10000;
            display: flex; align-items: center; justify-content: center;
            background: rgba(0,0,0,0.7); backdrop-filter: blur(4px);
            animation: fadeIn 0.2s ease;
        `;
        modal.innerHTML = `
            <div id="modal-usuarios-box" style="
                background: var(--bg-card, #1a1a1a);
                border: 1px solid var(--border-color, #333);
                border-radius: 16px;
                padding: 24px;
                width: 90%;
                max-width: 420px;
                max-height: 80vh;
                display: flex;
                flex-direction: column;
                box-shadow: 0 20px 60px rgba(0,0,0,0.5);
                animation: slideUp 0.25s ease;
            ">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 id="modal-usuarios-titulo" style="color: var(--color-primary, #0078d7); margin:0; font-size:1.1em;"></h3>
                    <button onclick="cerrarModalUsuarios()" style="
                        background:none; border:none; color: var(--text-muted, #888);
                        font-size:1.4em; cursor:pointer; line-height:1; padding:4px;
                    ">✕</button>
                </div>
                <div id="modal-usuarios-lista" style="overflow-y:auto; flex:1; display:flex; flex-direction:column; gap:10px;">
                    <p style="color:var(--text-muted,#888); text-align:center; padding:20px;">Cargando...</p>
                </div>
            </div>
            <style>
                @keyframes fadeIn  { from{opacity:0} to{opacity:1} }
                @keyframes slideUp { from{transform:translateY(20px);opacity:0} to{transform:translateY(0);opacity:1} }
            </style>
        `;
        modal.addEventListener('click', e => { if (e.target === modal) cerrarModalUsuarios(); });
        document.body.appendChild(modal);
    } else {
        modal.style.display = 'flex';
    }

    // Título
    const titulo = tipo === 'seguidores' ? 'Seguidores' : 'Siguiendo';
    document.getElementById('modal-usuarios-titulo').textContent = titulo;
    document.getElementById('modal-usuarios-lista').innerHTML =
        '<p style="color:var(--text-muted,#888);text-align:center;padding:20px;">Cargando...</p>';

    // Fetch
    try {
        const res  = await fetch(`../php/obtener_seguidores_lista.php?tipo=${tipo}&usuario_id=${usuarioId}`);
        const data = await res.json();

        if (!data.success || data.usuarios.length === 0) {
            document.getElementById('modal-usuarios-lista').innerHTML =
                `<p style="color:var(--text-muted,#888);text-align:center;padding:30px;">
                    ${tipo === 'seguidores' ? 'Nadie te sigue aún' : 'No sigues a nadie aún'}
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

    } catch (e) {
        document.getElementById('modal-usuarios-lista').innerHTML =
            '<p style="color:#f44336;text-align:center;padding:20px;">Error al cargar</p>';
    }
}

function cerrarModalUsuarios() {
    const modal = document.getElementById('modal-usuarios');
    if (modal) modal.style.display = 'none';
}

window.showProfileTab = showProfileTab;
window.showToast      = showToast;
window.toggleSeguir   = toggleSeguir;

// Refrescar stats cuando el usuario vuelve a esta pestaña
// (tras seguir a alguien desde perfil_usuario.php)
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && sessionStorage.getItem('_siguiendoActualizado')) {
        cargarPerfil();
    }
});