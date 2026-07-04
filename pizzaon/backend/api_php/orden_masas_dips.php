<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php'; // Asegúrate que la ruta sea correcta

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    // Determinar si estamos ordenando masas o dips
    $order_key = null;
    $ids = null;
    $type = null; // Para saber qué tipo actualizar

    if (isset($data->masa_order) && is_array($data->masa_order)) {
        $order_key = 'masa_order';
        $ids = $data->masa_order;
        $type = 'Masa';
    } elseif (isset($data->dip_order) && is_array($data->dip_order)) {
        $order_key = 'dip_order';
        $ids = $data->dip_order;
        $type = 'Dip';
    }

    if (!$ids || !$type) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos de orden inválidos o faltantes (se esperaba masa_order o dip_order).']);
        exit();
    }

    // Validar que todos los IDs sean números
    $valid_ids = array_filter($ids, 'is_numeric');
    if (count($valid_ids) !== count($ids)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Los IDs deben ser numéricos.']);
        exit();
    }

    // Asumiendo que tienes una columna 'orden' en tu tabla 'masa_dips'
    // Si no la tienes, necesitas añadirla:
    // ALTER TABLE masa_dips ADD COLUMN orden INT DEFAULT NULL;

    $conn->begin_transaction(); // Iniciar transacción para asegurar atomicidad

    try {
        // Preparar la sentencia de actualización
        // Actualizamos el orden solo para los items del tipo correcto (Masa o Dip)
        $sql = "UPDATE masa_dips SET orden = ? WHERE id = ? AND tipo = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
             throw new Exception("Error al preparar la consulta: " . $conn->error);
        }

        // Iterar sobre los IDs y asignar el nuevo orden (índice + 1)
        foreach ($ids as $index => $id) {
            $order_value = $index + 1; // Orden empieza en 1
            $stmt->bind_param("iis", $order_value, $id, $type);
            if (!$stmt->execute()) {
                 throw new Exception("Error al actualizar orden para ID $id: " . $stmt->error);
            }
        }

        $stmt->close();
        $conn->commit(); // Confirmar cambios si todo fue bien

        echo json_encode(['success' => true, 'message' => "Orden de {$type}s actualizado correctamente."]);

    } catch (Exception $e) {
        $conn->rollback(); // Revertir cambios en caso de error
        http_response_code(500);
        error_log("Error al actualizar orden en masa_dips: " . $e->getMessage()); // Log del error
        echo json_encode(['success' => false, 'message' => 'Error al actualizar el orden: ' . $e->getMessage()]);
    }

} else {
    http_response_code(405); // Método no permitido
    echo json_encode(['success' => false, 'message' => 'Método no permitido. Use POST.']);
}

$conn->close();
?>