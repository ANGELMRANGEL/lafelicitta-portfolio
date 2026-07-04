document.addEventListener('DOMContentLoaded', async function () {
    // 1. Obtener la categoría de la página actual (ej: 'food', 'cold_drinks')
    const categoriaPagina = document.body.dataset.categoria;

    const familyButtonsContainer = document.querySelector('.home-buttons');
    const quickNavContainer = document.querySelector('.family-quick-nav');
    const productListContainer = document.querySelector('.product-list-container');
    const swiperWrapper = document.querySelector('.swiper-wrapper');

    // Colores temáticos por categoría. Centralizados para fácil acceso.
    const themeColors = { 
        food: '#f3ca3e',        // Amarillo
        cold_drinks: '#0094fe', // Azul
        hot_drinks: '#ac2925',  // Rojo
        default: '#ccc' 
    };

    // 2. Inicializar Swiper
    let swiper = new Swiper('.swiper-container', {
        initialSlide: 1, // Arrancar en el Slide 1 (Botonera)
        direction: 'horizontal',
        loop: false,
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        on: {
            slideChange: function () {
                // Ocultar paginación en el slide de productos (0)
                const isProductSlide = this.activeIndex === 0;
                if (this.pagination?.el) {
                    this.pagination.el.style.display = isProductSlide ? 'none' : '';
                }
                // Cuando volvemos al slide 1, restauramos el color original del header
                if (!isProductSlide) {
                    document.body.dataset.theme = categoriaPagina;
                }
            },
            init: function () {
                // Ejecutar validación al cargar
                if (this.activeIndex !== 0) {
                    document.body.dataset.theme = categoriaPagina;
                }
                if (this.pagination && this.pagination.el) {
                    this.pagination.el.style.display = this.activeIndex === 0 ? 'none' : '';
                }
            }
        }
    });

    // 3. Lógica Principal: Cargar y Procesar Datos
    try {
        const { items, promociones } = window.APP_DATA;

        if (!items || items.length === 0) {
            throw new Error('No hay productos disponibles.');
        }

        // PASO CLAVE: Filtrar productos que pertenecen a ESTA página
        // Comparamos la categoría del producto con la del body (ej: food === food)
        const productosDeEstaPagina = items.filter(item => 
            (item.categoria || '').toLowerCase() === (categoriaPagina || '').toLowerCase()
        );

        // PASO CLAVE 1: Extraer las familias únicas SOLO de los productos de esta página.
        // Esto asegura que los botones del Slide 1 coincidan con la categoría actual.
        const familiasDetectadas = [...new Set(productosDeEstaPagina.map(item => item.familia))].sort();

        console.log("Familias generadas:", familiasDetectadas); // Verificación en consola

        // Renderizar
        // Slide 0: Renderiza TODOS los productos de TODAS las categorías.
        renderFullProductList(items);
        
        // Slide 1: Renderiza los botones de familia SOLO para la categoría actual.
        renderFamilyButtons(familiasDetectadas, categoriaPagina);
        
        // Renderiza las promociones (si existen)
        renderPromociones(promociones);    // Promociones

        swiper.update();

    } catch (error) {
        console.error(error);
        if(productListContainer) {
            productListContainer.innerHTML = `<p style="text-align:center; padding:20px; color:red;">${error.message}</p>`;
        }
    }

    // --- Lógica de Interfaz (Modal, Header, etc.) ---
    const modal = document.getElementById('productDetailModal');
    const closeBtn = document.getElementById('closeModalButton');
    const homeButton = document.getElementById('homeButton');

    if (closeBtn && modal) closeBtn.addEventListener('click', () => modal.style.display = 'none');
    if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });

    if (homeButton) {
        homeButton.addEventListener('click', () => {
            // Si estamos en submenú, ir a index.php. Si estamos en productos, ir a submenú.
            if (swiper.activeIndex === 1) window.location.href = 'index.php';
            else swiper.slideTo(1);
        });
    }

    // --- FUNCIONES RENDERIZADORAS ---

    function renderFamilyButtons(familias, categoria) {
        if (!familias || familias.length === 0) {
            familyButtonsContainer.innerHTML = '<p style="text-align:center; color:#666;">No se encontraron categorías.</p>';
            return;
        }

        // Obtener el color del tema para la categoría actual
        const color = themeColors[categoria.toLowerCase()] || themeColors.default;

        // Usamos un DocumentFragment para mejorar el rendimiento al añadir elementos al DOM
        const fragment = document.createDocumentFragment();
        familias.forEach(familia => {
            const button = document.createElement('button');
            button.className = 'category-button'; // Dejamos que el CSS se encargue del estilo
            button.textContent = familia;
            button.dataset.familia = familia;
            fragment.appendChild(button);
            button.style.setProperty('--category-color', color); // Aplicamos el color del tema
        });

        familyButtonsContainer.innerHTML = ''; // Limpiamos el contenedor
        familyButtonsContainer.appendChild(fragment); // Añadimos todos los botones de una vez

        // Usamos delegación de eventos para manejar los clics
        familyButtonsContainer.addEventListener('click', (e) => {
            if (e.target.matches('.category-button')) {
                const familia = e.target.dataset.familia;
                swiper.slideTo(0);
                swiper.once('transitionEnd', function () {
                    const id = `familia-${escapeHTML(familia).replace(/\s+/g, '-')}`;
                    const element = document.getElementById(id);
                    if (element) element.scrollIntoView({ behavior: 'smooth' });
                });
            }
        });
    }

    function renderFullProductList(allItems) {
        // 1. Agrupar todos los productos por CATEGORÍA primero
        const productosPorCategoria = allItems.reduce((acc, item) => {
            const categoria = (item.categoria || 'otros').toLowerCase();
            if (!acc[categoria]) {
                acc[categoria] = [];
            }
            acc[categoria].push(item);
            return acc;
        }, {});

        // 2. Definir el orden de las categorías
        const ordenCategoriasBase = ['food', 'cold_drinks', 'hot_drinks'];
        let ordenFinalCategorias = [...ordenCategoriasBase];

        // Si la categoría de la página está en nuestra lista base, la movemos al principio
        const indexCategoriaActual = ordenCategoriasBase.indexOf(categoriaPagina);
        if (indexCategoriaActual > -1) {
            ordenFinalCategorias = [
                ...ordenCategoriasBase.slice(indexCategoriaActual),
                ...ordenCategoriasBase.slice(0, indexCategoriaActual)
            ];
        }
        // Ajuste manual para el caso 'hot_drinks' según tu solicitud
        if (categoriaPagina === 'hot_drinks') {
            ordenFinalCategorias = ['hot_drinks', 'cold_drinks', 'food'];
        }

        let html = '';
        let navHtml = '';

        // 3. Iterar en el orden de categorías definido
        ordenFinalCategorias.forEach(categoriaKey => {
            const productosDeCategoria = productosPorCategoria[categoriaKey];
            if (!productosDeCategoria) return; // Si no hay productos de esta categoría, saltar

            // Agrupar los productos de ESTA categoría por familia
            const productosAgrupadosPorFamilia = productosDeCategoria.reduce((acc, item) => {
                const familia = item.familia || 'Otros';
                if (!acc[familia]) acc[familia] = [];
                acc[familia].push(item);
                return acc;
            }, {});

            // 4. Renderizar cada familia dentro de la categoría
            Object.keys(productosAgrupadosPorFamilia).sort().forEach(familia => {
                const id = `familia-${escapeHTML(familia).replace(/\s+/g, '-')}`;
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

        if(productListContainer) productListContainer.innerHTML = html;
        if(quickNavContainer) quickNavContainer.innerHTML = navHtml;

        // Delegación de eventos para los elementos dinámicos
        if (productListContainer) {
            productListContainer.addEventListener('click', function(e) {
                const card = e.target.closest('.menu-item');
                if (!card || !(e.target.classList.contains('view-button') || e.target.classList.contains('item-image'))) return;

                if(!modal) return;
                document.getElementById('modalImage').src = card.dataset.img || 'assets/images/placeholder.png';
                document.getElementById('modalTitle').textContent = card.dataset.nombre;
                document.getElementById('modalDescription').textContent = card.dataset.desc || 'Sin descripción.';
                modal.style.display = 'flex';
            });
        }

        if (quickNavContainer) {
            quickNavContainer.addEventListener('click', function(e) {
                const t = document.getElementById(e.target.dataset.target);
                if(t) t.scrollIntoView({ behavior: 'smooth' });
            });
        }

        // Iniciar el observador para las animaciones de entrada
        setupIntersectionObserver();

        // Iniciar el observador para cambiar el color del header según la familia visible
        setupFamilyObserver();
    }

    function renderPromociones(promociones) {
        if (!promociones || !promociones.length) return;
        let html = '';
        promociones.forEach(p => {
            html += `<div class="swiper-slide"><div class="promo-slide" style="background-image: url('${escapeHTML(p.background_image)}');"><div class="promo-header">${escapeHTML(p.header)}</div><div class="promo-body"><p>${escapeHTML(p.body)}</p></div><div class="promo-footer">${escapeHTML(p.footer||'')}</div></div></div>`;
        });
        swiperWrapper.insertAdjacentHTML('beforeend', html);
    }

    function escapeHTML(str) {
        if (typeof str !== 'string') return '';
        return str.replace(/[&<>"']/g, m => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[m]));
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
                    observer.unobserve(entry.target); // Dejar de observar una vez que es visible
                }
            });
        }, {
            threshold: 0.1 // Activar cuando el 10% del ítem es visible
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
                    // Cuando un grupo de familia entra en la zona de observación,
                    // actualizamos el atributo 'data-theme' del body.
                    document.body.dataset.theme = entry.target.dataset.categoria;
                }
            });
        }, {
            rootMargin: '-80px 0px -80% 0px', // Zona de activación en la parte superior de la pantalla
            threshold: 0
        });

        familyGroups.forEach(group => observer.observe(group));
    }
});