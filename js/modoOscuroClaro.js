(function () {
    // Función para aplicar el tema
    function aplicarTema() {
        // Verificar que document.body existe
        if (!document.body) return;

        const theme = localStorage.getItem('theme');
        const btn = document.getElementById('toggle-mode-btn');

        if (theme === 'light') {
            document.body.classList.add('light-mode');
            if (btn) btn.innerHTML = '☀️';
        } else {
            document.body.classList.remove('light-mode');
            if (btn) btn.innerHTML = '🌙';
        }
    }

    // Función para cambiar el tema
    function toggleTheme() {
        if (!document.body) return;

        if (document.body.classList.contains('light-mode')) {
            document.body.classList.remove('light-mode');
            localStorage.setItem('theme', 'dark');
            const btn = document.getElementById('toggle-mode-btn');
            if (btn) btn.innerHTML = '🌙';
        } else {
            document.body.classList.add('light-mode');
            localStorage.setItem('theme', 'light');
            const btn = document.getElementById('toggle-mode-btn');
            if (btn) btn.innerHTML = '☀️';
        }
        console.log("Tema cambiado a:", localStorage.getItem('theme'));
    }

    // Esperar a que el DOM esté completamente cargado
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            aplicarTema();
            const btn = document.getElementById('toggle-mode-btn');
            if (btn) btn.onclick = toggleTheme;
        });
    } else {
        aplicarTema();
        const btn = document.getElementById('toggle-mode-btn');
        if (btn) btn.onclick = toggleTheme;
    }
})();