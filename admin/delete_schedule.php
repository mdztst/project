<?php
session_start();
include '../db_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$schedule_id = $_GET['id'] ?? null;
if (!$schedule_id) {
    header("Location: manage_schedules.php");
    exit();
}

try {
    $pdo->beginTransaction();

    // Delete from junction table first
    $stmt = $pdo->prepare("DELETE FROM student_schedules WHERE schedule_id = :schedule_id");
    $stmt->execute([':schedule_id' => $schedule_id]);

    // Delete from schedules table
    $stmt = $pdo->prepare("DELETE FROM schedules WHERE id = :id");
    $stmt->execute([':id' => $schedule_id]);

    $pdo->commit();

    $_SESSION['flash_message'] = "Jadwal berhasil dihapus.";
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = "Gagal menghapus jadwal.";
    error_log("Admin Delete Schedule Error: " . $e->getMessage());
}

header("Location: manage_schedules.php");
exit();
