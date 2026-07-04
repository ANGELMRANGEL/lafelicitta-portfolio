<?php
$servername = "localhost";
$username = "siubdmxh_pizzeria";
$password = "Amro8812$$$";
$dbname = "siubdmxh_pizzeria";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>