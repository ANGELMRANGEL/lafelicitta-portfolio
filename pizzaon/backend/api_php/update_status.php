<?php
// update_status.php - API ÚNICO para la actualización rápida de estado (checkboxes)
ini_set('display_errors', 1);
error_reporting(E_ALL);
if (!headers_sent()) {
    header("Content-Type: application/json; charset=UTF-8");
}
require_once 'db_connect.php'; 

$method = $_SERVER['REQUEST_METHOD'];
global $conn; 

if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor (conexión BD).']);
    exit();
}

if ($method == 'POST') {
    $json_raw = file_get_contents("php://input");
    $data = json_decode($json_raw, true);

    if (!isset($data['id'], $data['table'], $data['field'], $data['value'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Faltan parámetros requeridos: id, table, field, value.']);
        exit();
    }

    $id = (int)($data['id'] ?? 0);
    $table_input = $data['table'] ?? ''; // e.g., 'pizzas', 'masas_dips', 'ingredientes'
    $field = $data['field'] ?? ''; // e.g., 'stock'
    $value = (int)($data['value'] ?? 0); 

    // --- Validación de seguridad de Tablas y Campos ---
    // Usamos el nombre del cliente para la validación
    $allowed_tables = [
        'pizzas' => ['stock', 'no_keto', 'no_personalizable'],
        'masas_dips' => ['stock'], 
        'ingredientes' => ['stock']
    ];
    
    // Mapear el nombre del cliente al nombre de la tabla real de la BD
    $db_table_name = $table_input;
    if ($table_input === 'masas_dips') {
        $db_table_name = 'masa_dips'; // Nombre real de la tabla en SQL
    }
    
    // 1. Validar que la tabla solicitada por el cliente exista en la lista permitida
    if (!array_key_exists($table_input, $allowed_tables) || $id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tabla o ID no válidos para la actualización de estado.']);
        exit();
    }
    
    // 2. Validar el campo contra la lista permitida para esa tabla
    if (!in_array($field, $allowed_tables[$table_input])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Campo no permitido para esta tabla.']);
        exit();
    }
    
    // --- Ejecución de la Actualización ---
    $conn->begin_transaction();
    try {
        // La sentencia SQL utiliza el nombre de la tabla mapeado ($db_table_name = 'masa_dips')
        $sql = "UPDATE {$db_table_name} SET {$field} = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new Exception("Error DB (prepare update status): " . $conn->error);
        
        $stmt->bind_param("ii", $value, $id);

        if (!$stmt->execute()) throw new Exception("Error DB (exec update status): " . $conn->error);

        $stmt->close();
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Estado actualizado exitosamente.']);
        
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error en POST (update status): " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error interno al actualizar el estado.']);
    }

} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
}

if ($conn) {
    $conn->close();
}
?>