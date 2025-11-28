<?php
$host = 'localhost';
$dbname = 'expense_tracker'; // ✅ Corrected spelling
$username = 'root';
$password = ''; // Leave empty if you're using XAMPP default

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
