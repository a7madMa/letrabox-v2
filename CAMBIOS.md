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

## 🚀 Tercera ronda: razones para usar MOVIES DB en vez de Letterboxd o IMDb
- **🎯 Reto diario "Cine a Ciegas"** (`html/reto.php`): la misma película para todos cada día. Empiezas con la sinopsis (sin el título) y cada fallo te da otra pista: año y género, director, protagonistas, la primera letra y un fotograma. Tienes 6 intentos, tu racha y tus estadísticas se guardan si tienes cuenta, y el botón "Compartir" copia el resultado con cuadraditos para WhatsApp o redes. La solución se queda en el servidor, así que no se puede hacer trampa mirando el código.
- **👥 Ver en grupo** (`html/grupo.php`): creas una sala (con género y plataforma de España opcionales), mandas el enlace y cada persona vota sí o no desde su móvil, deslizando la tarjeta o con botones. Cuando a todos os gusta la misma película hay *match*. No hace falta cuenta ni instalar nada. Las salas caducan a los 2 días.
- **📅 Tu año en cine** (`html/resumen.php`): películas vistas, horas, reseñas, nota media, géneros, directores, actores, décadas, un gráfico por meses y tus mejor valoradas. Además genera una imagen de 1080×1920 para stories que puedes compartir o descargar. Es gratis y está disponible todo el año.
- **🔄 Importar de Letterboxd** (`html/importar.php`): subes el `.zip` que da Letterboxd tal cual. Se lee en el navegador y se importan las vistas con su fecha real, las notas, las reseñas y la lista de pendientes. Al final te enseña las películas que no ha encontrado en TMDB.
- **⬇ Exportar tus datos** en CSV compatible con Letterboxd y Excel: vistas con reseñas, favoritas y pendientes.
- **🇪🇸 Dónde ver en España:** solo plataformas españolas (antes, si no había datos de España, salían las de EE. UU.), y una sección nueva de plataformas **gratis**.
- **Portada:** tarjetas con las funciones nuevas y una sección "¿Por qué MOVIES DB?" (sin anuncios, en español, tus datos son tuyos, independiente).
- **Menú:** se añaden "Reto diario" y "Ver en grupo". Mini juego y Contacto pasan al pie de página.
- **Perfil:** botones a "Mi año en cine" e "Importar / exportar".
- **Arreglo:** si una película estaba en favoritos o en "Por ver", ya se puede añadir a la colección (antes decía "ya la tienes").
- Las tablas nuevas se crean solas (`php/tablas_nuevas.php`), así que no hace falta reimportar la base de datos. También están en `database.sql`.

## 🔗 Cuarta ronda: La Cadena
- **La Cadena** (`html/cadena.php`): una recomendación que va pasando de persona en persona. Empiezas con una película y una frase y mandas el enlace. Quien lo recibe la ve, le pone nota del 1 al 10 y **añade la siguiente película**, y así sucesivamente. La página enseña el recorrido entero: quién añadió cada película, qué nota le dio a la anterior, cuántas personas han participado y la nota media.
- **Reglas** para que la cadena viaje de verdad: cada persona solo puede añadir una película por cadena, no se puede añadir dos veces seguidas, no se repiten películas, y el título y el póster salen de TMDB (nadie se los puede inventar). Si dos personas añaden a la vez, una recibe un aviso para recargar.
- **Portada de La Cadena:** las cadenas más largas, las más recientes y en las que participas.
- **Sin cuenta** se puede ver la cadena. Al registrarte o iniciar sesión desde ella, la web te devuelve a la misma cadena (parámetro `?volver=` en el login y el registro, solo con páginas de esta web).
- **Menú en el móvil:** ahora es una sola fila que se desliza de lado, y la página en la que estás queda centrada.

## 🎯 Quinta ronda: el "Wordle del cine"
- **🍿 Reto de estreno (los viernes):** cada viernes, la película del reto es una que se ha estrenado esa semana en los cines de España, según los datos de estrenos de TMDB para España. Sale un aviso de "Reto de estreno" y, al terminar, "¡Está en cines esta semana!". Si esa semana no hay ningún estreno con sinopsis, se usa una película normal.
- **💼 Patrocinios del reto:** cualquier día puede llevar el cartel "El reto de hoy lo trae…" con el nombre de una marca, un enlace y un texto corto. Se gestiona con la tabla `reto_patrocinios` (ver abajo). El enlace lleva `rel="sponsored"`, como pide Google para los enlaces patrocinados.
- **🏆 Ligas de amigos** (`html/ligas.php`): creas una liga y pasas el código o el enlace. Acertar al primer intento da 6 puntos, al segundo 5… al sexto 1, y fallar 0. Hay tres clasificaciones (hoy, esta semana y total) y cada lunes sale el campeón de la semana anterior. En "Hoy" se ve quién ha jugado y en cuántos intentos, pero no la respuesta. Desde el enlace se puede crear la cuenta y unirse directamente.
- **📚 Archivo:** en la página del reto aparecen los días anteriores y se pueden jugar. No cuentan para la racha ni para las ligas (columna `archivo` en `reto_resultados`), así nadie hace trampa jugando a toro pasado. El resultado se comparte con la etiqueta "(archivo)".
- **Tus ligas** aparecen también en la página del reto, con tu posición esta semana.

### Cómo poner un patrocinador en un día
En phpMyAdmin → pestaña SQL:
```sql
INSERT INTO reto_patrocinios (fecha, marca, enlace, texto)
VALUES ('2027-01-08', 'Nombre de la distribuidora', 'https://su-web.com/estreno', 'En cines desde este viernes');
```
Para quitarlo: `DELETE FROM reto_patrocinios WHERE fecha = '2027-01-08';`
