# Cambios respecto al repositorio original (letrabox)

El repositorio original `a7madMa/letrabox` no se ha tocado. Esta versión parte de una copia.

## 🔐 Seguridad
- **Claves fuera del código.** La contraseña de la BD, las API keys y el SMTP estaban escritos en `php/config.php`, `php/auth.php`, `php/enviar_contacto.php`, `js/pelicula.js` y `js/pelirandom.js`. Ahora están solo en `php/config.local.php`, que no se sube a GitHub (plantilla: `php/config.example.php`).
- **XSS almacenado arreglado.** Las reseñas, los nombres de usuario y los títulos de favoritos/watchlist se metían en la página sin escapar: cualquiera podía publicar una reseña con código JavaScript que se ejecutaba a todos los que abrían esa película. Ahora se escapa en el navegador y además se limpia en el servidor.
- **CORS peligroso eliminado.** `auth.php` aceptaba peticiones con sesión desde cualquier web. `guardar_favoritos.php` y `guardar_review.php` tenían `Access-Control-Allow-Origin: *`.
- **Protección CSRF.** Las peticiones que cambian datos solo se aceptan si vienen de la propia web.
- **Sesión más segura.** Cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` con HTTPS), nuevo ID de sesión al entrar, y el logout ahora es por POST.
- **Login.** Límite de 10 intentos fallidos cada 15 minutos por sesión.
- **Registro.** Se valida el nombre de usuario (3-30 caracteres, sin HTML) y el email.
- **Recuperar contraseña.** Ya no dice si un email está registrado o no. También se comprueba la longitud de la nueva contraseña en el servidor.
- **Subida de avatar.** Se comprueba que el archivo sea una imagen de verdad (no solo la extensión), con un máximo de 2 MB. Se borra el avatar anterior y en `assets/avatares/` no se puede ejecutar PHP.
- **Errores.** Ya no se muestran mensajes internos de MySQL al usuario: se guardan en el log del servidor.
- **HTTPS verificado.** Las llamadas a TMDB/YouTube desde PHP tenían desactivada la comprobación del certificado.
- **Archivos internos bloqueados** con `.htaccess`: `config/`, `php/verificar/`, `vendor/`, `config.local.php`, `composer.json`…
- `obtener_peliculas.php` devolvía las películas y comentarios de **todos** los usuarios. Ahora solo devuelve las tuyas.

## 🐛 Errores arreglados
- `obtener_ranking_usuario.php` daba error fatal (`CONFIG_PATH` no existía), así que el ranking del minijuego no cargaba.
- `php/peliculas/*.php` no encontraban `conexion.php`.
- `pelicula.js` llamaba a `php/buscar_pelicula_por_tmdb.php`, que está en `php/peliculas/`.
- `guardar_watchlist.php` no rellenaba `comentario` (columna NOT NULL): en MySQL con modo estricto fallaba.
- `via.placeholder.com` ya no existe: todas las imágenes "sin póster" salían rotas. Ahora hay imágenes locales en `assets/img/`.
- El enlace "Salir" era `#` y ahora apunta a `php/logout.php` (funciona también sin JavaScript).
- Los iconos de redes sociales apuntaban a `#`. Los he cambiado por GitHub y Contacto.
- Términos y condiciones enlazaba a `privacidad.php`, que no existe.
- El buscador de la cabecera no codificaba el texto (fallaba con `&` o `#`) y no funcionaba con Enter.
- `formulario.js` daba un error de JavaScript en todas las páginas sin formulario de contacto.
- Eliminar una película de la colección se hacía por título (si dos tenían el mismo título, se borraban las dos). Ahora se hace por ID.
- "No sé qué ver" pedía los datos a TMDB con la clave escrita en el JS. Ahora el PHP devuelve todo.

## 🚀 Despliegue
- `database.sql` con todas las tablas (antes la tabla `watchlist` no aparecía en ningún script).
- `index.php` en la raíz que redirige a `html/index.php`.
- `.htaccess` con cabeceras de seguridad, caché y compresión.
- README con los pasos de instalación y despliegue actualizados.

## 🗑️ Eliminado
- `php/procesar_formulario.php`: no se usaba y permitía meter cabeceras en el correo.
- `php/buscar_fotos_tmdb.php`: era una copia exacta de `buscar_trailer.php` y no se usaba.

## 🎨 Segunda ronda: imagen y lanzamiento
- **Portada nueva:** se pone de fondo la película más en tendencia de la semana, con dos botones claros: "No sé qué ver" y "Crear cuenta gratis" (o "Mi lista de pendientes" si ya has iniciado sesión). El botón arcoíris que estaba escondido al final de la página ya no está.
- **Cifras reales en el pie:** antes ponía "+5.000 usuarios" y "+50.000 valoraciones", que eran inventados. Ahora salen los números reales de la base de datos (`php/obtener_estadisticas.php`).
- **Atribución de TMDB** en el pie de página. Las condiciones de uso de la API de TMDB la exigen.
- **Tráiler:** se busca también en inglés si no hay tráiler en español (antes muchas películas se quedaban sin tráiler). Si no hay ninguno, sale un botón para buscarlo en YouTube en vez de un reproductor roto.
- **Ficha de película:** el título de la pestaña del navegador es el de la película (mejor para Google y para compartir enlaces), y la cabecera muestra tu nombre de usuario.
- **Reseñas:** si una película aún no tiene ninguna, sale "–" en lugar de "0.0".
- **SEO:** favicon, descripciones, etiquetas Open Graph (vista previa al compartir en WhatsApp o redes), `robots.txt` y `sitemap.php`.
- `auth.js` se cargaba dos veces en cada página y registraba los eventos repetidos.
- El año del copyright se actualiza solo.
