<?php
// Definición de la URL base para la API, necesaria para el JavaScript.
$API_BASE_URL = '/pizzeria/backend/api_php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tu Carrito de Compras</title>
    <link rel="icon" href="/pizzeria/img/logo_principal.png" type="image/png">
    <style>
        /* --- ESTILOS GENERALES Y DE FONDO --- */
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            background-color: #000000; /* Fondo totalmente negro */
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #fff; /* Texto blanco por defecto */
            -webkit-tap-highlight-color: transparent;
        }

        /* --- HEADER --- */
        .header {
            background-color: rgba(17, 24, 39, 0.95);
            padding: 1rem 1.5rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #EF4444; /* Rojo */
        }
        .back-button {
            color: #fff;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        .back-button:hover {
            color: #EF4444;
        }

        /* --- NUEVA ANIMACIÓN DE ACTUALIZACIÓN --- */
        @keyframes highlight-update {
            0% {
                background-color: #1f2937; /* Color normal del item */
            }
            50% {
                background-color: #2563eb; /* Un azul brillante para resaltar */
                transform: scale(1.02);
            }
            100% {
                background-color: #1f2937; /* Volver al color normal */
                transform: scale(1);
            }
        }
        .cart-item.updated-item {
            animation: highlight-update 1.5s ease-out;
        }
        /* --- CONTENEDOR PRINCIPAL --- */
        .main-container {
            padding: 2rem 1.5rem;
            max-width: 800px;
            margin: 0 auto;
        }

        /* --- ESTILOS DEL CARRITO --- */
        #cartItems {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .cart-item {
            display: grid;
            grid-template-columns: auto 1fr auto; /* Imagen | Detalles | Precio */
            gap: 1rem;
            background-color: #1f2937;
            padding: 1rem;
            border-radius: 1rem; /* Bordes un poco más redondeados */
            align-items: center;
        }
        /* --- NUEVO CONTENEDOR PARA IMAGEN Y BOTÓN PERSONALIZAR --- */
        .cart-item-image-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem; /* Espacio entre imagen y botón */
            flex-shrink: 0; /* Evita que se encoja */
            position: relative; /* CLAVE: Para posicionar los controles encima */
        }
        .cart-item-img {
            width: 5rem;
            height: 5rem;
            object-fit: cover;
            border-radius: 0.5rem;
        }
        .customize-btn-text {
            background-color: transparent;
            color: #EF4444; /* Rojo */
            border: 1px solid #EF4444;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: bold;
            text-decoration: none;
            transition: background-color 0.2s, color 0.2s;
        }
        .customize-btn-text:hover {
            background-color: #EF4444;
            color: #fff;
        }
        .cart-item-details { 
            flex-grow: 1; 
            min-width: 0; /* Permitir que el grid maneje el tamaño */
            text-align: left; /* Asegura alineación a la izquierda */
        }
        .cart-item-name { font-weight: 600; font-size: 1.125rem; }
        .cart-item-ingredients { font-size: 0.875rem; color: #d1d5db; margin: 0.25rem 0; }
        .cart-item-price { font-weight: bold; color: #EF4444; }
        
        /* --- NUEVOS CONTROLES DE CANTIDAD --- */
        .quantity-controls {
            /* Este contenedor ya no es necesario para agrupar, se elimina su estilo */
        }
        .quantity-btn {
            position: absolute;
            top: 50%; /* CLAVE: Posiciona el inicio del botón en el centro vertical */
            transform: translateY(-50%); /* CLAVE: Ajusta para centrar perfectamente el botón */
            background-color: rgba(0, 0, 0, 0.5); /* Círculo con opacidad */
            color: #fff;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: background-color 0.2s;
            z-index: 10;
        }
        .quantity-btn:hover { background-color: rgba(0, 0, 0, 0.8); }
        .remove-one-btn { left: 0.25rem; } /* Botón '-' a la izquierda */
        .add-one-btn { right: 0.25rem; } /* Botón '+' a la derecha */

        
        /* --- TOTALES Y FORMULARIO --- */
        .totals, .checkout-form {
            background-color: #1f2937;
            padding: 1.5rem;
            border-radius: 1rem;
            border: 1px solid #374151; /* Borde sutil */
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); /* Sombra más profesional */
        }
        .totals { margin-bottom: 2rem; } /* Espacio entre totales y la lista */
        .checkout-form { margin-top: 2rem; } /* Espacio sobre el formulario */

        .totals-row { display: flex; justify-content: space-between; font-size: 1.125rem; margin-bottom: 0.5rem; align-items: center; /* CLAVE: Alinea verticalmente el contenido */ }
        .totals-row p {
            margin: 0; /* CLAVE: Elimina el margen por defecto del párrafo que causa desalineación */
        }
        .totals-row.total { font-size: 1.5rem; font-weight: bold; margin: 0; padding: 0.5rem 0; } /* Ajuste para centrar y limpiar */
        .form-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        @media (min-width: 768px) { .form-grid { grid-template-columns: 1fr 1fr; } .form-grid .col-span-2 { grid-column: span 2 / span 2; } }
        .form-group label { display: block; font-size: 0.875rem; font-weight: 500; color: #d1d5db; margin-bottom: 0.25rem; }
        .form-input, .form-select, .form-textarea { width: 100%; background-color: #374151; color: #fff; border: 1px solid #4b5563; border-radius: 0.375rem; padding: 0.5rem 0.75rem; box-sizing: border-box; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: #EF4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.3); }
        #pagoMovilForm { display: none; }
        #pagoMovilForm.visible { display: grid; }
        .confirm-order-btn { 
            width: 100%; background-color: #DC2626; color: white; font-weight: bold; padding: 0.75rem 1.5rem; border-radius: 9999px; margin-top: 1.5rem; border: none; cursor: pointer; transition: background-color 0.3s; 
            box-sizing: border-box; /* CLAVE: Soluciona el desbordamiento del botón */
        }
        .confirm-order-btn:hover { background-color: #B91C1C; }

        /* --- MENSAJES DE APP --- */
        #appMessage { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) scale(0); padding: 0.75rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); z-index: 150; transition: transform 0.3s; }
        #appMessage.visible { transform: translateX(-50%) scale(1); }
        #appMessage.success { background-color: #10B981; color: white; }
        #appMessage.error { background-color: #EF4444; color: white; }
    </style>
</head>
<body>

    <header class="header">
        <h1 class="header-title">Tu Carrito</h1>
        <a href="home.php?slide=0" class="back-button">Añadir otra pizza</a>
    </header>

    <main class="main-container">
        <div class="totals" id="totals-section">
            <div class="totals-row total">
                <p>Pizzas (<span id="pizzaCount">0</span>)</p>
                <span id="cartSubtotal">$0.00</span>
            </div>
        </div>

        <div id="cartItems">
            <!-- Los items del carrito se renderizarán aquí -->
        </div>

        <div id="proceedToCheckout" style="display: none; margin-top: 2rem;">
            <a href="pedido.php" class="confirm-order-btn" style="text-align: center; display: block; text-decoration: none;">Procesar Pedido</a>
        </div>
    </main>

    <div id="appMessage"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // --- CONFIG & STATE ---
    let cart = JSON.parse(localStorage.getItem('pizzaCart')) || [];

    // --- DOM ELEMENTS ---
    const cartItemsContainer = document.getElementById('cartItems');
    const appMessage = document.getElementById('appMessage');

    // --- API FUNCTIONS ---

    // --- UI FUNCTIONS ---
    function showMessage(message, type = 'success') {
        appMessage.textContent = message;
        appMessage.className = '';
        appMessage.id = 'appMessage';
        appMessage.classList.add(type, 'visible');
        setTimeout(() => {
            appMessage.classList.remove('visible');
        }, 3000);
    }

    function updateCartUI() {
        cartItemsContainer.innerHTML = '';
        let subtotal = 0;
        const pizzaCountSpan = document.getElementById('pizzaCount');
        const cartSubtotalSpan = document.getElementById('cartSubtotal');
        const proceedButtonContainer = document.getElementById('proceedToCheckout');

        if (cart.length === 0) {
            cartItemsContainer.innerHTML = '<p style="text-align: center; color: #9ca3af;">El carrito está vacío. <a href="home.php" style="color: #EF4444;">Añade algo</a>.</p>';
            document.getElementById('totals-section').style.display = 'none';
            proceedButtonContainer.style.display = 'none';
        } else {
            document.getElementById('totals-section').style.display = 'block';
            proceedButtonContainer.style.display = 'block';
            cart.forEach((item, index) => {
                subtotal += item.price; // Cada item es una pizza, no hay que multiplicar por cantidad
                const cartItemHTML = `
                    <div class="cart-item" data-index="${index}">
                        <div class="cart-item-image-section">
                            <button class="quantity-btn remove-one-btn" title="Eliminar uno">−</button>
                            <button class="quantity-btn add-one-btn" title="Añadir otro igual">+</button>
                            <img src="${item.imagen || 'https://placehold.co/100x100/333333/FFFFFF?text=Pizza'}" alt="${item.name}" class="cart-item-img">
                            <a href="personalizar.php?editIndex=${index}" class="customize-btn-text">Personalizar</a>
                        </div>
                        <div class="cart-item-details">
                            <h4 class="cart-item-name">${item.name}</h4>
                            <p class="cart-item-ingredients">${(item.ingredientesPersonalizados ? item.ingredientesPersonalizados.map(ing => ing.nombre).join(', ') : 'Pizza Clásica') || ''}</p>
                        </div>
                        <p class="cart-item-price">$${(item.price).toFixed(2)}</p>
                    </div>
                `;
                cartItemsContainer.innerHTML += cartItemHTML;
            });
        }

        pizzaCountSpan.textContent = cart.length;
        cartSubtotalSpan.textContent = `$${subtotal.toFixed(2)}`;
        localStorage.setItem('pizzaCart', JSON.stringify(cart));
    }

    // --- INITIALIZATION ---
    async function initialize() {
        updateCartUI();

        // --- LÓGICA DE ANIMACIÓN AL VOLVER DE EDITAR ---
        const urlParams = new URLSearchParams(window.location.search);
        const updatedIndex = urlParams.get('updatedIndex');

        if (updatedIndex !== null) {
            // Esperar un instante para asegurar que el DOM esté listo.
            setTimeout(() => {
                const updatedItem = document.querySelector(`.cart-item[data-index="${updatedIndex}"]`);
                if (updatedItem) {
                    updatedItem.classList.add('updated-item');
                    // Limpiar la clase después de la animación para que no se repita en re-renders.
                    updatedItem.addEventListener('animationend', () => {
                        updatedItem.classList.remove('updated-item');
                    }, { once: true });
                }
                // Limpiar la URL para que la animación no se repita si el usuario recarga la página.
                window.history.replaceState({}, document.title, "carrito.php");
            }, 100);
        }
        // --- EVENT LISTENERS ---
        cartItemsContainer.addEventListener('click', (event) => {
            const itemElement = event.target.closest('.cart-item');
            if (!itemElement) return;

            const itemIndex = parseInt(itemElement.dataset.index);

            if (event.target.closest('.remove-one-btn')) {
                cart.splice(itemIndex, 1);
                updateCartUI();
            }
            if (event.target.closest('.add-one-btn')) {
                const itemToClone = { ...cart[itemIndex] }; // Crea una copia del item
                cart.splice(itemIndex + 1, 0, itemToClone); // Inserta la copia justo después del original
                updateCartUI();
            }
        });
    }

    initialize();
});
</script>

</body>
</html>