<?php
// NOTA: Reemplaza los detalles de conexión y asegura que tu conexión a la DB funcione.
$servername = "localhost";
$username = "siubdmxh_pizzeria";
$password = "Amro8812$$$";
$dbname = "siubdmxh_pizzeria";

header('Content-Type: application/json');

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Incrementar el contador
    $sql = "UPDATE contador_noir SET visitas = visitas + 1 WHERE id = 1";
    if ($conn->query($sql) === TRUE) {
        // Obtener y devolver el nuevo valor
        $selectSql = "SELECT visitas FROM contador_noir WHERE id = 1";
        $result = $conn->query($selectSql);
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            echo json_encode(["visitas" => (int)$row['visitas'], "message" => "Contador incrementado."]);
        }
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Error al actualizar el contador: " . $conn->error]);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Obtener el contador
    $sql = "SELECT visitas FROM contador_noir WHERE id = 1";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        echo json_encode(["visitas" => (int)$row['visitas']]);
    } else {
        echo json_encode(["visitas" => 0]);
    }
} else {
    http_response_code(405);
    echo json_encode(["error" => "Método no permitido."]);
}

$conn->close();
?>