let paginaActual = 1;
let totalPaginas = 13;

document.addEventListener('DOMContentLoaded', () => {
    cargarPagina(paginaActual);
});

async function cargarPagina(pagina) {
    const container = document.getElementById('top250-container');
    container.innerHTML = '<div class="loading">Cargando las mejores películas...</div>';

    try {
        const response = await fetch(`../php/obtener_top250.php?pagina=${pagina}`);
        const data = await response.json();

        if (data.peliculas && data.peliculas.length > 0) {
            container.innerHTML = data.peliculas.map(peli => `
                        <div class="top250-item" onclick="window.location.href='pelicula.html?id=${peli.id}'">
                            <div class="top250-number">#${peli.numero}</div>
                            <img src="${peli.poster}" alt="${peli.titulo}" class="top250-poster">
                            <div class="top250-info">
                                <h3>${peli.titulo}</h3>
                                <div class="original-title">${peli.titulo_original}</div>
                                <div class="top250-meta">
                                    <span class="top250-rating">⭐ ${peli.rating}</span>
                                    <span class="top250-year">${peli.year}</span>
                                    <span class="top250-votes">${peli.votos.toLocaleString()} votos</span>
                                </div>
                                <div class="top250-descripcion">${peli.descripcion || 'Sin descripción disponible'}</div>
                            </div>
                        </div>
                    `).join('');

            // Actualizar stats
            document.getElementById('total-peliculas').textContent = '250';
            document.getElementById('pagina-actual').textContent = pagina;

            // Calcular rating medio (simulado)
            document.getElementById('rating-medio').textContent = '8.5';

            crearPaginacion(data.total_paginas, pagina);
        }
    } catch (error) {
        console.error('Error:', error);
        container.innerHTML = '<div class="error">Error al cargar las películas</div>';
    }
}

function crearPaginacion(total, actual) {
    const pagination = document.getElementById('pagination');
    const maxPaginas = Math.min(total, 13); // Limitar a 13 páginas (20 películas por página x 13 = 260, cubre las 250)

    let html = '';

    // Botón anterior
    if (actual > 1) {
        html += `<button onclick="cambiarPagina(${actual - 1})">‹ Anterior</button>`;
    }

    // Primera página
    if (actual > 3) {
        html += `<button onclick="cambiarPagina(1)">1</button>`;
        if (actual > 4) html += `<button disabled>...</button>`;
    }

    // Páginas alrededor de la actual
    for (let i = Math.max(1, actual - 2); i <= Math.min(maxPaginas, actual + 2); i++) {
        html += `<button onclick="cambiarPagina(${i})" class="${i === actual ? 'active' : ''}">${i}</button>`;
    }

    // Última página
    if (actual < maxPaginas - 2) {
        if (actual < maxPaginas - 3) html += `<button disabled>...</button>`;
        html += `<button onclick="cambiarPagina(${maxPaginas})">${maxPaginas}</button>`;
    }

    // Botón siguiente
    if (actual < maxPaginas) {
        html += `<button onclick="cambiarPagina(${actual + 1})">Siguiente ›</button>`;
    }

    pagination.innerHTML = html;
}

function cambiarPagina(nuevaPagina) {
    paginaActual = nuevaPagina;
    cargarPagina(nuevaPagina);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}