<?php
// =================================================================
// PART 1: THE "BRAIN" - ALL PHP LOGIC GOES HERE
// =================================================================
session_start();
include 'db_config.php';

// 1. Check if the user is logged in
if (!isset($_SESSION['nisn'])) {
    header("Location: login.php");
    exit();
}

// 2. Prepare variables that the HTML will need
$loggedInNisn = $_SESSION['nisn'];
$scheduleData = []; // Default to an empty array
$errorMessage = '';   // Default to an empty error message

// 3. Perform all database operations and logic
try {
    // First, get the student's ID
    $stmt = $pdo->prepare("SELECT id FROM students WHERE nisn = :nisn");
    $stmt->bindParam(':nisn', $loggedInNisn);
    $stmt->execute();
    $studentId = $stmt->fetchColumn();

    if ($studentId) {
        // CORRECTED SQL: Joins with teachers table via teacher_id to get the name
        $sql = "SELECT s.day, s.time, s.subject, t.name AS teacher
                FROM schedules s
                JOIN student_schedules ss ON s.id = ss.schedule_id
                JOIN teachers t ON s.teacher_id = t.id
                WHERE ss.student_id = :student_id
                ORDER BY FIELD(s.day, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':student_id', $studentId);
        $stmt->execute();
        $scheduleData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($scheduleData)) {
            $errorMessage = "Tidak ada jadwal pelajaran yang ditemukan.";
        }
    } else {
        $errorMessage = "Data siswa tidak ditemukan.";
    }
} catch (PDOException $e) {
    error_log("Jadwal Page Error: " . $e->getMessage());
    $errorMessage = "Terjadi kesalahan saat memuat jadwal.";
}

// =================================================================
// PART 2: THE "FACE" - HTML FOR DISPLAY ONLY
// =================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Pelajaran</title>
    <link rel="stylesheet" href="./tailwind-components/output.css">
</head>
<body class="bg-gray-100">
    <div class="flex flex-col h-screen">
        <div class="bg-black text-white h-20 flex items-center shadow-lg">
            <div class="container mx-auto px-4 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <img src="./img/logo.png" alt="" class="w-12 h-12">
                    <h1 class="text-3xl font-bold uppercase">SMK Negeri 1 Stabat</h1>
                </div>
                <a href="logout.php" class="bg-red-500 text-white font-bold py-2 px-4 rounded-full border border-red-500 hover:bg-red-400 transition">Logout</a>
            </div>
        </div>
        <div class="flex flex-grow">
            <div class="w-64 bg-gray-200 p-4 flex flex-col justify-between">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 00-1 1v3a1 1 0 001 1h4a1 1 0 001-1v-3a1 1 0 00-1-1h-4z" /></svg>
                        <span>Beranda</span>
                    </a>
                    <a href="./profil.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span>Profil</span>
                    </a>
                    <a href="./jadwal.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 01-18 0 9 9 0 0118 0z" /></svg>
                        <span>Jadwal</span>
                    </a>
                    <a href="./absen.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M12 16h.01" /></svg>
                        <span>Absensi</span>
                    </a>
                </nav>
                <div>
                    <a href="#" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.26a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Bantuan</span>
                    </a>
                </div>
            </div>
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800">Jadwal Pelajaran</h1>
                <p class="text-gray-600 mt-1">Berikut adalah jadwal pelajaran Anda untuk semester ini.</p>
                <div class="mt-6 bg-white rounded-xl shadow-md overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Hari</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Waktu</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Mata Pelajaran</th>
                                <th class="p-4 text-left text-sm font-semibold text-gray-600">Guru</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($errorMessage)): ?>
                                <tr><td colspan="4" class="p-4 text-center text-gray-500"><?= htmlspecialchars($errorMessage) ?></td></tr>
                            <?php elseif (empty($scheduleData)): ?>
                                <tr><td colspan="4" class="p-4 text-center text-gray-500">Tidak ada jadwal pelajaran yang ditemukan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($scheduleData as $item): ?>
                                    <tr class="border-b last:border-b-0">
                                        <td class="p-4"><?= htmlspecialchars($item['day']) ?></td>
                                        <td class="p-4"><?= htmlspecialchars($item['time']) ?></td>
                                        <td class="p-4 font-semibold"><?= htmlspecialchars($item['subject']) ?></td>
                                        <td class="p-4"><?= htmlspecialchars($item['teacher']) ?></td>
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
