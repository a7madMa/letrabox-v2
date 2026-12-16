// Pie de página: año actual y estadísticas reales de la base de datos
(function () {
    if (window.__footerInicializado) return;
    window.__footerInicializado = true;

    function iniciar() {
        document.querySelectorAll('[data-anio-actual]').forEach(el => {
            el.textContent = new Date().getFullYear();
        });

        const valores = document.querySelectorAll('[data-estadistica]');
        if (!valores.length) return;

        fetch('../php/obtener_estadisticas.php')
            .then(r => r.json())
            .then(datos => {
                if (!datos.success) return;
                valores.forEach(el => {
                    const n = datos[el.dataset.estadistica];
                    if (typeof n === 'number') el.textContent = n.toLocaleString('es-ES');
                });
            })
            .catch(() => { /* si falla se queda el guion */ });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
