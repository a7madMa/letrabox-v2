# MOVIES DB - Tu Base de Datos de Películas Personal 🎬

¡Bienvenido a **MOVIES DB**! Una aplicación web **full-stack** que te permite descubrir, guardar y organizar tus películas favoritas, con funcionalidades avanzadas similares a IMDb o Letterboxd. Catálogo de **más de 10.000 películas**, autenticación real, base de datos relacional propia e integración con varias APIs externas.

🌐 **Versión en producción:** [moviesdb.artblau.net](https://moviesdb.artblau.net/html/index.php)

> Proyecto de Fin de Grado — Grado Superior de Desarrollo de Aplicaciones Web (IES Son Ferrer)
> Autor: **Ahmad Mawasli Habbal**

---

## 🆕 Lo nuevo

- **🎯 Reto diario "Cine a Ciegas"**: una película al día, la misma para todos, y un resultado para compartir. Los viernes, reto de estreno; además ligas con amigos y archivo de días anteriores.
- **👥 Ver en grupo**: salas con enlace para votar desde el móvil y encontrar la película que os guste a todos.
- **🔗 La Cadena**: una recomendación que pasa de persona en persona; cada una puntúa la anterior y añade la siguiente.
- **📅 Tu año en cine**: estadísticas gratis todo el año e imagen para stories.
- **🔄 Importar desde Letterboxd** y **exportar** tus datos en CSV.
- **🇪🇸 Dónde ver en España**, con plataformas gratuitas incluidas.

Más detalles en [CAMBIOS.md](CAMBIOS.md).

## ✨ Características Principales

### 🎯 **Gestión de Películas**
- **Añadir películas** a tu colección personal con título, puntuación y comentarios
- **Búsqueda avanzada** con filtros por género, año, puntuación y autocompletado
- **Detalles completos** de cada película (sinopsis, director, reparto, fotos, trailer)
- **Películas similares** y recomendaciones automáticas
- **Proveedores de streaming** (Netflix, HBO, Disney+, etc.) con enlaces directos

### ❤️ **Favoritos y Watchlist**
- **Añadir a favoritos** con un clic
- **Lista "Por ver"** (Watchlist) para películas pendientes
- **Contadores automáticos** y animaciones al eliminar
- **Sincronización en tiempo real** con la base de datos

### 👤 **Perfiles de Usuario**
- **Registro y login** con sesiones PHP en el servidor
- **Recuperación de contraseña** mediante token con caducidad de 1 hora
- **Perfil personalizado** con avatar y biografía
- **Estadísticas** de películas, favoritos, seguidores y siguiendo
- **Edición de perfil** en tiempo real (biografía inline)
- **Subida de avatar** con preview instantáneo y validación de tipo/tamaño
- **Sistema de seguidores** entre usuarios

### 🎮 **Juegos y Entretenimiento**
- **"Cine a Ciegas"** - Adivina la película solo con la sinopsis
- **Pistas opcionales** (año, género, primera letra, popularidad)
- **Sistema de puntuación** y rachas guardadas en base de datos
- **Temporizador automático** para siguiente ronda

### 🎭 **Personas y Reparto**
- **Páginas detalladas** de actores y directores
- **Biografía completa**, fecha de nacimiento, lugar
- **Películas destacadas** donde ha participado
- **Enlaces clickeables** desde cualquier película

### 🔍 **Búsqueda Avanzada**
- **Autocompletado en tiempo real** (películas y personas) con debounce
- **Filtros por género**, año y puntuación
- **Búsqueda por actor/director**
- **Resultados en grid** con pósters y valoraciones

### 🎨 **Diseño Profesional**
- **Modo oscuro/claro** con persistencia y sin parpadeo al cargar
- **Diseño responsive** para móviles y desktop (Flexbox + Grid)
- **Animaciones suaves** y efectos hover
- **Carruseles dinámicos** con las últimas tendencias
- **Top 250** de películas mejor valoradas
- **Cartelera** con próximos estrenos y trailers

### 📊 **Sistema de Reseñas**
- **Puntuaciones del 1 al 10**
- **Comentarios detallados** por usuario (una reseña por usuario y película)
- **Media de puntuaciones** visible
- **Edición de reseñas** propias
- **Sistema de estrellas** interactivo

### 🔐 **Seguridad**
- **Contraseñas con hash bcrypt** (nunca se almacenan en texto plano)
- **Prepared statements** en todas las consultas críticas (prevención de inyección SQL)
- **Tokens de recuperación** generados con `random_bytes()` y caducidad de 1 hora
- **Protección honeypot** anti-spam en el formulario de contacto
- **Validación de subida de archivos** (tipo y tamaño, en cliente y servidor)
- **Prevención de XSS** en el cliente mediante `escapeHTML`
- **Verificación de sesión** al inicio de cada endpoint privado
- **Cookies de sesión seguras** (`HttpOnly`, `SameSite=Lax`, `Secure` con HTTPS) y regeneración del ID al iniciar sesión
- **Protección CSRF** comprobando el origen de las peticiones que modifican datos
- **Escape de HTML** en reseñas, títulos y nombres de usuario (prevención de XSS almacenado)
- **Validación real de imágenes** en la subida de avatar (tipo MIME, tamaño máximo 2 MB) y sin ejecución de PHP en la carpeta de avatares
- **Claves y contraseñas fuera del código** (`php/config.local.php`, no se sube a GitHub)
- **Errores internos ocultos** al usuario (se guardan en el log del servidor)

### ⚖️ **Páginas Legales e Informativas**
- **Política de privacidad** (RGPD)
- **Términos y condiciones**
- **Política de cookies**
- **FAQ** (preguntas frecuentes)

### 📱 **Extras y Utilidades**
- **Botón "No sé qué ver"** con modal interactivo y película aleatoria
- **Compartir en redes sociales**
- **Notificaciones** visuales de éxito/error (toasts)
- **Paginación** en listados extensos

---

## 🛠️ Tecnologías Utilizadas

### **Frontend**
- HTML5 con estructura semántica
- CSS3 con variables personalizadas (`:root`), Flexbox, Grid y animaciones
- JavaScript vanilla (ES6+), organizado en módulos independientes
- Soporte de modo oscuro/claro
- **Google Fonts:** Roboto (principal), DM Sans y Bebas Neue

### **Backend**
- PHP 7/8 con arquitectura de **endpoints independientes** (un archivo por funcionalidad)
- MySQL como base de datos relacional (todas las consultas con prepared statements)
- Autenticación por **sesiones PHP** (`$_SESSION`) + `localStorage` en cliente para refresco inmediato de la interfaz
- **PHPMailer 7** para el envío de correos (recuperación de contraseña y contacto)
- Componentes reutilizables mediante `include` (`head.php`, `header.php`, `footer.php`)

### **APIs y Servicios Externos**
- **[The Movie Database (TMDb)](https://www.themoviedb.org/)** — Información principal de películas, reparto, trailers, proveedores de streaming y personas
- **[OMDb API](https://www.omdbapi.com/)** — Datos complementarios para títulos referenciados por su identificador de IMDb
- **[YouTube Data API v3](https://developers.google.com/youtube/v3)** — Búsqueda y reproducción embebida de trailers oficiales
- **[PHPMailer](https://github.com/PHPMailer/PHPMailer) + [Brevo](https://www.brevo.com/)** — Envío de correos mediante proveedor SMTP (recuperación de contraseña y formulario de contacto)
- **[Google Maps](https://developers.google.com/maps)** — Mapa embebido en la página de contacto

---

## 📥 Instalación y Uso

### **Requisitos Previos**
- PHP 8.0 o superior con las extensiones `mysqli`, `curl`, `mbstring` y `gd`/`fileinfo`
- MySQL 5.7+ o MariaDB 10.3+
- Apache (o XAMPP / MAMP / LAMP en local)
- Conexión a internet (para las APIs)

### **Probar en tu ordenador con Docker (la forma más rápida)**

Solo necesitas [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```bash
git clone https://github.com/a7madMa/letrabox-v2.git
cd letrabox-v2
cp .env.example .env        # en Windows: copy .env.example .env
# Abre .env y pon tu TMDB_API_KEY
docker compose up -d --build
```

- Web: http://localhost:8080
- phpMyAdmin: http://localhost:8081
- La base de datos se crea sola con `database.sql`
- Para pararlo: `docker compose down` (con `down -v` también borras los datos)

### **Instalación en local**

1. **Clona el repositorio**
   ```bash
   git clone https://github.com/a7madMa/letrabox-v2.git
   ```

2. **Crea la base de datos**
   - En phpMyAdmin crea una base de datos `movies_db` (cotejamiento `utf8mb4_general_ci`)
   - Pestaña **Importar** → selecciona `database.sql` → Continuar
   - (Los scripts antiguos de la carpeta `config/` siguen ahí, pero ya no hacen falta)

3. **Configura las claves**
   - Copia `php/config.example.php` como `php/config.local.php`
   - Rellena los datos de MySQL, las API keys (TMDb, OMDb, YouTube) y el SMTP de Brevo
   - `config.local.php` está en `.gitignore`: **nunca se sube a GitHub**

4. **Abre la web**
   - Coloca el proyecto en `htdocs` (XAMPP) o equivalente
   - Entra en `http://localhost/letrabox-v2/` (redirige sola a `html/index.php`)

### **Despliegue en el servidor (producción)**

1. Sube todos los archivos por FTP (o `git pull` si el hosting lo permite), **excepto**:
   - `php/config.local.php` de tu ordenador (en el servidor tiene que tener los datos del servidor)
   - `assets/avatares/` (ahí están las fotos que ya han subido los usuarios: no las sobrescribas)
2. En el servidor crea `php/config.local.php` a partir de `php/config.example.php` con los datos reales y `APP_DEBUG` en `false`.
3. Si la base de datos ya existe, importa igualmente `database.sql`: solo crea las tablas que falten (por ejemplo `watchlist`), no borra nada.
4. Comprueba que la carpeta `assets/avatares/` tiene permisos de escritura (755).
5. Prueba: registro, login, salir, añadir a favoritos, watchlist, reseña, subir avatar, recuperar contraseña y formulario de contacto.

> El archivo `.htaccess` de la raíz bloquea el acceso desde el navegador a los archivos de configuración, `vendor/`, `config/` y `php/verificar/`, y añade cabeceras de seguridad.

## 📁 Estructura del Proyecto

```
📦 MOVIES-DB/
├── 📂 assets/
│   └── 📂 avatares/                  # Imágenes de perfil subidas por usuarios
│
├── 📂 includes/                       # Componentes PHP reutilizables
│   ├── 📄 head.php                    # Bloque <head> común (meta tags, estilos)
│   ├── 📄 header.php                  # Cabecera y navegación
│   └── 📄 footer.php                  # Pie de página
│
├── 📂 css/                            # Hojas de estilo
│   ├── 📄 styles.css                  # Estilos globales unificados
│   ├── 📄 modoOscuro.css              # Variables de modo oscuro/claro
│   ├── 📄 auth.css / login.css / registro.css
│   ├── 📄 busquedaAvanzada.css / stylesBuscar.css
│   ├── 📄 cartelera.css / tendencias.css / top250html.css
│   ├── 📄 favoritos.css / watchlist.css
│   ├── 📄 pelicula.css / persona.css
│   ├── 📄 perfil.css / stylesperfil.css
│   ├── 📄 minijuego.css
│   └── 📄 contacto.css / formulario.css
│
├── 📂 html/                           # Páginas de la aplicación
│   ├── 📄 index.php                   # Página principal (carruseles + "No sé qué ver")
│   ├── 📄 buscar.php                  # Búsqueda avanzada con filtros
│   ├── 📄 cartelera.php               # Próximos estrenos
│   ├── 📄 favoritos.php               # Lista de favoritos
│   ├── 📄 watchlist.php               # Lista "Por ver"
│   ├── 📄 perfil.php                  # Perfil de usuario
│   ├── 📄 tendencias.php              # Tendencias y listados paginados
│   ├── 📄 ver-todos.php               # Listados completos paginados
│   ├── 📄 top250.php                  # Top 250 películas
│   ├── 📄 miniJuego.php               # Juego "Cine a Ciegas"
│   ├── 📄 pelicula.html               # Detalle de película (cargado vía JS)
│   ├── 📄 persona.html                # Detalle de actor / director (cargado vía JS)
│   ├── 📄 login.php / registro.php    # Autenticación
│   ├── 📄 recuperar.php               # Recuperación de contraseña
│   ├── 📄 contacto.php                # Contacto (PHPMailer + Google Maps)
│   ├── 📄 politica-privacidad.php     # Política de privacidad (RGPD)
│   ├── 📄 terminos-y-condiciones.php  # Términos y condiciones
│   ├── 📄 cookies.php                 # Política de cookies
│   └── 📄 faq.php                     # Preguntas frecuentes
│
├── 📂 images/                         # Imágenes del proyecto
│
├── 📂 js/                             # JavaScript (módulos del cliente)
│   ├── 📄 auth.js                     # Gestión de sesión en el cliente
│   ├── 📄 modoOscuroClaro.js          # Cambio de tema (IIFE, anti-parpadeo)
│   ├── 📄 autocompletado.js           # Autocompletado global del buscador
│   ├── 📄 carrusel.js                 # Carruseles dinámicos
│   ├── 📄 pelicula.js                 # Lógica de la página de detalle
│   ├── 📄 persona.js                  # Detalle de persona
│   ├── 📄 favoritos.js / watchlist.js # Gestión de favoritos y watchlist
│   ├── 📄 buscar.js                   # Búsqueda
│   ├── 📄 cartelera.js                # Funciones de cartelera
│   ├── 📄 tendencias.js               # Carga de tendencias
│   ├── 📄 top250.js                   # Top 250
│   ├── 📄 minijuego.js                # Lógica del juego
│   ├── 📄 perfil.js                   # Funciones de perfil
│   ├── 📄 registro.js                 # Registro de usuarios
│   ├── 📄 pelirandom.js               # Botón "No sé qué ver"
│   ├── 📄 logout.js                   # Cierre de sesión
│   └── 📄 script.js                   # Funcionalidades principales
│
├── 📂 php/                            # Backend PHP (endpoints)
│   ├── 📄 conexion.php                # Conexión a BD (base de todas las peticiones)
│   ├── 📄 auth.php                    # Autenticación (login, registro, recuperación)
│   ├── 📄 logout.php                  # Cerrar sesión
│   ├── 📄 crear_bd.php                # Crear base de datos
│   ├── 📄 crear_tablas_perfil.php     # Tablas de usuarios/seguidores
│   ├── 📄 crear_tabla_reviews.php     # Tabla de reseñas
│   ├── 📄 crear_tablas_juego.php      # Tablas del mini juego
│   │
│   ├── 📄 guardar_pelicula.php        # Guardar película
│   ├── 📄 eliminar_pelicula.php       # Eliminar película
│   ├── 📄 obtener_peliculas.php       # Obtener todas las películas
│   ├── 📄 obtener_peliculas_usuario.php
│   ├── 📄 obtener_popular.php         # Películas populares
│   ├── 📄 obtener_top250.php          # Top 250 (proxy TMDb)
│   ├── 📄 pelicula_aleatoria.php      # Película aleatoria
│   │
│   ├── 📄 guardar_favoritos.php       # Guardar/quitar favoritos
│   ├── 📄 obtener_favoritos.php
│   ├── 📄 obtener_favoritos_usuario.php
│   ├── 📄 verificar_favoritos.php
│   ├── 📄 actualizar_favoritos.php
│   │
│   ├── 📄 guardar_watchlist.php       # Watchlist
│   ├── 📄 obtener_watchlist.php
│   ├── 📄 verificar_watchlist.php
│   │
│   ├── 📄 guardar_review.php          # Reseñas
│   ├── 📄 obtener_reviews.php
│   ├── 📄 verificar_tabla_reviews.php
│   │
│   ├── 📄 perfil.php                  # Datos de perfil
│   ├── 📄 actualizar_perfil.php       # Actualizar biografía
│   ├── 📄 subir_avatar.php            # Subir avatar (validación tipo/tamaño)
│   ├── 📄 verificar_tablas_perfil.php
│   │
│   ├── 📄 guardar_intento.php         # Mini juego: guardar intento
│   ├── 📄 obtener_ranking_usuario.php # Mini juego: ranking/estadísticas
│   │
│   ├── 📄 buscar_fotos_tmdb.php       # Fotos de TMDb
│   ├── 📄 buscar_sinopsis_tmdb.php    # Sinopsis de TMDb
│   ├── 📄 buscar_pelicula_por_tmdb.php
│   ├── 📄 buscar_trailer.php          # Trailers (YouTube Data API)
│   └── 📄 enviar_contacto.php         # Formulario de contacto (PHPMailer + Brevo)
│
├── 📄 .gitattributes
├── 📄 .gitignore
└── 📄 README.md
```

---

## 🚀 Funcionalidades Detalladas

### 🎬 Página Principal (index.php)
- Carruseles dinámicos con: 🔥 tendencias de la semana, ⭐ películas populares, 🏆 mejor valoradas y 🚀 próximos estrenos
- Botón **"No sé qué ver"** con modal interactivo (póster, título, año, valoración, sinopsis y opciones "Ver detalles" / "Otra película")
- Buscador global con autocompletado en tiempo real

### 📄 Página de Película (pelicula.html)
- Cabecera con póster, título, año, valoración IMDb y TMDb, duración, género y director
- Botones para añadir a colección, favoritos y watchlist
- Secciones:
  - ▶️ Trailer oficial (integrado de YouTube)
  - 📝 Sinopsis completa
  - 👥 Reparto clickeable (enlaces a perfiles de personas)
  - 📸 Galería de fotos
  - 🎬 Películas similares (carrusel)
  - 📺 Proveedores de streaming (Netflix, HBO, etc.)
  - 📊 Reseñas de usuarios con sistema de estrellas

### 👤 Perfil de Usuario (perfil.php)
- Avatar personalizable con subida de imágenes, preview instantáneo y validación de tamaño/formato
- Biografía editable en tiempo real (inline)
- Estadísticas personales: total de películas, favoritos, seguidores y siguiendo
- Pestañas: 📚 mis películas, ❤️ mis favoritas, 👥 seguidos/seguidores

### 🔐 Recuperación de Contraseña
- Flujo "¿Olvidaste tu clave?" → email con enlace de restablecimiento
- Token generado con `random_bytes()` y **caducidad de 1 hora**
- Envío de correo mediante PHPMailer + Brevo
- Formulario de cambio de contraseña con nuevo hash bcrypt

### 🎮 Mini Juego "Cine a Ciegas" (miniJuego.php)
- Se muestra solo la **sinopsis** de una película y el usuario debe adivinar el título
- Tolerancia a tildes, mayúsculas y palabras sueltas
- Sistema de puntuación (10 puntos por acierto) y **rachas** guardadas en base de datos
- Pistas disponibles: 📅 año, 🎬 género, 🔤 primera letra, 📊 popularidad
- Temporizador automático para la siguiente ronda y mensajes con porcentaje de coincidencia

### 🎭 Página de Persona (persona.html)
- Foto, nombre completo, fecha de nacimiento y edad, lugar de nacimiento y biografía
- Estadísticas: departamento conocido, total de películas y popularidad
- Películas destacadas con enlaces clickeables

### 🔍 Búsqueda Avanzada (buscar.php)
- Autocompletado en tiempo real con películas (póster, año, badge) y personas (foto, departamento)
- Filtros por género, año (desde/hasta) y puntuación mínima (7+, 8+, 9+)
- Resultados en grid con pósters y valoraciones
- Etiquetas de filtros activos con opción de quitar

### 📞 Página de Contacto (contacto.php)
- Información de contacto y redes sociales
- **Formulario funcional con PHPMailer + Brevo** (envío real de correo) y **protección honeypot** anti-spam
- Mapa integrado de Google Maps
- Mensajes de éxito/error al enviar

### ❤️ Favoritos (favoritos.php) y ⏰ Watchlist (watchlist.php)
- Grid de películas con póster, título, puntuación y comentario personal
- Contador automático y botón para quitar con animación de confirmación
- La watchlist muestra la fecha de añadido
- Mensaje de estado vacío con enlace a explorar

### 🏆 Top 250 (top250.php)
- Ranking de las mejores películas según TMDb
- Posición, póster, título, valoración, año, votos y descripción corta
- Paginación completa y estadísticas (total y rating medio)

### 📅 Cartelera (cartelera.php)
- Próximos estrenos en cines con tarjetas de póster y título
- Trailer al hacer clic en la imagen
- Información de fecha de estreno

---

## ⚖️ Páginas Legales
- **Política de privacidad** — datos recopilados, finalidad y derechos del usuario (RGPD)
- **Términos y condiciones** — condiciones de uso de la plataforma
- **Política de cookies**
- **FAQ** — preguntas frecuentes

---

## 📌 Notas
- El frontend está construido **sin frameworks** (JavaScript vanilla) de forma intencionada, para demostrar dominio del lenguaje y del DOM.
- El backend sigue una **arquitectura de endpoints independientes**: cada archivo PHP tiene una responsabilidad clara, lo que facilita el mantenimiento.
- Todas las consultas críticas utilizan **prepared statements** y las contraseñas se almacenan con **hash bcrypt**.