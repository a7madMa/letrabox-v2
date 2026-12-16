// Escapa texto antes de meterlo en innerHTML (evita XSS)
function escapeHTML(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

// Función para actualizar la interfaz
function actualizarUISegunLogin(usuario = null) {
    const notLoggedIn = document.getElementById('not-logged-in');
    const loggedIn = document.getElementById('logged-in');
    const userInfo = document.getElementById('user-info');
    const logoutBtn = document.getElementById('logout-btn');

    if (usuario) {
        if (notLoggedIn) notLoggedIn.style.display = 'none';
        if (loggedIn) {
            loggedIn.style.display = 'flex';
            if (userInfo) {
              userInfo.innerHTML = `<a href="perfil.php" style="color: white; text-decoration: none; background: #0078d7; padding: 5px 15px; border-radius: 4px; display: inline-block;">👤 ${escapeHTML(usuario.nombre_usuario)}</a>`;
            }
        }
    } else {
        if (notLoggedIn) notLoggedIn.style.display = 'flex';
        if (loggedIn) loggedIn.style.display = 'none';
        // Limpiar el nombre fijo del HTML si existe
        if (userInfo) userInfo.innerHTML = '';
    }
}

// El archivo se incluye en la página y en el footer: los eventos solo se registran una vez
if (!window.__authInicializado) {
window.__authInicializado = true;

// Lógica del botón LOGOUT corregida
document.getElementById('logout-btn')?.addEventListener('click', async (e) => {
    e.preventDefault();
    // Limpiar el estado local primero
    localStorage.removeItem('usuario');
    actualizarUISegunLogin(null);
    try {
        await fetch('../php/auth.php?action=logout', { method: 'POST', credentials: 'include' });
    } catch (error) {
        console.error('Error al cerrar sesión:', error);
    }
    window.location.href = 'index.php';
});

// Verificación de sesión al cargar la página
document.addEventListener('DOMContentLoaded', async () => {
    const usuarioStorage = localStorage.getItem('usuario');
    if (usuarioStorage) {
        actualizarUISegunLogin(JSON.parse(usuarioStorage));
    }
    try {
        const response = await fetch('../php/auth.php?action=check', { credentials: 'include' });
        if (!response.ok) throw new Error('Respuesta no válida');
        const data = await response.json();
        if (data.logueado) {
            localStorage.setItem('usuario', JSON.stringify(data.usuario));
            actualizarUISegunLogin(data.usuario);
        } else {
            localStorage.removeItem('usuario');
            actualizarUISegunLogin(null);
        }
    } catch (error) {
        console.error('Error verificando sesión:', error);
        // Si no podemos confirmar la sesión, NO asumimos que está logueado
        localStorage.removeItem('usuario');
        actualizarUISegunLogin(null);
    }
});

// Evento Login
document.getElementById('login')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('login-email').value;
    const password = document.getElementById('login-password').value;
    const messageDiv = document.getElementById('login-message');

    try {
        const response = await fetch('../php/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password }),
            credentials: 'include'
        });

        const data = await response.json();

        if (data.success) {
            localStorage.setItem('usuario', JSON.stringify(data.usuario));
            actualizarUISegunLogin(data.usuario);
            window.location.href = (typeof paginaDeVuelta === 'function') ? paginaDeVuelta() : 'index.php';
        } else {
            messageDiv.textContent = '❌ ' + data.error;
        }
    } catch (error) {
        console.error(error);
    }
});

}
