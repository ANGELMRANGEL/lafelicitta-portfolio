<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php';

// Iniciar sesión de PHP si no está activa
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$data = json_decode(file_get_contents("php://input"));

if (!$data || !isset($data->uid) || !isset($data->password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos de usuario y contraseña requeridos.']);
    exit();
}

$uid = $data->uid;
$password = $data->password;

$sql = "SELECT id, uid, rol, password_hash FROM usuarios WHERE uid = ? LIMIT 1";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    error_log("Error al preparar la consulta de login: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor.']);
    exit();
}

$stmt->bind_param("s", $uid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    // Verificar la contraseña contra el hash almacenado
    if (password_verify($password, $user['password_hash'])) {
        // Contraseña correcta
        echo json_encode(['success' => true, 'role' => $user['rol']]);
    } else {
        // Contraseña incorrecta
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
    }
} else {
    // Usuario no encontrado
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
}

$stmt->close();
$conn->close();
?>