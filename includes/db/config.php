<?php
// includes/db/config.php

$host = 'localhost';
$db   = 'health';       // Your database name
$user = 'root';         // Your DB username
$pass = '';             // Your DB password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // Fetch associative arrays
    PDO::ATTR_EMULATE_PREPARES => false,              // Use real prepared statements
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    // Debug: success
    // echo "Connected successfully";
} catch (PDOException $e) {
    // Show error clearly
    die("Database connection failed: " . $e->getMessage());
}
?>