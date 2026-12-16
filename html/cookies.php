<!DOCTYPE html>
<html lang="es">

<head>
    <?php include '../includes/head.php'; ?>
    <title>Política de Cookies - MOVIES DB</title>
    <link rel="stylesheet" href="../css/cookies.css">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <div class="cookies-container">
            <div class="cookies-header">
                <div class="cookie-icon">🍪</div>
                <h1>Política de Cookies</h1>
                <p>Información sobre el uso de cookies en MOVIES DB</p>
            </div>

            <div class="cookies-content">
                <!-- Resumen -->
                <div class="cookie-summary">
                    <h3>🍪 ¿Qué son las cookies?</h3>
                    <p>Las cookies son pequeños archivos de texto que se almacenan en tu dispositivo cuando visitas
                        nuestra web. Nos ayudan a mejorar tu experiencia, recordar tus preferencias y entender cómo
                        interactúas con nuestro sitio. En MOVIES DB, utilizamos cookies para ofrecerte una experiencia
                        más personalizada y eficiente.</p>
                </div>

                <!-- Tipos de cookies en grid -->
                <h2 style="color: var(--color-primary); margin-bottom: 20px;">📊 Tipos de Cookies que utilizamos</h2>
                <div class="cookies-grid">
                    <div class="cookie-card">
                        <div class="cookie-card-header">
                            <div class="cookie-card-icon">🔒</div>
                            <h3>Cookies Necesarias</h3>
                        </div>
                        <span class="cookie-badge badge-necesarias">Siempre activas</span>
                        <p>Esenciales para el funcionamiento básico de la web. Permiten la navegación, acceso a áreas
                            seguras y uso de funcionalidades como el inicio de sesión.</p>
                        <p style="font-size: 0.85em; color: var(--text-muted);">Ejemplos: Autenticación de usuarios,
                            seguridad, sesión.</p>
                    </div>

                    <div class="cookie-card">
                        <div class="cookie-card-header">
                            <div class="cookie-card-icon">⚡</div>
                            <h3>Cookies de Rendimiento</h3>
                        </div>
                        <span class="cookie-badge badge-rendimiento">Opcionales</span>
                        <p>Recopilan información anónima sobre cómo los visitantes usan nuestra web. Nos ayudan a
                            mejorar el rendimiento y detectar posibles errores.</p>
                        <p style="font-size: 0.85em; color: var(--text-muted);">Ejemplos: Tiempo de carga, páginas más
                            visitadas.</p>
                    </div>

                    <div class="cookie-card">
                        <div class="cookie-card-header">
                            <div class="cookie-card-icon">🎨</div>
                            <h3>Cookies Funcionales</h3>
                        </div>
                        <span class="cookie-badge badge-funcionales">Opcionales</span>
                        <p>Permiten recordar tus preferencias y configuraciones para ofrecerte una experiencia
                            personalizada.</p>
                        <p style="font-size: 0.85em; color: var(--text-muted);">Ejemplos: Modo oscuro/claro, idioma,
                            películas favoritas.</p>
                    </div>

                    <div class="cookie-card">
                        <div class="cookie-card-header">
                            <div class="cookie-card-icon">📢</div>
                            <h3>Cookies de Publicidad</h3>
                        </div>
                        <span class="cookie-badge badge-publicidad">Opcionales</span>
                        <p>Utilizadas para mostrarte publicidad relevante basada en tus intereses y limitar la
                            frecuencia de visualización.</p>
                        <p style="font-size: 0.85em; color: var(--text-muted);">Ejemplos: Anuncios personalizados,
                            seguimiento de campañas.</p>
                    </div>
                </div>

                <!-- Panel de control de cookies -->
                <div class="cookie-controls">
                    <h3>⚙️ Configura tu privacidad</h3>
                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h4>🍪 Cookies Necesarias</h4>
                            <p>Imprescindibles para el funcionamiento de la web. No pueden desactivarse.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" checked disabled>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h4>⚡ Cookies de Rendimiento</h4>
                            <p>Nos ayudan a mejorar nuestra web analizando el uso anónimo.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="performance-cookies" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h4>🎨 Cookies Funcionales</h4>
                            <p>Recuerdan tus preferencias para una experiencia personalizada.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="functional-cookies" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>

                    <div class="cookie-option">
                        <div class="cookie-option-info">
                            <h4>📢 Cookies de Publicidad</h4>
                            <p>Muestran contenido relevante basado en tus intereses.</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" id="advertising-cookies" checked>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="cookie-buttons">
                    <button class="btn-cookie btn-accept-all" onclick="acceptAllCookies()">✅ Aceptar todas</button>
                    <button class="btn-cookie btn-reject-all" onclick="rejectAllCookies()">❌ Rechazar todas</button>
                    <button class="btn-cookie btn-save" onclick="saveCookiePreferences()">💾 Guardar
                        preferencias</button>
                </div>

                <!-- Tabla de cookies específicas -->
                <h2 style="color: var(--color-primary); margin: 40px 0 20px;">📋 Lista de Cookies específicas</h2>
                <div class="cookies-table-wrapper">
                    <table class="cookies-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Propósito</th>
                                <th>Duración</th>
                                <th>Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>session_id</code></td>
                                <td>Identifica tu sesión de usuario</td>
                                <td>Sesión</td>
                                <td>Necesaria</td>
                            </tr>
                            <tr>
                                <td><code>user_preferences</code></td>
                                <td>Guarda tus preferencias (modo oscuro, idioma)</td>
                                <td>1 año</td>
                                <td>Funcional</td>
                            </tr>
                            <tr>
                                <td><code>favorites_list</code></td>
                                <td>Almacena tus películas favoritas temporalmente</td>
                                <td>30 días</td>
                                <td>Funcional</td>
                            </tr>
                            <tr>
                                <td><code>analytics_uid</code></td>
                                <td>Recopila datos anónimos de navegación</td>
                                <td>2 años</td>
                                <td>Rendimiento</td>
                            </tr>
                            <tr>
                                <td><code>cookie_consent</code></td>
                                <td>Guarda tu consentimiento de cookies</td>
                                <td>1 año</td>
                                <td>Necesaria</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Más información -->
                <div class="cookie-info-box">
                    <p>🔍 Puedes gestionar las cookies desde la configuración de tu navegador. Para más información,
                        consulta nuestra <a href="politica-privacidad.php">Política de Privacidad</a> o <a
                            href="contacto.php">contáctanos</a>.</p>
                    <p style="font-size: 0.85em;">📅 Última actualización: 14 de mayo de 2026</p>
                </div>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Cargar preferencias guardadas
        function loadCookiePreferences() {
            const performance = localStorage.getItem('cookies_performance') !== 'false';
            const functional = localStorage.getItem('cookies_functional') !== 'false';
            const advertising = localStorage.getItem('cookies_advertising') !== 'false';

            const perfCheckbox = document.getElementById('performance-cookies');
            const funcCheckbox = document.getElementById('functional-cookies');
            const advCheckbox = document.getElementById('advertising-cookies');

            if (perfCheckbox) perfCheckbox.checked = performance;
            if (funcCheckbox) funcCheckbox.checked = functional;
            if (advCheckbox) advCheckbox.checked = advertising;
        }

        // Guardar preferencias
        function saveCookiePreferences() {
            const performance = document.getElementById('performance-cookies')?.checked || false;
            const functional = document.getElementById('functional-cookies')?.checked || false;
            const advertising = document.getElementById('advertising-cookies')?.checked || false;

            localStorage.setItem('cookies_performance', performance);
            localStorage.setItem('cookies_functional', functional);
            localStorage.setItem('cookies_advertising', advertising);
            localStorage.setItem('cookies_consent', 'true');
            localStorage.setItem('cookies_date', new Date().toISOString());

            mostrarNotificacion('✅ Preferencias de cookies guardadas correctamente', 'success');

            // Aplicar cookies según preferencias
            applyCookieSettings(performance, functional, advertising);
        }

        // Aceptar todas
        function acceptAllCookies() {
            const perfCheckbox = document.getElementById('performance-cookies');
            const funcCheckbox = document.getElementById('functional-cookies');
            const advCheckbox = document.getElementById('advertising-cookies');

            if (perfCheckbox) perfCheckbox.checked = true;
            if (funcCheckbox) funcCheckbox.checked = true;
            if (advCheckbox) advCheckbox.checked = true;

            saveCookiePreferences();
            mostrarNotificacion('✅ Has aceptado todas las cookies', 'success');
        }

        // Rechazar todas (excepto necesarias)
        function rejectAllCookies() {
            const perfCheckbox = document.getElementById('performance-cookies');
            const funcCheckbox = document.getElementById('functional-cookies');
            const advCheckbox = document.getElementById('advertising-cookies');

            if (perfCheckbox) perfCheckbox.checked = false;
            if (funcCheckbox) funcCheckbox.checked = false;
            if (advCheckbox) advCheckbox.checked = false;

            saveCookiePreferences();
            mostrarNotificacion('❌ Has rechazado las cookies opcionales', 'info');
        }

        // Aplicar configuraciones de cookies
        function applyCookieSettings(performance, functional, advertising) {
            // Aquí puedes implementar la lógica para activar/desactivar
            // scripts de analytics, publicidad, etc.
            console.log('Cookies aplicadas:', { performance, functional, advertising });

            // Ejemplo: Google Analytics
            if (performance) {
                // Cargar Google Analytics
                console.log('Analytics activado');
            } else {
                console.log('Analytics desactivado');
            }
        }

        // Mostrar notificación
        function mostrarNotificacion(mensaje, tipo) {
            let toastContainer = document.querySelector('.toast-cookies');

            if (!toastContainer) {
                toastContainer = document.createElement('div');
                toastContainer.className = 'toast-cookies';
                toastContainer.style.cssText = `
                    position: fixed;
                    bottom: 20px;
                    right: 20px;
                    z-index: 9999;
                `;
                document.body.appendChild(toastContainer);
            }

            const toast = document.createElement('div');
            toast.style.cssText = `
                background: ${tipo === 'success' ? '#4caf50' : tipo === 'info' ? '#ff9800' : '#f44336'};
                color: white;
                padding: 12px 20px;
                border-radius: 8px;
                margin-bottom: 10px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.3);
                animation: slideInRight 0.3s ease, fadeOut 0.3s ease 2.5s forwards;
            `;
            toast.textContent = mensaje;
            toastContainer.appendChild(toast);

            setTimeout(() => {
                if (toast.parentNode) toast.remove();
            }, 3000);
        }

        // Inicializar
        document.addEventListener('DOMContentLoaded', () => {
            loadCookiePreferences();

            // Si es la primera visita, mostrar banner de cookies
            if (!localStorage.getItem('cookies_consent')) {
                // Puedes mostrar un banner flotante aquí
                console.log('Primera visita - mostrar banner de cookies');
            }
        });
    </script>

    <style>
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateY(-10px);
            }
        }

        code {
            background: rgba(0, 0, 0, 0.2);
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.85em;
        }

        body.light-mode code {
            background: rgba(0, 0, 0, 0.05);
        }
    </style>
</body>

</html>