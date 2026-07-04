<?php
// CLAVE 1: Usar require_once para evitar el error 500 por doble inclusión.
require_once 'backend/api_php/db_connect.php';

// Verificación de conexión (Mantenida)
if (!isset($conn) || $conn->connect_error) {
    http_response_code(500);
    // Este die se ejecuta si db_connect.php falla o tiene problemas de ruta.
    die("Error de conexión a la base de datos. Revisa db_connect.php y sus credenciales.");
}

// La consulta SQL con las columnas correctas de la tabla `pizzas`
$sql = "SELECT id, nombre, descripcion, precio, imagen, textura, etiqueta FROM pizzas";

$result = $conn->query($sql);

$pizzas = [];
if ($result) {
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            // Se elimina la lógica incorrecta que hacía referencia a 'stiker3'.
            // Ahora, los datos se añaden al array 'pizzas' directamente.
            $pizzas[] = $row;
        }
    }
}
$conn->close();

// La lista de pizzas se convierte a JSON para ser usada en JavaScript
$pizzas_json = json_encode($pizzas);

// Definición de la URL base para la API
$API_BASE_URL = '/pizzeria/backend/api_php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú de Pizzas</title>
    <link rel="icon" href="/pizzeria/img/logo_principal.png" type="image/png">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    
    <link rel="stylesheet" href="pizzaon.css">

    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.10.2/lottie.min.js"></script>
    <link rel="manifest" href="manifest.json">
    
    <meta name="theme-color" content="#ff0000"> <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="icons/icon-192x192.png">
</head>
<body>

    <header class="header">
        <button id="cartButton" class="cart-button" display="none">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span id="cartCount" class="cart-count">0</span>
        </button>

        <button id="homeButton" class="home-button">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 36 36" fill="currentColor" style="width: 36px; height: 36px;">
                <path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd" />
            </svg>
        </button>
        </header>
    <div class="swiper-container">
        <div class="swiper-wrapper">
            </div>
    </div>

    <div id="appMessage">Mensaje de prueba</div>

    <div id="cartModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Tu Carrito</h3>
                <button id="closeCartButton" class="close-button">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div id="cartItems">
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
                    <p>Total:</p>
                    <span id="cartTotal">$0.00</span>
                </div>
            </div>
            <div id="checkoutForm" class="checkout-form">
                <h4 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 1rem; text-align: center;">Detalles del Pedido</h4>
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
        </div>
    </div>

    <div id="pizzaImageModal" class="pizza-modal-overlay">
        <div class="pizza-modal-content">
            <button id="closePizzaModal" class="pizza-modal-close-btn">&times;</button>
            <div id="pizzaZoomContainer" class="pizza-zoom-container">
                <img id="modalPizzaImage" src="" alt="Vista de Pizza">
            </div>
            
            <div id="pizzaModalInfo" class="pizza-modal-info">
                <h4 id="modalPizzaName" class="pizza-modal-name"></h4>
                <p id="modalPizzaDescription" class="pizza-modal-description"></p>
            </div>
            <div id="zoomHint" class="zoom-hint">Haz doble click para acercarte</div>
        </div>
        <div id="zoomFooter" class="zoom-footer">
            <button id="zoomOutBtn">Volver</button>
        </div>
    </div>
    <script>
        // Define la variable global para que la use el JS externo
        window.PHP_PIZZAS = <?php echo $pizzas_json ?? '[]'; ?>;
    </script>
<script>
      if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
          // Registramos el SW. Es importante definir el scope.
          navigator.serviceWorker.register('/pizzaon/sw.js', { scope: '/pizzaon/' })
            .then(registration => {
              console.log('Service Worker registrado con éxito. Scope:', registration.scope);
            })
            .catch(err => {
              console.error('Error al registrar el Service Worker:', err);
            });
        });
      }
    </script>
    <script src="pizzaon.js" defer></script>

</body>
</html>