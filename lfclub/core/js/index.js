document.addEventListener('DOMContentLoaded', async function () {
    const productListContainer = document.querySelector('.product-list-container');
    const quickNavContainer = document.querySelector('.family-quick-nav');
    const swiperWrapper = document.querySelector('.swiper-wrapper');

    // Colores temáticos por categoría (sincronizado con menu.js)
    const themeColors = { 
        food: '#f3ca3e',        // Amarillo
        cold_drinks: '#0094fe', // Azul
        hot_drinks: '#ac2925',  // Rojo
        default: '#ccc' 
    };

    // 1. Inicializar Swiper
    let swiper = new Swiper('.swiper-container', {
        initialSlide: 1, // Empezar en la botonera de categorías
        direction: 'horizontal',
        loop: false,
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
    });

    // --- NUEVO: Lógica para visibilidad de UI (Paginación y botones de header) ---
    const headerMenuTitle = document.getElementById('headerMenuTitle');
    const swiperContainer = document.querySelector('.swiper-container');

    function updateUIVisibility(swiperInstance) {
        if (swiperInstance.activeIndex === 0) {
            // En el slide 0 (lista de productos)
            swiperContainer.classList.add('hide-pagination');
            if(headerMenuTitle) headerMenuTitle.style.display = 'block';
        } else {
            // En cualquier otro slide
            swiperContainer.classList.remove('hide-pagination');
            if(headerMenuTitle) headerMenuTitle.style.display = 'none';
            // Restaura el tema por defecto (amarillo) al salir del slide de productos
            document.body.dataset.theme = 'food';
        }
    }

    // Ejecutar al inicio
    updateUIVisibility(swiper);
    // Establecer tema inicial
    if (swiper.activeIndex !== 0) {
        document.body.dataset.theme = 'food'; // Tema por defecto para el index
    }
    
    // Ejecutar en cada cambio de slide
    swiper.on('slideChange', function () {
        updateUIVisibility(this);
    });

    // 2. Cargar datos desde la variable global inyectada por PHP
    try {
        const { items, promociones } = window.APP_DATA || { items: [], promociones: [] };

        if (!items || items.length === 0) {
            if(productListContainer) productListContainer.innerHTML = '<p style="text-align:center; padding:20px; color:#888;">No hay productos para mostrar.</p>';
        } else {
            renderAllProducts(items);
        }
        
        renderPromociones(promociones);
        swiper.update();

    } catch (error) {
        console.error("Error al procesar los datos:", error);
        if(productListContainer) productListContainer.innerHTML = `<p style="color: red;">Ocurrió un error al cargar el menú.</p>`;
    }

    // --- NUEVO: Lógica de botones del header y modal ---
    const homeBtn = document.getElementById('homeButton');
    if(homeBtn) homeBtn.addEventListener('click', () => swiper.slideTo(1));
    
    const modal = document.getElementById('productDetailModal');
    const closeBtn = document.getElementById('closeModalButton');
    
    if(closeBtn) closeBtn.addEventListener('click', () => modal.style.display = 'none');
    if(modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    // --- NUEVO: Lógica para hacer el quick-nav arrastrable con el ratón ---
    if (quickNavContainer) {
        const slider = quickNavContainer;
        let isDown = false;
        let startX;
        let scrollLeft;

        slider.addEventListener('mousedown', (e) => {
            isDown = true;
            slider.style.cursor = 'grabbing';
            startX = e.pageX - slider.offsetLeft;
            scrollLeft = slider.scrollLeft;
        });
        slider.addEventListener('mouseleave', () => {
            isDown = false;
            slider.style.cursor = 'grab';
        });
        slider.addEventListener('mouseup', () => {
            isDown = false;
            slider.style.cursor = 'grab';
        });
        slider.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - slider.offsetLeft;
            const walk = (x - startX) * 2; 
            slider.scrollLeft = scrollLeft - walk;
        });
    }

    function renderAllProducts(allItems) {
        // 1. Agrupar todos los productos por CATEGORÍA primero
        const productosPorCategoria = allItems.reduce((acc, item) => {
            const categoria = (item.categoria || 'otros').toLowerCase();
            if (!acc[categoria]) acc[categoria] = [];
            acc[categoria].push(item);
            return acc;
        }, {});

        // 2. Definir un orden FIJO para las categorías (SOLICITADO: FOOD -> HOT -> COLD)
        const ordenFinalCategorias = ['food', 'hot_drinks', 'cold_drinks'];

        let html = '';
        let navHtml = '';

        // 3. Iterar en el orden de categorías definido
        ordenFinalCategorias.forEach(categoriaKey => {
            const productosDeCategoria = productosPorCategoria[categoriaKey];
            if (!productosDeCategoria) return;

            const productosAgrupadosPorFamilia = productosDeCategoria.reduce((acc, item) => {
                const familia = item.familia || 'Otros';
                if (!acc[familia]) acc[familia] = [];
                acc[familia].push(item);
                return acc;
            }, {});

            Object.keys(productosAgrupadosPorFamilia).sort().forEach(familia => {
                const id = `familia-${escapeHTML(familia).replace(/\s+/g, '-')}`;
                // Los botones de navegación rápida heredarán la clase de categoría para el color
                navHtml += `<button class="quick-nav-button categoria-${categoriaKey}" data-target="${id}">${escapeHTML(familia)}</button>`;
                html += `<div id="${id}" class="family-group" data-categoria="${categoriaKey}">`;
                html += `<h2 class="family-title">${escapeHTML(familia)}</h2>`;

                const itemsDeFamilia = productosAgrupadosPorFamilia[familia] || [];
                itemsDeFamilia.forEach(item => {
                    const cat = (item.categoria || 'otros').toLowerCase();
                    const color = themeColors[cat] || themeColors.default;

                    html += `
                    <div class="menu-item categoria-${cat}"
                         data-nombre="${escapeHTML(item.nombre)}"
                         data-desc="${escapeHTML(item.descripcion)}"
                         data-img="${escapeHTML(item.imagen)}"
                         style="--category-color: ${color};">
                        <img src="${escapeHTML(item.imagen) || 'assets/images/placeholder.png'}" class="item-image" loading="lazy">
                        <div class="item-content">
                            <h3>${escapeHTML(item.nombre)}</h3>
                            <p>${escapeHTML(item.descripcion) || ''}</p>
                            <div class="item-footer">
                                <span class="item-price">${item.precio ? '$' + parseFloat(item.precio).toFixed(2) : ''}</span>
                                <button class="view-button">Ver</button>
                            </div>
                        </div>
                    </div>`;
                });
                html += `</div>`;
            });
        });

        if (productListContainer) productListContainer.innerHTML = html;
        if (quickNavContainer) quickNavContainer.innerHTML = navHtml;

        // Delegación de eventos para los elementos dinámicos
        if (productListContainer) {
            productListContainer.addEventListener('click', function(e) {
                const card = e.target.closest('.menu-item');
                if (card && e.target.matches('.view-button, .item-image')) {
                    if (!modal) return;
                    document.getElementById('modalImage').src = card.dataset.img || 'assets/images/placeholder.png';
                    document.getElementById('modalTitle').textContent = card.dataset.nombre;
                    document.getElementById('modalDescription').textContent = card.dataset.desc || 'Sin descripción.';
                    modal.style.display = 'flex';
                }
            });
        }

        // Añadir listeners a los botones de navegación rápida
        if (quickNavContainer) {
            quickNavContainer.addEventListener('click', function(e) {
                if (e.target.matches('.quick-nav-button')) {
                    const targetId = e.target.getAttribute('data-target');
                    const targetElement = document.getElementById(targetId);
                    if (targetElement) targetElement.scrollIntoView({ behavior: 'smooth' });
                }
            });
        }

        // Llamar a los observadores DESPUÉS de que el HTML ha sido renderizado.
        setupIntersectionObserver();
        setupFamilyObserver();
    }

    function renderPromociones(promociones) {
        if(!promociones || !promociones.length) return;
        let promoHtml = '';
        for (const promo of promociones) {
            promoHtml += `
                <div class="swiper-slide">
                    <div class="promo-slide" style="background-image: url('${escapeHTML(promo.background_image)}');">
                        <div class="promo-header">${escapeHTML(promo.header)}</div>
                        <div class="promo-body">
                            <p>${escapeHTML(promo.body)}</p>
                        </div>
                        <div class="promo-footer">${escapeHTML(promo.footer || '')}</div>
                    </div>
                </div>
            `;
        }

        if (promoHtml) {
            swiperWrapper.insertAdjacentHTML('beforeend', promoHtml);
        }
    }

    function escapeHTML(str) {
        if (typeof str !== 'string') return '';
        return str.replace(/[&<>"']/g, function(match) {
            return {
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[match];
        });
    }

    /**
     * Configura un IntersectionObserver para animar los elementos del menú
     * cuando entran en el viewport.
     */
    function setupIntersectionObserver() {
        const items = document.querySelectorAll('.menu-item');
        if (!items.length) return;

        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1
        });

        items.forEach(item => observer.observe(item));
    }

    /**
     * Configura un IntersectionObserver para detectar qué familia de productos
     * está visible en la parte superior de la pantalla y actualiza el tema de color del body.
     */
    function setupFamilyObserver() {
        const familyGroups = document.querySelectorAll('.family-group');
        if (!familyGroups.length) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    document.body.dataset.theme = entry.target.dataset.categoria;
                }
            });
        }, {
            rootMargin: '-80px 0px -80% 0px',
            threshold: 0
        });

        familyGroups.forEach(group => observer.observe(group));
    }
});