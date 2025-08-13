<?php
session_start();
include 'db_config.php';

// Check if a student is logged in
if (!isset($_SESSION['nisn'])) {
    die("Error: Anda tidak memiliki hak akses.");
}

// Get student ID from session NISN
try {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE nisn = :nisn");
    $stmt->bindParam(':nisn', $_SESSION['nisn']);
    $stmt->execute();
    $studentId = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

$activeSessionId = $_GET['active_session_id'] ?? null;

if (!$activeSessionId) {
    die("Error: Sesi tidak ditemukan.");
}

// Check if the session ID is currently active
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM active_sessions WHERE id = :active_session_id AND is_active = 1");
    $stmt->bindParam(':active_session_id', $activeSessionId);
    $stmt->execute();
    $isActive = $stmt->fetchColumn();

    if ($isActive == 0) {
        die("Error: Sesi ini sudah berakhir atau belum dimulai.");
    }
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// Check for duplicate attendance record for today
$currentDate = date('Y-m-d');
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = :student_id AND schedule_id = (SELECT schedule_id FROM active_sessions WHERE id = :active_session_id) AND date = :date");
    $stmt->bindParam(':student_id', $studentId);
    $stmt->bindParam(':active_session_id', $activeSessionId);
    $stmt->bindParam(':date', $currentDate);
    $stmt->execute();
    $isAlreadyPresent = $stmt->fetchColumn();

    if ($isAlreadyPresent > 0) {
        die("Informasi: Anda sudah melakukan absensi untuk sesi ini.");
    }
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// If all checks pass, insert the new attendance record
try {
    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, schedule_id, status, date) VALUES (:student_id, (SELECT schedule_id FROM active_sessions WHERE id = :active_session_id), 'Hadir', :date)");
    $stmt->bindParam(':student_id', $studentId);
    $stmt->bindParam(':active_session_id', $activeSessionId);
    $stmt->bindParam(':date', $currentDate);
    $stmt->execute();
    
    // Redirect to the success page
    header("Location: absen_success.php");
    exit();

} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}
?>