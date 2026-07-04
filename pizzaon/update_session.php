<?php
session_start();
header('Content-Type: application/json');

if (isset($_GET['clear']) && $_GET['clear'] == 'true') {
    unset($_SESSION['custom_pizza']);
    echo json_encode(['status' => 'cleared']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (isset($data['custom_pizza'])) {
        $_SESSION['custom_pizza'] = $data['custom_pizza'];
        echo json_encode(['status' => 'success', 'data_received' => $_SESSION['custom_pizza']]);
    }
}
?>