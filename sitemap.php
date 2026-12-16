<?php
// Mapa del sitio para Google (envíalo en Google Search Console: https://tudominio/sitemap.php)
require_once __DIR__ . '/php/config.php';
header('Content-Type: application/xml; charset=utf-8');

$paginas = [
    'html/index.php'                  => '1.0',
    'html/cartelera.php'              => '0.8',
    'html/top250.php'                 => '0.8',
    'html/tendencias.php?tipo=trending' => '0.7',
    'html/tendencias.php?tipo=popular'  => '0.7',
    'html/reto.php'                   => '0.9',
    'html/ligas.php'                  => '0.7',
    'html/grupo.php'                  => '0.9',
    'html/cadena.php'                 => '0.9',
    'html/importar.php'               => '0.6',
    'html/miniJuego.php'              => '0.5',
    'html/registro.html'              => '0.5',
    'html/contacto.php'               => '0.4',
    'html/faq.php'                    => '0.4',
    'html/terminos-y-condiciones.php' => '0.2',
    'html/politica-privacidad.php'    => '0.2',
    'html/cookies.php'                => '0.2',
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($paginas as $ruta => $prioridad) {
    $url = htmlspecialchars(rtrim(APP_URL, '/') . '/' . $ruta, ENT_XML1, 'UTF-8');
    echo "  <url><loc>{$url}</loc><priority>{$prioridad}</priority></url>\n";
}
echo '</urlset>';
