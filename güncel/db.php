<?php

try {
    $dsn = 'mysql:host=localhost;dbname=kutuphane;charset=utf8mb4';
    $username = 'root'; 
    $password = '';     
    $conn = new PDO($dsn, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    http_response_code(500);
    exit("A server error occurred. Please try again later.");
}
?>