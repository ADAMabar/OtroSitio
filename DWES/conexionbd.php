<?php
require_once "config.php";

try {
    $conn = new PDO("mysql:host=$host;dbname=$bd;charset=utf8", $usuario, $clave);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die(" Error de conexión: " . $e->getMessage());
}
