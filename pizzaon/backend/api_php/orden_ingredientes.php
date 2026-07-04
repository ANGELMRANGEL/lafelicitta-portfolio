<?php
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
    echo json_encode(['success' => false, 'message' => 'Error de conexiиоn con la base de datos.']);
    exit();
}

if ($method == 'POST') {
    $json_raw = file_get_contents("php://input");
    $data = json_decode($json_raw, true);

    if (!isset($data['order']) || !is_array($data['order'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Falta el array de orden (order).']);
        exit();
    }

    $order_ids = $data['order'];
    $conn->begin_transaction();

    try {
        $sql = "UPDATE ingredientes SET orden = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new Exception("Error al preparar la consulta: " . $conn->error);

        foreach ($order_ids as $index => $id) {
            $order_value = $index + 1; // Aseguramos que el orden empiece en 1.
            $stmt->bind_param("ii", $order_value, $id);
            if (!$stmt->execute()) throw new Exception("Error al ejecutar la actualizaciиоn para el ID $id: " . $stmt->error);
        }

        $stmt->close();
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Orden de ingredientes actualizado.']);
    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error al actualizar el orden de ingredientes: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error interno al actualizar el orden.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Mижtodo no permitido.']);
}

if ($conn) {
    $conn->close();
}
?>