<!DOCTYPE html>
<html lang="es">

<head>
    <?php include '../includes/head.php'; ?>
    <title>FAQ - Preguntas Frecuentes | MOVIES DB</title>
    <link rel="stylesheet" href="../css/faq.css">
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <main>
        <div class="faq-container">
            <div class="faq-header">
                <h1>❓ Preguntas Frecuentes</h1>
                <p>Resolvemos tus dudas sobre MOVIES DB</p>
            </div>

            <div class="faq-categories">
                <button class="faq-category-btn active" data-category="general">🎯 General</button>
                <button class="faq-category-btn" data-category="cuenta">👤 Cuenta y Perfil</button>
                <button class="faq-category-btn" data-category="peliculas">🎬 Películas</button>
                <button class="faq-category-btn" data-category="favoritos">❤️ Favoritos</button>
                <button class="faq-category-btn" data-category="tecnico">💻 Técnico</button>
            </div>

            <!-- Categoría: General -->
            <div id="category-general" class="faq-section active">
                <h2>🎯 General</h2>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Qué es MOVIES DB?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>MOVIES DB es tu base de datos personal de películas. Aquí puedes:</p>
                            <ul>
                                <li>🔍 Buscar y descubrir miles de películas</li>
                                <li>❤️ Guardar tus películas favoritas</li>
                                <li>⏰ Crear tu lista de "Por ver" (watchlist)</li>
                                <li>⭐ Valorar y comentar películas</li>
                            </ul>
                            <p>Todo completamente <strong>gratuito</strong> y sin publicidad molesta.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Es completamente gratuito?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>✅ ¡Sí! MOVIES DB es 100% gratuito. No necesitas tarjeta de crédito ni suscripciones. Solo
                                regístrate y empieza a disfrutar.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Necesito registrarme para usar la web?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Puedes <strong>buscar y ver películas</strong> sin registrarte. Pero para guardar
                                favoritos, valorar películas o crear tu watchlist, necesitarás una cuenta. ¡El registro
                                es rápido y gratuito!</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categoría: Cuenta y Perfil -->
            <div id="category-cuenta" class="faq-section">
                <h2>👤 Cuenta y Perfil</h2>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo me registro?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Es muy sencillo:</p>
                            <ol>
                                <li>Haz clic en <span class="faq-highlight">📝 Registrarse</span> en la esquina superior
                                    derecha</li>
                                <li>Completa el formulario con tu nombre, email y contraseña</li>
                                <li>¡Listo! Ya puedes empezar a guardar tus películas favoritas</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo puedo cambiar mi contraseña?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Ve a tu <span class="faq-highlight">Perfil</span> → Editar perfil → Cambiar contraseña.
                                También puedes contactar con soporte si tienes problemas.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Puedo cambiar mi foto de perfil?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>¡Sí! En tu perfil, haz clic en el botón <span class="faq-highlight">Cambiar foto</span>
                                sobre tu avatar. Puedes subir una imagen desde tu dispositivo.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo elimino mi cuenta?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Si deseas eliminar tu cuenta permanentemente, contacta con nosotros a través de la página
                                de <a href="contacto.php">Contacto</a>. Te ayudaremos en el proceso.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categoría: Películas -->
            <div id="category-peliculas" class="faq-section">
                <h2>🎬 Películas</h2>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿De dónde obtienen la información de las películas?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Utilizamos la <strong>API de TMDb (The Movie Database)</strong>, una de las bases de
                                datos de películas más completas y actualizadas del mundo. Los datos incluyen: sinopsis,
                                reparto, puntuaciones, pósters y mucho más.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Puedo ver las películas completas en la web?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>❌ No. MOVIES DB es un <strong>catálogo informativo</strong> y de organización personal.
                                No alojamos ni reproducimos contenido audiovisual. Te mostramos dónde puedes ver cada
                                película legalmente (enlaces a plataformas como Netflix, Prime Video, etc.).</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo puedo valorar una película?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>En la página de cada película, encontrarás un apartado para dejar tu <strong>puntuación
                                    (0-10)</strong> y un <strong>comentario personal</strong>. Así podrás recordar qué
                                te pareció cada película.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Qué es el Top 250?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>El <strong>Top 250</strong> es una lista curada de las mejores películas según la
                                valoración de los usuarios de TMDb. Se actualiza periódicamente para reflejar las
                                películas más aclamadas.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categoría: Favoritos -->
            <div id="category-favoritos" class="faq-section">
                <h2>❤️ Favoritos</h2>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo añado una película a favoritos?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Es muy fácil: en cualquier página de película o en los resultados de búsqueda, haz clic
                                en el botón <span class="faq-highlight">❤️ Añadir a Favoritos</span>. El botón cambiará
                                a color rojo y la película se guardará automáticamente.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo quito una película de favoritos?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Ve a tu página de <span class="faq-highlight">Favoritos</span> y haz clic en el botón
                                <span class="faq-highlight">Quitar ❌</span> en la película que deseas eliminar. También
                                puedes hacerlo desde la página de la película si ya la tienes en favoritos.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Hay límite de películas en favoritos?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>¡No hay límite! Puedes guardar todas las películas que quieras en tu lista de favoritos.
                                Es tu colección personal.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Categoría: Técnico -->
            <div id="category-tecnico" class="faq-section">
                <h2>💻 Técnico</h2>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿Cómo cambio entre modo oscuro y claro?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Haz clic en el botón <span class="faq-highlight">🌙</span> o <span
                                    class="faq-highlight">☀️</span> en la esquina superior derecha de la página. Tu
                                preferencia se guarda automáticamente para la próxima visita.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        La página va lenta, ¿qué puedo hacer?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Prueba estas soluciones:</p>
                            <ul>
                                <li>🧹 Limpia la caché de tu navegador</li>
                                <li>🔄 Actualiza la página (F5)</li>
                                <li>🌐 Prueba con otro navegador (Chrome, Firefox, Edge)</li>
                                <li>📱 Si usas dispositivos muy antiguos, intenta cerrar otras pestañas</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        ¿La web es compatible con móviles?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>✅ ¡Sí! MOVIES DB es completamente <strong>responsive</strong>. Funciona perfectamente en
                                móviles, tablets y ordenadores. El diseño se adapta automáticamente a tu pantalla.</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        Encontré un error o bug, ¿cómo lo reporto?
                        <span class="icon">+</span>
                    </div>
                    <div class="faq-answer">
                        <div class="faq-answer-content">
                            <p>Puedes reportar cualquier problema a través de:</p>
                            <ul>
                                <li>📬 Nuestra página de <a href="contacto.php">Contacto</a></li>
                                <li>✉️ Enviando un email a <strong>soporte@moviesdb.com</strong></li>
                            </ul>
                            <p>¡Agradecemos tu ayuda para mejorar la plataforma!</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Caja de contacto -->
            <div class="faq-contact-box">
                <h3>📬 ¿No encontraste lo que buscabas?</h3>
                <p>Si tu pregunta no está en esta lista, no dudes en contactarnos directamente.</p>
                <a href="contacto.php" class="faq-contact-btn">Contactar con soporte</a>
            </div>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script>
        // Funcionalidad acordeón para las FAQ
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const faqItem = question.closest('.faq-item');
                faqItem.classList.toggle('open');
            });
        });

        // Categorías
        const categoryBtns = document.querySelectorAll('.faq-category-btn');
        const sections = document.querySelectorAll('.faq-section');

        categoryBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remover active de todos los botones
                categoryBtns.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                // Ocultar todas las secciones
                sections.forEach(section => section.classList.remove('active'));

                // Mostrar la sección correspondiente
                const category = btn.getAttribute('data-category');
                const activeSection = document.getElementById(`category-${category}`);
                if (activeSection) {
                    activeSection.classList.add('active');
                }
            });
        });

        // Mantener consistencia con el modo claro/oscuro
        document.addEventListener('DOMContentLoaded', () => {
            const isLightMode = localStorage.getItem('light-mode') === 'true';
            if (isLightMode) {
                document.body.classList.add('light-mode');
            }
        });
    </script>
</body>

</html>