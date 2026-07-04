<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php';

// Iniciar sesión para verificar roles en las operaciones
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$method = $_SERVER['REQUEST_METHOD'];
global $conn;

// --- GET Method (Incluye la nueva columna booleana) ---
if ($method == 'GET') {
    $sql = "SELECT id, nombre, tipo, precio, gramosPorRacion, stock FROM ingredientes ORDER BY orden ASC, nombre ASC";
    $result = $conn->query($sql);
    $ingredientes = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['stock'] = (int)$row['stock']; // Casting
            $ingredientes[] = $row;
        }
    }
    echo json_encode($ingredientes);
} 
// --- POST Method (Create / Update - Solo FormData, preservando stock) ---
elseif ($method == 'POST') {
    $is_update = isset($_POST['id']) && !empty($_POST['id']);
    
    $nombre = $_POST['nombre'] ?? 'Sin Nombre';
    $tipo = $_POST['tipo'] ?? 'Vegetal'; // Tipo de Topping
    $precio = (float)($_POST['precio'] ?? 0.00);
    $gramosPorRacion = (float)($_POST['gramosPorRacion'] ?? 0.00);

    // --- INICIO: LÓGICA DE PERMISOS DE ROL ---
    // Si el usuario es un 'supervisor' y está intentando actualizar,
    // debemos asegurarnos de que el precio no se modifique.
    if ($is_update) {
        $user_role = $_SESSION['userRole'] ?? 'guest';
        if ($user_role === 'supervisor') {
            $id_to_check = (int)$_POST['id'];
            $stmt_price = $conn->prepare("SELECT precio FROM ingredientes WHERE id = ?");
            $stmt_price->bind_param("i", $id_to_check);
            $stmt_price->execute();
            if ($row_price = $stmt_price->get_result()->fetch_assoc()) {
                $precio = (float)$row_price['precio']; // Sobrescribir el precio enviado con el de la BD
            }
            $stmt_price->close();
        }
    }
    // --- FIN: LÓGICA DE PERMISOS DE ROL ---

    if ($is_update) {
        $id = (int)$_POST['id'];
        $current_stock = 0;
        
        // Obtener el stock actual para preservar
        $stmt_select = $conn->prepare("SELECT stock FROM ingredientes WHERE id = ?");
        $stmt_select->bind_param("i", $id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        if ($row = $result->fetch_assoc()) {
             $current_stock = (int)$row['stock'];
        } else {
             http_response_code(404); echo json_encode(['success' => false, 'message' => 'Topping no encontrado.']); exit();
        }
        $stmt_select->close();

        // Incluye stock preservado
        $sql = "UPDATE ingredientes SET nombre = ?, tipo = ?, precio = ?, gramosPorRacion = ?, stock = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddii", $nombre, $tipo, $precio, $gramosPorRacion, $current_stock, $id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Topping actualizado exitosamente.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el topping: ' . $stmt->error]);
        }
        $stmt->close();

    } else { // Creaci���0�3n
        $default_stock = 0;
        $sql = "INSERT INTO ingredientes (nombre, tipo, precio, gramosPorRacion, stock) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssddi", $nombre, $tipo, $precio, $gramosPorRacion, $default_stock);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Topping creado exitosamente.', 'id' => $conn->insert_id]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear el topping: ' . $stmt->error]);
        }
        $stmt->close();
    }
} elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El ID es requerido.']);
        exit();
    }

    $id = (int)$data->id;
    $sql = "DELETE FROM ingredientes WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Topping eliminado exitosamente.']);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'No se encontr���0�3 el topping para eliminar.']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el topping: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'M���0�7todo no permitido.']);
}
$conn->close();
?>