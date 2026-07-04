<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

// Allow from any origin
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');    // cache for 1 day
}

// Access-Control headers are received during OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD']))
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allow GET, POST, OPTIONS
    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']))
        header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
    exit(0); // Exit after sending CORS headers for OPTIONS request
}

include_once 'db_connect.php';

// Handle GET requests for fetching orders
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // CLAVE: Seleccionar las columnas específicas y asignar alias para que coincidan con el frontend.
        $result = $conn->query("SELECT numeroOrden, clienteNombre, total, estado, fecha FROM ordenes ORDER BY fecha DESC");
        $ordenes = [];
        while ($row = $result->fetch_assoc()) {
            // Asegurarse de que el total sea un número para evitar problemas en JS
            $row['total'] = (float)$row['total'];
            $ordenes[] = $row;
        }
        http_response_code(200);
        echo json_encode($ordenes);
    } catch (mysqli_sql_exception $exception) {
        http_response_code(500);
        echo json_encode(array("message" => "Error al obtener las órdenes.", "error" => $exception->getMessage()));
    } finally {
        $conn->close();
    }
    exit();
}

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (
        !isset($data->cliente) ||
        !isset($data->pizzas) ||
        !isset($data->subtotal) ||
        !isset($data->total) ||
        !isset($data->sectorEntrega) ||
        !isset($data->direccionExacta) ||
        !isset($data->metodoPago)
    ) {
        http_response_code(400);
        echo json_encode(array("message" => "Datos de la orden incompletos."));
        exit();
    }

    $cliente = $data->cliente;
    $pizzas = $data->pizzas;
    $subtotal = $data->subtotal;
    $deliveryCost = isset($data->deliveryCost) ? $data->deliveryCost : 0; // Read deliveryCost from data
    $total = $data->total;
    $sectorEntrega = $data->sectorEntrega;
    $direccionExacta = $data->direccionExacta;
    $metodoPago = $data->metodoPago;
    $datosPagoMovil = isset($data->datosPagoMovil) ? json_encode($data->datosPagoMovil) : null;

    // Iniciar transacción
    $conn->begin_transaction();

    try {
        // Insertar la orden principal
        $stmt = $conn->prepare("INSERT INTO ordenes (fecha, subtotal, costoDelivery, total, sectorEntrega, direccionExacta, metodoPago, datosPagoMovil, clienteNombre, clienteCedula) VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        if ($stmt === false) {
            http_response_code(500);
            echo json_encode(array("message" => "Error al preparar la consulta SQL.", "error" => $conn->error));
            exit();
        }
        $stmt->bind_param("ddsssssss", $subtotal, $deliveryCost, $total, $sectorEntrega, $direccionExacta, $metodoPago, $datosPagoMovil, $cliente->nombreCompleto, $cliente->cedula);
        $stmt->execute();
        $ordenId = $conn->insert_id;

        // Insertar los ítems de la orden (pizzas e ingredientes)
        if (!empty($pizzas)) {
            $itemsQuery = "INSERT INTO orden_pizzas (ordenId, pizzaId, cantidad, precioUnitario, ingredientesPersonalizados) VALUES (?, ?, ?, ?, ?)";
            $stmtItems = $conn->prepare($itemsQuery);

            foreach ($pizzas as $pizza) {
                $ingredientesPersonalizados = isset($pizza->ingredientesPersonalizados) ? json_encode($pizza->ingredientesPersonalizados) : null;
                $stmtItems->bind_param("iiids", $ordenId, $pizza->id, $pizza->cantidad, $pizza->price, $ingredientesPersonalizados);
                $stmtItems->execute();
            }
            $stmtItems->close();
        }

        // Confirmar transacción
        $conn->commit();
        http_response_code(201);
        echo json_encode(array("message" => "Orden creada exitosamente.", "numeroOrden" => $ordenId));

    } catch (mysqli_sql_exception $exception) {
        // Revertir transacción en caso de error
        $conn->rollback();
        http_response_code(500);
        echo json_encode(array("message" => "Error al procesar la orden.", "error" => $exception->getMessage()));
    } finally {
        $stmt->close();
        $conn->close();
    }

} else {
    http_response_code(405);
    echo json_encode(array("message" => "Método no permitido."));
}
?>