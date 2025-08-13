<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['nip'])) {
    die("Invalid request. You must be a logged-in teacher.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['schedule_id']) || !isset($_POST['active_session_id'])) {
    die("Invalid request.");
}

$scheduleId = $_POST['schedule_id'];
$activeSessionId = $_POST['active_session_id'];
$statuses = $_POST['status'];
$currentDate = date('Y-m-d');

try {
    // Loop through all submitted statuses and update/insert records
    foreach ($statuses as $studentId => $status) {
        // First, check if a record for this student and session already exists for today
        $stmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = :student_id AND schedule_id = :schedule_id AND date = :date");
        $stmt->bindParam(':student_id', $studentId);
        $stmt->bindParam(':schedule_id', $scheduleId);
        $stmt->bindParam(':date', $currentDate);
        $stmt->execute();
        $attendanceId = $stmt->fetchColumn();

        if ($attendanceId) {
            // If a record exists, update its status
            $stmt = $pdo->prepare("UPDATE attendance SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $attendanceId);
            $stmt->execute();
        } else {
            // If no record exists, insert a new one
            $stmt = $pdo->prepare("INSERT INTO attendance (student_id, schedule_id, status, date) VALUES (:student_id, :schedule_id, :status, :date)");
            $stmt->bindParam(':student_id', $studentId);
            $stmt->bindParam(':schedule_id', $scheduleId);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':date', $currentDate);
            $stmt->execute();
        }
    }
    
    // Set the flash message
    $_SESSION['flash_message'] = "Perubahan absensi berhasil disimpan.";
    
    // Redirect back to the class page without the success parameter
    header("Location: guru_kelas.php?schedule_id=" . htmlspecialchars($scheduleId) . "&active_session_id=" . htmlspecialchars($activeSessionId));
    exit();

} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}