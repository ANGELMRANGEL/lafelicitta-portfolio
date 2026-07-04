<?php
require_once 'core/db/db_connect.php';

$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Obtener datos iniciales
$p = $_GET['p'] ?? 'home';
$initial_path = $p . '.php';

if ($is_ajax) {
    // Si es AJAX, servimos directamente el fragmento solicitado
    if (file_exists($initial_path)) {
        include $initial_path;
        exit;
    } else {
        http_response_code(404);
        echo "Página no encontrada";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- SEO Metadata -->
    <title>LF Club</title>
    <link rel="shortcut icon" href="lfclub-ico.jpg?v=<?php echo time(); ?>" type="image/jpeg">
    <link rel="icon" href="lfclub-ico.jpg?v=<?php echo time(); ?>" type="image/jpeg">
    <link rel="apple-touch-icon" href="lfclub-ico.jpg?v=<?php echo time(); ?>">
    <meta name="description" content="Conoce nuestro Club">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="LF Club">
    <meta property="og:description" content="Conoce nuestro Club">
    <meta property="og:image" content="https://lafelicitta.com/lfclub/assets/lfclubmini.png">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="LF Club">
    <meta name="twitter:description" content="Conoce nuestro Club">
    <meta name="twitter:image" content="https://lafelicitta.com/lfclub/assets/lfclubmini.png">

    <!-- Shared Fonts and CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@200..700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Jersey+10&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <link rel="stylesheet" href="core/css/main.css">
    <link rel="stylesheet" href="core/css/menu.css">

    <!-- Standardized Slugify for JS -->
    <script>
        window.slugify = function (text) {
            return text.toString().toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        };
    </script>

    <!-- PinchZoom Library (Mainly for Menu) -->
    <script src="https://unpkg.com/pinch-zoom-js@2.3.5/dist/pinch-zoom.umd.js"></script>
    <!-- Swiper Library -->
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>

    <style>
        body,
        button,
        input,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        span,
        a,
        p {
            font-family: 'Oswald', sans-serif;
        }

        #app-viewport {
            transition: opacity 0.3s ease-in-out;
            overflow-y: auto;
            /* Asegurar que siempre sea el contenedor de scroll capital */
            height: 100vh;
        }

        #app-viewport.loading {
            opacity: 0.5;
            /* Eliminamos pointer-events: none para que nunca se bloquee el scroll */
        }

        .app-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 0px 10px 15px 10px;
            /* background-color: #f9f0c9; */
            color: #34362b;
            font-family: "Jersey 10", sans-serif;
            font-size: 14px;
            width: 100%;
            box-sizing: border-box;
            z-index: 999;
        }

        .spotify-container {
            width: 96%;
            margin-top: 0px;
            margin-bottom: -28px;
            z-index: 1;
            display: flex;
            justify-content: center;
        }

        .footer-credits {
            position: relative;
            z-index: 10;
        }

        #app-viewport {
            padding-bottom: 0px;
            /* Espacio para el footer sticky */
            transition: opacity 0.3s ease-in-out;
        }
    </style>
</head>

<body class="home-page">

    <div id="app-viewport">
        <!-- Content will be loaded here -->
    </div>

    <footer class="app-footer">
        <div class="spotify-container">
            <iframe data-testid="embed-iframe" style="border-radius:0px;"
                src="https://open.spotify.com/embed/playlist/0ijLYTlePgAgeZt9PfXcfs?utm_source=generator" width="100%"
                height="115" frameBorder="0" allowfullscreen=""
                allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"
                loading="lazy"></iframe>
        </div>
        <div class="footer-credits">LF CLUB BY AMWEB&copy;</div>
    </footer>

    <!-- App Router Script -->
    <script src="core/js/app_router.js"></script>

</body>

</html>