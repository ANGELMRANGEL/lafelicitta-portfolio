<?php
header('Content-Type: application/json');
include_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $result = $conn->query("SELECT id, nombre, costoDelivery FROM sectores ORDER BY id ASC");
        $sectores = [];
        while ($row = $result->fetch_assoc()) {
            $row['costoDelivery'] = (float)$row['costoDelivery'];
            $sectores[] = $row;
        }
        http_response_code(200);
        echo json_encode($sectores);
    } catch (mysqli_sql_exception $exception) {
        http_response_code(500);
        echo json_encode(["message" => "Error al obtener los sectores.", "error" => $exception->getMessage()]);
    } finally {
        $conn->close();
    }
    exit();
}
?>