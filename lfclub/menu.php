<?php
require_once 'core/db/db_connect.php';

$is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if (!$is_ajax) {
    header("Location: index.php?p=menu");
    exit;
}

$scroll_offset_px = 130;
$ajuste_fino_px = 0;

$header_image_url = 'assets/banners/menubanner.png';
$page_title = '';
$menu_agrupado = [];
$all_familias_botones = [];

try {
    $query = "
    SELECT
        p.nombre AS producto_nombre,
        p.descripcion,
        p.precio,
        p.imagen_url,
        c.imagen_url AS categoria_imagen_url,
        f.nombre AS familia_nombre,
        c.nombre AS categoria_nombre,
        c.id AS categoria_id,
        CASE c.nombre
            WHEN 'COMIDAS' THEN 'food'
            WHEN 'BEBIDAS' THEN 'cold_drinks'
            WHEN 'DULCES' THEN 'hot_drinks'
            ELSE 'general'
        END AS categoria_css_class
    FROM (
        SELECT id, id_familia, nombre, descripcion, precio, imagen_url, stock, orden FROM comidas
        UNION ALL
        SELECT id, id_familia, nombre, descripcion, precio, imagen_url, stock, orden FROM bebidas
        UNION ALL
        SELECT id, id_familia, nombre, descripcion, precio, imagen_url, stock, orden FROM dulces
    ) AS p
    JOIN familias f ON p.id_familia = f.id
    JOIN categorias c ON f.id_categoria = c.id
    WHERE p.stock = 1 AND f.stock = 1 AND c.stock = 1
    ORDER BY c.orden ASC, f.orden ASC, p.nombre ASC
    ";
    $stmt = $pdo->query($query);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($productos as $producto) {
        $categoria = $producto['categoria_nombre'] ?? 'General';
        $familia = $producto['familia_nombre'] ?? 'Varios';
        if (!isset($menu_agrupado[$categoria])) {
            $menu_agrupado[$categoria] = ['familias' => [], 'css_class' => $producto['categoria_css_class']];
        }
        $menu_agrupado[$categoria]['familias'][$familia][] = $producto;
    }

    foreach ($menu_agrupado as $categoria_data) {
        $all_familias_botones = array_merge($all_familias_botones, array_keys($categoria_data['familias']));
    }
    $all_familias_botones = array_unique($all_familias_botones);
} catch (PDOException $e) {
    error_log("Error en menu.php: " . $e->getMessage());
}

$initial_family_css_theme = 'general';
if (!empty($menu_agrupado)) {
    $initial_family_css_theme = array_values($menu_agrupado)[0]['css_class'];
}

function slugify_simple($text)
{
    if (empty($text))
        return '';
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

$category_image_map = [];
foreach ($menu_agrupado as $categoria_data) {
    foreach ($categoria_data['familias'] as $fam => $prods) {
        if (!empty($prods)) {
            $p = reset($prods);
            if (!empty($p['categoria_imagen_url'])) {
                $category_image_map[$categoria_data['css_class']] = $p['categoria_imagen_url'];
            }
        }
    }
}

if (isset($category_image_map['food'])) {
    $header_image_url = $category_image_map['food'];
} elseif (isset($category_image_map[$initial_family_css_theme])) {
    $header_image_url = $category_image_map[$initial_family_css_theme];
}
?>

<div class="menu-fragment">
    <script src="https://unpkg.com/pinch-zoom-js@2.3.5/dist/pinch-zoom.umd.js"></script>

    <div class="menu-sticky-area">
        <div class="menu-header-wrapper">
            <header class="menu-page-header"
                style="background-image: url('<?php echo htmlspecialchars($header_image_url); ?>');">
                <a href="home.php" class="header-button">
                    <img src="assets/icons/back.png" alt="Atrás">
                </a>
                <h1 class="menu-page-title" style="flex-grow: 1; text-align: center;">
                    <?php echo htmlspecialchars($page_title); ?>
                </h1>
                <a href="carrito.php" class="header-button">
                    <img src="assets/icons/carrito.svg" alt="Carrito" class="cart-icon-white menu-cart-icon">
                </a>
            </header>
        </div>

        <div class="quick-nav-container" id="quick-nav-container"
            style="box-shadow: none !important; border-bottom: none !important;">
            <nav class="family-quick-nav" id="home-quick-nav">
                <?php foreach ($all_familias_botones as $familia_nombre): ?>
                    <?php $familia_anchor = 'familia-' . slugify_simple($familia_nombre); ?>
                    <a href="#<?php echo $familia_anchor; ?>" class="quick-nav-button"
                        data-family="<?php echo $familia_anchor; ?>"><?php echo htmlspecialchars($familia_nombre); ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="search-integrated-container" id="search-integrated-container">
                <input type="text" class="search-input" id="menu-search-input" placeholder="¿YA SABES QUE ELEGIR?">
                <button class="search-trigger" id="search-trigger-btn" aria-label="Buscar"></button>
            </div>
        </div>
    </div>

    <main class="product-list-container" id="menu-product-container">
        <?php foreach ($menu_agrupado as $categoria_nombre => $categoria_data): ?>
            <?php foreach ($categoria_data['familias'] as $familia_nombre => $productos): ?>
                <?php $familia_anchor = 'familia-' . slugify_simple($familia_nombre); ?>
                <div class="family-group" id="<?php echo $familia_anchor; ?>"
                    data-categoria="<?php echo htmlspecialchars($categoria_data['css_class']); ?>">
                    <h3 class="family-title observed-title"><?php echo htmlspecialchars($familia_nombre); ?></h3>
                    <?php foreach ($productos as $producto): ?>
                        <div class="menu-item" id="item-<?php echo slugify_simple($producto['producto_nombre']); ?>">
                            <div class="item-image-container">
                                <?php if (!empty($producto['imagen_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($producto['imagen_url']); ?>" alt="Producto">
                                <?php endif; ?>
                            </div>
                            <div class="item-content">
                                <h3><?php echo htmlspecialchars($producto['producto_nombre']); ?></h3>
                                <div class="item-footer">
                                    <button class="view-button"
                                        data-nombre="<?php echo htmlspecialchars($producto['producto_nombre']); ?>"
                                        data-descripcion="<?php echo htmlspecialchars($producto['descripcion'] ?? ''); ?>"
                                        data-imagen="<?php echo htmlspecialchars($producto['imagen_url']); ?>"
                                        data-precio="<?php echo number_format($producto['precio'], 1); ?>">Info</button>
                                    <span class="item-price"> $</span><?php echo number_format($producto['precio'], 1); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </main>

    <div id="product-modal-overlay" class="product-modal-overlay">
        <div class="product-modal-content">
            <button class="modal-close-btn">&times;</button>
            <div id="modal-image-container" class="modal-image-container"></div>
            <h2 id="modal-product-name" class="modal-product-name"></h2>
            <p id="modal-product-description" class="modal-product-description"></p>
            <div id="modal-product-price" class="modal-product-price"></div>
            <button id="modal-add-to-cart-btn" class="modal-add-to-cart-btn">Agregar al carrito</button>
        </div>
    </div>

    <script>
        window.initMenu = function (forceHash) {
            const ASSET_BASE = "../../lfclub/";
            const fix = (path) => {
                if (!path) return ASSET_BASE + 'assets/icons/default.png';
                if (path.startsWith('http') || path.startsWith('/') || path.startsWith('data:image')) return path;
                if (path.startsWith(ASSET_BASE)) return path;
                return path; // For lfclub, we just return the path directly, 'fix' shouldn't override local paths blindly, but wait, this is lfclub/menu.php not menus.
            };
            // --- AJUSTE FINO DE DESPLAZAMIENTO (Cámbialos aquí a tu gusto) ---
            const scrollConfig = {
                item: 0,      // Espacio arriba al buscar un producto (Negativo = Más aire)
                category: 0,   // Profundidad al ir a una categoría (Positivo = Sepulta el título)
                pill: 0        // Ajuste para la botonera interna del menú
            };

            const mainContainer = document.getElementById('menu-product-container');
            const searchContainer = document.getElementById('search-integrated-container');
            const searchInput = document.getElementById('menu-search-input');
            const searchTrigger = document.getElementById('search-trigger-btn');
            const header = document.querySelector('.menu-page-header');
            const observedElements = document.querySelectorAll('.family-group');

            let isScrollingByClick = false;
            let observer = null;

            // --- Calculadora Absoluta de Layout ---
            function getAbsoluteOffsetTop(element, container) {
                let offsetTop = 0;
                let currentElement = element;
                while (currentElement && currentElement !== container && currentElement !== document.body) {
                    offsetTop += currentElement.offsetTop;
                    currentElement = currentElement.offsetParent;
                }
                return offsetTop;
            }

            // --- EL MISIL TELEDIRIGIDO V3: A prueba de Compositor CSS ---
            function robustScrollTo(target, offset) {
                isScrollingByClick = true;
                if (typeof calibrateLayout === 'function') calibrateLayout();

                // 1. Calculamos la meta inicial y disparamos
                let targetPos = getAbsoluteOffsetTop(target, mainContainer) + offset;

                // Retraso de 1 frame para evitar que el navegador ignore el smooth al inyectar el DOM
                setTimeout(() => {
                    mainContainer.scrollTo({ top: targetPos, behavior: 'smooth' });

                    // 2. Vigilante Activo: Inspecciona la coordenada cada 100ms por 1.5 segundos
                    let ticks = 0;
                    const watcher = setInterval(() => {
                        ticks++;

                        const currentIdealPos = getAbsoluteOffsetTop(target, mainContainer) + offset;

                        // Condición de disparo: Si la distancia cambió > 10px, O por seguridad en los primeros 3 ticks
                        if (Math.abs(targetPos - currentIdealPos) > 10 || ticks <= 3) {
                            targetPos = currentIdealPos;

                            // En los primeros ticks forzamos el smooth por si el Compositor ignoró el primero.
                            // Si es un cambio más tarde por carga asíncrona, aplicamos instant.
                            const behavior = (ticks <= 3 && Math.abs(targetPos - currentIdealPos) < 50) ? 'smooth' : 'instant';
                            mainContainer.scrollTo({ top: targetPos, behavior: behavior });
                        }

                        if (ticks > 15) {
                            clearInterval(watcher);
                            setTimeout(() => { isScrollingByClick = false; }, 200);
                        }
                    }, 100);
                }, 50); // Mínimo respiro para que el engine CSS prepare la capa de scroll
            };

            // --- Manejo de Navegación por Hash (Búsqueda Home -> Item) ---
            function handleInitialHash(providedHash) {
                const rawHash = providedHash || window.location.hash;
                if (!rawHash) return;

                // Extraemos el ID limpio, a prueba de URLs extrañas
                const safeId = decodeURIComponent(rawHash.replace('#', ''));

                let attempts = 0;
                const pollForElement = setInterval(() => {
                    // getElementById es indestructible frente a caracteres especiales
                    let target = document.getElementById(safeId);

                    if (target && mainContainer) {
                        clearInterval(pollForElement);

                        if (safeId.startsWith('familia-')) {
                            // CORRECCIÓN: La clase correcta es .menu-item, no .product-item
                            const firstProduct = target.querySelector('.menu-item');
                            if (firstProduct) target = firstProduct;
                        }

                        if (safeId.startsWith('item-')) {
                            target.classList.add('search-highlight');
                        }

                        // Recalibración usando el objeto de configuración
                        const offset = safeId.startsWith('item-') ? scrollConfig.item : scrollConfig.category;
                        robustScrollTo(target, offset);

                        // --- SINCRONIZACIÓN DE CATEGORÍA (Novedad) ---
                        // Buscamos la familia a la que pertenece el producto para activar su 'pill'
                        const parentFamily = target.closest('.family-group');
                        if (parentFamily && typeof updateActiveNavButton === 'function') {
                            updateActiveNavButton(parentFamily.id);
                        }

                    } else if (attempts >= 40) { // Timeout de 2 segundos
                        clearInterval(pollForElement);
                    }
                    attempts++;
                }, 50);
            }

            handleInitialHash(forceHash);

            // --- Lógica de Búsqueda Integrada ---
            function toggleSearch(active) {
                if (!searchContainer) return;
                const parent = searchContainer.parentElement;
                parent.classList.toggle('active', active);
                if (active) {
                    searchInput.focus();
                } else {
                    searchInput.value = '';
                    searchInput.dispatchEvent(new Event('input'));
                }
            }

            searchTrigger?.addEventListener('click', () => {
                const parent = searchContainer.parentElement;
                const isActive = parent.classList.contains('active');
                toggleSearch(!isActive);
            });

            function calibrateLayout() {
                if (!mainContainer) return;
                const stickyArea = document.querySelector('.menu-sticky-area');
                const totalSticky = stickyArea ? stickyArea.offsetHeight : 140;

                const footerHeight = document.querySelector('.app-footer')?.offsetHeight || 0;
                const containerHeight = window.innerHeight - totalSticky - footerHeight;

                mainContainer.style.height = containerHeight + "px";

                const lastFamily = document.querySelector('.family-group:last-child');
                if (lastFamily) {
                    const lastFamilyHeight = lastFamily.offsetHeight;
                    const paddingNeeded = Math.max(0, containerHeight - lastFamilyHeight + 20);
                    mainContainer.style.paddingBottom = paddingNeeded + "px";
                } else {
                    mainContainer.style.paddingBottom = (containerHeight) + "px";
                }
                return totalSticky;
            }

            setTimeout(calibrateLayout, 100);
            window.addEventListener('resize', calibrateLayout);

            mainContainer.addEventListener('scroll', () => {
                if (mainContainer.scrollTop === 0) {
                    const img = categoryImageMap['food'] || defaultHeaderImage;
                    if (header) header.style.backgroundImage = `url("${img}")`;
                }
            });

            function updateActiveNavButton(familyId) {
                const navContainer = document.getElementById('home-quick-nav');
                if (!navContainer) return;
                navContainer.querySelectorAll('.quick-nav-button').forEach(btn => btn.classList.remove('active'));
                const activeBtn = navContainer.querySelector(`a[data-family="${familyId}"]`);
                if (activeBtn) {
                    activeBtn.classList.add('active');
                    const navRect = navContainer.getBoundingClientRect();
                    const btnRect = activeBtn.getBoundingClientRect();
                    const idealScrollLeft = navContainer.scrollLeft + (btnRect.left - navRect.left) - (navRect.width / 2) + (btnRect.width / 2);
                    const maxScrollLeft = navContainer.scrollWidth - navContainer.clientWidth;
                    const targetScrollLeft = Math.max(0, Math.min(idealScrollLeft, maxScrollLeft));
                    navContainer.scrollTo({ left: targetScrollLeft, behavior: 'smooth' });
                }
            }

            // --- Clicks en la Botonera Rápida (Submenú) ---
            document.querySelectorAll('#home-quick-nav a').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault(); e.stopPropagation();

                    const familyId = this.getAttribute('data-family');
                    // Limpieza del ID por seguridad
                    const safeId = familyId.replace('#', '');
                    let target = document.getElementById(safeId);

                    if (target && mainContainer) {
                        updateActiveNavButton(safeId);

                        // Si es una familia, apuntamos al primer producto para esconder el título redundante
                        // CORRECCIÓN: La clase correcta es .menu-item, no .product-item
                        const firstProduct = target.querySelector('.menu-item');
                        const finalTarget = firstProduct || target;
                        // Usamos el ajuste fino de la configuración
                        const offset = firstProduct ? scrollConfig.pill : 55;

                        robustScrollTo(finalTarget, offset);
                    }
                });
            });

            const categoryImageMap = <?php echo json_encode($category_image_map); ?>;
            const defaultHeaderImage = '<?php echo htmlspecialchars($header_image_url); ?>';

            const handleIntersection = (entries) => {
                if (isScrollingByClick) return;
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const fg = entry.target;
                        const familyId = fg.id;
                        updateActiveNavButton(familyId);
                        const img = categoryImageMap[fg.dataset.categoria] || defaultHeaderImage;
                        if (header) header.style.backgroundImage = `url("${img}")`;
                    }
                });
            };
            observer = new IntersectionObserver(handleIntersection, {
                root: mainContainer,
                rootMargin: '-1px 0px -99% 0px',
                threshold: 0
            });
            observedElements.forEach(el => observer.observe(el));

            // --- Lógica del Modal ---
            const modal = document.getElementById('product-modal-overlay');
            const imgCont = document.getElementById('modal-image-container');
            document.querySelectorAll('.view-button').forEach(btn => {
                btn.addEventListener('click', () => {
                    const d = btn.dataset;
                    document.getElementById('modal-product-name').textContent = d.nombre;
                    document.getElementById('modal-product-description').textContent = d.descripcion;
                    document.getElementById('modal-product-price').textContent = d.precio ? `$ ${d.precio}` : '';
                    imgCont.innerHTML = '';

                    // 1. Mostrar la modal PRIMERO para que el navegador asigne dimensiones físicas (evita alto 0px en PinchZoom)
                    modal.style.display = 'flex';

                    if (d.imagen && d.imagen.trim() !== '') {
                        const newImage = document.createElement('img');
                        newImage.className = 'modal-product-image';
                        newImage.src = d.imagen;
                        newImage.alt = d.nombre;
                        newImage.style.display = 'block';
                        imgCont.appendChild(newImage);

                        const initPZ = () => {
                            const PZConstructor = (typeof PinchZoom !== 'undefined' && PinchZoom.default) ? PinchZoom.default : (typeof PinchZoom !== 'undefined' ? PinchZoom : null);
                            if (PZConstructor) new PZConstructor(newImage, { minZoom: 1, maxZoom: 4, zoomOutFactor: 1.3 });
                        };

                        // 2. Inicializar PinchZoom asegurando que la imagen está cargada y visible
                        if (newImage.complete) {
                            requestAnimationFrame(initPZ);
                        } else {
                            newImage.onload = () => requestAnimationFrame(initPZ);
                        }
                    }

                    // 3. Activar animación de entrada
                    requestAnimationFrame(() => modal.classList.add('visible'));
                    document.body.style.overflow = 'hidden';
                });
            });
            modal.querySelector('.modal-close-btn').addEventListener('click', () => {
                modal.classList.remove('visible');
                setTimeout(() => { modal.style.display = 'none'; document.body.style.overflow = ''; }, 400);
            });
        };
    </script>
</div>