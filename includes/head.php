<!-- includes/head.php -->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MOVIES DB - Tu base de datos de películas</title>
<meta name="description" content="Descubre películas, guarda tus favoritas, crea tu lista de pendientes, escribe reseñas y sigue a otros cinéfilos. Gratis y en español.">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/styles.css">
<link rel="stylesheet" href="../css/modoOscuro.css">
<link rel="stylesheet" href="../css/mejoras.css">
<link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">
<meta name="theme-color" content="#0f0f0f">
<meta property="og:type" content="website">
<meta property="og:site_name" content="MOVIES DB">
<meta property="og:title" content="MOVIES DB - Tu base de datos de películas">
<meta property="og:description" content="Descubre películas, guarda tus favoritas, escribe reseñas y sigue a otros cinéfilos.">
<meta property="og:locale" content="es_ES">

<style>
    .nav-menu {
        display: flex !important;
        flex-wrap: wrap;
        list-style: none;
        margin: 0;
        padding: 10px;
        gap: 15px;
        justify-content: center;
    }

    .nav-link {
        text-decoration: none;
        white-space: nowrap;
    }

    .header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    /* Prevenir parpadeo del modo oscuro */
    body {
        background-color: #0f0f0f;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    body.light-mode {
        background-color: #f5f5f5;
    }
</style>


<script src="../js/modoOscuroClaro.js"></script>
