<?php
require_once 'core/db/db_connect.php';

$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if (!$is_ajax) {
    header("Location: index.php?p=home");
    exit;
}

// --- Banners ---
$banners = [];
try {
    $banners_query = $pdo->query("SELECT imagen_url FROM banners WHERE activo = 1 ORDER BY orden ASC, id ASC");
    $banners = $banners_query->fetchAll(PDO::FETCH_ASSOC);
    $num_banners_reales = count($banners); // Guardamos el número real para los puntos de paginación

    // ROOT FIX: Si hay pocos banners, duplicamos el array para que el "loop" de Swiper sea estable matemáticamente
    if ($num_banners_reales > 0 && $num_banners_reales < 6) {
        $banners = array_merge($banners, $banners);
        if (count($banners) < 6) {
            $banners = array_merge($banners, $banners);
        }
    }
} catch (PDOException $e) {
    error_log("Error al obtener banners de la base de datos: " . $e->getMessage());
    $banners = [];
}

// --- Obtener los IDs de las familias que tienen al menos un producto en stock ---
$familias_con_productos_ids = [];
try {
    $familias_con_productos_query = $pdo->query("
        (SELECT DISTINCT id_familia FROM comidas WHERE stock = 1)
        UNION
        (SELECT DISTINCT id_familia FROM bebidas WHERE stock = 1)
        UNION
        (SELECT DISTINCT id_familia FROM dulces WHERE stock = 1)
    ");
    $familias_con_productos_ids = $familias_con_productos_query->fetchAll(PDO::FETCH_COLUMN, 0);
} catch (PDOException $e) {
    error_log("Error al obtener familias con productos: " . $e->getMessage());
}

// --- Obtener datos de las familias
$all_familias_botones = [];
$familias_por_categoria = [];

try {
    $familias_query = $pdo->query("
        SELECT
            f.id AS id_familia,
            c.nombre AS nombre_categoria,
            f.nombre AS nombre_familia,
            f.icono_url AS imagen_url,
            f.link_url,
            f.orden
        FROM familias f
        JOIN categorias c ON f.id_categoria = c.id
        WHERE f.stock = 1 AND f.icono_url IS NOT NULL
        ORDER BY c.orden ASC, f.orden ASC
    ");
    $all_familias_botones = $familias_query->fetchAll(PDO::FETCH_ASSOC);

    foreach ($all_familias_botones as $boton) {
        $categoria_nombre = $boton['nombre_categoria'];
        $boton['familia_texto'] = $boton['nombre_familia'];
        $familias_por_categoria[$categoria_nombre][] = $boton;
    }
} catch (PDOException $e) {
    error_log("Error al obtener datos de la tabla familias: " . $e->getMessage());
}

$quick_nav_botones = $all_familias_botones;
$titulos_categorias = array_keys($familias_por_categoria);
$numero_de_categorias = count($familias_por_categoria);

$all_products_for_search = [];
try {
    $products_query = $pdo->query("
        SELECT
            p.nombre AS producto_nombre,
            p.descripcion,
            p.precio,
            p.imagen_url,
            f.nombre AS familia_nombre,
            c.nombre AS categoria_nombre,
            CASE c.nombre
                WHEN 'COMIDAS' THEN 'food'
                WHEN 'BEBIDAS' THEN 'cold_drinks'
                WHEN 'DULCES' THEN 'hot_drinks'
                ELSE 'general'
            END AS categoria_css_class
        FROM (
            SELECT id, id_familia, nombre, descripcion, precio, imagen_url, stock FROM comidas
            UNION ALL
            SELECT id, id_familia, nombre, descripcion, precio, imagen_url, stock FROM bebidas
            UNION ALL
            SELECT id, id_familia, nombre, descripcion, precio, imagen_url, stock FROM dulces
        ) AS p
        JOIN familias f ON p.id_familia = f.id
        JOIN categorias c ON f.id_categoria = c.id
        WHERE p.stock = 1 AND f.stock = 1 AND c.stock = 1
        ORDER BY c.orden ASC, f.orden ASC, p.nombre ASC
    ");
    $all_products_for_search = $products_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener productos para búsqueda: " . $e->getMessage());
}

// Función slugify para PHP
function slugify_simple($text)
{
    if (empty($text))
        return '';
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}
?>
<!-- START CONTENT -->
<main class="home-page-content">
    <style>
        .banner-swiper {
            width: 100%;
        }

        .banner-swiper .swiper-slide {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        .banner-swiper .swiper-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        .banner-header {
            width: 100%;
        }

        .master-banner {
            margin: 5px auto 0px auto;
            width: 90%;
            overflow: hidden;
            border-radius: 15px;
        }
    </style>

    <div class="home-sticky-area">
        <header class="app-header">
            <a href="index.php" class="header-logo-left">
                <img src="assets/logos/lafelicittaclub.png" alt="La Felicittà Club">
            </a>
            <a href="carrito.php" class="cart-access-club">
                <img src="assets/icons/carrito.svg" alt="Carrito" class="cart-icon-brown home-cart-icon">
            </a>
        </header>

        <div class="master-banner">
            <header class="banner-header">
                <div class="swiper swiper-container banner-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($banners as $banner): ?>
                            <div class="swiper-slide">
                                <img src="<?php echo htmlspecialchars($banner['imagen_url']); ?>" alt="Banner">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-pagination"></div>
                </div>
            </header>
        </div>

        <div class="home-search-bar" id="home-search-bar">
            <div class="search-input-wrapper">
                <input type="text" class="home-search-input" id="home-search-input" placeholder="¿YA SABES QUE ELEGIR?">
                <div class="search-icon-decorative"></div>
            </div>
        </div>
    </div>

    <main class="home-main-container">


        <div class="button-carousels-area">
            <!-- Contenedor para Resultados de Búsqueda -->
            <section id="search-section" style="display: none;">
                <div id="search-results-wrapper">
                    <!-- Los resultados se inyectarán aquí como una lista vertical -->
                </div>
            </section>
            <div id="categories-area">
                <?php foreach ($familias_por_categoria as $categoria_nombre => $botones_familia):
                    $isActive = (strtoupper(trim($categoria_nombre)) === 'COMIDAS');
                    ?>
                    <section
                        class="category-accordion <?php echo $isActive ? 'active' : ''; ?> accordion-<?php echo slugify_simple($categoria_nombre); ?>">
                        <div class="accordion-header" onclick="window.toggleAccordion(this)">
                            <h2 class="category-carousel-title"><?php echo htmlspecialchars($categoria_nombre); ?></h2>
                            <div class="accordion-toggle-btn">
                                <img src="assets/botondesplegar.png" alt="Desplegar" class="icon-deploy">
                                <img src="assets/botonasterisco.png" alt="Colapsar" class="icon-asterisk">
                            </div>
                        </div>
                        <div class="accordion-content-wrapper">
                            <div class="accordion-inner">
                                <div class="swiper-container buttons-swiper">
                                    <div class="swiper-wrapper">
                                        <?php foreach ($botones_familia as $boton):
                                            if (in_array($boton['id_familia'], $familias_con_productos_ids) || !empty($boton['link_url'])):
                                                $familia_clean_name = $boton['nombre_familia'] ?? $boton['familia_texto'];
                                                $link_href = (!empty($boton['link_url'])) ? $boton['link_url'] : 'menu.php#familia-' . slugify_simple($familia_clean_name);
                                                // Si el link tiene contenido y no empieza por protocolo, slash o ancla, asumimos que es un dominio externo y añadimos https://
                                                if (!empty($boton['link_url']) && !preg_match('/^(https?:\/\/|\/|#)/i', $link_href)) {
                                                    $link_href = 'https://' . $link_href;
                                                }
                                                // Bandera para enlaces externos u otros sub-sitios para evitar que el AJAX intente cargarlos internamente
                                                $isCrossApp = (!empty($boton['link_url']) && (strpos($link_href, 'lunchclub') !== false || strpos($link_href, 'pizzaon') !== false || strpos($link_href, 'lafelicitta.com') !== false));
                                                ?>
                                                <div class="swiper-slide slide-<?php echo slugify_simple($categoria_nombre); ?>">
                                                    <a href="<?php echo $link_href; ?>" class="family-button-item <?php echo $isCrossApp ? 'no-ajax' : ''; ?>">
                                                        <div
                                                            class="button-icon icon-<?php echo slugify_simple($categoria_nombre); ?>">
                                                            <img src="<?php echo htmlspecialchars($boton['imagen_url'] ?? 'assets/icons/default.png'); ?>"
                                                                alt="<?php echo htmlspecialchars($familia_clean_name); ?>">
                                                        </div>
                                                    </a>
                                                    <span class="family-name"><?php
                                                    $display_name = htmlspecialchars($familia_clean_name);
                                                    if (strpos($familia_clean_name, ' ') !== false) {
                                                        $display_name = preg_replace('/\s+/', '<br>', $display_name, 1);
                                                    }
                                                    echo $display_name;
                                                    ?></span>
                                                </div>
                                            <?php endif; endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                    <?php $isFirst = false; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <script>


        window.calibrateHomeLayout = function () {
            const categoriesArea = document.getElementById('categories-area');
            if (!categoriesArea || categoriesArea.style.display === 'none') return;

            const appFooter = document.querySelector('.app-footer');
            // Volvemos a la medida precisa sin buffer por petición del usuario
            const footerHeight = appFooter ? Math.ceil(appFooter.getBoundingClientRect().height) : 132;

            categoriesArea.style.paddingBottom = footerHeight + "px";
            window.lastFooterHeight = footerHeight;
        };

        window.initHome = function () {
            console.log('Initializing Home Fragment...');
            const ALL_PRODUCTS = <?php echo json_encode($all_products_for_search); ?>;

            const realBannerCount = <?php echo $num_banners_reales; ?>;

            new Swiper('.banner-swiper', {
                loop: true,
                centeredSlides: true,
                slidesPerView: 1.11,
                spaceBetween: 0,
                roundLengths: true,
                watchSlidesProgress: true,
                autoplay: {
                    delay: 4000,
                    disableOnInteraction: false
                },
                pagination: {
                    el: '.swiper-pagination',
                    clickable: true,
                    renderBullet: function (index, className) {
                        // Solo dibujamos los puntos para los banners originales
                        if (index < realBannerCount) {
                            return '<span class="' + className + '"></span>';
                        }
                        return ''; // No dibujamos nada para los duplicados
                    }
                },
                on: {
                    slideChange: function () {
                        // Sincronizamos los puntos: cuando estamos en un duplicado, 
                        // iluminamos el punto original correspondiente
                        const activeIndex = this.realIndex % realBannerCount;
                        const bullets = document.querySelectorAll('.banner-swiper .swiper-pagination-bullet');
                        bullets.forEach((bullet, idx) => {
                            if (idx === activeIndex) {
                                bullet.classList.add('swiper-pagination-bullet-active');
                            } else {
                                bullet.classList.remove('swiper-pagination-bullet-active');
                            }
                        });
                    }
                }
            });
            document.querySelectorAll('.buttons-swiper').forEach(s => new Swiper(s, { slidesPerView: 'auto', spaceBetween: 0 }));

            // Calibrar al inicio
            setTimeout(window.calibrateHomeLayout, 100);
            window.addEventListener('resize', window.calibrateHomeLayout);

            // --- Interaction Logic ---
            const viewport = document.getElementById('app-viewport');
            const qNav = document.getElementById('home-search-bar');
            const input = document.getElementById('home-search-input');

            // --- Pre-Apertura de Acordeones por Defecto ---
            document.querySelectorAll('.category-accordion.active').forEach(accordion => {
                const content = accordion.querySelector('.accordion-content-wrapper');
                const inner = accordion.querySelector('.accordion-inner');
                if (content && inner) {
                    content.style.transition = "none";
                    content.style.height = "auto"; // Se abrira naturalmente
                    
                    // Inicializamos su rastreador de tamaño para carga de imágenes o rotaciones
                    if (!window.lfclubAccordionObserver) {
                        window.lfclubAccordionObserver = new ResizeObserver(entries => {
                            for(let entry of entries) {
                                const currInner = entry.target;
                                const currContent = currInner.closest('.accordion-content-wrapper');
                                const currAccordion = currInner.closest('.category-accordion');
                                if (currContent && currAccordion && currAccordion.classList.contains('active')) {
                                    currContent.style.height = currInner.scrollHeight + "px";
                                }
                            }
                        });
                    }
                    window.lfclubAccordionObserver.observe(inner);
                }
            });

            window.toggleAccordion = function (header) {
                const accordion = header.closest('.category-accordion');
                const v = document.getElementById('app-viewport');
                if (!accordion || !v) return;

                const isOpening = !accordion.classList.contains('active');

                // Procesar Cierre
                if (!isOpening) {
                    accordion.classList.remove('active');
                    const content = accordion.querySelector('.accordion-content-wrapper');
                    if (content) content.style.height = "0px";
                    return;
                }

                // Procesar Apertura
                accordion.classList.add('active');
                const content = accordion.querySelector('.accordion-content-wrapper');
                
                if (content) {
                    const inner = accordion.querySelector('.accordion-inner');
                    
                    // Medimos limpiamente y abrimos con transición
                    content.style.transition = "none";
                    content.style.height = "auto";
                    const targetHeight = inner.scrollHeight;
                    content.style.height = "0px";
                    
                    requestAnimationFrame(() => {
                        content.style.transition = "height 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275)";
                        content.style.height = targetHeight + "px";
                        
                        // RESIZE OBSERVER PARA LFCLUB
                        if (!window.lfclubAccordionObserver) {
                            window.lfclubAccordionObserver = new ResizeObserver(entries => {
                                for(let entry of entries) {
                                    const currInner = entry.target;
                                    const currContent = currInner.closest('.accordion-content-wrapper');
                                    const currAccordion = currInner.closest('.category-accordion');
                                    if (currContent && currAccordion && currAccordion.classList.contains('active')) {
                                        currContent.style.height = currInner.scrollHeight + "px";
                                    }
                                }
                            });
                        }
                        if (inner) window.lfclubAccordionObserver.observe(inner);
                    });

                    // Scroll natural sin hacks de padding matemático
                    setTimeout(() => {
                        accordion.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 100);
                }
            };

            input?.addEventListener('input', function () {
                const term = this.value.toLowerCase().trim();
                const categoriesArea = document.getElementById('categories-area');
                const sect = document.getElementById('search-section');
                const wrap = document.getElementById('search-results-wrapper');
                if (term.length > 0) {
                    if (categoriesArea) categoriesArea.style.display = 'none';
                    sect.style.display = 'block';
                    sect.classList.add('fade-in');
                    const matches = ALL_PRODUCTS.filter(p =>
                        p.producto_nombre.toLowerCase().includes(term) ||
                        p.familia_nombre.toLowerCase().includes(term) ||
                        p.categoria_nombre.toLowerCase().includes(term) ||
                        (p.descripcion && p.descripcion.toLowerCase().includes(term))
                    );
                    if (matches.length === 0) {
                        wrap.innerHTML = '<p style="text-align:center; padding:40px; opacity:0.5;">Nada encontrado.</p>';
                        return;
                    }

                    wrap.innerHTML = matches.map(p => `
                    <a href="menu.php#item-${window.slugify(p.producto_nombre)}" class="search-item-row">
                        <div class="search-item-icon">
                            <img src="${p.imagen_url || 'assets/icons/default.png'}" alt="${p.producto_nombre}">
                        </div>
                        <div class="search-item-info">
                            <span class="search-item-name">${p.producto_nombre}</span>
                            <span class="search-item-category">${p.categoria_nombre}</span>
                        </div>
                    </a>`).join('');

                    // Ya no inicializamos Swiper aquí, los resultados fluyen verticalmente
                } else {
                    if (categoriesArea) {
                        categoriesArea.style.display = 'block';
                        window.calibrateHomeLayout();
                    }
                    if (categoriesArea) categoriesArea.classList.add('fade-in');
                    sect.style.display = 'none';
                    wrap.innerHTML = '';
                }
            });
        };
    </script>
</main>
<!-- END CONTENT -->