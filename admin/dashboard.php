<?php
session_start();

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

include '../db_config.php';

$studentCount = 0;
$teacherCount = 0;
$classCount = 0;

try {
    $studentCount = $pdo->query("SELECT count(*) FROM students")->fetchColumn();
    $teacherCount = $pdo->query("SELECT count(*) FROM teachers")->fetchColumn();
    $classCount = $pdo->query("SELECT count(*) FROM schedules")->fetchColumn();
} catch (PDOException $e) {
    error_log("Admin Dashboard Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../tailwind-components/output.css">
</head>
<body class="bg-gray-100">
    <div class="flex flex-col h-screen">
        <!-- Header -->
        <div class="bg-black text-white h-20 flex items-center shadow-lg">
            <div class="container mx-auto px-4 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <img src="../img/logo.png" alt="Logo" class="w-12 h-12">
                    <h1 class="text-3xl font-bold uppercase">Admin Panel</h1>
                </div>
                <a href="../logout.php" class="bg-red-500 text-white font-bold py-2 px-4 rounded-full hover:bg-red-400 transition">
                    Logout
                </a>
            </div>
        </div>

        <div class="flex flex-grow">
            <!-- Sidebar -->
            <div class="w-64 bg-gray-200 p-4 flex flex-col justify-between">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg font-bold">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 00-1 1v3a1 1 0 001 1h4a1 1 0 001-1v-3a1 1 0 00-1-1h-4z" /></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="./manage_students.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg mt-3 font-bold">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M15 21a6 6 0 00-9-5.197M15 21a6 6 0 006-6v-1a3 3 0 00-3-3H9a3 3 0 00-3 3v1a6 6 0 006 6z" /></svg>
                        <span>Kelola Siswa</span>
                    </a>
                    <a href="./manage_teachers.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg mt-3 font-bold">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span>Kelola Guru</span>
                    </a>
                    <a href="./manage_schedules.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg mt-3 font-bold">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        <span>Kelola Jadwal</span>
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800">Selamat Datang, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
                <p class="text-gray-600 mt-1">Ini adalah ringkasan data dari sistem portal sekolah.</p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                    <div class="bg-white p-6 rounded-xl shadow-md border-l-4 border-blue-500">
                        <h3 class="font-semibold text-gray-600">Total Siswa</h3>
                        <p class="text-4xl font-bold text-gray-800 mt-2"><?= htmlspecialchars($studentCount) ?></p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md border-l-4 border-green-500">
                        <h3 class="font-semibold text-gray-600">Total Guru</h3>
                        <p class="text-4xl font-bold text-gray-800 mt-2"><?= htmlspecialchars($teacherCount) ?></p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md border-l-4 border-purple-500">
                        <h3 class="font-semibold text-gray-600">Total Jadwal Kelas</h3>
                        <p class="text-4xl font-bold text-gray-800 mt-2"><?= htmlspecialchars($classCount) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
