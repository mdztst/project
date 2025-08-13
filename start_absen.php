<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['nip'])) {
    die("Invalid request.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['schedule_id'])) {
    die("Invalid request.");
}

$scheduleId = $_POST['schedule_id'];
$currentTime = date('Y-m-d H:i:s');

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM active_sessions WHERE schedule_id = :schedule_id AND is_active = 1");
    $stmt->bindParam(':schedule_id', $scheduleId);
    $stmt->execute();
    $isAlreadyActive = $stmt->fetchColumn();

    if ($isAlreadyActive > 0) {
        die("Error: Absensi untuk sesi ini sudah dimulai.");
    }
    
    $stmt = $pdo->prepare("INSERT INTO active_sessions (schedule_id, is_active, start_time) VALUES (:schedule_id, 1, :start_time)");
    $stmt->bindParam(':schedule_id', $scheduleId);
    $stmt->bindParam(':start_time', $currentTime);
    $stmt->execute();
    
    // Set the flash message
    $_SESSION['flash_message'] = "Sesi absensi berhasil dimulai.";
    
    // Redirect without the success parameter
    header("Location: guru_dashboard.php");
    exit();

} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}