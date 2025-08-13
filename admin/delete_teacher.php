<?php
session_start();
include '../db_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$teacherId = $_GET['id'] ?? null;
if (!$teacherId) {
    header("Location: manage_teachers.php");
    exit();
}

try {
    // Note: In a real-world app, you might want to re-assign classes from this teacher
    // or handle schedules in a more complex way before deleting.
    $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = :id");
    $stmt->bindParam(':id', $teacherId);
    $stmt->execute();

    $_SESSION['flash_message'] = "Data guru berhasil dihapus.";
} catch (PDOException $e) {
    error_log("Admin Delete Teacher Error: " . $e->getMessage());
    $_SESSION['flash_message'] = "Gagal menghapus data guru. Pastikan guru tidak terikat pada jadwal yang ada.";
}

header("Location: manage_teachers.php");
exit();
