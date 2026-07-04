<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->order) || !is_array($data->order)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos de orden no válidos.']);
        exit();
    }

    $order_ids = $data->order;

    // Iniciar transacción para asegurar la integridad de los datos
    $conn->begin_transaction();

    try {
        // Preparar la consulta para actualizar el orden
        $sql = "UPDATE pizzas SET orden = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);

        foreach ($order_ids as $index => $id) {
            $orden = $index;
            $pizza_id = (int)$id;
            $stmt->bind_param("ii", $orden, $pizza_id);
            $stmt->execute();
        }

        $stmt->close();
        $conn->commit();

        echo json_encode(['success' => true, 'message' => 'Orden de las pizzas actualizado correctamente.']);
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el orden: ' . $e->getMessage()]);
    }
}
$conn->close();