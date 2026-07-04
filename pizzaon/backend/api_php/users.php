<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $sql = "SELECT id, uid, rol FROM usuarios";
    $result = $conn->query($sql);
    $usuarios = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $usuarios[] = $row;
        }
    }
    echo json_encode($usuarios);

} elseif ($method == 'POST') {
    // Determinar si es una actualización. FormData envía el ID.
    $is_update = isset($_POST['id']) && !empty($_POST['id']) && is_numeric($_POST['id']);

    // Si es una eliminación (enviada como JSON), manejarla aquí.
    $json_data = json_decode(file_get_contents("php://input"), true);
    if (isset($json_data['id']) && $method === 'POST' && count($json_data) === 1) {
        // Esto es una forma de simular DELETE si el servidor no lo soporta bien.
        // Pero lo dejaremos en el bloque DELETE para claridad.
    }
    
    $uid = $_POST['uid'] ?? null;
    $password = $_POST['password'] ?? null;
    $rol = $_POST['rol'] ?? 'user';

    if (!$uid) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El nombre de usuario (uid) es requerido.']);
        exit();
    }

    if ($is_update) {
        $id = (int)$_POST['id'];
        
        if (!empty($password)) {
            // Si se proporciona una nueva contraseña, la hasheamos
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE usuarios SET uid = ?, password_hash = ?, rol = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $uid, $password_hash, $rol, $id);
        } else {
            // Si no se proporciona contraseña, no actualizamos ese campo
            $sql = "UPDATE usuarios SET uid = ?, rol = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $uid, $rol, $id);
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar el usuario: ' . $stmt->error]);
        }
        $stmt->close();

    } else { // Creación
        if (empty($password)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'La contraseña es requerida para crear un nuevo usuario.']);
            exit();
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (uid, password_hash, rol) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $uid, $password_hash, $rol);

        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(['success' => true, 'message' => 'Usuario creado exitosamente.', 'id' => $conn->insert_id]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Error al crear el usuario: ' . $stmt->error]);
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

    // Opcional: No permitir eliminar al usuario admin principal (ej. ID 1)
    if ($id === 1) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No se puede eliminar al administrador principal.']);
        exit();
    }

    $sql = "DELETE FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente.']);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'No se encontró el usuario para eliminar.']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el usuario: ' . $stmt->error]);
    }
    $stmt->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
}

$conn->close();
?>