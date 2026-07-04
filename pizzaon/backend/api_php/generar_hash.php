<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: text/plain');

/**
 * Script de utilidad para generar hashes de contraseña seguros.
 * Uso: Abre en el navegador /backend/api_php/generar_hash.php?password=tu_contrasena
 */

$password = $_GET['password'] ?? null;

if (!$password) {
    echo "Por favor, proporciona una contraseña en la URL.\n";
    echo "Ejemplo: generar_hash.php?password=mi_clave_secreta";
    exit;
}

$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Contraseña: " . htmlspecialchars($password) . "\n";
echo "Hash generado (copia y pega esto en la columna password_hash de la base de datos):\n\n";
echo $hash;
?>