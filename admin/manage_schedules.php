<?php
session_start();
include '../db_config.php';

// Security check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch all schedules with teacher names
$schedules = [];
$errorMessage = '';
try {
    $sql = "SELECT s.id, s.day, s.time, s.subject, t.name AS teacher_name
            FROM schedules s
            JOIN teachers t ON s.teacher_id = t.id
            ORDER BY FIELD(s.day, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'), s.time ASC";
    $stmt = $pdo->query($sql);
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Admin Manage Schedules Error: " . $e->getMessage());
    $errorMessage = "Gagal memuat data jadwal.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal - Admin Panel</title>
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
                <a href="../logout.php" class="bg-red-500 text-white font-bold py-2 px-4 rounded-full hover:bg-red-400 transition">Logout</a>
            </div>
        </div>

        <div class="flex flex-grow">
            <!-- Sidebar -->
            <div class="w-64 bg-gray-200 p-4">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg font-bold">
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
                    <a href="./manage_schedules.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        <span>Kelola Jadwal</span>
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="flex-grow p-8">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-3xl font-bold text-gray-800">Kelola Jadwal</h1>
                    <a href="add_schedule.php" class="bg-green-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-600 transition">+ Tambah Jadwal Baru</a>
                </div>

                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg" role="alert">
                        <?= htmlspecialchars($_SESSION['flash_message']) ?>
                    </div>
                    <?php unset($_SESSION['flash_message']); ?>
                <?php endif; ?>

                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Hari</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Waktu</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Mata Pelajaran</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Guru</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($errorMessage)): ?>
                                <tr><td colspan="5" class="p-4 text-center text-gray-500"><?= htmlspecialchars($errorMessage) ?></td></tr>
                            <?php elseif (empty($schedules)): ?>
                                <tr><td colspan="5" class="p-4 text-center text-gray-500">Belum ada data jadwal.</td></tr>
                            <?php else: ?>
                                <?php foreach ($schedules as $schedule): ?>
                                    <tr class="border-b last:border-b-0">
                                        <td class="p-4 font-semibold"><?= htmlspecialchars($schedule['day']) ?></td>
                                        <td class="p-4"><?= htmlspecialchars($schedule['time']) ?></td>
                                        <td class="p-4"><?= htmlspecialchars($schedule['subject']) ?></td>
                                        <td class="p-4"><?= htmlspecialchars($schedule['teacher_name']) ?></td>
                                        <td class="p-4 flex space-x-2">
                                            <a href="edit_schedule.php?id=<?= htmlspecialchars($schedule['id']) ?>" class="text-blue-600 hover:underline">Edit</a>
                                            <a href="delete_schedule.php?id=<?= htmlspecialchars($schedule['id']) ?>" class="text-red-600 hover:underline" onclick="return confirm('Apakah Anda yakin ingin menghapus jadwal ini?');">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
