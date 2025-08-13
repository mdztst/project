<?php
session_start();
include '../db_config.php';

// Security check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$studentId = $_GET['id'] ?? null;
if (!$studentId) {
    header("Location: manage_students.php");
    exit();
}

try {
    // We should also delete related records to maintain database integrity
    // For now, we'll just delete the student. In a real app, you'd delete their attendance, grades, etc.
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id");
    $stmt->bindParam(':id', $studentId);
    $stmt->execute();

    $_SESSION['flash_message'] = "Data siswa berhasil dihapus.";
} catch (PDOException $e) {
    error_log("Admin Delete Student Error: " . $e->getMessage());
    $_SESSION['flash_message'] = "Gagal menghapus data siswa.";
}

header("Location: manage_students.php");
exit();
