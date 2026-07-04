<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json; charset=UTF-8");

require_once 'db_connect.php';

$type = $_GET['type'] ?? '';

$response = [];
$sql = '';

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos.']);
    exit();
}

if ($type === 'masas') {
    $sql = "SELECT id, nombre, precio, descripcion, imagen, 'Masa' as tipo FROM masa_dips WHERE tipo = 'Masa' AND stock = 1 ORDER BY orden, nombre";
} elseif ($type === 'toppings') {
    $sql = "SELECT id, nombre, tipo, precio, imagen FROM ingredientes WHERE tipo IN ('Queso', 'Vegetal', 'Proteina') AND stock = 1 ORDER BY orden, nombre";
} elseif ($type === 'dips') {
    $sql = "SELECT id, nombre, tipo, precio, imagen, descripcion FROM masa_dips WHERE tipo = 'Dip' AND stock = 1 ORDER BY orden, nombre";
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tipo de ingrediente no válido.']);
    exit();
}

$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $row['precio'] = (float) $row['precio'];
        $row['id'] = (string) $row['id'];
        
        // Lógica especial para ordenar la Masa Tradicional primero
        if ($type === 'masas' && isset($row['nombre']) && $row['nombre'] === 'Masa Tradicional') {
            array_unshift($response, $row); // Añadir al principio
        } else {
            $response[] = $row;
        }
    }
    $result->free();
} else {
    http_response_code(500);
    error_log("Error en la consulta para tipo '$type' en get_custom_ingredients.php: " . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Error al obtener los datos.']);
    $conn->close();
    exit();
}

if ($type === 'masas') {
    // Si la masa tradicional fue movida, el resto ya está en orden.
    // Si no existía, el orden original es correcto.
}

echo json_encode($response);

$conn->close();
?>