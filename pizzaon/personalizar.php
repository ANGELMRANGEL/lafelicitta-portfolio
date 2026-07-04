<?php
session_start();
header('Content-Type: text/html; charset=utf-8');
error_reporting(0);
ini_set('display_errors', 0);

require_once 'backend/api_php/db_connect.php';

$API_BASE_URL = '/pizzaon/backend/api_php';
$db_error = null;

$pizzas_array = [];
if ($conn) {
    // MODIFICACIÓN CRUCIAL 1: Incluir 'no_keto' en la consulta de pizzas para la lógica de Masa Keto.
    $sql_pizzas = "SELECT id, nombre, descripcion, precio, imagen, textura, etiqueta, no_keto FROM pizzas";
    $result_pizzas = $conn->query($sql_pizzas);
    if ($result_pizzas && $result_pizzas->num_rows > 0) {
        while($row_pizza = $result_pizzas->fetch_assoc()) {
            $row_pizza['precio'] = (float) $row_pizza['precio'];
            $row_pizza['id'] = (string) $row_pizza['id'];
            // Asegurar que no_keto sea un booleano o entero simple.
            $row_pizza['no_keto'] = (int) $row_pizza['no_keto'];
            $pizzas_array[] = $row_pizza;
        }
        $result_pizzas->free();
    } elseif ($conn->error) {
        error_log("Error fetching pizzas in personalizar.php: " . $conn->error);
        $db_error = "Error al cargar datos de pizzas.";
    }
} else {
    error_log("Database connection failed early in personalizar.php");
    $db_error = "Error de conexión con la base de datos.";
}
$pizzas_json = json_encode($pizzas_array);

$paso_actual = isset($_GET['step']) ? max(1, min(3, (int)$_GET['step'])) : 1;
$editIndex = isset($_GET['editIndex']) && is_numeric($_GET['editIndex']) ? (int)$_GET['editIndex'] : null;

$masas = [];
$toppings = [];
$dips = [];
$todos_los_ingredientes_map = []; // Se llenará dinámicamente

// ID de la Masa Keto, estático para la lógica de negocio
$masaKetoId = '2'; 

$conn->close();

// ---------------------------------------------------------------------
// PHP TEMPORARY LOGIC TO READ INITIAL SESSION DATA FROM JAVASCRIPT
// ---------------------------------------------------------------------

$initial_pizza_data = [
    'nombre' => 'Crea tu Pizza', 
    'imagen' => '/pizzaon/img/pizza_placeholder.png'
];

// --- LÓGICA DE VISIBILIDAD DE MASA KETO ---
// Por defecto, asumimos que la Masa Keto NO debe mostrarse.
// El JavaScript de esta página se encargará de leer el `sessionStorage`
// y determinar si la pizza base permite la masa keto. Si lo permite,
// la variable `isBasePizzaNoKeto` se cambiará a `false` en el lado del cliente.
// El PHP simplemente renderiza la opción, y el JS la ocultará si es necesario.
$isBasePizzaNoKeto = true; // Valor por defecto, JS lo corregirá.

// Función de formato con 1 decimal para el PHP (solo para la carga inicial)
function formatPrice($price) {
    // Redondea al decimal más cercano y asegura que tenga un decimal
    return number_format(round($price, 1), 1, '.', '');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personalizando tu Pizza</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Jersey+10&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=League+Spartan:wght@400;700&family=Permanent+Marker&family=Rock+Salt&display=swap" rel="stylesheet">
            <link href="https://fonts.googleapis.com/css2?family=Jersey+10&display=swap" rel="stylesheet">
    <link rel="icon" href="/pizzaon/img/logo_principal.png" type="image/png">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#ff0000"> <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="icons/icon-192x192.png">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>

<style>
        body { 
            font-family: 'League Spartan', sans-serif; 
            background-color: #111827; 
            color: #e5e7eb; 
            /* FIX Viewport: Usar la altura real calculada por JS */
            min-height: var(--app-height, 100vh);
        }
        .step-wizard { display: flex; justify-content: space-around; margin-bottom: 1rem; padding: 0 1rem; }
        .step-wizard-item { display: flex; flex-direction: column; align-items: center; color: #9ca3af; text-align: center; flex: 1; }
        .step-wizard-item.current .step-wizard-dot { background-color: #c90022; color: #ffffff; border-color: #c90022;}
        .step-wizard-item.current .step-wizard-label { color: #c90022; font-weight: 600; }
        .step-wizard-item.completed .step-wizard-dot { background-color: #16a34a; border-color: #16a34a; color: white; }
        .step-wizard-item.completed .step-wizard-label { color: #16a34a; }
        .step-wizard-dot { width: 2.5rem; height: 2.5rem; border-radius: 50%; border: 2px solid #6b7280; display: flex; justify-content: center; align-items: center; font-weight: bold; margin-bottom: 0.5rem; transition: all 0.3s ease-in-out; }
        .step-wizard-label { font-size: 0.75rem; line-height: 1.2; max-width: 60px; font-weight: 500;}
        .step-content { display: none; animation: fadeIn 0.5s ease-in-out; }
        .step-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .ingredient-card { position: relative; background-color: #4d4a4a; border: 2px solid transparent; transition: all 0.2s ease-in-out; min-height: 120px; display: flex; flex-direction: column; justify-content: center; align-items: center; border-radius: 0.75rem; cursor: pointer; padding: 0.75rem; text-align: center; }
        .ingredient-card:hover { background-color: #4b5563; }
        .ingredient-card.selected { border-color: #c90022; box-shadow: 0 0 10px rgba(239, 68, 68, 0.5); background-color: #3b2c2c; }
        .ingredient-card .reset-btn, .ingredient-card .count-badge { display: none; }
        .ingredient-card.selected .reset-btn { display: flex; }
        .ingredient-card.selected .count-badge { display: inline-flex; }
* .ingredient-card input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
        .reset-btn { position: absolute; top: -0.6rem; right: -0.6rem; background-color: #c90022; color: white; border-radius: 50%; width: 1.6rem; height: 1.6rem; display: flex; justify-content: center; align-items: center; font-weight: bold; cursor: pointer; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.3); transition: background-color 0.2s; }
        .reset-btn:hover { background-color: #b91c1c; }
        .reset-btn svg { width: 0.9rem; height: 0.9rem;}
        .count-badge { 
            position: absolute; 
            bottom: 0.3rem; 
            right: 0.3rem; 
            background-color: #c90022; 
            color: white; 
            border-radius: 50%; 
            width: 1.4rem; 
            height: 1.4rem; 
            font-size: 0.7rem; 
            font-weight: bold; 
            pointer-events: none; 
            align-items: center;
            justify-content: center;
        }
        .ingredient-card .desc { font-size: 0.75rem; color: #d1d5db; margin-top: 4px; line-height: 1.3; }
        
        .topping-card {
            min-height: 90px;
        }

        .bg-gray-900 { background-color: #111827; } .bg-red-500 { background-color: #c90022; } .bg-red-600 { background-color: #c90022; } .bg-yellow-500 { background-color: #F59E0B; } .bg-green-600 { background-color: #16A34A; } .bg-green-700 { background-color: #15803D; } .bg-gray-800 { background-color: #1f2937;} .bg-gray-700 { background-color: #374151; } .bg-gray-600 { background-color: #4b5563; } .bg-gray-500 { background-color: #6b7280; } .border-gray-700 { border-color: #374151; } .text-red-600 { color: #c90022; } .text-gray-300 { color: #d1d5db; } .text-gray-400 { color: #9ca3af; } .hover\:bg-red-700:hover { background-color: #B91C1C; } .hover\:bg-green-700:hover { background-color: #14532D; } .hover\:bg-gray-500:hover { background-color: #6b7280; } .disabled\:opacity-50:disabled { opacity: 0.5; } .disabled\:cursor-not-allowed:disabled { cursor: not-allowed; }
        header { position: fixed; top: 0; left: 0; width: 100%; z-index: 50; }
        main { padding-top: 100px; }
        .header-logo-link img { height: 70px; width: auto; display: block; vertical-align: middle; }
        #backButton { background-color: #c90022; color: #e5e7eb; border: 2px solid #FFFFFF; padding: 0.5rem 2rem; border-radius: 9999px; font-weight: 600; text-decoration: none; transition: background-color 0.3s; display: inline-flex; align-items: center; justify-content: center; text-align: center; cursor: pointer; }
        #backButton:hover { background-color: #6b7280; }
        #prevButton, #nextButton, #finishButton {justify-content: center; align-items: center; text-align: center; background: #c90022;}
@media (min-width: 640px) {
        #prevButton {padding: 10px 47px;}
        #nextButton {padding: 10px 36px;}
        #finalizarButton {padding: 10px 40px;}
        #pizzaForm {margin-top: 70px;}
}
        .ingredient-card p { text-align: center; }
        .form-input-dark { @apply w-full px-4 py-2 rounded-md bg-gray-700 text-white border-gray-600 focus:outline-none focus:ring-2 focus:ring-red-500; }
        
        /* REGLA: Para el efecto de blur */
        .page-blurred {
            filter: blur(8px);
            opacity: 0.5;
            transition: all 0.5s ease-out;
            pointer-events: none;
        }

        /* REGLA: Estilos para la lista de ingredientes en el splash */
        #splashIngredientList li {
            opacity: 0;
            transform: translateX(-20px);
        }
        
        /* CORREGIDO: Asegurar que el overlay no intercepte clics */
        .hidden {
            display: none;
        }
        #splashOverlay {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ESTILO AÑADIDO: Toast Notification */
        #toast-notification.show {
            transform: translateY(0);
            opacity: 1;
        }
        #toast-notification {
            z-index: 150;
            transition-property: transform, opacity;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            transition-duration: 300ms;
        }

        /* Estilos de botones de acción para la modal */
        .modal-action-btn {
            font-weight: bold;
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
            padding-left: 1rem;
            padding-right: 1rem;
            border-radius: 9999px;
            transition-property: background-color;
            transition-duration: 0.15s;
            /* CAMBIO CLAVE: Quitamos width: 100% para que los botones se vean en línea */
            width: auto;
        }
        #modalEditAction, #splashEditAction {
            background-color: #4b5563; /* bg-gray-600 */
            color: white;
        }
        #modalEditAction:hover, #splashEditAction:hover {
            background-color: #6b7280; /* hover:bg-gray-500 */
        }
        #modalMenuAction, #splashMenuAction {
            background-color: #4b5563; /* bg-gray-600 */
            color: white;
        }
        #modalMenuAction:hover, #splashMenuAction:hover {
            background-color: #6b7280; /* hover:bg-gray-500 */
        }
        
            .footer-text {
            font-family: 'Jersey 10', sans-serif; /* Usamos la fuente 'Jersey 10' */
            font-size: 14px; 
            color: #9ca3af;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            }
            #pizzaForm {
                background-color: #000000
            }

            /* --- INICIO: ESTILOS COMPLETOS PARA LA MODAL DE ZOOM --- */
            .pizza-modal-overlay {
                position: fixed;
                inset: 0;
                background-color: rgba(0, 0, 0, 0.9);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 200;
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.3s, visibility 0.3s;
                padding: 10px;
                box-sizing: border-box;
            }
            .pizza-modal-overlay.visible {
                opacity: 1;
                visibility: visible;
            }
            .pizza-modal-content {
                position: relative; 
                width: 100%;
                display: flex; 
                flex-direction: column; 
                align-items: center;
            }
            .pizza-modal-close-btn {
                position: absolute; 
                top: 10px; 
                right: 20px;
                background-color: #fff; 
                color: #000; 
                border: none;
                width: 35px; 
                height: 35px; 
                border-radius: 50%;
                font-size: 1.5rem; 
                line-height: 1; 
                cursor: pointer;
                z-index: 10; 
                box-shadow: 0 4px 10px rgba(0,0,0,0.4);
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 0;
            }
            .pizza-zoom-container {
                width: 100%; 
                border-radius: 15px;
                overflow: hidden;
                touch-action: none;
            }
            .pizza-zoom-container.zoomed {
                border-radius: 0;
            }
            #modalPizzaImage {
                width: 100%; height: auto; display: block;
                transition: transform 0.3s ease-out;
                cursor: zoom-in;
            }
            .pizza-zoom-container.zoomed #modalPizzaImage { cursor: grab; }
            .pizza-modal-info { width: 100%; padding: 0 15px; box-sizing: border-box; text-align: center; margin-top: 15px; }
            .pizza-modal-name { font-size: 1.2rem; font-weight: bold; color: #ffffff; margin: 0 0 5px 0; }
            .pizza-modal-description { font-size: 1.2rem; font-weight: normal; color: #ffffff; margin: 0; line-height: 1.4; }
            .zoom-footer { position: fixed; bottom: 0; left: 0; width: 100%; padding: 20px; box-sizing: border-box; display: flex; justify-content: center; z-index: 210; transition: opacity 0.3s; }
            .zoom-footer.hidden { opacity: 0; pointer-events: none; }
            #zoomOutBtn { background-color: #fff; color: #1f2937; font-weight: bold; padding: 10px 25px; border-radius: 9999px; border: none; font-size: 1rem; cursor: pointer; box-shadow: 0 4px 15px rgba(0,0,0,0.5); }
            /* --- FIN: ESTILOS COMPLETOS PARA LA MODAL DE ZOOM --- */

            /* MODIFICACIÓN: Rejilla adaptable para evitar huecos */
            #masa-container,
            #toppings-container,
            #dips-container {
                display: grid;
                gap: 1rem; /* 1rem es equivalente a gap-4 en Tailwind */
                /* Crea columnas que tienen un mínimo de 140px pero pueden crecer para llenar el espacio */
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            }

    </style>
</head>
<body class="flex flex-col">
    <header class="pt-4 pb-2 px-6">
        <div class="container mx-auto flex justify-between items-center">
             <a href="/pizzaon/index.php" class="header-logo-link">
                 <img src="/pizzaon/img/assets/pizzaon.gif" alt="PizzaOn Logo Animado">
             </a>
             <a href="#" id="backButton">
                 Volver
             </a>
        </div>
    </header>

    <main class="flex-grow pb-2 mt-4">
          <?php if ($db_error): ?>
             <div class="container mx-auto px-4 sm:px-6 mb-4">
                 <p class="bg-red-800 text-white p-4 rounded-lg text-center"><?= htmlspecialchars($db_error) ?></p>
             </div>
          <?php endif; ?>

        <form id="pizzaForm" class="container mx-auto px-4 sm:px-6">
            <input type="hidden" name="step" id="currentStepInput" value="<?= $paso_actual ?>">
            <input type="hidden" name="editIndex" id="editIndexInput" value="<?= htmlspecialchars($editIndex ?? '') ?>">

            <div class="step-wizard">
                <div class="step-wizard-item" data-step="1"><div class="step-wizard-dot">1</div><div class="step-wizard-label">Masa</div></div>
                <div class="step-wizard-item" data-step="2"><div class="step-wizard-dot">2</div><div class="step-wizard-label">Toppings</div></div>
                <div class="step-wizard-item" data-step="3"><div class="step-wizard-dot">3</div><div class="step-wizard-label">Dips</div></div>
            </div>

            <div class="p-6 sm:p-8 rounded-3xl shadow-lg border border-gray-700">
                <div class="text-center<?php if ($paso_actual !== 1) echo 'hidden'; ?>" id="stepHeader">
                    <!-- MODIFICACIÓN: Añadido cursor-pointer para invitar al click -->
                    <img id="pizzaImage" src="<?= $initial_pizza_data['imagen'] ?>" alt="Vista Previa Pizza" class="w-40 h-40 sm:w-48 sm:h-48 rounded-full mx-auto mb-4 object-cover cursor-pointer">
                    <h2 id="pizzaNameTitle" class="text-2xl sm:text-3xl font-bold text-white"><?= $initial_pizza_data['nombre'] ?></h2>
                </div>

                <div id="step-1" class="step-content">
                    <h3 class="text-xl sm:text-2xl font-semibold text-gray-400 mb-2 text-center">Elige tu Masa</h3>
                    <!-- MODIFICACIÓN: Se quitan las clases 'grid', 'grid-cols-*' y 'gap-4' para usar el CSS de arriba -->
                    <div id="masa-container"></div>
                </div>

                <div id="step-2" class="step-content">
                    <h3 class="text-xl sm:text-2xl font-semibold text-white mb-2 text-center">Añade Toppings</h3>
                    <!-- MODIFICACIÓN: Se quitan las clases 'grid', 'grid-cols-*' y 'gap-4' -->
                    <div id="toppings-container"></div>
                </div>
                
                <div id="step-3" class="step-content">
                    <h3 class="text-xl sm:text-2xl font-semibold text-gray-400 mb-4 text-center">Añade Dips</h3>
                    <!-- MODIFICACIÓN: Se quitan las clases 'grid', 'grid-cols-*' y 'gap-4' -->
                    <div id="dips-container"></div>
                </div>
                    <div class="flex flex-col justify-between items-center gap-4 mt-6">
    
    
                            <div class="flex gap-4 w-full sm:w-auto justify-center order-2 sm:order-2">
                                <button type="button" id="prevButton" class="text-white font-semibold py-2 px-6 rounded-full hover:bg-red-700 transition-colors flex-1 sm:flex-none">Atrás</button>
                                
                                <button type="button" id="nextButton" class="text-white font-semibold rounded-full hover:bg-red-700 transition-colors flex-1 sm:flex-none flex justify-center items-center py-2 px-6">Siguiente</button>
                                
                                <button type="button" id="finishButton" class="bg-green-600 text-white font-semibold rounded-full hover:bg-green-700 transition-colors flex-1 sm:flex-none flex justify-center items-center py-2 px-6" style="display: none;">
                                    Añadir al Carrito
                                </button>
                                
                                <button type="button" id="finalizarButton" class="bg-green-600 text-white font-semibold py-2 px-6 rounded-full hover:bg-green-700 transition-colors flex-1 sm:flex-none flex justify-center items-center" style="display: none;">
                                    Finalizar...
                                </button>
                            </div>
                            <div class="text-center sm:text-left order-1 sm:order-1"><p class="text-2xl sm:text-3xl font-bold text-red-600" id="totalPriceDisplay">$0.0</p> </div>
                        </div>
                </div>
            </div>
        </form>

    </main>

            <footer class="text-white">
                        <div class="container mx-auto text-center text-sm">
                            <p class="footer-text">
                                PIZZAON BY AMWEB&copy;
                            </p>
                        </div>
                    </footer>

    <div id="splashOverlay" class="fixed inset-0 z-[100] hidden" aria-hidden="true" style="background-color: transparent;">
        <div id="splashContent" class="text-center max-w-md w-full p-4 pb-4" style="opacity: 0;">
            
            <img id="splashPizzaImage" src="" alt="Tu Pizza Personalizada" class="w-48 h-48 sm:w-64 sm:h-64 rounded-full mx-auto object-cover" style="opacity: 0;">
            
            <h2 id="splashPizzaName" class="text-3xl font-bold text-white mt-6" style="opacity: 0; transform: translateY(20px);"></h2>
            <p id="splashPizzaTag" class="text-lg text-yellow-600" style="opacity: 0; transform: translateY(20px);">Personalizada</p>
            
            <ul id="splashIngredientList" class="text-gray-300 space-y-1 list-none text-center mt-4 max-h-100 overflow-y-auto">
                    </ul>
            
            <p id="splashTotalPrice" class="text-3xl font-bold text-red-700 mt-6 mb-8" style="opacity: 0; transform: scale(0.5);"></p>
            
            <div id="splashActionButtons" class="flex justify-center gap-4 mt-8" style="opacity: 0; transform: translateY(20px);">
                <button type="button" id="splashEditAction" class="modal-action-btn bg-white hover:bg-grey-200 text-red-500">Editar</button>
                <button type="button" id="splashMenuAction" class="modal-action-btn bg-gray-600 hover:bg-gray-500 text-white">Menú</button>
            </div>
            <button type="button" id="splashAddToCartAction" class="modal-action-btn bg-red-600 hover:bg-red-700 text-white mt-4 w-40" style="opacity: 0; transform: translateY(20px);">Añadir al Carrito</button>
        </div>
    </div>

    <div id="toast-notification" class="fixed bottom-5 right-5 bg-green-600 text-white py-2 px-4 rounded-lg shadow-xl transition-transform transform translate-y-20 opacity-0 duration-300 ease-out z-[150]">
        <span id="toast-message"></span>
    </div>

    <!-- --- INICIO: HTML DE LA MODAL DE ZOOM (SIN HINT) --- -->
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
        </div>
        <div id="zoomFooter" class="zoom-footer hidden">
            <button id="zoomOutBtn">Volver</button>
        </div>
    </div>
    <!-- --- FIN: HTML DE LA MODAL DE ZOOM --- -->
    <style>

            .flex-grow {
                    background-color: #000000;
            }
            body {
                background-color: #000000;
            }
            .pt-4  {
                  background-color: #c90022;
            }
            .price {
                color: #c90022;
            }
    </style>

    <script>
        window.ALL_PIZZAS_DATA = <?= $pizzas_json ?? '[]'; ?>;
        // La data del mapa de ingredientes debe ser numérica para los cálculos.
        window.ALL_INGREDIENTS_MAP = {}; // Se llenará dinámicamente
        window.EDIT_INDEX = <?= json_encode($editIndex) ?>;
        // Pasa el ID de la Masa Keto (2) para la lógica de deselección si es necesario
        window.MASA_KETO_ID = <?= json_encode($masaKetoId) ?>;
        // MODIFICACIÓN: El valor de IS_BASE_PIZZA_NO_KETO ahora se determina en JavaScript
        // a partir de los datos de la pizza base guardados en sessionStorage.
        // El valor PHP ya no es relevante aquí.
        window.IS_BASE_PIZZA_NO_KETO = true; // Valor inicial por defecto
    </script>

    <script>
    /* FIX Viewport: Para la altura correcta del viewport en móviles (100vh) */
    const setAppHeight = () => {
        const doc = document.documentElement;
        // Calcula la altura del viewport y la guarda en una variable CSS
        doc.style.setProperty('--app-height', `${window.innerHeight}px`);
    };
    // Ejecuta al cargar y en cada redimensionamiento (ej. barra del navegador aparece/desaparece)
    window.addEventListener('resize', setAppHeight);
    setAppHeight();
    /* -------------------------------------------------------------------------- */

    // Referencias y variables globales
    let splashTimeline;
    let basePizzaId = null; 
    let isConfettiRunning = false;
    let modalCallbacks = {}; 
    let pendingPizza = null; // Variable para almacenar la pizza temporalmente

    // --- INICIO: ESTADO Y VARIABLES PARA LA MODAL DE ZOOM ---
    let isZoomed = false;
    let lastTap = 0;
    const minZoom = 1.0;
    const baseZoom = 1.9;
    const maxZoom = 4.0;
    let currentScale = minZoom;
    let panState = {
        isPanning: false,
        startX: 0,
        startY: 0,
        currentX: 0,
        currentY: 0,
        lastX: 0,
        lastY: 0
    };
    let pinchState = {
        isPinching: false,
        initialDistance: 0
    };
    // --- FIN: ESTADO Y VARIABLES PARA LA MODAL DE ZOOM ---



    function htmlspecialchars(str) { if (typeof str !== 'string') return ''; const map = { '&': '&amp;', '<': '&lt;', '>': '&lt;', '"': '&quot;', "'": '&#039;' }; return str.replace(/[&<>"']/g, m => map[m]); }
    
    // Función de formato de precio CLAVE: Redondea y fija a 1 decimal
    function formatPriceDisplay(price) {
        if (typeof price !== 'number' || isNaN(price)) return '0.0';
        // 1. Redondea al decimal más cercano (ej. 1.53 -> 1.5, 1.57 -> 1.6)
        const rounded = Math.round(price * 10) / 10;
        // 2. Fija la cadena para asegurar 1 dígito decimal (ej. 5.0)
        return rounded.toFixed(1);
    }
    
    // Función Toast (Estilo admin.html)
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast-notification');
        const toastMessage = document.getElementById('toast-message');
        if (!toast || !toastMessage) return; 

        toastMessage.textContent = message;
        // Reemplazar la clase de color existente
        toast.className = toast.className.replace(/bg-(green|red)-\d+/g, '');
        toast.classList.add(type === 'success' ? 'bg-green-600' : 'bg-red-600');
        toast.classList.add('show');

        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }
    
    // Funciones Modal no utilizadas
    function showConfirmModal(message, onEditCallback, onMenuCallback) {
        console.warn("showConfirmModal: Función obsoleta.");
    }
    function hideActionModal() {
        // Función obsoleta
    }

    // --- INICIO: FUNCIONES DE LA MODAL DE ZOOM ---
    function openImageModal(pizzaData) {
        const modal = document.getElementById('pizzaImageModal');
        const modalImage = document.getElementById('modalPizzaImage');
        const modalName = document.getElementById('modalPizzaName');
        const modalDesc = document.getElementById('modalPizzaDescription');
        
        if (!modal || !modalImage || !modalName || !modalDesc) {
            console.error("Error: Faltan elementos de la modal de zoom.");
            return;
        }

        modalImage.src = pizzaData.imagen || '/pizzaon/img/pizza_placeholder.png';
        modalName.textContent = pizzaData.nombre || "Pizza";
        modalDesc.textContent = pizzaData.descripcion || '';

        modal.classList.add('visible');
        pageElements.forEach(el => el && el.classList.add('page-blurred'));
        zoomOut();
    }

    function closeImageModal() {
        const modal = document.getElementById('pizzaImageModal');
        if (!modal) return;
        modal.classList.remove('visible');
        
        pageElements.forEach(el => el && el.classList.remove('page-blurred'));
        if (isZoomed) zoomOut();
    }

    function getDistance(touch1, touch2) {
        const dx = touch1.clientX - touch2.clientX;
        const dy = touch1.clientY - touch2.clientY;
        return Math.sqrt(dx * dx + dy * dy);
    }

    function applyTransform() {
        const modalImage = document.getElementById('modalPizzaImage');
        const zoomContainer = document.getElementById('pizzaZoomContainer');
        if (!modalImage || !zoomContainer) return;

        const scale = currentScale;
        const containerRect = zoomContainer.getBoundingClientRect();
        const imgWidth = modalImage.offsetWidth;
        const imgHeight = modalImage.offsetHeight;
        const scaledWidth = imgWidth * scale;
        const scaledHeight = imgHeight * scale;
        const maxPanX = Math.max(0, (scaledWidth - containerRect.width) / 2);
        const maxPanY = Math.max(0, (scaledHeight - containerRect.height) / 2);

        panState.currentX = Math.max(-maxPanX, Math.min(maxPanX, panState.currentX));
        panState.currentY = Math.max(-maxPanY, Math.min(maxPanY, panState.currentY));
        
        modalImage.style.transform = `scale(${scale}) translate(${panState.currentX / scale}px, ${panState.currentY / scale}px)`;
    }

    function zoomIn(e) {
        const zoomContainer = document.getElementById('pizzaZoomContainer');
        const zoomFooter = document.getElementById('zoomFooter');
        const pizzaModalInfo = document.getElementById('pizzaModalInfo');
        const modalImage = document.getElementById('modalPizzaImage');
        const closeBtn = document.getElementById('closePizzaModal');
        if (!zoomContainer || !zoomFooter || !pizzaModalInfo || !modalImage || !closeBtn) return;

        isZoomed = true;
        currentScale = baseZoom;

        zoomContainer.classList.add('zoomed');
        zoomFooter.classList.remove('hidden');
        pizzaModalInfo.style.display = 'none';
        closeBtn.style.display = 'none';

        const rect = zoomContainer.getBoundingClientRect();
        const eventX = e.pageX || e.clientX;
        const eventY = e.pageY || e.clientY;
        const originX = eventX - rect.left - window.scrollX;
        const originY = eventY - rect.top - window.scrollY;

        modalImage.style.transformOrigin = `${originX}px ${originY}px`;
        panState = { isPanning: false, startX: 0, startY: 0, currentX: 0, currentY: 0, lastX: 0, lastY: 0 };
        applyTransform();
    }

    function zoomOut() {
        const zoomContainer = document.getElementById('pizzaZoomContainer');
        const zoomFooter = document.getElementById('zoomFooter');
        const pizzaModalInfo = document.getElementById('pizzaModalInfo');
        const modalImage = document.getElementById('modalPizzaImage');
        const closeBtn = document.getElementById('closePizzaModal');
        if (!zoomContainer || !zoomFooter || !pizzaModalInfo || !modalImage || !closeBtn) return;

        isZoomed = false;
        currentScale = minZoom;

        zoomContainer.classList.remove('zoomed');
        zoomFooter.classList.add('hidden');
        pizzaModalInfo.style.display = 'block';
        closeBtn.style.display = 'block';

        modalImage.style.transform = 'scale(1) translate(0px, 0px)';
        modalImage.style.transformOrigin = 'center center';
        panState = { isPanning: false, startX: 0, startY: 0, currentX: 0, currentY: 0, lastX: 0, lastY: 0 };
        pinchState = { isPinching: false, initialDistance: 0 };
    }

    function handleDoubleClick(e) {
        e.preventDefault();
        isZoomed ? zoomOut() : zoomIn(e);
    }

    function handleDoubleTap(e) {
        if (panState.isPanning || pinchState.isPinching) { lastTap = 0; return; }
        const currentTime = new Date().getTime();
        const tapLength = currentTime - lastTap;
        if (tapLength < 300 && tapLength > 0) {
            e.preventDefault();
            handleDoubleClick(e.changedTouches[0]);
            lastTap = 0;
        } else {
            lastTap = currentTime;
        }
    }

    function startPan(e) {
        panState.isPanning = false;
        pinchState.isPinching = false;
        if (e.touches && e.touches.length === 2) {
            if (!isZoomed) return;
            e.preventDefault();
            pinchState.isPinching = true;
            pinchState.initialDistance = getDistance(e.touches[0], e.touches[1]);
        } else if (isZoomed) {
            e.preventDefault();
            panState.isPanning = true;
            const currentPos = e.touches ? e.touches[0] : e;
            panState.startX = currentPos.clientX - panState.currentX;
            panState.startY = currentPos.clientY - panState.currentY;
        }
    }

    function doPan(e) {
        if (pinchState.isPinching && e.touches && e.touches.length === 2) {
            e.preventDefault();
            const newDistance = getDistance(e.touches[0], e.touches[1]);
            const scaleFactor = newDistance / pinchState.initialDistance;
            currentScale = Math.max(baseZoom, Math.min(currentScale * scaleFactor, maxZoom));
            applyTransform();
            pinchState.initialDistance = newDistance;
        } else if (panState.isPanning) {
            e.preventDefault();
            const currentPos = e.touches ? e.touches[0] : e;
            panState.currentX = currentPos.clientX - panState.startX;
            panState.currentY = currentPos.clientY - panState.startY;
            applyTransform();
        }
    }

    function endPan() {
        pinchState.isPinching = false;
        panState.isPanning = false;
    }
    // --- FIN: FUNCIONES DE LA MODAL DE ZOOM ---


    document.addEventListener('DOMContentLoaded', () => {
        
        try {
            const API_BASE_URL = '<?= $API_BASE_URL; ?>';
            const urlParams = new URLSearchParams(window.location.search);
            const editIndex = window.EDIT_INDEX;
            let currentStep = Math.max(1, Math.min(3, parseInt(urlParams.get('step') || '1'))); 

            const ALL_PIZZAS = window.ALL_PIZZAS_DATA || [];
            let allIngredientsMap = window.ALL_INGREDIENTS_MAP || {};

            let cart = JSON.parse(localStorage.getItem('pizzaCart')) || [];
            
            const defaultState = { masa: null, toppings: {}, dips: {} };
            
            // --- Carga Inicial de sessionStorage/Base Data (Corregido) ---
            // Intenta cargar el estado de la sesión, si no existe, usa el default.
            let pizzaState = JSON.parse(sessionStorage.getItem('customPizzaState')) || { ...defaultState };
            let basePizzaData = JSON.parse(sessionStorage.getItem('basePizzaData')) || null;
            let customStateLoaded = sessionStorage.getItem('customPizzaStateLoaded') === 'true';

            // Si es una carga inicial Y estamos editando, cargamos el estado para edición.
            if (editIndex !== null && !customStateLoaded) {
                loadStateForEditing();
            } else if (sessionStorage.getItem('basePizzaIdForCustomization') && !customStateLoaded) {
                // Si venimos de index.php para personalizar una pizza base, cargamos la data de la pizza.
                const basePizzaId_trigger = sessionStorage.getItem('basePizzaIdForCustomization');
                if (!ALL_PIZZAS || ALL_PIZZAS.length === 0) { console.error("   - ERROR: ALL_PIZZAS empty!"); showToast("Error crítico: Datos de pizzas no cargados.", 'error'); cleanUpSession(); return; }
                
                // --- INICIO: LÓGICA CORREGIDA PARA ENCONTRAR LA PIZZA BASE ---
                let foundPizza = null;
                if (basePizzaId_trigger) {
                    const triggerIdStr = basePizzaId_trigger.toString();
                    foundPizza = ALL_PIZZAS.find(p => p.id.toString() === triggerIdStr);
                }
                // --- FIN: LÓGICA CORREGIDA ---

                if (foundPizza) {
                    loadStateForCustomizing(foundPizza);
                    window.IS_BASE_PIZZA_NO_KETO = (foundPizza.no_keto == 1);
                } else {
                    console.error("   - ERROR: Pizza ID not found:", basePizzaId_trigger);
                    showToast("Error: Pizza base (" + basePizzaId_trigger + ") no encontrada.", 'error');
                    pizzaState = { ...defaultState }; basePizzaData = null; cleanUpSession();
                }
                sessionStorage.removeItem('basePizzaIdForCustomization');
            } else if (customStateLoaded) {
                // Si ya teníamos un estado guardado (e.g., por una recarga de página), actualizamos el placeholder de basePizzaData.
                if (basePizzaData) {
                    // Actualizamos la variable global de JS con la información correcta.
                    window.IS_BASE_PIZZA_NO_KETO = (basePizzaData.no_keto == 1);
                }
                basePizzaData = JSON.parse(sessionStorage.getItem('basePizzaData')) || null;
            }
            
            if (basePizzaData) {
                basePizzaId = basePizzaData.id.toString();
                // Persistir los datos base en sessionStorage para que la actualización del encabezado funcione
                sessionStorage.setItem('basePizzaData', JSON.stringify(basePizzaData));
                sessionStorage.setItem('customPizzaState', JSON.stringify(pizzaState));
                sessionStorage.setItem('customPizzaStateLoaded', 'true');
            }
            // --- Fin Carga Inicial ---

            // --- Referencias a elementos UI ---
            const form = document.getElementById('pizzaForm');
            const stepIndicators = document.querySelectorAll('.step-wizard-item');
            const stepContents = document.querySelectorAll('.step-content');
            const totalPriceDisplay = document.getElementById('totalPriceDisplay');
            
            const nextButton = document.getElementById('nextButton');
            const prevButton = document.getElementById('prevButton');
            const currentStepInput = document.getElementById('currentStepInput');
            const pizzaNameTitle = document.getElementById('pizzaNameTitle');
            const pizzaImage = document.getElementById('pizzaImage');
            const stepHeader = document.getElementById('stepHeader');
            const backButton = document.getElementById('backButton');
            const finalizarButton = document.getElementById('finalizarButton');
            const splashOverlay = document.getElementById('splashOverlay');
            const splashContent = document.getElementById('splashContent');
            const splashPizzaImage = document.getElementById('splashPizzaImage');
            const splashPizzaName = document.getElementById('splashPizzaName');
            const splashPizzaTag = document.getElementById('splashPizzaTag');
            const splashIngredientList = document.getElementById('splashIngredientList');
            const splashTotalPrice = document.getElementById('splashTotalPrice');
            
            // CORRECCIÓN: Mover la definición de pageElements aquí dentro para asegurar que los elementos existan.
            const pageElements = [document.querySelector('header'), document.querySelector('main'), document.querySelector('footer')];
            // Referencias a los nuevos botones en el splash
            const splashEditAction = document.getElementById('splashEditAction');
            const splashMenuAction = document.getElementById('splashMenuAction');
            const splashAddToCartAction = document.getElementById('splashAddToCartAction');
            // --- Fin Referencias ---

            // CORRECCIÓN CLAVE: Asegurarse de que el overlay no intercepte clics al inicio.
            if(splashOverlay) {
                splashOverlay.style.pointerEvents = 'none';
            }


            function updateURL(addToHistory = true) {
                const params = new URLSearchParams(window.location.search);
                params.set('step', currentStep.toString());
                if (editIndex !== null) params.set('editIndex', editIndex.toString());
                else params.delete('editIndex');
                const newUrl = `${window.location.pathname}?${params.toString()}`;
                const state = { step: currentStep };
                if (addToHistory) window.history.pushState(state, '', newUrl);
                else window.history.replaceState(state, '', newUrl);
                if(currentStepInput) currentStepInput.value = currentStep;
            }

            async function renderStepContent(step) {
                let container, type, html = '';
                const loadingHTML = '<p class="text-center text-gray-400 col-span-full">Cargando...</p>';

                switch(step) {
                    case 1: container = document.getElementById('masa-container'); type = 'masas'; break;
                    case 2: container = document.getElementById('toppings-container'); type = 'toppings'; break;
                    case 3: container = document.getElementById('dips-container'); type = 'dips'; break;
                    default: return;
                }

                if (!container) return;
                container.innerHTML = loadingHTML;

                try {
                    const response = await fetch(`${API_BASE_URL}/get_custom_ingredients.php?type=${type}`);
                    if (!response.ok) throw new Error(`Error de red: ${response.statusText}`);
                    const ingredients = await response.json();

                    if (!Array.isArray(ingredients)) throw new Error('La respuesta no es un array válido.');

                    // Actualizar el mapa global de ingredientes con los datos frescos
                    ingredients.forEach(ing => { allIngredientsMap[ing.id] = ing; });

                    if (ingredients.length === 0) {
                        html = `<p class="text-center text-gray-400 col-span-full">No hay ${type} disponibles.</p>`;
                    } else {
                        ingredients.forEach(item => {
                            const isMasaKeto = item.id === window.MASA_KETO_ID;
                            const isHidden = (isMasaKeto && window.IS_BASE_PIZZA_NO_KETO);
                            
                            if (isHidden) return; // No renderizar la tarjeta

                            if (type === 'masas') {
                                html += `
                                    <label class="ingredient-card" data-id="${item.id}" data-nombre="${htmlspecialchars(item.nombre)}" data-precio="${formatPriceDisplay(item.precio)}" data-tipo="masa"> 
                                        <input type="radio" name="masa" value="${item.id}"> 
                                        <p class="font-bold text-sm sm:text-base">${htmlspecialchars(item.nombre)}</p> 
                                        <p class="price text-sm text-red-500 font-semibold mt-1">$${formatPriceDisplay(item.precio)}</p>
                                        <p class="desc px-1">${htmlspecialchars(item.descripcion || '')}</p>
                                    </label>
                                `;
                            } else if (type === 'toppings') {
                                html += `
                                    <div class="ingredient-card topping-card" data-id="${item.id}" data-nombre="${htmlspecialchars(item.nombre)}" data-precio="${formatPriceDisplay(item.precio)}" data-tipo="toppings"> 
                                        <button type="button" class="reset-btn" aria-label="Quitar ${htmlspecialchars(item.nombre)}"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button> 
                                        <div class="count-badge"><span class="count-value"></span></div> 
                                        <p class="font-medium text-sm">${htmlspecialchars(item.nombre)}</p> 
                                        <p class="price text-xs text-red-500 mt-1 font-semibold">+ $${formatPriceDisplay(item.precio)}</p> 
                                    </div>
                                `;
                            } else { // Dips
                                html += `
                                    <div class="ingredient-card" data-id="${item.id}" data-nombre="${htmlspecialchars(item.nombre)}" data-precio="${formatPriceDisplay(item.precio)}" data-tipo="dips"> 
                                        <button type="button" class="reset-btn" aria-label="Quitar ${htmlspecialchars(item.nombre)}"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button> 
                                        <div class="count-badge"><span class="count-value"></span></div> 
                                        <p class="font-medium text-sm">${htmlspecialchars(item.nombre)}</p> 
                                        <p class="price text-xs text-red-500 mt-1 font-semibold">+ $${formatPriceDisplay(item.precio)}</p> 
                                        <p class="desc px-1">${htmlspecialchars(item.descripcion || '')}</p>
                                    </div>
                                `;
                            }
                        });
                    }
                    container.innerHTML = html;
                    restoreSelections(); // Aplicar selecciones guardadas a los nuevos elementos

                } catch (error) {
                    console.error(`Error al cargar ${type}:`, error);
                    container.innerHTML = `<p class="text-center text-red-400 col-span-full">Error al cargar ${type}. Intenta recargar.</p>`;
                }
            }

            async function initialize() {
                
                updateURL(false);
                await updateUI();
                
                // --- FIX: Reintentar selección de masa por defecto si faltaba al cargar ---
                if (basePizzaData && !pizzaState.masa) {
                     let masaPreseleccionada = Object.values(allIngredientsMap).find(ing => ing.tipo === 'Masa' && ing.nombre === 'Masa Tradicional');
                     if (!masaPreseleccionada) masaPreseleccionada = Object.values(allIngredientsMap).find(ing => ing.tipo === 'Masa');
                     
                     if (masaPreseleccionada) {
                         pizzaState.masa = masaPreseleccionada.id.toString();
                         sessionStorage.setItem('customPizzaState', JSON.stringify(pizzaState));
                         restoreSelections();
                     }
                }
                
                calculateTotalPrice();
                setupEventListeners();

                // Forzar actualización del encabezado después de cargar datos
                updateHeaderInfo();
                
                // Lógica de deselección si la Masa Keto fue seleccionada pero se ocultó (por ser No-Keto)
                const masaKetoId = window.MASA_KETO_ID;
                const isBasePizzaNoKeto = window.IS_BASE_PIZZA_NO_KETO; // Ahora este valor es correcto

                // --- LÓGICA DE VISIBILIDAD DE MASA KETO (EN JAVASCRIPT) ---
                const masaKetoCard = document.querySelector(`.ingredient-card[data-id="${masaKetoId}"]`);
                if (masaKetoCard && isBasePizzaNoKeto) {
                    masaKetoCard.style.display = 'none'; // Ocultar la tarjeta de Masa Keto
                }
                
                // Si la pizza base es No Keto Y la masa seleccionada es la Keto (ID 2), la deseleccionamos.
                if (isBasePizzaNoKeto && masaKetoId && pizzaState.masa === masaKetoId) {
                    pizzaState.masa = null;
                    sessionStorage.setItem('customPizzaState', JSON.stringify(pizzaState));
                    calculateTotalPrice(); // Recalcular inmediatamente
                }
            }

            // Función extraída para actualizar imagen y título
            function updateHeaderInfo() {
                if (pizzaNameTitle) {
                    pizzaNameTitle.textContent = basePizzaData ? htmlspecialchars(basePizzaData.nombre) : (pizzaState.masa ? 'Tu Pizza Personalizada' : 'Crea tu Pizza');
                }
                
                if (pizzaImage) {
                    pizzaImage.src = basePizzaData?.imagen || "/pizzaon/img/pizza_placeholder.png";
                    pizzaImage.alt = basePizzaData ? `Vista previa de ${htmlspecialchars(basePizzaData.nombre)}` : 'Vista previa';
                }
            }


            function loadStateForEditing() {
                const pizzaToEdit = cart[editIndex];
                if (pizzaToEdit && pizzaToEdit.isCustom && pizzaToEdit.ingredientesPersonalizados) {
                    pizzaState = { ...defaultState };
                    const baseName = pizzaToEdit.name;
                    // Intenta obtener no_keto del item del carrito si existe
                    const noKetoStatus = ALL_PIZZAS.find(p => p.id.toString() === pizzaToEdit.baseId)?.no_keto || 0;
                    
                    basePizzaData = { 
                        id: pizzaToEdit.baseId || pizzaToEdit.id, 
                        nombre: baseName, 
                        imagen: pizzaToEdit.imagen, 
                        price: pizzaToEdit.price,
                        no_keto: noKetoStatus 
                    };
                    sessionStorage.setItem('basePizzaData', JSON.stringify(basePizzaData));

                    pizzaToEdit.ingredientesPersonalizados.forEach(ing => {
                        const id = ing.id.toString();
                        if (!allIngredientsMap[id]) return;
                        const tipo = allIngredientsMap[id].tipo;
                        if (tipo === 'Masa') pizzaState.masa = id;
                        else if (tipo === 'Dip') pizzaState.dips[id] = ing.raciones || 1;
                        else if (['Queso', 'Vegetal', 'Proteina'].includes(tipo)) {
                            pizzaState.toppings[id] = ing.raciones || 1;
                        }
                    });
                    
                    sessionStorage.setItem('customPizzaState', JSON.stringify(pizzaState));
                    sessionStorage.setItem('customPizzaStateLoaded', 'true');
                    customStateLoaded = true;
                } else {
                    console.error("Pizza to edit is invalid or not customizable.");
                    showToast("Error: No se pudo cargar la pizza para editar.", 'error');
                    cleanUpSession();
                    window.location.href = 'carrito.php';
                }
            }

            function loadStateForCustomizing(foundPizzaData) {
                basePizzaData = foundPizzaData;
                if (basePizzaData.nombre === undefined || basePizzaData.precio === undefined) {
                    console.error("Base pizza data missing props:", basePizzaData);
                    showToast("Error: Faltan datos base.", 'error');
                    cleanUpSession(); basePizzaData = null; return;
                }
                
                pizzaState = { ...defaultState };
                pizzaState.toppings = {};
                pizzaState.dips = {};

                let masaPreseleccionada = Object.values(allIngredientsMap).find(ing => ing.tipo === 'Masa' && ing.nombre === 'Masa Tradicional');
                if (!masaPreseleccionada) {
                    masaPreseleccionada = Object.values(allIngredientsMap).find(ing => ing.tipo === 'Masa');
                }
                pizzaState.masa = masaPreseleccionada ? masaPreseleccionada.id.toString() : null;
                
                // Guardar en sessionStorage inmediatamente
                sessionStorage.setItem('basePizzaData', JSON.stringify(basePizzaData));
                sessionStorage.setItem('customPizzaState', JSON.stringify(pizzaState));
                sessionStorage.setItem('customPizzaStateLoaded', 'true');
                customStateLoaded = true;
            }

            async function updateUI() {
                stepIndicators.forEach(indicator => {
                    const step = parseInt(indicator.dataset.step);
                    indicator.classList.remove('current', 'completed');
                    if (step < currentStep) indicator.classList.add('completed');
                    if (step === currentStep) indicator.classList.add('current');
                });
                stepContents.forEach(content => content.classList.remove('active'));
                document.getElementById(`step-${currentStep}`)?.classList.add('active');

                // Cargar dinámicamente el contenido del paso actual
                await renderStepContent(currentStep);
                
                if(stepHeader) stepHeader.classList.toggle('hidden', currentStep !== 1);

                // --- INICIO DE LA MODIFICACIÓN ---
                // Ahora el botón "Atrás" nunca se deshabilita.
                // Su comportamiento cambiará dependiendo del paso actual.
                if (prevButton) prevButton.disabled = false;
                // --- FIN DE LA MODIFICACIÓN ---

                if(currentStepInput) currentStepInput.value = currentStep;
                if(document.getElementById('editIndexInput')) document.getElementById('editIndexInput').value = editIndex ?? '';
                
                updateHeaderInfo(); // Asegura que el encabezado se actualice
                
                // --- LÓGICA ANTERIOR ELIMINADA ---
                // if (prevButton) prevButton.disabled = (currentStep <= 1);
                // --- FIN LÓGICA ANTERIOR ---

                if (nextButton) nextButton.style.display = (currentStep >= 3) ? 'none' : 'inline-flex';

                const finishButton = document.getElementById('finishButton');
                if (finishButton) finishButton.style.display = 'none';

                if (finalizarButton) {
                    finalizarButton.style.display = (currentStep < 3) ? 'none' : 'inline-flex';
                    finalizarButton.textContent = (editIndex !== null) ? 'Finalizar Edición' : 'Finalizar';
                }

                // restoreSelections() ahora es llamado por renderStepContent
            }

            function restoreSelections() {
                document.querySelectorAll('.ingredient-card').forEach(card => card.classList.remove('selected'));
                document.querySelectorAll('input[type="radio"]').forEach(radio => radio.checked = false);
                document.querySelectorAll('.count-value').forEach(span => span.textContent = '');

                // 1. Masa
                if (pizzaState.masa) {
                    const card = document.querySelector(`.ingredient-card[data-id="${pizzaState.masa}"]`);
                    // Solo seleccionamos la card si existe (no está oculta por la lógica Keto de PHP)
                    if (card) {
                        card.classList.add('selected');
                        const input = card.querySelector('input[type="radio"]');
                        if (input) input.checked = true;
                    }
                }
                
                // 2. Toppings
                for (const id in pizzaState.toppings) {
                    const quantity = pizzaState.toppings[id];
                    const card = document.querySelector(`.ingredient-card[data-id="${id}"][data-tipo="toppings"]`);
                    if (card) {
                        if (quantity > 0) {
                            card.classList.add('selected');
                            const countBadge = card.querySelector('.count-value');
                            if (countBadge) countBadge.textContent = `x${quantity}`;
                        } else {
                            card.classList.remove('selected');
                        }
                    }
                }
                // 3. Dips
                for (const id in pizzaState.dips) {
                    const quantity = pizzaState.dips[id];
                    const card = document.querySelector(`.ingredient-card[data-id="${id}"][data-tipo="dips"]`);
                    if (card) {
                        if (quantity > 0) {
                            card.classList.add('selected');
                            const countBadge = card.querySelector('.count-value');
                            if (countBadge) countBadge.textContent = `x${quantity}`;
                        } else {
                            card.classList.remove('selected');
                        }
                    }
                }
            }

            function buildFinalSummary() {
                let total = 0;
                
                // CORRECCIÓN LÓGICA: Si no hay masa seleccionada, el precio total es 0.
                if (!pizzaState.masa && !basePizzaData) return { name: 'Pizza Personalizada', items: [], total: 0 };
                
                // Inicialización del total
                if (basePizzaData && basePizzaData.price !== undefined) { 
                    total = parseFloat(basePizzaData.price || 0); 
                } else if (basePizzaData && basePizzaData.precio !== undefined) { 
                    total = parseFloat(basePizzaData.precio || 0); 
                }

                const summaryItems = []; 
                if (pizzaState.masa && allIngredientsMap[pizzaState.masa]) {
                    const masa = allIngredientsMap[pizzaState.masa];
                    const masaPrice = parseFloat(masa.precio || 0);
                    
                    const masaActual = allIngredientsMap[pizzaState.masa];
                    const masaTradicional = Object.values(allIngredientsMap).find(ing => ing.tipo === 'Masa' && ing.nombre === 'Masa Tradicional');
                    
                    if (basePizzaData) {
                        // Si hay pizza base, el precio inicial es el de la base.
                        let precioInicial = parseFloat(basePizzaData.precio || basePizzaData.price || 0);
                        total = precioInicial;
                        
                        // Si la masa seleccionada NO es la masa tradicional, sumamos el costo extra.
                        if (masaActual && masaTradicional && masaActual.id !== masaTradicional.id) {
                            total += masaActual.precio;
                        } 
                    } else {
                        // Si es pizza desde cero (no hay basePizzaData), el precio inicial es el de la masa seleccionada.
                        total = masaActual ? masaActual.precio : 0;
                    }
                    summaryItems.push({ name: masa.nombre, type: 'Masa', quantity: 1, precioUnitario: masaPrice });
                } else if (!basePizzaData) {
                    // Si no hay masa seleccionada Y no hay base, no hay pizza que cobrar.
                    total = 0;
                }
                
                // Sumar Toppings
                Object.keys(pizzaState.toppings).forEach(id => {
                    const quantity = pizzaState.toppings[id];
                    if (quantity > 0 && allIngredientsMap[id]) {
                        const topping = allIngredientsMap[id];
                        total += parseFloat(topping.precio || 0) * quantity;
                        summaryItems.push({ name: topping.nombre, quantity: quantity, type: topping.tipo, precioUnitario: topping.precio });
                    }
                });

                // Sumar Dips
                Object.keys(pizzaState.dips).forEach(id => {
                    const quantity = pizzaState.dips[id];
                    if (quantity > 0 && allIngredientsMap[id]) {
                        const dip = allIngredientsMap[id];
                        total += parseFloat(dip.precio || 0) * quantity;
                        summaryItems.push({ name: dip.nombre, quantity: quantity, type: 'Dip', precioUnitario: dip.precio });
                    }
                });

                summaryItems.sort((a, b) => {
                    const typeOrder={'Masa':1,'Queso':2, 'Proteina':3, 'Vegetal':4, 'Dip':5};
                    if(typeOrder[a.type] !== typeOrder[b.type]){ return typeOrder[a.type] - typeOrder[b.type]; }
                    return a.name.localeCompare(b.name);
                });
                
                const pizzaName = (basePizzaData ? htmlspecialchars(basePizzaData.nombre) : 'Pizza Personalizada');
                return { name: pizzaName, items: summaryItems, total: total };
            }

            function calculateTotalPrice() {
                const summary = buildFinalSummary();
                // APLICANDO EL FORMATO DE 1 DECIMAL AQUÍ
                if(totalPriceDisplay) totalPriceDisplay.textContent = `$${formatPriceDisplay(summary.total)}`;
                return summary.total;
            }

            function updateCartCount() { /* Función ya no usada, se dejó un placeholder */ }
            function cleanUpSession(keepState = false) { 
                if (!keepState) {
                    // Limpiar todo el estado de la personalización para empezar de cero
                    sessionStorage.removeItem('customPizzaState');
                    sessionStorage.removeItem('basePizzaData');
                    pizzaState = { ...defaultState };
                    basePizzaData = null;
                }
                sessionStorage.removeItem('customPizzaStateLoaded');
                sessionStorage.removeItem('basePizzaIdForCustomization'); 
            }

            /* --- Funciones de Carrito --- */

            function addPizzaToCart(finalPizza) {
                if (editIndex !== null) {
                    // Edición: Reemplazar el elemento existente, manteniendo la cantidad
                    cart[editIndex] = { ...finalPizza, quantity: cart[editIndex].quantity };
                    // Tras editar, volvemos al carrito
                    localStorage.setItem('redirectAfterCustomization', 'carrito'); 
                } else {
                    // Nueva pizza: Añadir un nuevo elemento
                    cart.push({ ...finalPizza, quantity: 1 });
                    // Tras añadir, vamos al menú por defecto
                    localStorage.setItem('redirectAfterCustomization', 'index'); 
                }
                localStorage.setItem('pizzaCart', JSON.stringify(cart));
            }

            /* --- Fin de Funciones de Carrito --- */


            function stopSplashAnimation(skipSessionCleanup = false) {
                if (typeof gsap !== 'undefined' && splashTimeline) {
                    splashTimeline.kill();
                }
                if (isConfettiRunning && typeof confetti === 'function') {
                    confetti.reset();
                    isConfettiRunning = false;
                }

                // Ocultar el splash
                splashContent.style.opacity = 0;
                splashOverlay.classList.add('hidden');
                splashOverlay.style.pointerEvents = 'none';
                pageElements.forEach(el => el && el.classList.remove('page-blurred'));
                // closeSplashButton.style.opacity = 0; // Ya no existe

                if (!skipSessionCleanup) {
                    cleanUpSession(); 
                }
            }


            function setupEventListeners() {
                
                if(form) {
                    form.addEventListener('click', (e) => {
                        const card = e.target.closest('.ingredient-card');
                        const resetBtn = e.target.closest('.reset-btn');
                        
                        if (resetBtn) {
                            e.preventDefault(); e.stopPropagation();
                            const itemCard = resetBtn.closest('.ingredient-card');
                            const id = itemCard?.dataset.id;
                            const type = itemCard?.dataset.tipo;
                            
                            if (id && type === 'toppings' && pizzaState.toppings[id]) {
                                delete pizzaState.toppings[id];
                                itemCard.classList.remove('selected');
                                const badge = itemCard.querySelector('.count-value'); if (badge) badge.textContent = '';
                                saveStateAndRecalculate();
                            } else if (id && type === 'dips' && pizzaState.dips[id]) {
                                delete pizzaState.dips[id];
                                itemCard.classList.remove('selected');
                                const badge = itemCard.querySelector('.count-value'); if (badge) badge.textContent = '';
                                saveStateAndRecalculate();
                            }

                        } else if (card && !card.classList.contains('pointer-events-none')) {
                            const id = card.dataset.id; 
                            const type = card.dataset.tipo;
                            
                            if (type === 'toppings') {
                                pizzaState.toppings[id] = (pizzaState.toppings[id] || 0) + 1;
                                card.classList.add('selected');
                                const badge = card.querySelector('.count-value'); if (badge) badge.textContent = `x${pizzaState.toppings[id]}`;
                                saveStateAndRecalculate();
                            } else if (type === 'dips') {
                                pizzaState.dips[id] = (pizzaState.dips[id] || 0) + 1;
                                card.classList.add('selected');
                                const badge = card.querySelector('.count-value'); if (badge) badge.textContent = `x${pizzaState.dips[id]}`;
                                saveStateAndRecalculate();
                            } else { // 'masa'
                                const radioInput = card.querySelector(`input[type="radio"][value="${id}"]`);
                                if (radioInput && !radioInput.checked) {
                                    radioInput.checked = true;
                                    radioInput.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            }
                        }
                    });

                    form.addEventListener('change', (e) => {
                        if (e.target.type === 'radio' && e.target.name === 'masa' && e.target.checked) {
                            const selectedId = e.target.value;
                            pizzaState.masa = selectedId;
                            document.querySelectorAll(`input[name="masa"]`).forEach(radio => {
                                // Asegurar que solo las cards NO deshabilitadas se pueden seleccionar.
                                const card = radio.closest('.ingredient-card');
                                if (card && !card.classList.contains('pointer-events-none')) {
                                    card.classList.toggle('selected', radio.value === selectedId);
                                }
                            });
                            saveStateAndRecalculate();
                            updateHeaderInfo(); // Actualiza el encabezado al cambiar la masa
                        }
                    });
                    
                    form.addEventListener('submit', (e) => e.preventDefault());
                }

                let saveTimeout;
                function saveStateAndRecalculate() {
                    clearTimeout(saveTimeout);
                    saveTimeout = setTimeout(() => {
                        sessionStorage.setItem('customPizzaState', JSON.stringify(pizzaState));
                        if(basePizzaData) { // Persistir basePizzaData si existe
                           sessionStorage.setItem('basePizzaData', JSON.stringify(basePizzaData));
                        }
                        calculateTotalPrice();
                    }, 100);
                }

                if (nextButton) nextButton.addEventListener('click', () => {
                    if (currentStep === 1 && !pizzaState.masa) { showToast('Por favor, selecciona una masa.', 'error'); return; }
                    if (currentStep < 3) { currentStep++; updateURL(); updateUI(); }
                });

                if (prevButton) prevButton.addEventListener('click', () => {
                    // --- INICIO DE LA MODIFICACIÓN ---
                    // Si estamos en el paso 1, el botón "Atrás" nos lleva a la página de inicio (slide 2).
                    if (currentStep === 1) {
                        cleanUpSession(); // Limpiamos la sesión de personalización
                        window.location.href = '/pizzaon/index.php?slide=2';
                    } else {
                        // Si estamos en los pasos 2 o 3, simplemente retrocede al paso anterior.
                        currentStep--; 
                        updateURL(); 
                        updateUI();
                    }
                    // --- FIN DE LA MODIFICACIÓN ---
                });

                if (finalizarButton) {
                    finalizarButton.addEventListener('click', () => {
                        if (!pizzaState.masa) { 
                            showToast("Debes seleccionar una masa.", 'error'); 
                            currentStep = 1; 
                            updateURL(); 
                            updateUI(); 
                            return; 
                        }
                        triggerSplashAnimation();
                    });
                }
                
                // ********************************************************
                // MODIFICACIÓN: Quitar el alert del botón Volver (BackButton)
                // ********************************************************
                if (backButton) {
                    backButton.addEventListener('click', (e) => {
                        e.preventDefault();
                        cleanUpSession(); // Limpiar el estado de la personalización
                        window.location.href = '/pizzaon/index.php'; // Volver sin preguntar
                    });
                }

                // LÓGICA CORREGIDA DEL BOTÓN "EDITAR" EN EL SPLASH
                if (splashEditAction) splashEditAction.addEventListener('click', () => {
                    // NO limpiar la sesión para mantener el estado de la pizza
                    stopSplashAnimation(true); 
                    
                    // Volver al paso 1 (Masa) y actualizar la UI con el estado actual
                    currentStep = 1;
                    updateURL(false); 
                    updateUI();
                    showToast('Puedes añadir o quitar lo que desees', 'error'); 
                });

                // NUEVO BOTÓN: Añadir al Carrito (Confirma y va al carrito)
                if (splashAddToCartAction) splashAddToCartAction.addEventListener('click', () => {
                    if (pendingPizza) addPizzaToCart(pendingPizza);
                    stopSplashAnimation(false);
                    window.location.href = '/pizzaon/carrito.php';
                });

                if (splashMenuAction) splashMenuAction.addEventListener('click', () => {
                    const redirectTarget = localStorage.getItem('redirectAfterCustomization');
                    localStorage.removeItem('redirectAfterCustomization');
                    
                    // Si el usuario hace clic en Menú, asumimos que quiere añadir y seguir comprando
                    if (pendingPizza) addPizzaToCart(pendingPizza);
                    
                    stopSplashAnimation(false); // Limpia la sesión y detiene todo

                    if (redirectTarget === 'carrito' || editIndex !== null) {
                        window.location.href = '/pizzaon/carrito.php';
                    } else if (basePizzaId) {
                        localStorage.setItem('redirectPizzaId', basePizzaId);
                        window.location.href = '/pizzaon/index.php';
                    } else {
                        window.location.href = '/pizzaon/index.php';
                    }
                });

                window.addEventListener('popstate', (event) => {
                    const params = new URLSearchParams(window.location.search);
                    const stepFromUrl = parseInt(params.get('step') || '1');
                    currentStep = event.state?.step || stepFromUrl;
                    const editIndexFromUrl = params.get('editIndex');
                    const currentEditIndex = editIndexFromUrl !== null && !isNaN(parseInt(editIndexFromUrl)) ? parseInt(editIndexFromUrl) : null;
                    if (editIndex !== currentEditIndex) { console.warn("Edit index changed via history, reloading."); window.location.reload(); return; }
                    updateUI();
                    calculateTotalPrice(); 
                });

                // --- INICIO: EVENT LISTENERS PARA LA MODAL DE ZOOM ---
                const pizzaImageForModal = document.getElementById('pizzaImage');
                if (pizzaImageForModal) {
                    pizzaImageForModal.addEventListener('click', () => {
                        const dataForModal = basePizzaData ? 
                            { nombre: basePizzaData.nombre, imagen: basePizzaData.imagen, descripcion: basePizzaData.descripcion || 'Personaliza tu pizza a tu gusto.' } :
                            { nombre: 'Crea tu Pizza', imagen: '/pizzaon/img/pizza_placeholder.png', descripcion: 'Elige una masa para empezar.' };
                        openImageModal(dataForModal);
                    });
                }

                const closePizzaModal = document.getElementById('closePizzaModal');
                const zoomOutBtn = document.getElementById('zoomOutBtn');
                const pizzaImageModal = document.getElementById('pizzaImageModal');
                const zoomArea = document.getElementById('pizzaZoomContainer');

                if (closePizzaModal) closePizzaModal.addEventListener('click', closeImageModal);
                if (zoomOutBtn) zoomOutBtn.addEventListener('click', zoomOut);
                if (pizzaImageModal) pizzaImageModal.addEventListener('click', (e) => { if (e.target === pizzaImageModal && !isZoomed) closeImageModal(); });
                
                if (zoomArea) {
                    zoomArea.addEventListener('dblclick', handleDoubleClick);
                    zoomArea.addEventListener('touchstart', startPan, { passive: false });
                    zoomArea.addEventListener('touchend', handleDoubleTap);
                    document.addEventListener('touchmove', doPan, { passive: false });
                    document.addEventListener('touchend', endPan);
                }
                // --- FIN: EVENT LISTENERS PARA LA MODAL DE ZOOM ---
            }


            // --- Función de Splash Screen (MODIFICADA para guardar en carrito y animar botones) ---
            function triggerSplashAnimation() {
                
                // 1. **PREPARAR LA PIZZA (NO GUARDAR AÚN)**
                const summary = buildFinalSummary();
                const pizzaBaseName = (basePizzaData ? htmlspecialchars(basePizzaData.nombre) : 'Pizza Personalizada');
                
                // Guardar en variable temporal
                pendingPizza = {
                    id: basePizzaData?.id || Date.now().toString(),
                    baseId: basePizzaData?.id,
                    name: pizzaBaseName, // Nombre limpio
                    imagen: pizzaImage.src,
                    price: summary.total, // El precio se guarda con todos los decimales para cálculos futuros
                    isCustom: true,
                    // Incluir el estado no_keto en el item del carrito
                    no_keto: basePizzaData?.no_keto || 0,
                    ingredientesPersonalizados: summary.items.map(item => ({
                        id: Object.keys(allIngredientsMap).find(key => allIngredientsMap[key].nombre === item.name) || (item.name.replace(/\s/g, '') + Date.now().toString()),
                        name: item.name,
                        raciones: item.quantity
                    }))
                };


                // 2. Ejecutar lógica de animación
                if(splashOverlay) {
                    splashOverlay.style.pointerEvents = 'auto';
                }
                
                splashPizzaImage.src = pizzaImage.src;
                splashPizzaName.textContent = pizzaBaseName; // Usa el nombre limpio
                // APLICANDO EL FORMATO DE 1 DECIMAL AQUÍ
                splashTotalPrice.textContent = `$${formatPriceDisplay(summary.total)}`;
                
                splashIngredientList.innerHTML = '';
                if (summary.items.length === 0) {
                    splashIngredientList.innerHTML = '<li style="opacity:0; transform: translateX(-20px);">(Sin extras)</li>';
                } else {
                    summary.items.forEach(item => {
                        const li = document.createElement('li');
                        const quantityText = item.quantity > 1 ? ` (x${item.quantity})` : '';
                        li.style.opacity = 0;
                        li.style.transform = 'translateX(-20px)';
                        // APLICANDO EL FORMATO DE 1 DECIMAL PARA LOS PRECIOS DE INGREDIENTES
                        // Aseguramos que solo el precio se formatee, el valor de item.precioUnitario es el valor flotante
                        const itemPrice = parseFloat(item.precioUnitario || 0) * (item.quantity > 0 ? item.quantity : 1);
                        li.innerHTML = `${htmlspecialchars(item.name)}${quantityText} <span class="text-xs text-gray-400">($${formatPriceDisplay(itemPrice)})</span>`;
                        splashIngredientList.appendChild(li);
                    });
                }

                if (basePizzaData) {
                    basePizzaId = basePizzaData.id.toString();
                }

                splashOverlay.classList.remove('hidden');
                splashOverlay.style.backgroundColor = 'transparent'; 
                pageElements.forEach(el => el && el.classList.add('page-blurred'));
                
                // Asegurar que el contenedor de botones se muestre en el splash
                const splashActionButtons = document.getElementById('splashActionButtons');
                const splashAddToCartAction = document.getElementById('splashAddToCartAction');
                if(splashActionButtons) {
                    splashActionButtons.style.opacity = 0;
                    splashActionButtons.style.transform = 'translateY(20px)';
                }
                if(splashAddToCartAction) {
                    splashAddToCartAction.style.opacity = 0;
                    splashAddToCartAction.style.transform = 'translateY(20px)';
                }


                const redColors = ['#F87171', '#B91C1C', '#c90022', '#c90022'];
                function launchConfetti() {
                    if (typeof confetti === 'function') {
                        confetti({ particleCount: 300, spread: 70, origin: { y: 0.6 }, colors: redColors });
                        setTimeout(() => confetti({ particleCount: 100, spread: 90, origin: { y: 0.7 }, colors: redColors }), 250);
                         isConfettiRunning = true;
                    }
                }

                if (typeof gsap !== 'undefined') {
                    splashTimeline = gsap.timeline();
                    splashTimeline.to(splashContent, { opacity: 1, duration: 0.3 });
                    splashTimeline.fromTo(splashPizzaImage, { opacity: 0, scale: 0.2, rotation: 0 }, { opacity: 1, scale: 1, rotation: 360, duration: 1.2, ease: "power2.out" });
                    
                    splashTimeline.to(splashPizzaName, { opacity: 1, y: 0, duration: 0.4, ease: "power2.out" }, "-=0.5");
                    splashTimeline.to(splashPizzaTag, { opacity: 1, y: 0, duration: 0.4, ease: "power2.out" }, "-=0.2");
                    splashTimeline.to("#splashIngredientList li", { opacity: 1, x: 0, duration: 0.2, stagger: 0.1, ease: "power2.out" });
                    splashTimeline.to(splashTotalPrice, { opacity: 1, scale: 1, duration: 0.7, ease: "elastic.out(1, 0.5)" }, "+=0.2");
                    splashTimeline.call(launchConfetti);
                    
                    // AÑADIDO: Animación final para los botones
                    if (splashActionButtons) {
                        splashTimeline.to(splashActionButtons, { opacity: 1, y: 0, duration: 0.5, ease: "power2.out" }, "+=0.2");
                    }
                    if (splashAddToCartAction) {
                        splashTimeline.to(splashAddToCartAction, { opacity: 1, y: 0, duration: 0.5, ease: "power2.out" }, "-=0.4");
                    }
                } else {
                    console.warn("GSAP no está cargado. Mostrando elementos sin animación.");
                    splashContent.style.opacity = 1;
                    splashPizzaImage.style.opacity = 1;
                    splashPizzaName.style.opacity = 1;
                    splashPizzaTag.style.opacity = 1;
                    document.querySelectorAll("#splashIngredientList li").forEach(li => li.style.opacity = 1);
                    splashTotalPrice.style.opacity = 1;
                    if (splashActionButtons) {
                        splashActionButtons.style.opacity = 1;
                        splashActionButtons.style.transform = 'none';
                    }
                    if (splashAddToCartAction) {
                        splashAddToCartAction.style.opacity = 1;
                        splashAddToCartAction.style.transform = 'none';
                    }
                    launchConfetti();
                }
                // NO hay autocierre.
            }
            // --- Fin Función de Splash Screen ---


            // --- Start ---
            if (ALL_PIZZAS.length > 0 || <?= $db_error ? 'true' : 'false' ?>) {
                initialize();
            } else {
                console.error("Essential data missing & no DB error. Cannot initialize.");
                const mainContent = document.querySelector('main');
                if(mainContent && !<?= $db_error ? 'true' : 'false' ?>){ mainContent.innerHTML = `<div class="container mx-auto p-6"><p class="bg-red-800 text-white p-4 rounded-lg text-center">Error fatal: No se pudieron cargar datos. Recarga la página.</p></div>`; }
                else if (!mainContent) { showToast("Error fatal: No se pudieron cargar datos.", 'error'); }
            }

        } catch (e) {
            console.error("CRITICAL ERROR DURING PAGE INITIALIZATION:", e);
        } 
    }); 
    </script>

    <script>
      if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
          navigator.serviceWorker.register('/pizzaon/sw.js', { scope: '/pizzaon/' })
            .then(registration => { console.log('SW registrado:', registration.scope); })
            .catch(err => { console.error('Error SW:', err); });
        });
      }
    </script>
</body>
</html>
