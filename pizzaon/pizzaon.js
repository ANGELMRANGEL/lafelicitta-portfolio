document.addEventListener('DOMContentLoaded', function() {
    // --- CONFIG & STATE ---
    const API_BASE_URL = '/pizzaon/backend/api_php';
    const NOIR_COUNTER_URL = `${API_BASE_URL}/noir_counter.php`;
    // Ensure PIZZAS is defined using the PHP variable or an empty array
    const PIZZAS = window.PHP_PIZZAS || [];
    let swiper;
    let cart = JSON.parse(localStorage.getItem('pizzaCart')) || [];
    let sectors = [];
    let deliveryCost = 0.00;
    let pizzaIndexes = [];
    let infoPanelTimeout = null;
    // Define editIndex globally within this script scope if needed elsewhere, otherwise keep null or remove
    const editIndex = null; // Assuming editIndex isn't needed globally in THIS file

    // --- DOM ELEMENTS ---
    const swiperContainer = document.querySelector('.swiper-container');
    const swiperWrapper = document.querySelector('.swiper-container .swiper-wrapper');
    const cartButton = document.getElementById('cartButton');
    const cartCountSpan = document.getElementById('cartCount');
    const homeButton = document.getElementById('homeButton'); // <-- AÑADIDO
    let noirCounterDisplay; // Will be assigned later if needed
    const cartModal = document.getElementById('cartModal');
    const closeCartButton = document.getElementById('closeCartButton');
    const cartItemsContainer = document.getElementById('cartItems');
    const cartSubtotalSpan = document.getElementById('cartSubtotal');
    const cartDeliverySpan = document.getElementById('cartDelivery');
    const cartTotalSpan = document.getElementById('cartTotal');
    const sectorSelect = document.getElementById('sector');
    const metodoPagoSelect = document.getElementById('metodoPago');
    const pagoMovilForm = document.getElementById('pagoMovilForm');
    const placeOrderButton = document.getElementById('placeOrderButton');
    const appMessage = document.getElementById('appMessage');

    const pizzaImageModal = document.getElementById('pizzaImageModal');
    const closePizzaModal = document.getElementById('closePizzaModal');
    const modalPizzaImage = document.getElementById('modalPizzaImage');
    const modalPizzaName = document.getElementById('modalPizzaName');
    const modalPizzaDescription = document.getElementById('modalPizzaDescription');
    const pizzaModalInfo = document.getElementById('pizzaModalInfo');
    const pizzaZoomContainer = document.getElementById('pizzaZoomContainer');
    const zoomHint = document.getElementById('zoomHint');
    const zoomFooter = document.getElementById('zoomFooter');
    const zoomOutBtn = document.getElementById('zoomOutBtn');

    // --- ESTADO DEL ZOOM ---
    let isZoomed = false;
    let lastTap = 0;
    let hasDoubleTapped = false; // Variable de control de doble-tap
    const minZoom = 1.0;
    const baseZoom = 1.9; // Zoom del doble-click
    const maxZoom = 4.0;  // Zoom máximo con pellizco
    let currentScale = minZoom;

    let panState = {
        isPanning: false,
        startX: 0,
        startY: 0,
        currentX: 0, // Posición actual de traslación (píxeles)
        currentY: 0, // Posición actual de traslación (píxeles)
        lastX: 0,    // Última posición conocida (al terminar un pan/pinch)
        lastY: 0     // Última posición conocida (al terminar un pan/pinch)
    };

    let pinchState = {
        isPinching: false,
        initialDistance: 0
    };

    // --- INICIO: FUNCIÓN AÑADIDA PARA BOTÓN HOME (CON TRANSICIÓN) ---
    /**
     * Muestra u oculta el botón Home usando clases CSS para permitir transiciones.
     * Se oculta en "Nuestra Masa" (índice 1) y "Bienvenida" (índice 2).
     */
    // ===== INICIO: FUNCIÓN MODIFICADA =====
    function updateHomeButtonVisibility(swiperInstance) { // CORREGIDO para usar realIndex
        if (!homeButton) return;
        
        // --- MODIFICACIÓN: Sin loop, 'realIndex' y 'activeIndex' son iguales ---
        // Usamos activeIndex
        const activeIndex = swiperInstance.activeIndex;
        
        // Ocultar en "Nuestra Masa" (índice 1) y "Bienvenida" (índice 2)
        if (activeIndex === 1 || activeIndex === 2) {
            homeButton.classList.remove('visible'); 
            homeButton.classList.remove('homelista-button'); // Limpiar por si acaso
        } 
        // Mostrar estilo LISTA en "Menú" (índice 0)
        else if (activeIndex === 0) {
            homeButton.classList.add('visible');
            homeButton.classList.add('homelista-button'); // Añadir clase especial
        }
        // Mostrar estilo PIZZA (índice 3+)
        else {
            homeButton.classList.add('visible');
            homeButton.classList.remove('homelista-button'); // Quitar clase especial
        }
    }
    // ===== FIN: FUNCIÓN MODIFICADA =====
    // --- FIN: FUNCIÓN AÑADIDA PARA BOTÓN HOME ---


    // --- FUNCIONES ORIGINALES ---
    function updateCartCount() {
        // Calculate total items considering quantity
        const totalItems = cart.reduce((sum, item) => sum + (item.cantidad || 1), 0);
        if (cartCountSpan) {
            cartCountSpan.textContent = totalItems;
        }
    }

    function decreaseQuantity(pizzaId) {
        // Buscar item estándar (no custom)
        const index = cart.findIndex(item => item.id === parseInt(pizzaId) && !item.isCustom);
        if (index > -1) {
            if (cart[index].cantidad > 1) {
                cart[index].cantidad -= 1;
            } else {
                cart.splice(index, 1);
            }
            localStorage.setItem('pizzaCart', JSON.stringify(cart));
            updateCartCount();
            // Opcional: showMessage("Cantidad actualizada", "success");
        }
    }

    function addToCart(pizzaData) {
        // Find existing custom pizza with the same base ID (if applicable) and ingredients
        const existingCustomPizzaIndex = cart.findIndex(item => {
            if (!item.isCustom || !pizzaData.isCustom || item.baseId !== pizzaData.baseId) return false;
            // Deep compare ingredients (requires sorting for consistency)
            const sortedExisting = [...(item.ingredientesPersonalizados || [])].sort((a, b) => a.id - b.id);
            const sortedNew = [...(pizzaData.ingredientesPersonalizados || [])].sort((a, b) => a.id - b.id);
            return JSON.stringify(sortedExisting) === JSON.stringify(sortedNew);
        });

         // Find existing *predefined* pizza (only if the added one isn't custom)
         // Ensure pizzaData.id is treated as a number for comparison if needed, or consistently as string
         const predefinedIdToCompare = typeof pizzaData.id === 'string' ? parseInt(pizzaData.id) : pizzaData.id;
         const existingPredefinedPizzaIndex = !pizzaData.isCustom
            ? cart.findIndex(item => !item.isCustom && item.id === predefinedIdToCompare)
            : -1;

        // Use the globally defined 'editIndex' if relevant for cart operations
        // If editIndex is specific to personalize.php, this might need adjustment
        const currentEditIndex = typeof editIndex !== 'undefined' ? editIndex : null;

        if (currentEditIndex !== null && cart[currentEditIndex]) {
             pizzaData.cantidad = cart[currentEditIndex].cantidad || 1;
             cart[currentEditIndex] = pizzaData;
             console.log("Pizza editada en el carrito:", pizzaData);
        } else if (existingCustomPizzaIndex > -1) {
            cart[existingCustomPizzaIndex].cantidad = (cart[existingCustomPizzaIndex].cantidad || 1) + 1;
             console.log("Cantidad incrementada para pizza personalizada existente.");
        } else if (existingPredefinedPizzaIndex > -1) {
             cart[existingPredefinedPizzaIndex].cantidad = (cart[existingPredefinedPizzaIndex].cantidad || 1) + 1;
              console.log("Cantidad incrementada para pizza predefinida existente.");
        } else {
            const newPizzaEntry = {
                id: pizzaData.isCustom ? pizzaData.id : parseInt(pizzaData.id), // Ensure predefined ID is number if stored that way
                baseId: pizzaData.baseId || (pizzaData.isCustom ? null : parseInt(pizzaData.id)),
                name: pizzaData.name || pizzaData.nombre,
                price: parseFloat(pizzaData.price || pizzaData.precio),
                imagen: pizzaData.imagen,
                cantidad: 1,
                isCustom: pizzaData.isCustom || false,
                ingredientesPersonalizados: pizzaData.ingredientesPersonalizados || null
            };
            cart.push(newPizzaEntry);
             console.log("Nueva pizza añadida al carrito:", newPizzaEntry);
        }

        localStorage.setItem('pizzaCart', JSON.stringify(cart));
        updateCartCount();

         // Redirect only if NOT adding from within personalize.php context
         if (!window.location.pathname.includes('personalizar.php')) {
              const targetUrl = currentEditIndex !== null ? `carrito.php?updatedIndex=${currentEditIndex}` : 'carrito.php';
              window.location.href = targetUrl;
         } else if (document.activeElement && document.activeElement.id === 'finishButton'){
             const targetUrl = currentEditIndex !== null ? `carrito.php?updatedIndex=${currentEditIndex}` : 'carrito.php';
             window.location.href = targetUrl;
         }
    }


    async function fetchData(endpoint) {
        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}.php`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return await response.json();
        } catch (error) {
            console.error(`Error al obtener los datos de ${endpoint}:`, error);
            if (endpoint === '/pizzas' && window.PHP_PIZZAS && window.PHP_PIZZAS.length > 0) {
                 console.warn("Fetch failed for /pizzas, using embedded data.");
                 return window.PHP_PIZZAS;
            }
            return null;
        }
    }


    async function updateNoirCounter(increment = false) {
        const method = increment ? 'POST' : 'GET';
        try {
            const response = await fetch(NOIR_COUNTER_URL, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
            });
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            const text = await response.text();
            let data;
            try { data = JSON.parse(text); }
            catch (e) { throw new Error(`SyntaxError: Cannot parse JSON. Response: ${text.substring(0, 100)}...`); }
            if (noirCounterDisplay && data.visitas !== undefined) {
                noirCounterDisplay.textContent = String(data.visitas).padStart(6, '0');
            }
            return data.visitas;
        } catch (error) {
            console.error('Error handling Noir counter:', error);
            showMessage(`Counter connection error: ${error.message}`, 'error');
            return null;
        }
    }
    
    // --- INICIO: FUNCIÓN CORREGIDA (Lógica de truncado) ---
    /**
     * Formatea un número de precio en HTML, separando enteros y decimales.
     * @param {number|string} precio - El precio a formatear.
     * @returns {string} - El HTML formateado.
     */
    function formatPriceHTML(precio) {
        const numPrecio = parseFloat(precio);

        // Regla 1: 14.00 -> 14 (a secas)
        // (numPrecio % 1 === 0) es la forma más rápida de chequear si es un entero
        if (numPrecio % 1 === 0) {
            return `<span class="price-currency">$</span><span class="price-integer">${numPrecio}</span>`;
        }

        // Regla 2 y 3: 14.50 -> 14.5, 14.55 -> 14.5
        // 1. Truncar a 1 decimal (ej: 14.55 -> 14.5)
        // (numPrecio * 10) -> 145.5
        // Math.floor(145.5) -> 145
        // (145 / 10) -> 14.5
        const truncatedPrecio = Math.floor(numPrecio * 10) / 10;
        
        // 2. Convertir a string para separar
        const precioStr = truncatedPrecio.toString(); // "14.5"
        const parts = precioStr.split('.');
        const integerPart = parts[0]; // "14"
        const decimalPart = parts[1]; // "5"

        // 3. Devolver el HTML (con el punto)
        return `<span class="price-currency">$</span><span class="price-integer">${integerPart}</span><span class="price-decimal-dot">.</span><span class="price-decimal">${decimalPart}</span>`;
    }
    // --- FIN: FUNCIÓN CORREGIDA ---


    // --- RENDER PIZZAS (===== MODIFICADO: Se elimina la lógica de posición en HTML =====) ---
    function renderPizzas(pizzas) {
        // Safety check for swiperWrapper
        if (!swiperWrapper) {
            console.error("Swiper wrapper not found!");
            return;
        }
        swiperWrapper.innerHTML = ''; // Clear existing slides
        pizzaIndexes = []; // Reset pizza slide indexes
        let currentSlideIndex = 0;

        // SLIDE 0: LISTA DE PIZZAS
        const pizzaListHTML = pizzas.map(pizza => `
            <div class="pizza-item" data-id="${pizza.id}" data-nombre="${htmlspecialchars(pizza.nombre)}" data-precio="${pizza.precio}" data-imagen="${pizza.imagen}" data-descripcion="${htmlspecialchars(pizza.descripcion)}">
                <div class="pizza-image-container"> <img src="${pizza.imagen}" alt="${htmlspecialchars(pizza.nombre)}"> </div>
                <div class="pizza-details-row"> 
                    <div class="pizza-info"><p class="pizza-name">${htmlspecialchars(pizza.nombre)}</p></div> 
                    <p class="pizza-price">$${parseFloat(pizza.precio).toFixed(2)}</p> 
                </div>
                <p class="pizza-description">${htmlspecialchars(pizza.descripcion)}</p>
                <div class="pizza-actions-row"> 
                    <div class="actions-left">
                        <button class="view-pizza-btn">Ver</button>
                        <button class="personalize-btn" data-id="${pizza.id}">Personalizar</button>
                    </div>
                    <div class="quantity-controls">
                        <button class="qty-btn minus-btn" data-id="${pizza.id}">-</button>
                        <button class="qty-btn plus-btn" data-id="${pizza.id}">+</button>
                    </div>
                </div>
            </div>`).join('');
        const listaSlide = document.createElement('div');
        listaSlide.className = 'swiper-slide lista-slide';
        listaSlide.innerHTML = `
             <div class="title-bg"> 
                <h2 class="menu-title">MENÚ</h2> 
            </div> 
            <div id="pizzaListContainer" class="pizza-list-container"> ${pizzas.length === 0 ? '<p style="text-align: center; margin-top: 50px;">No hay pizzas disponibles.</p>' : pizzaListHTML} </div>`;

            
        swiperWrapper.appendChild(listaSlide);
        currentSlideIndex++; // Índice 0

        // SLIDE 1: NUESTRA MASA
        const masaSlide = document.createElement('div');
        masaSlide.className = 'swiper-slide slide-personalizado-2'; // Nueva clase para el fondo

        // Título y contenido del nuevo slide
        const TITULO_IMG_SRC = '/pizzaon/img/assets/titulo_slide2.png'; // Ruta correcta para el PNG
        const TEXTO_CUADRO1 = "Es amor al ligero estilo napolitano, con un toque del clásico crunch romano."
        const TEXTO_CUADRO2 = "Todo comienza con la biga: prefermento de masa madre que aporta textura y sabor tuera de lo común, directo de la tradición italiana a tu mesa. Nuestra pizza nace del fuego de la leña, donde ingredientes frescos reciben el toque justo de cocción, todo para hornearte felicidad. Y si tu camino es keto, también hay fuego para ti: puedes pedir cualquiera de nuestras pizzas con masa keto, sin perder ni un gramo de sabor.";
        const RUTA_FONDO = '/pizzaon/img/assets/slide2.png';

        masaSlide.innerHTML = `
            <div class="contenido-slide2">
                <img src="${TITULO_IMG_SRC}" alt="Título El Secreto de Nuestra Masa" class="titulo-img-slide2">
                <p class="texto-slide1">${TEXTO_CUADRO1}</p>
                <p class="texto-slide2">${TEXTO_CUADRO2}</p>
            </div>
        `;
        // Opcional: Para el fondo, asignaremos un atributo data-background para usarlo como fallback o con JS, 
        // aunque lo haremos principalmente con CSS.
        masaSlide.setAttribute('data-background', RUTA_FONDO); 


        swiperWrapper.appendChild(masaSlide);
        currentSlideIndex++; // Índice 1

        // SLIDE 2: BIENVENIDA (HTML COMPLETO RESTAURADO)
        const homeSlide = document.createElement('div');
        homeSlide.className = 'swiper-slide bienvenida-slide'; // Esta clase es clave para el CSS
        homeSlide.innerHTML = `
            <div class="contenedor-principal">
                <div class="logo-pizza-on">
                    <div id="lottie-pizza-on" style="width: 70vw; max-width: 280px; height: auto;"></div>
                </div>
                <div class="page-content">


                    <button class="boton-largo boton-pizzas-desnudo">
                        <span class="button-text">Pizzas al Desnudo</span>
                        <img src="/pizzaon/img/assets/flecha-derecha.png" alt="Flecha Derecha">
                    </button>


                    <div class="banner-flex-container">
                        <div class="banner-wrapper" id="banner-wrapper-1">
                            <div class="banner-track" data-banner-src="banner1.png"></div>
                        </div>
                        <div class="banner-wrapper" id="banner-wrapper-2">
                            <div class="banner-track" data-banner-src="banner2.png"></div>
                        </div>
                    </div>

                    <div class="grupo-botones">
                        <button class="boton-menu">Menú</button>
                        <button class="boton-goodluck">Good Luck!</button>
                    </div>


                    <button class="boton-largo boton-masa">
                        <img src="/pizzaon/img/assets/flecha-izquierda.png" alt="Flecha Izquierda">
                        <span class="button-text">Conoce nuestra masa</span>
                    </button>


                </div>
                <div class="contenedor-felicitta">
                    <div class="logo-felicitta"><img src="/pizzaon/img/assets/felicitta.png" alt="Logo Felicitta"></div>
                    <div class="contenedor-manos">
                        <div id="mano-fija-placeholder" class="logo-mano-fija"><img src="/pizzaon/img/assets/logomanofija.png" alt="Mano Fija"></div>
                    </div>
                </div>
                <div id="contenedor-movil">
                    <div id="mano-giratoria">
                        <img src="/pizzaon/img/assets/logomanogira.png" alt="Mano que Gira">
                    </div>
                    <div id="logo-estatico-pequeno">
                        <img src="/pizzaon/img/assets/mano.png" alt="Mano Estática">
                    </div>
                </div>
                <footer class="text-white">
                        <div class="container mx-auto text-center text-sm">
                            <p class="footer-text">
                                PIZZAON BY AMWEB&copy;
                            </p>
                        </div>
                </footer>
            </div>
        `;
        swiperWrapper.appendChild(homeSlide);
        currentSlideIndex++; // Índice 2

        // SLIDE 3+: PIZZAS INDIVIDUALES
        
        // --- INICIO: LÓGICA ALEATORIA (Se mantiene) ---

        pizzas.forEach((pizza, index) => {
            // MODIFICACIÓN: Si la pizza no tiene stock (stock=0), no se renderiza en el carrusel.
            // Se asume que el backend ahora envía la propiedad 'stock'.
            if (pizza.stock === 0 || pizza.stock === '0') {
                return; // 'return' en un forEach actúa como 'continue' en un bucle for.
            }

            const slide = document.createElement('div');
            slide.className = 'swiper-slide pizza-slide';
            slide.style.setProperty('--background-texture', `url('${pizza.textura}')`);
            slide.dataset.pizzaIndex = index; // Guardamos el índice original
            
            // --- INICIO: MODIFICACIÓN CRÍTICA ---
            slide.innerHTML = `
                <div class="draggable-label draggable-item" alt="${htmlspecialchars(pizza.nombre)} Label">
                    <img src="${pizza.etiqueta}" class="label-base-image" alt="Etiqueta" draggable="false">
                    
                    <div class="label-price-container"> 
                        <img src="${pizza.precio_bg}" class="label-price-bg-image" alt="Fondo Precio" draggable="false">
                        <div class="label-price-text">${formatPriceHTML(pizza.precio)}</div>
                    </div>
                </div>
                
                <div class="pizza-slide-info-bg">
                    <img src="/pizzaon/img/assets/fondo_info.png" class="info-panel-bg-image" alt="Fondo info">
                    <div class="info-panel-content">
                        <p class="pizza-slide-description">${htmlspecialchars(pizza.descripcion)}</p>
                        ${/* MODIFICACIÓN: Ocultar el botón si no_personalizable es 1 */ ''}
                        ${pizza.no_personalizable === 1 
                            ? '' 
                            : '<button class="info-panel-action-btn customize-pizza-btn">Personalizar</button>'}
                    </div>
                </div>`;
            // --- FIN: MODIFICACIÓN CRÍTICA ---
                
            swiperWrapper.appendChild(slide);
            pizzaIndexes.push(currentSlideIndex); // Índice 3, 4, 5...
            currentSlideIndex++;
        });
    }

     function htmlspecialchars(str) {
        if (typeof str !== 'string') return '';
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return str.replace(/[&<>"']/g, m => map[m]);
    }

    // --- FUNCIONES RANDOM, SECTORES, UI CARRITO, MENSAJES ---
    
    // ===== MODIFICADO: 'slideToLoop' cambiado a 'slideTo' =====
    function chooseRandomPizza() { // LÓGICA SIMPLIFICADA: Ir a una pizza aleatoria directamente.
        const goodLuckButton = document.querySelector('.bienvenida-slide .boton-goodluck');
        if (!swiper || pizzaIndexes.length === 0) {
            swiper?.slideTo(2, 500); // Ir a la bienvenida si no hay pizzas
            return;
        }

        // 1. Deshabilitar el botón temporalmente para evitar clics múltiples.
        if (goodLuckButton) goodLuckButton.disabled = true;

        // 2. Elegir un índice de pizza aleatorio del array de índices de pizza.
        //    (pizzaIndexes contiene [3, 4, 5...], lo cual cumple el requisito de ser >= 2)
        const randomIndexInArray = Math.floor(Math.random() * pizzaIndexes.length);
        const targetSlideIndex = pizzaIndexes[randomIndexInArray];

        // 3. Deslizar suavemente a la pizza seleccionada.
        //    (slideTo ya estaba en uso aquí, lo cual es correcto)
        swiper.slideTo(targetSlideIndex, 800); // 800ms de animación

        // 4. Reactivar el botón después de que termine la animación.
        setTimeout(() => {
            if (goodLuckButton) goodLuckButton.disabled = false;
        }, 800);
    }
    // =========================================================

    function renderSectors() {
        if (!sectorSelect) return;
        sectorSelect.innerHTML = '<option value="">Selecciona tu sector</option>';
        (sectors || []).forEach(sector => { // Add safety check for sectors
            const option = document.createElement('option');
            option.value = sector.nombre;
            const cost = parseFloat(sector.costoDelivery);
            option.textContent = `${htmlspecialchars(sector.nombre)} ($${isNaN(cost) ? '0.00' : cost.toFixed(2)})`;
            sectorSelect.appendChild(option);
        });
    }

    function updateCartUI() {
         if (!cartItemsContainer || !cartSubtotalSpan || !cartDeliverySpan || !cartTotalSpan) return;
        cartItemsContainer.innerHTML = '';
        let subtotal = 0;
        if (cart.length === 0) {
            cartItemsContainer.innerHTML = '<p style="text-align: center; color: #9ca3af;">El carrito está vacío.</p>';
        } else {
            cart.forEach((item, index) => {
                const itemPrice = parseFloat(item.price || 0); // Default price to 0 if missing
                 const itemQuantity = item.cantidad || 1;
                 const displayPrice = itemPrice * itemQuantity;
                subtotal += displayPrice;
                 let ingredientsList = '';
                 if(item.isCustom && item.ingredientesPersonalizados){
                    ingredientsList = item.ingredientesPersonalizados.map(ing => `${htmlspecialchars(ing.nombre)}${ing.raciones > 1 ? ` (x${ing.raciones})` : ''}`).join(', ');
                 }
                const cartItemHTML = `
                    <div class="cart-item" data-index="${index}" data-cart-id="${item.id}"> <img src="${item.imagen || '/pizzaon/img/pizza_placeholder.png'}" alt="${htmlspecialchars(item.name)}" class="cart-item-img">
                        <div class="cart-item-details">
                            <h4 class="cart-item-name">${htmlspecialchars(item.name)} ${itemQuantity > 1 ? `(x${itemQuantity})` : ''}</h4>
                            ${ingredientsList ? `<p class="cart-item-ingredients">${ingredientsList}</p>` : ''}
                            <p class="cart-item-price">$${displayPrice.toFixed(2)}</p>
                        </div>
                        ${item.isCustom ? `<button class="edit-cart-item-btn" title="Editar Pizza">✏️</button>` : ''}
                        <button class="remove-from-cart-btn" title="Eliminar">×</button>
                    </div>`;
                cartItemsContainer.innerHTML += cartItemHTML;
            });
        }
        cartSubtotalSpan.textContent = `$${subtotal.toFixed(2)}`;
        if (sectorSelect) { sectorSelect.dispatchEvent(new Event('change')); }
        else { cartDeliverySpan.textContent = '$0.00'; cartTotalSpan.textContent = `$${subtotal.toFixed(2)}`; }
        updateCartCount();
    }

    function showMessage(message, type = 'success') {
        if (!appMessage) return;
        appMessage.textContent = message;
        appMessage.className = 'visible ' + type;
        if (appMessage.timeoutId) clearTimeout(appMessage.timeoutId);
        appMessage.timeoutId = setTimeout(() => { appMessage.classList.remove('visible'); appMessage.timeoutId = null; }, 3000);
    }


    // --- INITSWIPER (===== MODIFICADO: 'loop' a 'false' y eliminado 'loopAdditionalSlides' =====) ---
    function initSwiper() {
        if (!document.querySelector('.swiper-container')) return;
        swiper = new Swiper('.swiper-container', {
            direction: 'horizontal', 
            loop: false, // <-- MODIFICACIÓN: Desactivar el modo loop
            slidesPerView: 1, 
            spaceBetween: 0, 
            centeredSlides: true, 
            grabCursor: true, 
            initialSlide: 2,
            // loopAdditionalSlides: 5, // <-- MODIFICACIÓN: Eliminado

            on: {
                init: function() {
                    updateHomeButtonVisibility(this); // <-- AÑADIDO
                    const targetSlide = getUrlParameter('slide'); let initialIndex = 2;
                    if (targetSlide !== '' && !isNaN(parseInt(targetSlide))) { const requestedIndex = parseInt(targetSlide); if (requestedIndex >= 0 && requestedIndex < this.slides.length) { initialIndex = requestedIndex; } }
                     if (initialIndex !== 2) { this.slideTo(initialIndex, 0); }
                },
                
                // ===== AÑADIDO =====
                // Se dispara justo cuando el índice cambia, ANTES de la animación
                // Esto iniciará el fade-out al mismo tiempo que el slide
                slideChange: function() {
                    updateHomeButtonVisibility(this); 
                },
                // =====================

                slideChangeTransitionStart: function() {
                    const previousSlideIndex = this.previousIndex; if (previousSlideIndex === undefined || previousSlideIndex >= this.slides.length) return;
                    const previousSlide = this.slides[previousSlideIndex];
                    if (previousSlide && previousSlide.classList.contains('pizza-slide')) { const infoPanel = previousSlide.querySelector('.pizza-slide-info-bg'); if (infoPanel) { infoPanel.style.transition = 'transform 0.3s ease-out'; infoPanel.style.transform = 'translateY(calc(100% - 23px))'; } }
                    clearTimeout(infoPanelTimeout);
                },
                slideChangeTransitionEnd: function() {
                    // updateHomeButtonVisibility(this); // <-- Movido a 'slideChange' para que se active antes
                    clearTimeout(infoPanelTimeout); const activeSlide = this.slides[this.activeIndex];
                    if (activeSlide && activeSlide.classList.contains('pizza-slide')) {
                        infoPanelTimeout = setTimeout(() => {
                            const infoPanel = activeSlide.querySelector('.pizza-slide-info-bg');
                            if (infoPanel) { const isPanelOpen = new DOMMatrix(getComputedStyle(infoPanel).transform).m42 === 0; if (!isPanelOpen) { infoPanel.style.transition = 'transform 0.3s ease-out'; infoPanel.style.transform = 'translateY(0)'; } }
                        }, 3500);
                    }
                }
            },
        });
        let isSwiperDragging = false;
        swiperContainer?.addEventListener('mousedown', () => isSwiperDragging = false);
        swiperContainer?.addEventListener('mousemove', () => isSwiperDragging = true);
        swiperContainer?.addEventListener('click', function(e) { if (isSwiperDragging || e.target.closest('button, a, .pizza-slide-info-bg, .draggable-item, #contenedor-movil')) return; const screenWidth = window.innerWidth; const tapZone = screenWidth * 0.25; if (e.clientX < tapZone) { swiper?.slidePrev(); } else if (e.clientX > screenWidth - tapZone) { swiper?.slideNext(); } });
    }


    // --- INIT DRAGGABLE LABELS (===== MODIFICADO CRÍTICAMENTE: Nueva lógica de posicionamiento de precio =====) ---
    function initDraggableLabels() {
        
        // --- INICIO: FUNCIÓN DE POSICIONAMIENTO MODIFICADA ---
        /**
         * Posiciona el elemento draggable-label de forma aleatoria Y
         * calcula la posición del precio para que su centro coincida con una esquina de la etiqueta.
         */
        const positionElement = (labelContainer) => {
            const slide = labelContainer.closest('.swiper-slide');
            if (!slide) return;

            requestAnimationFrame(() => {
                const parentRect = slide.getBoundingClientRect();
                if (parentRect.width === 0 || parentRect.height === 0) {
                    console.warn("Parent slide zero dimensions.");
                    return;
                }

                const baseImage = labelContainer.querySelector('.label-base-image');
                const priceContainer = labelContainer.querySelector('.label-price-container');
                
                if (!baseImage || !priceContainer) {
                    console.error("Faltan elementos de etiqueta o precio.");
                    return;
                }

                // 1. OBTENER DIMENSIONES
                const labelWidth = labelContainer.offsetWidth; 
                const labelHeight = labelContainer.offsetHeight;
                const baseWidth = baseImage.offsetWidth;    
                const baseHeight = baseImage.offsetHeight;  
                const priceWidth = priceContainer.offsetWidth; 
                const priceHeight = priceContainer.offsetHeight; 

                if (labelWidth === 0 || labelHeight === 0 || baseWidth === 0 || baseHeight === 0 || priceWidth === 0 || priceHeight === 0) {
                    // Intenta forzar el redibujado o espera un poco más si las dimensiones son cero
                    console.warn("Label or Price element zero dimensions. Retrying in 50ms...", labelContainer);
                    setTimeout(() => positionElement(labelContainer), 50); 
                    return;
                }

                // --- A. POSICIONAMIENTO ALEATORIO DEL DRAGGABLE-LABEL (MODIFICADO POR SOLICITUD) ---
                const randomRotation = Math.random() * 40 - 20; // Rotación entre -20 y 20 grados
                
                // Calcular el tamaño del bounding box con rotación
                const angleInRadians = Math.abs(randomRotation * (Math.PI / 180));
                const cosAngle = Math.cos(angleInRadians);
                const sinAngle = Math.sin(angleInRadians);
                const rotatedWidth = labelWidth * cosAngle + labelHeight * sinAngle;
                const rotatedHeight = labelWidth * sinAngle + labelHeight * cosAngle;
                
                // --- INICIO DE LA MODIFICACIÓN: Nuevos márgenes y área de posicionamiento ---
                const marginHorizontal = parentRect.width * 0.10; // 10% de margen horizontal
                const marginTop = parentRect.height * 0.10;      // 10% de margen superior
                
                // Área de posicionamiento horizontal (ancho total - 2 * margen - ancho de la etiqueta)
                const availableWidth = parentRect.width - (marginHorizontal * 2) - rotatedWidth;
                // Área de posicionamiento vertical (mitad de la pantalla - margen superior - alto de la etiqueta)
                const availableHeight = (parentRect.height / 2) - marginTop - rotatedHeight;
                
                // Generar posición aleatoria dentro del área disponible, empezando desde el margen
                const randomX = marginHorizontal + (Math.random() * Math.max(0, availableWidth));
                const randomY = marginTop + (Math.random() * Math.max(0, availableHeight));
                // --- FIN DE LA MODIFICACIÓN ---
                
                labelContainer.style.left = `${randomX}px`;
                labelContainer.style.top = `${randomY}px`;
                labelContainer.style.transform = `rotate(${randomRotation}deg)`;
                labelContainer.dataset.initialRotation = randomRotation;
                labelContainer.style.opacity = '1';
                
                
                // --- B. CÁLCULO DE POSICIÓN DEL PRECIO EN ESQUINA (NUEVO) ---
                
                const cornerIndex = Math.floor(Math.random() * 4); // 0=TL, 1=TR, 2=BL, 3=BR
                let targetTop, targetLeft;
                
                const priceHalfWidth = priceWidth / 2;
                const priceHalfHeight = priceHeight / 2;
                
                switch (cornerIndex) {
                    case 0: // Top Left (TL) (0, 0)
                        targetLeft = 0 - priceHalfWidth;
                        targetTop = 0 - priceHalfHeight;
                        break;
                    case 1: // Top Right (TR) (baseWidth, 0)
                        targetLeft = baseWidth - priceHalfWidth;
                        targetTop = 0 - priceHalfHeight;
                        break;
                    case 2: // Bottom Left (BL) (0, baseHeight)
                        targetLeft = 0 - priceHalfWidth;
                        targetTop = baseHeight - priceHalfHeight;
                        break;
                    case 3: // Bottom Right (BR) (baseWidth, baseHeight)
                        targetLeft = baseWidth - priceHalfWidth;
                        targetTop = baseHeight - priceHalfHeight;
                        break;
                }
                
                // Aplicar la posición calculada al contenedor de precio
                priceContainer.style.left = `${targetLeft}px`;
                priceContainer.style.top = `${targetTop}px`;
                priceContainer.style.transform = `rotate(${Math.random() * 40 - 20}deg)`; // Rotación aleatoria del precio
            });
        };
        // --- FIN: FUNCIÓN DE POSICIONAMIENTO MODIFICADA ---

        // --- INICIO DE LA MODIFICACIÓN (Arreglo de carga de imagen para asegurar dimensiones) ---
        document.querySelectorAll('.pizza-slide .draggable-label').forEach(labelContainer => {
            const baseImage = labelContainer.querySelector('.label-base-image');
            const priceBgImage = labelContainer.querySelector('.label-price-bg-image');
            
            let imagesLoaded = 0;
            const requiredImages = (baseImage ? 1 : 0) + (priceBgImage ? 1 : 0);

            const checkLoadAndPosition = () => {
                imagesLoaded++;
                // Llama a positionElement solo cuando TODAS las imágenes están cargadas
                if (imagesLoaded === requiredImages) {
                    // Ligeramente retrasado para asegurar que el navegador asigne tamaños al priceContainer
                    setTimeout(() => positionElement(labelContainer), 10);
                }
            };

            // Lógica para la imagen base
            if (baseImage) {
                if (baseImage.complete) {
                    checkLoadAndPosition();
                } else {
                    baseImage.addEventListener('load', checkLoadAndPosition, { once: true });
                    baseImage.addEventListener('error', () => {
                        console.error("Error al cargar la imagen base de la etiqueta. Asumiendo tamaño y continuando.");
                        checkLoadAndPosition();
                    }, { once: true });
                }
            }
            
            // Lógica para la imagen de fondo de precio (CRÍTICO para obtener priceWidth/Height)
            if (priceBgImage) {
                if (priceBgImage.complete) {
                    checkLoadAndPosition();
                } else {
                    priceBgImage.addEventListener('load', checkLoadAndPosition, { once: true });
                    priceBgImage.addEventListener('error', () => {
                        console.error("Error al cargar la imagen de fondo de precio. Asumiendo tamaño y continuando.");
                        checkLoadAndPosition();
                    }, { once: true });
                }
            } 
            
            // Caso borde: Si no hay imágenes, ejecuta la posición de inmediato.
            if (requiredImages === 0) {
                 positionElement(labelContainer);
            }
        });
        // --- FIN DE LA MODIFICACIÓN ---

        // La lógica de arrastre (onDown, onMove, onUp) está perfecta, no la tocamos.
        const onDown = (downEvent) => { if (!swiper) return; const activeSlide = swiper.slides[swiper.activeIndex]; const item = downEvent.target.closest('.draggable-item'); if (!item || !activeSlide || !activeSlide.contains(item)) return; let isDraggingLabel = false; let startXCoord = downEvent.clientX || downEvent.touches?.[0]?.clientX; let startYCoord = downEvent.clientY || downEvent.touches?.[0]?.clientY; const itemRect = item.getBoundingClientRect(); let shiftX = startXCoord - itemRect.left; let shiftY = startYCoord - itemRect.top; const onMove = (moveEvent) => { moveEvent.preventDefault(); if (!isDraggingLabel) { isDraggingLabel = true; item.classList.add('dragging'); if (swiper) swiper.allowTouchMove = false; item.style.zIndex = '10000'; item.style.cursor = 'grabbing'; } const clientX = moveEvent.clientX || moveEvent.touches?.[0]?.clientX; const clientY = moveEvent.clientY || moveEvent.touches?.[0]?.clientY; let newLeftViewport = clientX - shiftX; let newTopViewport = clientY - shiftY; const parentRect = activeSlide.getBoundingClientRect(); let newLeftRelative = newLeftViewport - parentRect.left; let newTopRelative = newTopViewport - parentRect.top; newLeftRelative = Math.max(0, Math.min(newLeftRelative, parentRect.width - item.offsetWidth)); newTopRelative = Math.max(0, Math.min(newTopRelative, parentRect.height - item.offsetHeight)); item.style.left = `${newLeftRelative}px`; item.style.top = `${newTopRelative}px`; const initialRotation = item.dataset.initialRotation || 0; item.style.transform = `scale(1.05) rotate(${initialRotation}deg)`; }; const onUp = () => { document.removeEventListener('mousemove', onMove); document.removeEventListener('mouseup', onUp); document.removeEventListener('touchmove', onMove); document.removeEventListener('touchend', onUp); if (isDraggingLabel) { item.classList.remove('dragging'); if (swiper) swiper.allowTouchMove = true; const initialRotation = item.dataset.initialRotation || 0; item.style.transform = `rotate(${initialRotation}deg)`; item.style.zIndex = '10'; item.style.cursor = 'move'; } else { const infoPanel = activeSlide?.querySelector('.pizza-slide-info-bg'); if (infoPanel) { const isPanelOpen = new DOMMatrixReadOnly(getComputedStyle(infoPanel).transform).m42 === 0; infoPanel.style.transition = 'transform 0.3s ease-out'; infoPanel.style.transform = isPanelOpen ? 'translateY(calc(100% - 23px))' : 'translateY(0)'; clearTimeout(infoPanelTimeout); } } }; document.addEventListener('mousemove', onMove); document.addEventListener('mouseup', onUp); document.addEventListener('touchmove', onMove, { passive: false }); document.addEventListener('touchend', onUp); };
        swiperContainer?.addEventListener('mousedown', onDown); swiperContainer?.addEventListener('touchstart', onDown, { passive: false }); swiperContainer?.addEventListener('dragstart', (e) => { if (e.target.classList.contains('draggable-item')) { e.preventDefault(); } });
    }


    // === INIT INFO PANEL DRAG (CORREGIDO) ===
    function initInfoPanelDrag() {
        let startY, isDraggingPanel = false, infoPanel = null, panelHeight, initialTransformY;

        const onPanelDown = (e) => {
            if (!swiper) return;
            const activeSlide = swiper.slides[swiper.activeIndex];

            // Ignore if not on a pizza slide
            if (!activeSlide || !activeSlide.classList.contains('pizza-slide')) return;

            // Find the panel within the active slide *only if needed*
            const touchY = e.clientY ?? e.touches?.[0]?.clientY; // Use nullish coalescing
            if(touchY === undefined) {
                 console.log("Panel drag ignored: No touch coordinates.");
                 return; // No touch/click coordinate
            }

            // Ignore if tap started on the draggable label or a button
            if (e.target.closest('.draggable-item') || e.target.closest('button')) {
                 console.log("Panel drag ignored: Tap on label or button.");
                 return;
            }

            // Determine if the touch is within the potential drag area
            const currentInfoPanel = activeSlide.querySelector('.pizza-slide-info-bg');
            if (!currentInfoPanel) {
                console.log("Panel drag ignored: Panel element not found.");
                return; // Panel doesn't exist for some reason
            }

            const currentTransform = new DOMMatrixReadOnly(getComputedStyle(currentInfoPanel).transform);
            const currentTransformY = currentTransform.m42;
            const isPanelOpen = currentTransformY === 0;
            const targetIsPanelItself = e.target.closest('.pizza-slide-info-bg'); // Check if click started *on* the panel element

            let allowDrag = false;
            const grabZoneHeight = 50; // Use the desired pixel height

            if (isPanelOpen) {
                 // If OPEN, drag MUST start ON the panel element itself
                 if (targetIsPanelItself) {
                     allowDrag = true;
                     console.log("Panel drag allowed: Tap on open panel.");
                 } else {
                     console.log("Panel drag ignored: Tap outside open panel element.");
                 }
            } else { // Panel is CLOSED
                 // If CLOSED, drag can start ANYWHERE in the bottom zone
                 if (touchY >= (window.innerHeight - grabZoneHeight)) {
                      allowDrag = true;
                      console.log(`Panel drag allowed: Tap in bottom ${grabZoneHeight}px zone on closed panel.`);
                 } else {
                      console.log(`Panel drag ignored: Tap too high (${touchY}px from top) on closed panel.`);
                 }
            }

            // Only proceed if drag is allowed
            if (!allowDrag) return;

            // Now assign the panel and prevent default
            infoPanel = currentInfoPanel;
            panelHeight = infoPanel.offsetHeight;
             // Store the Y transform at the start of the drag
            initialTransformY = currentTransformY;

            e.preventDefault(); // Prevent scroll/etc. *only* if drag is allowed

            isDraggingPanel = true;
            clearTimeout(infoPanelTimeout); // Stop auto-open timer
            startY = touchY;
            infoPanel.style.transition = 'none'; // Disable transition during drag
            if (swiper) swiper.allowTouchMove = false; // Disable swiper during panel drag
            console.log("Panel drag started from Y:", startY);
        };

        const onPanelMove = (e) => {
            if (!isDraggingPanel || !infoPanel) return;
            e.preventDefault(); // Prevent scroll while actively dragging the panel

            const currentY = e.clientY ?? e.touches?.[0]?.clientY;
            if(currentY === undefined) return;

            const deltaY = currentY - startY;
            // Calculate new position based on the initial position + delta
            let newTransformY = initialTransformY + deltaY;

            // Clamp the transform value between fully open (0) and almost closed (height - tab height)
            newTransformY = Math.max(0, Math.min(newTransformY, panelHeight - 23));

            infoPanel.style.transform = `translateY(${newTransformY}px)`;
        };

        const onPanelUp = () => {
            if (!isDraggingPanel || !infoPanel) return;

            isDraggingPanel = false; // Reset flag first
            const panelRef = infoPanel; // Keep reference for transition logic
            infoPanel = null; // Clear global reference

            panelRef.style.transition = 'transform 0.3s ease-out'; // Re-enable transition
            if (swiper) swiper.allowTouchMove = true; // Re-enable swiper

            const currentTransform = new DOMMatrixReadOnly(getComputedStyle(panelRef).transform);
            const currentY = currentTransform.m42;
            const currentPanelHeight = panelRef.offsetHeight; // Re-check height in case it changed


            // Snap open or closed based on threshold (e.g., 50% height)
            if (currentY < currentPanelHeight * 0.5) {
                panelRef.style.transform = 'translateY(0)'; // Snap open
                console.log("Panel snapped open");
            } else {
                panelRef.style.transform = 'translateY(calc(100% - 23px))'; // Snap closed
                console.log("Panel snapped closed");
            }
        };

        // Attach listeners
        swiperContainer?.addEventListener('touchstart', onPanelDown, { capture: true, passive: false });
        document.addEventListener('touchmove', onPanelMove, { passive: false });
        document.addEventListener('touchend', onPanelUp); // Touchend on document

        swiperContainer?.addEventListener('mousedown', onPanelDown);
        document.addEventListener('mousemove', onPanelMove);
        document.addEventListener('mouseup', onPanelUp); // Mouseup on document
    }
    // --- FIN INIT INFO PANEL DRAG ---


    // --- FUNCIONES MODAL Y ZOOM/PAN (MODIFICADO) ---
    function openImageModal(pizzaData) {
        if (!pizzaImageModal || !modalPizzaImage || !modalPizzaName || !modalPizzaDescription) return;
        console.log("Opening modal with data:", pizzaData);

        modalPizzaImage.src = pizzaData.imagen || '/pizzaon/img/pizza_placeholder.png'; // Use placeholder on error/missing
        modalPizzaName.textContent = pizzaData.nombre || "Pizza";

        // Display description only if it exists and is not empty
        if (pizzaData.descripcion && pizzaData.descripcion.trim() !== "") {
            modalPizzaDescription.textContent = pizzaData.descripcion;
            modalPizzaDescription.style.display = 'block';
        } else {
            modalPizzaDescription.textContent = '';
            modalPizzaDescription.style.display = 'none'; // Hide if empty
        }

        pizzaImageModal.classList.add('visible');
        swiperContainer?.classList.add('blur-background'); // Add blur to background
         // Reset zoom state when opening
         zoomOut();
         
         // <--- CAMBIO AÑADIDO PARA OCULTAR HOME BUTTON --->
         if (homeButton) {
             homeButton.classList.remove('visible');
         }
         // <--- FIN: CAMBIO AÑADIDO PARA OCULTAR HOME BUTTON --->
    }

    function closeImageModal() {
        if (!pizzaImageModal) return;
        pizzaImageModal.classList.remove('visible');
        swiperContainer?.classList.remove('blur-background'); // Remove blur
        if (isZoomed) zoomOut(); // Ensure zoom is reset

        // Clear content to prevent showing old data briefly if reopened quickly
        if(modalPizzaImage) modalPizzaImage.src = "";
        if(modalPizzaName) modalPizzaName.textContent = "";
        if(modalPizzaDescription) modalPizzaDescription.textContent = "";
        // Ensure info section is visible again by default when modal is closed
        if (pizzaModalInfo) pizzaModalInfo.style.display = 'block';
        if (zoomHint) zoomHint.style.opacity = '1';

        // <--- CAMBIO AÑADIDO PARA RESTAURAR HOME BUTTON --->
        if (swiper) {
            // Llama a la lógica de visibilidad normal de Swiper
            updateHomeButtonVisibility(swiper); 
        }
        // <--- FIN: CAMBIO AÑADIDO PARA RESTAURAR HOME BUTTON --->
    }

    function getDistance(touch1, touch2) {
        const dx = touch1.clientX - touch2.clientX;
        const dy = touch1.clientY - touch2.clientY;
        return Math.sqrt(dx * dx + dy * dy);
    }

    // ===== FUNCIÓN APPLYTRANSFORM (SIN CAMBIOS RESPECTO AL ANTERIOR) =====
    function applyTransform() {
        if (!modalPizzaImage || !pizzaZoomContainer) return;

        const scale = currentScale;
        const containerRect = pizzaZoomContainer.getBoundingClientRect();
        
        // Usar offsetWidth/Height para dimensiones del elemento modal.
        const imgWidth = modalPizzaImage.offsetWidth; 
        const imgHeight = modalPizzaImage.offsetHeight; 

        // 1. Calcular las dimensiones escaladas
        const scaledWidth = imgWidth * scale;
        const scaledHeight = imgHeight * scale;

        // 2. Calcular los límites máximos de desplazamiento (Pan Max)
        const maxPanX = Math.max(0, (scaledWidth - containerRect.width) / 2);
        const maxPanY = Math.max(0, (scaledHeight - containerRect.height) / 2);

        // 3. Limitar los valores de pan actuales (Clamping)
        panState.currentX = Math.max(-maxPanX, Math.min(maxPanX, panState.currentX));
        panState.currentY = Math.max(-maxPanY, Math.min(maxPanY, panState.currentY));
        
        // 4. Aplicar la Transformación (Manteniendo la estructura de translate/scale)
        modalPizzaImage.style.transform = `scale(${scale}) translate(${panState.currentX / scale}px, ${panState.currentY / scale}px)`;
    }


    // ===== FUNCIÓN ZOOMIN MODIFICADA: OCULTA BOTÓN CERRAR =====
    function zoomIn(e) {
        if (!pizzaZoomContainer || !zoomHint || !zoomFooter || !pizzaModalInfo || !modalPizzaImage) return;

        isZoomed = true;
        hasDoubleTapped = true;
        currentScale = baseZoom;

        pizzaZoomContainer.classList.add('zoomed');
        zoomHint.style.opacity = '0';
        zoomFooter.classList.add('visible');
        pizzaModalInfo.style.display = 'none'; // Hide info
        
        // <--- INICIO: CAMBIO AÑADIDO PARA OCULTAR BOTÓN CERRAR --->
        if (closePizzaModal) {
            closePizzaModal.style.display = 'none';
        }
        // <--- FIN: CAMBIO AÑADIDO PARA OCULTAR BOTÓN CERRAR --->

        // Calculate origin based on tap/click relative to the container
        const rect = pizzaZoomContainer.getBoundingClientRect();
        const eventX = e.pageX || e.clientX;
        const eventY = e.pageY || e.clientY;
        const originX = eventX - rect.left - window.scrollX; // Adjust for scroll
        const originY = eventY - rect.top - window.scrollY; // Adjust for scroll


        modalPizzaImage.style.transformOrigin = `${originX}px ${originY}px`;

        // Reset pan state when zooming in
        panState = { isPanning: false, startX: 0, startY: 0, currentX: 0, currentY: 0, lastX: 0, lastY: 0 };

        applyTransform(); // Apply initial zoom transform
    }

    // ===== FUNCIÓN ZOOMOUT MODIFICADA: RESTABLECE BOTÓN CERRAR =====
    function zoomOut() {
         if (!pizzaZoomContainer || !zoomHint || !zoomFooter || !pizzaModalInfo || !modalPizzaImage) return;

        isZoomed = false;
        hasDoubleTapped = false;
        currentScale = minZoom;

        pizzaZoomContainer.classList.remove('zoomed');
        zoomHint.style.opacity = '1';
        zoomFooter.classList.remove('visible');
        pizzaModalInfo.style.display = 'block'; // Show info again

        // <--- INICIO: CAMBIO AÑADIDO PARA RESTABLECER BOTÓN CERRAR --->
        if (closePizzaModal) {
            closePizzaModal.style.display = 'flex'; // o 'block' si CSS lo define así
        }
        // <--- FIN: CAMBIO AÑADIDO PARA RESTABLECER BOTÓN CERRAR --->


        // Reset transform and origin
        modalPizzaImage.style.transform = 'scale(1) translate(0px, 0px)';
        modalPizzaImage.style.transformOrigin = 'center center';

        // Reset pan state
        panState = { isPanning: false, startX: 0, startY: 0, currentX: 0, currentY: 0, lastX: 0, lastY: 0 };
         pinchState = { isPinching: false, initialDistance: 0 }; // Also reset pinch state
    }

    function handleDoubleClick(e) {
        if (e && typeof e.preventDefault === 'function') {
            e.preventDefault(); // Prevent browser default double-click zoom
        }
        isZoomed ? zoomOut() : zoomIn(e);
    }

    function handleDoubleTap(e) {
        if (panState.isPanning || pinchState.isPinching) {
            lastTap = 0; // Reset tap timer
            return;
        }
        const currentTime = new Date().getTime();
        const tapLength = currentTime - lastTap;
        if (tapLength < 300 && tapLength > 0) { // Double tap detected
            e.preventDefault(); // Prevent default browser actions (like zoom)
            const touch = e.changedTouches[0]; // Get touch info for origin calculation
            handleDoubleClick(touch); // Trigger the zoom toggle logic
            lastTap = 0; // Reset tap timer
        } else { // First tap
            lastTap = currentTime;
        }
    }

    // ===== FUNCIÓN STARTPAN (SIN CAMBIOS RESPECTO AL ANTERIOR) =====
    function startPan(e) {
        panState.isPanning = false;
        pinchState.isPinching = false;
        
        if (e.touches && e.touches.length === 2) {
            if (!hasDoubleTapped) return;
            e.preventDefault(); // Prevent browser pinch zoom
            pinchState.isPinching = true;
            pinchState.initialDistance = getDistance(e.touches[0], e.touches[1]);
        }
        else if (e.touches && e.touches.length === 1) {
            if (!isZoomed) return;
            panState.isPanning = true;
            const currentPos = e.touches[0];
            
            // Calculamos el desplazamiento de la mano: Posición actual - Desplazamiento actual de la imagen
            panState.startX = currentPos.clientX - panState.currentX; 
            panState.startY = currentPos.clientY - panState.currentY;
        }
        else if (!e.touches) { // Mouse down
            if (!isZoomed) return;
            e.preventDefault(); // Prevent text selection/image drag
            panState.isPanning = true;
            const currentPos = e;
            
            // Calculamos el desplazamiento de la mano: Posición actual - Desplazamiento actual de la imagen
            panState.startX = currentPos.clientX - panState.currentX; 
            panState.startY = currentPos.clientY - panState.currentY;
        }
    }

    // ===== FUNCIÓN DOPAN (SIN CAMBIOS RESPECTO AL ANTERIOR) =====
    function doPan(e) {
        if (pinchState.isPinching) {
            if (!e.touches || e.touches.length !== 2) { return; }
            e.preventDefault(); // Prevent scrolling/other actions during pinch
            const newDistance = getDistance(e.touches[0], e.touches[1]);
            if (pinchState.initialDistance === 0) { pinchState.initialDistance = newDistance; return; }
            const scaleFactor = newDistance / pinchState.initialDistance;
            let newScale = currentScale * scaleFactor;
            newScale = Math.max(baseZoom, Math.min(newScale, maxZoom));
            currentScale = newScale;
            applyTransform();
            pinchState.initialDistance = newDistance;
        }
        else if (panState.isPanning) {
             e.preventDefault();
            const currentPos = e.touches ? e.touches[0] : e;
             if (!currentPos) return; // Exit if no position data
             
            // El nuevo CurrentX/Y se calcula en base al StartX/Y (punto de inicio) y la posición actual del puntero.
            panState.currentX = currentPos.clientX - panState.startX;
            panState.currentY = currentPos.clientY - panState.startY;
            
            applyTransform();
        }
    }

    // ===== FUNCIÓN ENDPAN (SIN CAMBIOS RESPECTO AL ANTERIOR) =====
    function endPan(e) {
        if (pinchState.isPinching || panState.isPanning) {
             // Actualizamos lastX/Y con la posición final ya limitada
             panState.lastX = panState.currentX;
             panState.lastY = panState.currentY;
        }
        pinchState.isPinching = false;
        panState.isPanning = false;
    }

    // --- FIN: FUNCIONES DE ZOOM Y PAN ---

    function initLottieAnimation() {
            const lottieContainer = document.getElementById('lottie-pizza-on');
            if (typeof lottie !== 'undefined' && lottieContainer) {
                 try {
                    lottie.loadAnimation({
                        container: lottieContainer,
                        renderer: 'svg',
                        loop: true,
                        autoplay: true,
                        path: '/pizzaon/img/assets/pizzaon.json', // Verify path
                        assetsPath: '/pizzaon/img/assets/images/' // Verify path for images
                    });
                } catch (error) { console.error("Lottie animation failed to load:", error); }
            } else { console.warn("Lottie library not found or container missing."); }
    }


    function positionButtonArrows() {
        const buttons = document.querySelectorAll('.swiper-slide.bienvenida-slide .boton-largo');
        buttons.forEach(button => {
            const textSpan = button.querySelector('.button-text');
            const img = button.querySelector('img');
            if (textSpan && img) {
                 requestAnimationFrame(() => {
                     const originalDisplay = textSpan.style.display; textSpan.style.display = 'inline-block';
                    const buttonWidth = button.offsetWidth; const textWidth = textSpan.offsetWidth;
                    textSpan.style.display = originalDisplay;
                    if (buttonWidth === 0 || textWidth === 0) return;
                    img.style.position = 'absolute'; img.style.top = '50%'; img.style.transform = 'translateY(-50%)'; img.style.height = '20px'; img.style.width = 'auto';
                     const textCenterOffset = buttonWidth / 2; const textRightEdgeOffset = textCenterOffset + (textWidth / 2); const textLeftEdgeOffset = textCenterOffset - (textWidth / 2); const arrowPadding = 10;
                    if (button.classList.contains('boton-pizzas-desnudo')) { img.style.left = `${textRightEdgeOffset + arrowPadding}px`; img.style.right = 'auto'; }
                    else if (button.classList.contains('boton-masa')) { img.style.right = `${buttonWidth - textLeftEdgeOffset + arrowPadding}px`; img.style.left = 'auto'; }
                 });
            }
        });
    }

    // --- INITIALIZE (===== MODIFICADO: 'slideToLoop' cambiado a 'slideTo' =====) ---
    async function initialize() {
        // Fetch data
        const [pizzasData, sectoresData] = await Promise.all([ fetchData('/pizzas'), fetchData('/sectores') ]);

         // Ensure PIZZAS global has data
         if (pizzasData && pizzasData.length > 0) { window.PHP_PIZZAS = pizzasData; }
         else if (!window.PHP_PIZZAS || window.PHP_PIZZAS.length === 0) { console.error("Failed to load pizza data."); showMessage("Error: No se pudieron cargar las pizzas.", "error"); return; }
         const currentPizzas = window.PHP_PIZZAS; // Use the global variable

        // Render pizzas and setup basics if data loaded
        if (currentPizzas.length > 0) {
            renderPizzas(currentPizzas);
            // Setup buttons in welcome slide
            const menuButton = document.querySelector('.bienvenida-slide .boton-menu'); 
            if (menuButton) menuButton.addEventListener('click', () => swiper?.slideTo(0, 500));
            
            const pizzasButton = document.querySelector('.bienvenida-slide .boton-pizzas-desnudo'); 
            if (pizzasButton) pizzasButton.addEventListener('click', () => swiper?.slideTo(3, 500));
            
            const goodLuckButton = document.querySelector('.bienvenida-slide .boton-goodluck'); 
            if (goodLuckButton) goodLuckButton.addEventListener('click', chooseRandomPizza);
            
            const masaButton = document.querySelector('.bienvenida-slide .boton-masa'); 
            if (masaButton) masaButton.addEventListener('click', () => swiper?.slideTo(1, 500));
            
            // CORRECCIÓN: Inicializar Swiper PRIMERO, ya que otros componentes dependen de él.
            initSwiper();
            // --- Fin de la Corrección ---
            
            // --- Mano arrastrable script ---
            const contenedorMovil = document.getElementById('contenedor-movil');
            const contenedorPrincipalBienvenida = document.querySelector('.bienvenida-slide .contenedor-principal');
            const manoFijaPlaceholder = document.getElementById('mano-fija-placeholder');
            if (contenedorMovil && contenedorPrincipalBienvenida && manoFijaPlaceholder) {
                // --- INICIO DE LA MODIFICACIÓN: Declaración de variables movida al inicio ---
                let shiftX, shiftY, isDraggingHand = false, handHasBeenPositioned = false;
                // --- FIN DE LA MODIFICACIÓN ---

                const alinearManos = () => { 
                    if (handHasBeenPositioned) return; 

                    requestAnimationFrame(() => { const contenedorRect = contenedorPrincipalBienvenida.getBoundingClientRect(); const manoFijaRect = manoFijaPlaceholder.getBoundingClientRect(); if (manoFijaRect.width === 0 || manoFijaRect.height === 0 || contenedorRect.width === 0) return; const topInicial = manoFijaRect.top - contenedorRect.top; const leftInicial = manoFijaRect.left - contenedorRect.left; const maxLeft = contenedorRect.width - contenedorMovil.offsetWidth; const maxTop = contenedorRect.height - contenedorMovil.offsetHeight; contenedorMovil.style.top = `${Math.max(0, Math.min(topInicial, maxTop))}px`; contenedorMovil.style.left = `${Math.max(0, Math.min(leftInicial, maxLeft))}px`; contenedorMovil.style.visibility = 'visible'; }); 
                };

                const onHandDown = (e) => { if (e.type === 'mousedown' && e.button !== 0) return; e.preventDefault(); e.stopPropagation(); isDraggingHand = true; contenedorMovil.style.cursor = 'grabbing'; contenedorMovil.style.zIndex = '1000'; if (swiper) swiper.allowTouchMove = false; const itemRect = contenedorMovil.getBoundingClientRect(); const clientX = e.clientX || e.touches?.[0]?.clientX; const clientY = e.clientY || e.touches?.[0]?.clientY; if (clientX === undefined || clientY === undefined) return; shiftX = clientX - itemRect.left; shiftY = clientY - itemRect.top; document.addEventListener('mousemove', onHandMove); document.addEventListener('mouseup', onHandUp); document.addEventListener('touchmove', onHandMove, { passive: false }); document.addEventListener('touchend', onHandUp); };
                const onHandMove = (e) => { if (!isDraggingHand) return; e.preventDefault(); const parentRect = contenedorPrincipalBienvenida.getBoundingClientRect(); const clientX = e.clientX || e.touches?.[0]?.clientX; const clientY = e.clientY || e.touches?.[0]?.clientY; if (clientX === undefined || clientY === undefined) return; let newLeftViewport = clientX - shiftX; let newTopViewport = clientY - shiftY; let newLeft = newLeftViewport - parentRect.left; let newTop = newTopViewport - parentRect.top; newLeft = Math.max(0, Math.min(newLeft, parentRect.width - contenedorMovil.offsetWidth)); newTop = Math.max(0, Math.min(newTop, parentRect.height - contenedorMovil.offsetHeight)); contenedorMovil.style.left = `${newLeft}px`; contenedorMovil.style.top = `${newTop}px`; handHasBeenPositioned = true; };
                const onHandUp = () => { 
                    if (!isDraggingHand) return; 
                    isDraggingHand = false; 
                    contenedorMovil.style.cursor = 'grab'; 
                    contenedorMovil.style.zIndex = '10'; 
                    if (swiper) swiper.allowTouchMove = true; 
                    document.removeEventListener('mousemove', onHandMove); document.removeEventListener('mouseup', onHandUp); document.removeEventListener('touchmove', onHandMove); document.removeEventListener('touchend', onHandUp); 
                    handHasBeenPositioned = true; 
                    // --- INICIO DE LA MODIFICACIÓN: Guardar posición ---
                    const currentPosition = { top: contenedorMovil.style.top, left: contenedorMovil.style.left };
                    sessionStorage.setItem('handPosition', JSON.stringify(currentPosition));
                    // --- FIN DE LA MODIFICACIÓN ---
                };
                contenedorMovil.addEventListener('mousedown', onHandDown); contenedorMovil.addEventListener('touchstart', onHandDown, { passive: false });
                
                // --- INICIO: LÓGICA DE CARGA Y ALINEACIÓN ---
                const savedHandPosition = JSON.parse(sessionStorage.getItem('handPosition'));
                if (savedHandPosition) {
                    contenedorMovil.style.top = savedHandPosition.top;
                    contenedorMovil.style.left = savedHandPosition.left;
                    contenedorMovil.style.visibility = 'visible';
                    handHasBeenPositioned = true;
                }

                // --- MODIFICACIÓN: Sin loop, usamos 'activeIndex' ---
                const alignHandler = () => { if (swiper?.activeIndex === 2) alinearManos(); };
                window.addEventListener('resize', () => { handHasBeenPositioned = false; alignHandler(); });
                swiper?.on('slideChange', alignHandler); 
                if (swiper?.activeIndex === 2 && !handHasBeenPositioned) alinearManos();
            } else { console.warn("Could not find elements for draggable hand feature."); }
            // --- FIN: Script de mano arrastrable ---

            positionButtonArrows();
            window.addEventListener('resize', positionButtonArrows);

            initDraggableLabels();
            initInfoPanelDrag();
            initLottieAnimation();

            // Listener for Customize button
            swiperWrapper?.addEventListener('click', (e) => {
                if (e.target.classList.contains('customize-pizza-btn')) {
                    const slide = e.target.closest('.swiper-slide.pizza-slide'); if (!slide) return;
                    const pizzaIndexOriginal = parseInt(slide.dataset.pizzaIndex);
                    if (!isNaN(pizzaIndexOriginal) && currentPizzas[pizzaIndexOriginal]) {
                        const pizzaBase = currentPizzas[pizzaIndexOriginal];
                        sessionStorage.removeItem('customPizzaState'); sessionStorage.removeItem('customPizzaStateLoaded'); sessionStorage.removeItem('basePizzaData'); sessionStorage.removeItem('basePizzaIdForCustomization');
                        sessionStorage.setItem('basePizzaIdForCustomization', pizzaBase.id);
                        console.log("Saving basePizzaIdForCustomization:", pizzaBase.id);
                        window.location.href = 'personalizar.php';
                    } else { console.error("Could not find base pizza data idx:", pizzaIndexOriginal); showMessage("Error al personalizar.", "error"); }
                }
            });

            // Listener for pizza list (slide 0) - View/Image click
            const pizzaListContainer = document.getElementById('pizzaListContainer');
            if (pizzaListContainer) {
                pizzaListContainer.addEventListener('click', function(e) {
                     const itemElement = e.target.closest('.pizza-item'); if (!itemElement) return;
                     
                     if (e.target.classList.contains('view-pizza-btn') || e.target.closest('.pizza-image-container')) {
                         e.stopPropagation(); openImageModal(itemElement.dataset);
                     } else if (e.target.classList.contains('plus-btn')) {
                         e.stopPropagation();
                         const pizzaData = {
                             id: parseInt(itemElement.dataset.id),
                             nombre: itemElement.dataset.nombre,
                             precio: itemElement.dataset.precio,
                             imagen: itemElement.dataset.imagen
                         };
                         addToCart(pizzaData);
                         showMessage(`¡${pizzaData.nombre} añadido al carrito!`, 'success');
                     } else if (e.target.classList.contains('minus-btn')) {
                         e.stopPropagation();
                         decreaseQuantity(itemElement.dataset.id);
                     } else if (e.target.classList.contains('personalize-btn')) {
                         e.stopPropagation();
                         const pizzaId = itemElement.dataset.id;
                         sessionStorage.removeItem('customPizzaState');
                         sessionStorage.removeItem('customPizzaStateLoaded');
                         sessionStorage.removeItem('basePizzaData');
                         sessionStorage.setItem('basePizzaIdForCustomization', pizzaId);
                         window.location.href = 'personalizar.php';
                     }
                });
            }
        } // End if (currentPizzas.length > 0)

        // Setup sectors if data loaded
        if (sectoresData) { sectors = sectoresData; renderSectors(); }
        else { console.warn("Failed to load sector data."); }

        // --- Listeners Carrito, Modal, Checkout ---
        if (cartButton) cartButton.addEventListener('click', () => { if(cartModal) cartModal.classList.add('visible'); updateCartUI(); });
        if (closeCartButton) closeCartButton.addEventListener('click', () => cartModal?.classList.remove('visible'));

        // --- INICIO: LISTENER BOTÓN HOME (===== MODIFICADO: 'slideToLoop' a 'slideTo' =====) ---
        if (homeButton) {
            homeButton.addEventListener('click', () => {
                // CORRECCIÓN: El botón Home siempre debe ir al slide 2 (Bienvenida)
                swiper?.slideTo(2, 500);
            });
        }
        // --- FIN: LISTENER BOTÓN HOME AÑADIDO ---

        if (cartItemsContainer) {
            cartItemsContainer.addEventListener('click', (event) => {
                 const target = event.target;
                 const cartItemElement = target.closest('.cart-item');
                 if (!cartItemElement) return;
                 const itemIndex = parseInt(cartItemElement.dataset.index);
                if (target.classList.contains('remove-from-cart-btn')) {
                    if (!isNaN(itemIndex) && cart[itemIndex]) {
                         cart.splice(itemIndex, 1); localStorage.setItem('pizzaCart', JSON.stringify(cart)); updateCartUI(); showMessage("Pizza eliminada del carrito.", "success");
                    }
                } else if (target.classList.contains('edit-cart-item-btn')) {
                     if (!isNaN(itemIndex)) {
                          sessionStorage.removeItem('customPizzaState'); sessionStorage.removeItem('customPizzaStateLoaded'); sessionStorage.removeItem('basePizzaData'); sessionStorage.removeItem('basePizzaForCustomization');
                          window.location.href = `personalizar.php?editIndex=${itemIndex}`;
                     }
                }
            });
        }
        if (metodoPagoSelect && pagoMovilForm) {
             metodoPagoSelect.addEventListener('change', () => { pagoMovilForm.classList.toggle('visible', metodoPagoSelect.value === 'pago-movil'); });
             pagoMovilForm.classList.toggle('visible', metodoPagoSelect.value === 'pago-movil');
        }
        if (sectorSelect && cartDeliverySpan && cartTotalSpan) {
            sectorSelect.addEventListener('change', () => {
                const selectedSectorName = sectorSelect.value;
                 deliveryCost = 0;
                 if (selectedSectorName && sectors) { const selectedSectorData = sectors.find(s => s.nombre === selectedSectorName); if (selectedSectorData) { deliveryCost = parseFloat(selectedSectorData.costoDelivery) || 0; } }
                const subtotal = cart.reduce((acc, item) => acc + (parseFloat(item.price) * (item.cantidad || 1)), 0);
                cartDeliverySpan.textContent = `$${deliveryCost.toFixed(2)}`;
                cartTotalSpan.textContent = `$${(subtotal + deliveryCost).toFixed(2)}`;
            });
             sectorSelect.dispatchEvent(new Event('change'));
        }
        if (placeOrderButton) {
            placeOrderButton.addEventListener('click', async () => {
                if (cart.length === 0) { showMessage('El carrito está vacío.', 'error'); return; }
                 const nombreCompleto = document.getElementById('nombreCompleto')?.value.trim();
                 const cedula = document.getElementById('cedula')?.value.trim();
                 const sectorEntrega = document.getElementById('sector')?.value;
                 const direccionExacta = document.getElementById('direccion')?.value.trim();
                 const metodoPago = document.getElementById('metodoPago')?.value;
                 if (!nombreCompleto || !cedula || !sectorEntrega || !direccionExacta) { showMessage('Por favor, completa Nombre, Cédula, Sector y Dirección.', 'error'); return; }
                 let datosPagoMovil = null;
                 if (metodoPago === 'pago-movil') {
                     const banco = document.getElementById('banco')?.value.trim(); const telefono = document.getElementById('telefono')?.value.trim(); const referencia = document.getElementById('referencia')?.value.trim();
                      if (!banco || !telefono || !referencia) { showMessage('Completa los datos de Pago Móvil (Banco, Teléfono, Referencia).', 'error'); return; }
                      datosPagoMovil = { banco, telefono, referencia };
                 }
                 const subtotal = cart.reduce((acc, item) => acc + (parseFloat(item.price) * (item.cantidad || 1)), 0);
                 const total = subtotal + deliveryCost;
                const orderPayload = {
                    cliente: { nombreCompleto, cedula },
                    pizzas: cart.map(item => ({ id: item.isCustom ? item.baseId : item.id, nombre: item.name, cantidad: item.cantidad || 1, precio_unitario: item.price, is_custom: item.isCustom, ingredientes: item.isCustom ? item.ingredientesPersonalizados.map(ing => ({ id: ing.id, nombre: ing.nombre, raciones: ing.raciones })) : null })),
                    subtotal: subtotal, costo_delivery: deliveryCost, total: total, sector_entrega: sectorEntrega, direccion_exacta: direccionExacta, metodo_pago: metodoPago, datos_pago_movil: datosPagoMovil
                };
                 placeOrderButton.disabled = true; placeOrderButton.textContent = 'Procesando...';
                try {
                    const response = await fetch(`${API_BASE_URL}/ordenes.php`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(orderPayload) });
                    const responseText = await response.text(); console.log("Order Response Text:", responseText);
                    if (!response.ok) {
                         let errorMessage = `Error ${response.status}: ${response.statusText}`;
                         try { const errorData = JSON.parse(responseText); errorMessage = errorData.message || errorMessage; } catch (parseError) { if(responseText) errorMessage = responseText.substring(0, 100); }
                        throw new Error(errorMessage);
                    }
                     let result = {};
                     try { result = JSON.parse(responseText); } catch (parseError) { throw new Error("Respuesta inválida del servidor."); }
                    showMessage(`¡Pedido #${result.numeroOrden || 'confirmado'} enviado!`, 'success');
                    cart = []; localStorage.removeItem('pizzaCart'); updateCartUI(); cartModal?.classList.remove('visible');
                     document.getElementById('checkoutForm')?.reset(); // Reset checkout form by ID if it has one
                     pagoMovilForm?.classList.remove('visible');
                } catch (error) {
                    console.error('Error al enviar el pedido:', error);
                    showMessage(`Error: ${error.message}`, 'error');
                } finally {
                     placeOrderButton.disabled = false; placeOrderButton.textContent = 'Confirmar Pedido';
                }
            });
        }

        // --- Listeners Zoom ---
         if (closePizzaModal) closePizzaModal.addEventListener('click', closeImageModal);
         if (zoomOutBtn) zoomOutBtn.addEventListener('click', zoomOut);
         if (pizzaImageModal) pizzaImageModal.addEventListener('click', (e) => { if (e.target === pizzaImageModal && !isZoomed) closeImageModal(); });
         const zoomArea = pizzaZoomContainer;
         if (zoomArea) {
             zoomArea.addEventListener('dblclick', handleDoubleClick);
             zoomArea.addEventListener('mousedown', startPan);
             document.addEventListener('mousemove', doPan);
             document.addEventListener('mouseup', endPan);
             zoomArea.addEventListener('touchstart', startPan, { passive: false });
             zoomArea.addEventListener('touchend', handleDoubleTap);
             document.addEventListener('touchmove', doPan, { passive: false });
             document.addEventListener('touchend', endPan);
         }

        updateCartCount(); // Initial cart count update
    }

    // --- GET URL PARAMETER ---
     function getUrlParameter(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        const regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        const results = regex.exec(location.search);
        return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
    }


    // --- START ---
    initialize();
});