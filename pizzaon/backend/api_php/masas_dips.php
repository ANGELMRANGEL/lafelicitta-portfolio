<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php';

// Iniciar sesión para verificar roles en las operaciones
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- Directorio de Subida para Imágenes ---
define('UPLOAD_DIR_PATH', $_SERVER['DOCUMENT_ROOT'] . '/pizzaon/img/masas_dips/');
define('UPLOAD_DIR_URL', '/pizzaon/img/masas_dips/');
// -----------------------------------------

$method = $_SERVER['REQUEST_METHOD'];
global $conn;

// --- GET Method (Incluye la nueva columna booleana) ---
if ($method == 'GET') {
    $sql = "SELECT id, nombre, tipo, precio, descripcion, imagen, stock FROM masa_dips ORDER BY tipo, orden, nombre";
    $result = $conn->query($sql);
    $items = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['stock'] = (int)$row['stock']; // Casting
            $items[] = $row;
        }
    }
    echo json_encode($items);
} 
// --- POST Method (Create / Update - Solo FormData, preservando stock) ---
elseif ($method == 'POST') {
    // Asegurarse de que el directorio de subida exista
    if (!is_dir(UPLOAD_DIR_PATH)) {
        mkdir(UPLOAD_DIR_PATH, 0777, true);
    }
    
    $is_update = isset($_POST['id']) && !empty($_POST['id']);
    
    // Campos de la tabla masa_dips
    $nombre = $_POST['nombre'] ?? 'Sin Nombre';
    $tipo = $_POST['tipo'] ?? 'Masa';
    $precio = (float)($_POST['precio'] ?? 0.00);
    $descripcion = $_POST['descripcion'] ?? ''; 
    
    // --- INICIO: LÓGICA DE PERMISOS DE ROL ---
    // Si el usuario es un 'supervisor' y está intentando actualizar,
    // debemos asegurarnos de que el precio no se modifique.
    if ($is_update) {
        $user_role = $_SESSION['userRole'] ?? 'guest';
        if ($user_role === 'supervisor') {
            $id_to_check = (int)$_POST['id'];
            $stmt_price = $conn->prepare("SELECT precio FROM masa_dips WHERE id = ?");
            $stmt_price->bind_param("i", $id_to_check);
            $stmt_price->execute();
            $result_price = $stmt_price->get_result();
            if ($row_price = $result_price->fetch_assoc()) {
                $precio = (float)$row_price['precio']; // Sobrescribir el precio enviado con el de la BD
            }
            $stmt_price->close();
        }
    }
    // --- FIN: LÓGICA DE PERMISOS DE ROL ---

    $image_path_db = null;
    $image_uploaded = false;
    $current_stock = 0; // Valor por defecto si es creaci 0Š9n

    if ($is_update) {
        $id = (int)$_POST['id'];
        
        // Obtener la imagen y stock actual para preservar
        $stmt_select = $conn->prepare("SELECT imagen, stock FROM masa_dips WHERE id = ?");
        $stmt_select->bind_param("i", $id);
        $stmt_select->execute();
        $result = $stmt_select->get_result();
        if ($row = $result->fetch_assoc()) {
             $current_image = $row['imagen'];
             $current_stock = (int)$row['stock'];
        } else {
             http_response_code(404); echo json_encode(['success' => false, 'message' => 'Item no encontrado.']); exit();
        }
        $stmt_select->close();
    }


    // Lógica para manejar la subida de imagen
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $file_name = uniqid() . '-' . basename($_FILES['imagen']['name']);
        $target_file = UPLOAD_DIR_PATH . $file_name;
        
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $target_file)) {
            $image_path_db = UPLOAD_DIR_URL . $file_name; 
            $image_uploaded = true;
            if ($is_update && !empty($current_image)) {
                 @unlink($_SERVER['DOCUMENT_ROOT'] . $current_image); // Borrar imagen antigua
            }
        }
    }

    if ($is_update) {
        $id = (int)$_POST['id'];

        if ($image_uploaded) {
            // Incluye stock preservado
            $sql = "UPDATE masa_dips SET nombre = ?, tipo = ?, precio = ?, descripcion = ?, imagen = ?, stock = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdssii", $nombre, $tipo, $precio, $descripcion, $image_path_db, $current_stock, $id);
        } else {
            // Incluye stock preservado
            $sql = "UPDATE masa_dips SET nombre = ?, tipo = ?, precio = ?, descripcion = ?, stock = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdsii", $nombre, $tipo, $precio, $descripcion, $current_stock, $id);
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Item actualizado exitosamente.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el item: ' . $stmt->error]);
        }
        $stmt->close();

    } else { // Creación
        $default_stock = 0;
        $sql = "INSERT INTO masa_dips (nombre, tipo, precio, descripcion, imagen, stock) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssi", $nombre, $tipo, $precio, $descripcion, $image_path_db, $default_stock);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Item creado exitosamente.', 'id' => $conn->insert_id]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear el item: ' . $stmt->error]);
        }
        $stmt->close();
    }
} 
elseif ($method == 'DELETE') {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->id)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El ID es requerido.']);
        exit();
    }

    $id = (int)$data->id;

    // (Opcional) Borrar la imagen del servidor antes de borrar el registro
    $sql_select = "SELECT imagen FROM masa_dips WHERE id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $id);
    if ($stmt_select->execute()) {
        $result = $stmt_select->get_result();
        if ($row = $result->fetch_assoc()) {
            if (!empty($row['imagen'])) {
                $file_path = $_SERVER['DOCUMENT_ROOT'] . $row['imagen'];
                if (file_exists($file_path)) {
                    @unlink($file_path); // Borrar archivo
                }
            }
        }
    }
    $stmt_select->close();

    // Borrar el registro de la BD
    $sql = "DELETE FROM masa_dips WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Item eliminado exitosamente.']);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'No se encontró el item para eliminar.']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el item: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'M¨¦todo no permitido.']);
}
$conn->close();
?>