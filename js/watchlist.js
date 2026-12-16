// Escapa texto antes de meterlo en innerHTML (evita XSS)
function escapeHTML(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

async function cargarWatchlist() {
    const grid = document.getElementById('watchlist-grid');
    const countSpan = document.getElementById('watchlist-count');
    try {
        const response = await fetch('../php/obtener_watchlist.php');
        const watchlist = await response.json();
        if (!Array.isArray(watchlist) || watchlist.length === 0) {
            grid.innerHTML = `
                <div class="empty-watchlist">
                    <p>No tienes películas en tu lista "Por ver"</p>
                    <p>Explora películas y añádelas para recordar verlas más tarde</p>
                    <a href="index.php">Explorar películas</a>
                </div>
            `;
            if (countSpan) countSpan.textContent = '0';
            return;
        }
        if (countSpan) countSpan.textContent = watchlist.length;
        grid.innerHTML = watchlist.map(peli => {
            const poster = escapeHTML(peli.poster || peli.poster_url) || '../assets/img/sin-poster.svg';
            const fecha = peli.fecha_agregado ? new Date(peli.fecha_agregado).toLocaleDateString() : 'Recientemente';
            const movieId = parseInt(peli.tmdb_id, 10) || 0;
            return `
                <div class="watchlist-item" onclick="if(${movieId}){ window.location.href='pelicula.html?id=${movieId}' } else { showToast('ID de película no encontrado', 'error') }">
                    <img src="${poster}" alt="${escapeHTML(peli.titulo)}">
                    <div class="watchlist-info">
                        <h3>${escapeHTML(peli.titulo)}</h3>
                        <div class="date">Añadida: ${fecha}</div>
                    </div>
                    <div class="watchlist-actions">
                        <button class="watchlist-btn" onclick="event.stopPropagation(); confirmarEliminar(${movieId}, ${escapeHTML(JSON.stringify(peli.titulo))}, this)">✕</button>
                    </div>
                </div>
            `;
        }).join('');
    } catch (error) {
        console.error('Error:', error);
        grid.innerHTML = '<div class="empty-watchlist">Error al cargar la lista</div>';
    }
}

// ── Modal de confirmación ──────────────────────────────────────────
function confirmarEliminar(tmdbId, titulo, btn) {
    // Evitar duplicados
    const existing = document.getElementById('wl-confirm-modal');
    if (existing) existing.remove();

    const modal = document.createElement('div');
    modal.id = 'wl-confirm-modal';
    modal.style.cssText = `
        position: fixed; inset: 0; z-index: 10000;
        display: flex; align-items: center; justify-content: center;
        background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);
        animation: fadeIn 0.2s ease;
    `;

    modal.innerHTML = `
        <div style="
            background: #1a1a2e; border: 1px solid #333;
            border-radius: 16px; padding: 32px 28px; max-width: 360px; width: 90%;
            text-align: center; box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            animation: slideUp 0.25s ease;
        ">
            <div style="font-size: 2.5rem; margin-bottom: 12px;">🗑️</div>
            <h3 style="color: #fff; margin: 0 0 8px; font-size: 1.1rem;">¿Eliminar de tu Watchlist?</h3>
            <p style="color: #aaa; margin: 0 0 24px; font-size: 0.9rem;">
                "<strong style="color:#ddd">${titulo}</strong>" se quitará de tu lista.
            </p>
            <div style="display: flex; gap: 12px; justify-content: center;">
                <button id="wl-cancel-btn" style="
                    padding: 10px 24px; border-radius: 8px; border: 1px solid #555;
                    background: transparent; color: #ccc; cursor: pointer; font-size: 0.9rem;
                    transition: all 0.2s;
                " onmouseover="this.style.background='#333'" onmouseout="this.style.background='transparent'">
                    Cancelar
                </button>
                <button id="wl-confirm-btn" style="
                    padding: 10px 24px; border-radius: 8px; border: none;
                    background: #e74c3c; color: #fff; cursor: pointer; font-size: 0.9rem;
                    transition: all 0.2s;
                " onmouseover="this.style.background='#c0392b'" onmouseout="this.style.background='#e74c3c'">
                    Eliminar
                </button>
            </div>
        </div>
        <style>
            @keyframes fadeIn { from { opacity:0 } to { opacity:1 } }
            @keyframes slideUp { from { transform:translateY(20px); opacity:0 } to { transform:translateY(0); opacity:1 } }
        </style>
    `;

    document.body.appendChild(modal);

    // Cerrar al hacer clic fuera
    modal.addEventListener('click', (e) => {
        if (e.target === modal) modal.remove();
    });

    document.getElementById('wl-cancel-btn').addEventListener('click', () => modal.remove());

    document.getElementById('wl-confirm-btn').addEventListener('click', () => {
        modal.remove();
        quitarDeWatchlist(tmdbId, titulo, btn);
    });
}

// ── Eliminar de la watchlist ───────────────────────────────────────
async function quitarDeWatchlist(tmdbId, titulo, btn) {
    try {
        const response = await fetch('../php/guardar_watchlist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ tmdb_id: tmdbId, titulo: titulo, accion: 'quitar' })
        });
        const data = await response.json();
        if (data.success) {
            showToast('Eliminada de la lista ✓', 'success');
            const item = btn.closest('.watchlist-item');
            item.style.transition = 'opacity 0.3s, transform 0.3s';
            item.style.opacity = '0';
            item.style.transform = 'scale(0.9)';
            setTimeout(() => {
                item.remove();
                cargarWatchlist();
            }, 300);
        } else {
            showToast(data.error || 'No se pudo eliminar', 'error');
        }
    } catch (error) {
        showToast('Error de conexión', 'error');
    }
}

// ── Toast ──────────────────────────────────────────────────────────
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.textContent = message;
    toast.style.cssText = `
        position: fixed; bottom: 20px; right: 20px; z-index: 9999;
        padding: 12px 20px; border-radius: 8px; color: white; font-size: 14px;
        background: ${type === 'success' ? '#28a745' : '#dc3545'};
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        transition: opacity 0.4s;
    `;
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; }, 2500);
    setTimeout(() => toast.remove(), 3000);
}

// Inicializar
document.addEventListener('DOMContentLoaded', cargarWatchlist);