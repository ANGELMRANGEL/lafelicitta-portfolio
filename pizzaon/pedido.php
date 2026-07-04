<?php
// Definición de la URL base para la API, necesaria para el JavaScript.
$API_BASE_URL = '/pizzeria/backend/api_php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finalizar Compra</title>
    <link rel="icon" href="/pizzeria/img/logo_principal.png" type="image/png">
    <style>
        /* --- ESTILOS GENERALES Y DE FONDO --- */
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            background-color: #000000;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #fff;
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
        .header-title { font-size: 1.5rem; font-weight: bold; color: #EF4444; }
        .back-button { color: #fff; text-decoration: none; font-weight: bold; transition: color 0.3s; }
        .back-button:hover { color: #EF4444; }

        /* --- CONTENEDOR PRINCIPAL --- */
        .main-container {
            padding: 2rem 1.5rem;
            max-width: 800px;
            margin: 0 auto;
        }

        /* --- RESUMEN DEL PEDIDO --- */
        #orderSummary { margin-bottom: 2rem; }
        .summary-title { font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem; color: #EF4444; }
        .summary-item { display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 0; border-bottom: 1px solid #374151; }
        .summary-item:last-child { border-bottom: none; }
        .summary-item-name { font-weight: 500; }
        .summary-item-price { font-weight: bold; }

        /* --- TOTALES Y FORMULARIO --- */
        .totals, .checkout-form {
            background-color: #1f2937;
            padding: 1.5rem;
            border-radius: 1rem;
            border: 1px solid #374151;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        .checkout-form { margin-top: 2rem; }
        .totals-row { display: flex; justify-content: space-between; font-size: 1.125rem; margin-bottom: 0.5rem; }
        .totals-row.total { font-size: 1.5rem; font-weight: bold; margin-top: 0.5rem; }
        .form-grid { display: grid; grid-template-columns: 1fr; gap: 1rem; }
        @media (min-width: 768px) { .form-grid { grid-template-columns: 1fr 1fr; } .form-grid .col-span-2 { grid-column: span 2 / span 2; } }
        .form-group label { display: block; font-size: 0.875rem; font-weight: 500; color: #d1d5db; margin-bottom: 0.25rem; }
        .form-input, .form-select, .form-textarea { width: 100%; background-color: #374151; color: #fff; border: 1px solid #4b5563; border-radius: 0.375rem; padding: 0.5rem 0.75rem; box-sizing: border-box; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: #EF4444; box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.3); }
        #pagoMovilForm { display: none; }
        #pagoMovilForm.visible { display: grid; }
        .confirm-order-btn { width: 100%; background-color: #DC2626; color: white; font-weight: bold; padding: 0.75rem 1.5rem; border-radius: 9999px; margin-top: 1.5rem; border: none; cursor: pointer; transition: background-color 0.3s; }
        .confirm-order-btn:hover { background-color: #B91C1C; }
        /* --- NUEVO ESTILO PARA BOTÓN DESHABILITADO --- */
        .confirm-order-btn:disabled {
            background-color: #4b5563; /* Gris oscuro */
            cursor: not-allowed;
        }

        /* --- MENSAJES DE APP --- */
        #appMessage { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) scale(0); padding: 0.75rem 1.5rem; border-radius: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); z-index: 150; transition: transform 0.3s; }
        #appMessage.visible { transform: translateX(-50%) scale(1); }
        #appMessage.success { background-color: #10B981; color: white; }
        #appMessage.error { background-color: #EF4444; color: white; }
    </style>
</head>
<body>

    <header class="header">
        <h1 class="header-title">Finalizar Compra</h1>
        <a href="carrito.php" class="back-button">Volver al Carrito</a>
    </header>

    <main class="main-container">
        <div id="orderSummary">
            <h3 class="summary-title">Resumen de tu Pedido</h3>
            <!-- El resumen del pedido se renderizará aquí -->
        </div>

        <div class="totals">
            <div class="totals-row">
                <p>Subtotal:</p>
                <span id="cartSubtotal">$0.00</span>
            </div>
            <div class="totals-row">
                <p>Delivery:</p>
                <span id="cartDelivery">$0.00</span>
            </div>
            <div class="totals-row total">
                <p>Total a Pagar:</p>
                <span id="cartTotal">$0.00</span>
            </div>
        </div>

        <div id="checkoutForm" class="checkout-form">
            <h4 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem; text-align: center;">Tus Datos</h4>
            <div class="form-grid">
                <div class="form-group">
                    <label for="nombreCompleto">Nombre Completo</label>
                    <input type="text" id="nombreCompleto" required class="form-input">
                </div>
                <div class="form-group">
                    <label for="cedula">Número de Cédula</label>
                    <input type="text" id="cedula" required class="form-input">
                </div>
                <div class="form-group">
                    <label for="sector">Sector</label>
                    <select id="sector" required class="form-select">
                        <option value="">Selecciona tu sector</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="direccion">Dirección Exacta</label>
                    <textarea id="direccion" rows="2" required class="form-textarea"></textarea>
                </div>
                <div class="form-group col-span-2">
                    <label for="metodoPago">Método de Pago</label>
                    <select id="metodoPago" required class="form-select">
                        <option value="efectivo">Efectivo</option>
                        <option value="pago-movil">Pago Móvil</option>
                    </select>
                </div>
                <div id="pagoMovilForm" class="form-grid col-span-2">
                    <div class="form-group">
                        <label for="banco">Banco</label>
                        <input type="text" id="banco" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="text" id="telefono" class="form-input">
                    </div>
                    <div class="form-group col-span-2">
                        <label for="referencia">Referencia de Pago</label>
                        <input type="text" id="referencia" class="form-input">
                    </div>
                </div>
            </div>
            <button id="placeOrderButton" class="confirm-order-btn">Confirmar Pedido</button>
        </div>
    </main>

    <div id="appMessage"></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // --- CONFIG & STATE ---
    const API_BASE_URL = '<?= $API_BASE_URL; ?>';
    let cart = JSON.parse(localStorage.getItem('pizzaCart')) || [];
    let sectors = [];
    let deliveryCost = 0.00;

    // --- DOM ELEMENTS ---
    const orderSummaryContainer = document.getElementById('orderSummary');
    const cartSubtotalSpan = document.getElementById('cartSubtotal');
    const cartDeliverySpan = document.getElementById('cartDelivery');
    const cartTotalSpan = document.getElementById('cartTotal');
    const sectorSelect = document.getElementById('sector');
    const metodoPagoSelect = document.getElementById('metodoPago');
    const pagoMovilForm = document.getElementById('pagoMovilForm');
    const placeOrderButton = document.getElementById('placeOrderButton');
    const appMessage = document.getElementById('appMessage');

    // --- API FUNCTIONS ---
    async function fetchData(endpoint) {
        try {
            const response = await fetch(`${API_BASE_URL}${endpoint}.php`);
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return await response.json();
        } catch (error) {
            console.error(`Error al obtener los datos de ${endpoint}:`, error);
            return null;
        }
    }

    // --- UI FUNCTIONS ---
    function showMessage(message, type = 'success') {
        appMessage.textContent = message;
        appMessage.className = '';
        appMessage.id = 'appMessage';
        appMessage.classList.add(type, 'visible');
        setTimeout(() => { appMessage.classList.remove('visible'); }, 3000);
    }

    function renderSectors() {
        sectorSelect.innerHTML = '<option value="">Selecciona tu sector</option>';
        sectors.forEach(sector => {
            const option = document.createElement('option');
            option.value = sector.nombre;
            option.textContent = `${sector.nombre} ($${parseFloat(sector.costoDelivery).toFixed(2)})`;
            sectorSelect.appendChild(option);
        });
    }

    function updateOrderSummary() {
        let subtotal = 0;
        orderSummaryContainer.innerHTML = '<h3 class="summary-title">Resumen de tu Pedido</h3>';

        if (cart.length === 0) {
            orderSummaryContainer.innerHTML += '<p style="text-align: center; color: #9ca3af;">Tu carrito está vacío. <a href="home.php" style="color: #EF4444;">Vuelve al menú</a> para añadir algo.</p>';
            document.getElementById('checkoutForm').style.display = 'none';
            document.querySelector('.totals').style.display = 'none';
            return;
        }

        cart.forEach(item => {
            subtotal += item.price;
            const summaryItemHTML = `
                <div class="summary-item">
                    <span class="summary-item-name">${item.name}</span>
                    <span class="summary-item-price">$${item.price.toFixed(2)}</span>
                </div>
            `;
            orderSummaryContainer.innerHTML += summaryItemHTML;
        });

        cartSubtotalSpan.textContent = `$${subtotal.toFixed(2)}`;
        sectorSelect.dispatchEvent(new Event('change'));
    }

    // --- INITIALIZATION ---
    async function initialize() {
        if (cart.length === 0) {
            window.location.href = 'carrito.php';
            return;
        }

        const sectoresData = await fetchData('/sectores');
        if (sectoresData) {
            sectors = sectoresData;
            renderSectors();
        }
        updateOrderSummary();

        // Deshabilitar el botón de pedido inicialmente
        placeOrderButton.disabled = true;
        placeOrderButton.textContent = 'Selecciona un sector para continuar';

        // --- EVENT LISTENERS ---
        metodoPagoSelect.addEventListener('change', () => {
            pagoMovilForm.classList.toggle('visible', metodoPagoSelect.value === 'pago-movil');
        });

        sectorSelect.addEventListener('change', () => {
            const selectedSector = sectors.find(s => s.nombre === sectorSelect.value);
            deliveryCost = selectedSector ? parseFloat(selectedSector.costoDelivery) : 0;
            const subtotal = cart.reduce((acc, item) => acc + item.price, 0);
            const total = subtotal + deliveryCost;

            cartDeliverySpan.textContent = `$${deliveryCost.toFixed(2)}`;
            cartTotalSpan.textContent = `$${total.toFixed(2)}`;

            if (selectedSector) {
                placeOrderButton.disabled = false;
                placeOrderButton.textContent = `Confirmar Pedido - $${total.toFixed(2)}`;
            } else {
                placeOrderButton.disabled = true;
                placeOrderButton.textContent = 'Selecciona un sector para continuar';
            }
        });

        placeOrderButton.addEventListener('click', async () => {
            const nombreCompleto = document.getElementById('nombreCompleto').value;
            const cedula = document.getElementById('cedula').value;
            const direccion = document.getElementById('direccion').value;
            const sector = sectorSelect.value;
            const metodoPago = metodoPagoSelect.value;

            if (!nombreCompleto || !cedula || !direccion || !sector) {
                showMessage('Por favor, completa todos los campos del formulario.', 'error');
                return;
            }

            const subtotal = cart.reduce((acc, item) => acc + item.price, 0);
            const total = subtotal + deliveryCost;

            const orderPayload = {
                cliente: { nombreCompleto, cedula },
                pizzas: cart.map(item => ({
                    id: item.id,
                    nombre: item.name,
                    cantidad: 1, // Cada item es una pizza
                    precio: item.price,
                    ingredientesPersonalizados: item.ingredientesPersonalizados
                })),
                subtotal, deliveryCost, total,
                sectorEntrega: sector,
                direccionExacta: direccion,
                metodoPago,
                datosPagoMovil: metodoPago === 'pago-movil' ? {
                    banco: document.getElementById('banco').value,
                    telefono: document.getElementById('telefono').value,
                    referencia: document.getElementById('referencia').value
                } : null
            };

            try {
                const response = await fetch(`${API_BASE_URL}/ordenes.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(orderPayload)
                });

                if (!response.ok) {
                    const errorData = await response.json();
                    throw new Error(errorData.message || 'Error al procesar el pedido.');
                }

                const result = await response.json();
                showMessage(`¡Pedido #${result.numeroOrden} confirmado! Serás redirigido.`, 'success');
                localStorage.removeItem('pizzaCart');
                setTimeout(() => { window.location.href = 'home.php'; }, 3000);
            } catch (error) {
                console.error('Error al enviar el pedido:', error);
                showMessage(`Error al confirmar el pedido: ${error.message}`, 'error');
            }
        });
    }

    initialize();
});
</script>

</body>
</html>