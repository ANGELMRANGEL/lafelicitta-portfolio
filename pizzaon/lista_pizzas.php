<?php
// Incluye la conexión a la base de datos.
// Asume que db_connect.php está en 'backend/api_php/db_connect.php'
include 'backend/api_php/db_connect.php';

// Consulta para seleccionar todas las pizzas con los campos necesarios
$sql = "SELECT id, nombre, descripcion, precio, imagen FROM pizzas";
$result = $conn->query($sql);

$pizzas = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $pizzas[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Pizzas</title>
    <link rel="icon" href="/pizzeria/img/logo_principal.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@400;700;900&display=swap" rel="stylesheet">
    
    <style>
        /* --- ESTILOS BASE Y FONDO NEGRO --- */
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            background-color: #000000; /* Fondo totalmente negro */
            font-family: 'League Spartan', sans-serif;
            color: #fff;
            -webkit-tap-highlight-color: transparent; 
        }

        /* --- ESTILOS DEL BANNER ROJO (MENU) --- */
        .title-bg {
            background-color: #c90022;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 100;
            padding: 15px 0;
            box-shadow: 0 4px 10px rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .menu-title {
            font-size: 2rem; 
            font-weight: 900; 
            color: #d2d2d2;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .cart-button { position: absolute; right: 20px; background-color: rgba(0,0,0,0.3); color: white; border-radius: 9999px; padding: 0.5rem; border: none; cursor: pointer; transition: background-color 0.3s; outline: none; display: flex; align-items: center; justify-content: center; }
        .cart-button:hover { background-color: #DC2626; }
        .cart-button svg { height: 1.5rem; width: 1.5rem; }
        .cart-count { position: absolute; top: 0; right: 0; display: inline-flex; align-items: center; justify-content: center; padding: 0.25rem 0.5rem; font-size: 0.75rem; font-weight: bold; color: white; background-color: #F59E0B; border-radius: 9999px; transform: translate(50%, -50%); }

        /* --- CONTENEDOR PRINCIPAL DE LA LISTA --- */
        .pizza-list-container {
            padding-top: 100px; /* Espacio reservado para banner fijo (ajustado por JS) */
            padding-bottom: 20px;
        }

        /* --- ESTRUCTURA DE CADA ITEM CON CSS GRID --- */
        .pizza-item {
            display: grid;
            grid-template-columns: 100px 1fr; 
            grid-template-rows: auto auto auto; 
            gap: 5px 15px;
            padding: 15px;
            border-bottom: 1px solid #374151; 
            align-items: stretch;
        }
        
        .pizza-image-container {
            grid-column: 1 / 2;
            grid-row: 1 / 4; 
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 8px;
            background-color: #1f2937;
        }

        .pizza-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            min-height: 100px; 
        }

        .pizza-details-row {
            grid-column: 2 / 3;
            grid-row: 1 / 2; 
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 5px;
        }

        .pizza-info {
            flex-grow: 1;
        }

        .pizza-name {
            font-size: 1.25rem;
            font-weight: bold;
            color: #fff;
            margin: 0;
        }
        
        .pizza-price {
            font-size: 1.25rem;
            font-weight: bold;
            color: #F59E0B;
            margin: 0;
            padding-left: 10px;
            white-space: nowrap;
        }
        
        .pizza-description {
            grid-column: 2 / 3;
            grid-row: 2 / 3; 
            font-size: 0.9rem;
            color: #d1d5db;
            margin: 0;
            padding: 0;
        }
        
        .pizza-actions-row {
            grid-column: 2 / 3;
            grid-row: 3 / 4;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            width: 100%;
        }

        .actions-left {
            display: flex;
            gap: 8px;
        }

        .view-pizza-btn, .personalize-btn {
            flex: 0 1 auto;
            padding: 6px 12px;
            font-size: 0.75rem;
            font-weight: bold;
            border-radius: 9999px;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.1s;
            outline: none;
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
            white-space: nowrap;
            margin: 0;
            min-width: 70px;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid #c90022;
            background-color: transparent;
            color: #c90022;
            font-weight: bold;
            font-size: 1.5rem;
            display: flex;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            padding: 0;
            line-height: 0; /* Centrado vertical del caracter */
            transition: background-color 0.3s, color 0.3s;
            outline: none;
        }
        .qty-btn:hover { background-color: rgba(201, 0, 34, 0.1); }
        .qty-btn:active { background-color: #c90022; color: white; }

        .view-pizza-btn { background-color: #374151; color: #d1d5db; border: 1px solid #4b5563; }
        .view-pizza-btn:hover { background-color: #4b5563; color: #fff; }
        .personalize-btn { background-color: #c90022; color: white; }
        .personalize-btn:hover { background-color: #b91c1c; }

        .view-pizza-btn:active, .personalize-btn:active {
            transform: scale(0.95);
        }

        @media (max-width: 400px) {
             .pizza-item {
                 grid-template-columns: 80px 1fr;
             }
             .pizza-image-container img {
                 min-height: 80px;
             }
             .pizza-name, .pizza-price {
                 font-size: 1.1rem;
             }
             .view-pizza-btn, .personalize-btn, .add-to-cart-btn {
                 padding: 5px 10px;
                 font-size: 0.7rem;
             }
        }

    </style>
</head>
<body>
    
    <div class="title-bg">
        <h2 class="menu-title">MENÚ</h2>
        <button id="cartButton" class="cart-button">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span id="cartCount" class="cart-count">0</span>
        </button>
    </div>
    
    <div id="pizzaListContainer" class="pizza-list-container">
        <?php if (empty($pizzas)): ?>
            <p style="text-align: center; margin-top: 50px;">No hay pizzas disponibles en este momento.</p>
        <?php else: ?>
            <?php foreach ($pizzas as $pizza): ?>
                <div class="pizza-item" data-id="<?= $pizza['id']; ?>" data-nombre="<?= htmlspecialchars($pizza['nombre']); ?>" data-precio="<?= $pizza['precio']; ?>" data-imagen="<?= $pizza['imagen']; ?>">
                    <div class="pizza-image-container">
                        <img src="<?= $pizza['imagen']; ?>" alt="<?= htmlspecialchars($pizza['nombre']); ?>">
                    </div>
                    
                    <div class="pizza-details-row">
                        <div class="pizza-info">
                            <p class="pizza-name"><?= htmlspecialchars($pizza['nombre']); ?></p>
                        </div>
                        <p class="pizza-price">$<?= number_format($pizza['precio'], 2); ?></p>
                    </div>
                    
                    <p class="pizza-description">
                        <?= htmlspecialchars($pizza['descripcion']); ?>
                    </p>
                    <div class="pizza-actions-row">
                        <div class="actions-left">
                            <button class="view-pizza-btn">Ver</button>
                            <button class="personalize-btn" data-id="<?= $pizza['id']; ?>">Personalizar</button>
                        </div>
                        <div class="quantity-controls">
                            <button class="qty-btn minus-btn" data-id="<?= $pizza['id']; ?>">-</button>
                            <button class="qty-btn plus-btn" data-id="<?= $pizza['id']; ?>">+</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const isInIframe = window.self !== window.top;

        if (isInIframe) {
            const bannerElement = document.querySelector('.title-bg');
            
            if (bannerElement) {
                // bannerElement.style.paddingTop = '0px'; 
            }

            // --- Lógica de Swipe para comunicar con el padre Swiper (home.php) ---
            let touchstartX = 0;
            let touchendX = 0;
            // Aumentamos el umbral para asegurar que sea un movimiento deliberado
            const threshold = 70; 

            document.addEventListener('touchstart', e => {
                touchstartX = e.changedTouches[0].screenX;
            }, { passive: true }); // { passive: true } mejora la performance y no interfiere con el scroll

            document.addEventListener('touchend', e => {
                touchendX = e.changedTouches[0].screenX;
                handleGesture(); 
            }, { passive: true });

            function handleGesture() {
                const diffX = touchendX - touchstartX;
                
                if (Math.abs(diffX) < threshold) return; // Ignora movimientos pequeños

                if (diffX > 0) { // Swipe hacia la derecha (mover a slide 2: Bienvenida/Home)
                    // CLAVE: Esto te permite "salir" hacia la derecha a la diapositiva de inicio.
                    window.top.postMessage({ type: 'SLIDE_TO', index: 2 }, '*');
                } else if (diffX < 0) { // Swipe hacia la izquierda (mover a slide 1: Noir/Buscar)
                    window.top.postMessage({ type: 'SLIDE_TO', index: 1 }, '*');
                }
            }
        }

        // --- Funciones Básicas de Carrito (sin cambios) ---
        const cartButton = document.getElementById('cartButton');
        const cartCountSpan = document.getElementById('cartCount');
        const plusButtons = document.querySelectorAll('.plus-btn');
        const minusButtons = document.querySelectorAll('.minus-btn');
        
        function getCart() {
            try {
                const storage = isInIframe ? window.top.localStorage : localStorage;
                const cartData = storage.getItem('pizzaCart');
                return cartData ? JSON.parse(cartData) : [];
            } catch (e) {
                console.error("Error al obtener el carrito de localStorage:", e);
                return [];
            }
        }

        function setCart(cart) {
            try {
                const storage = isInIframe ? window.top.localStorage : localStorage;
                storage.setItem('pizzaCart', JSON.stringify(cart));
            } catch (e) {
                console.error("Error al guardar el carrito en localStorage:", e);
            }
        }

        function updateCartCount() {
            const cart = getCart();
            const totalItems = cart.reduce((sum, item) => sum + item.cantidad, 0);
            
            if (cartCountSpan) {
                cartCountSpan.textContent = totalItems;
            }
        }

        function addToCart(pizzaData) {
            let cart = getCart();
            const existingItemIndex = cart.findIndex(item => item.id === pizzaData.id && !item.ingredientesPersonalizados);

            if (existingItemIndex > -1) {
                cart[existingItemIndex].cantidad += 1;
            } else {
                cart.push({
                    id: pizzaData.id,
                    name: pizzaData.nombre,
                    price: parseFloat(pizzaData.precio),
                    imagen: pizzaData.imagen,
                    cantidad: 1,
                });
            }

            setCart(cart);
            updateCartCount();
            
            const message = `¡${pizzaData.nombre} añadido al carrito!`;
            // if (isInIframe) {
            //     window.top.postMessage({ type: 'UPDATE_CART_COUNT', message: message }, '*');
            // } else {
            //     // alert(message);
            // }
        }

        function decreaseQuantity(pizzaId) {
            let cart = getCart();
            // Buscamos el item (asumiendo que desde la lista son items estándar, no custom)
            const index = cart.findIndex(item => item.id === parseInt(pizzaId) && !item.ingredientesPersonalizados);
            
            if (index > -1) {
                if (cart[index].cantidad > 1) {
                    cart[index].cantidad -= 1;
                } else {
                    cart.splice(index, 1);
                }
                setCart(cart);
                updateCartCount();
                
                if (isInIframe) {
                    window.top.postMessage({ type: 'UPDATE_CART_COUNT', message: 'Cantidad actualizada' }, '*');
                }
            }
        }
        
        // --- Event Listeners ---
        plusButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation(); 
                
                const itemId = this.dataset.id;
                const itemElement = this.closest('.pizza-item');
                
                const pizzaData = {
                    id: parseInt(itemId),
                    nombre: itemElement.dataset.nombre,
                    precio: itemElement.dataset.precio,
                    imagen: itemElement.dataset.imagen,
                };
                
                addToCart(pizzaData);
            });
        });

        minusButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation();
                decreaseQuantity(this.dataset.id);
            });
        });
        
        // --- Botones Personalizar ---
        const personalizeButtons = document.querySelectorAll('.personalize-btn');
        personalizeButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation();
                const pizzaId = this.dataset.id;
                
                const storage = isInIframe ? window.top.sessionStorage : sessionStorage;
                const winLocation = isInIframe ? window.top.location : window.location;

                storage.removeItem('customPizzaState');
                storage.removeItem('customPizzaStateLoaded');
                storage.removeItem('basePizzaData');
                storage.setItem('basePizzaIdForCustomization', pizzaId);
                
                winLocation.href = 'personalizar.php';
            });
        });

        // --- Ajuste de Layout para Banner Fijo ---
        function adjustListPadding() {
            const banner = document.querySelector('.title-bg');
            const list = document.getElementById('pizzaListContainer');
            if (banner && list) {
                list.style.paddingTop = (banner.offsetHeight + 20) + 'px';
            }
        }
        window.addEventListener('resize', adjustListPadding);
        // Llamada inicial
        adjustListPadding();

        if (cartButton && !isInIframe) {
            cartButton.addEventListener('click', () => {
                alert("El carrito se abriría aquí si no fuera un iframe. Usa el botón del carrito de home.php.");
            });
        }

        updateCartCount();
    });
</script>
    
</body>
</html>