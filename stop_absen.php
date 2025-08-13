<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['nip'])) {
    die("Invalid request. You must be a logged-in teacher.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['active_session_id'])) {
    die("Invalid request. Missing session ID.");
}

$activeSessionId = $_POST['active_session_id'];

try {
    // Update the active_sessions table to mark the session as inactive
    $stmt = $pdo->prepare("UPDATE active_sessions SET is_active = 0 WHERE id = :id");
    $stmt->bindParam(':id', $activeSessionId);
    $stmt->execute();
    
    // Set the flash message
    $_SESSION['flash_message'] = "Sesi absensi telah diakhiri.";
    
    // Redirect without the success parameter
    header("Location: guru_dashboard.php");
    exit();

} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}