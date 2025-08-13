<?php
$host = 'localhost'; // The hostname of your database server
$dbname = 'portal_sekolah'; // The database name you created
$user = 'root'; // The default username for XAMPP
$password = ''; // The default password for XAMPP is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Connected successfully!"; // Uncomment for testing
} catch (PDOException $e) {
    // Log the detailed error for the developer
    error_log("Database Error: " . $e->getMessage());
    // Show a generic message to the user
    die("An unexpected error occurred. Please try again later.");
}
?>