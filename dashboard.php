<?php
session_start();
include 'db_config.php';

// Check if the user is logged in
if (!isset($_SESSION['nisn'])) {
    header("Location: login.php");
    exit();
}

$loggedInNisn = $_SESSION['nisn'];

// Fetch the student's data
try {
    $stmt = $pdo->prepare("SELECT id, name FROM students WHERE nisn = :nisn");
    $stmt->bindParam(':nisn', $loggedInNisn);
    $stmt->execute();
    $studentData = $stmt->fetch(PDO::FETCH_ASSOC);
    $studentId = $studentData['id'] ?? null;
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// Fetch the overall attendance percentage
try {
    $stmt = $pdo->prepare("SELECT
        SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS present,
        COUNT(id) AS total
    FROM attendance
    WHERE student_id = :student_id");
    $stmt->bindParam(':student_id', $studentId);
    $stmt->execute();
    $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
    $attendancePercentage = ($attendance['total'] > 0) ? round(($attendance['present'] / $attendance['total']) * 100) . '%' : 'N/A';
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// Fetch the GPA
try {
    $stmt = $pdo->prepare("SELECT AVG((daily * 0.4) + (midterm * 0.3) + (final * 0.3)) AS average_grade FROM grades WHERE student_id = :student_id");
    $stmt->bindParam(':student_id', $studentId);
    $stmt->execute();
    $gpaResult = $stmt->fetch(PDO::FETCH_ASSOC);
    $gpa = ($gpaResult['average_grade'] !== null) ? number_format($gpaResult['average_grade'] / 25, 2) : 'N/A';
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// Fetch today's schedule
$daysOfWeek = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$currentDayEnglish = date('l'); 
$currentDayIndonesian = $daysOfWeek[$currentDayEnglish];

$todaySchedule = [];
try {
    $stmt = $pdo->prepare("SELECT s.subject, s.time
        FROM schedules s
        JOIN student_schedules ss ON s.id = ss.schedule_id
        WHERE ss.student_id = :student_id AND s.day = :day");
    $stmt->bindParam(':student_id', $studentId);
    $stmt->bindParam(':day', $currentDayIndonesian);
    $stmt->execute();
    $todaySchedule['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $todaySchedule['day'] = $currentDayIndonesian;
    $todaySchedule['count'] = count($todaySchedule['items']);
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// Fetch active session
$activeSession = null;
try {
    $stmt = $pdo->prepare("
        SELECT s.subject, s.time
        FROM schedules s
        JOIN student_schedules ss ON s.id = ss.schedule_id
        JOIN active_sessions acts ON s.id = acts.schedule_id
        WHERE ss.student_id = :student_id
        AND acts.is_active = 1
        LIMIT 1
    ");
    $stmt->bindParam(':student_id', $studentId);
    $stmt->execute();
    $activeSession = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

// Fetch the latest announcement
try {
    $stmt = $pdo->prepare("SELECT title, date FROM announcements ORDER BY date DESC LIMIT 1");
    $stmt->execute();
    $latestAnnouncement = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$latestAnnouncement) {
        $latestAnnouncement = ['title' => 'No new announcements', 'date' => 'N/A'];
    }
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="./tailwind-components/output.css">
</head>
<body class="bg-gray-100">
    <div class="flex flex-col h-screen">
        <div class="bg-black text-white h-20 flex-shrink-0 flex items-center shadow-lg">
            <div class="container mx-auto px-4 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <img src="./img/logo.png" alt="" class="w-12 h-12">
                    <h1 class="text-3xl font-bold uppercase">SMK Negeri 1 Stabat</h1>
                </div>
                <a href="logout.php" class="bg-red-500 text-white font-bold py-2 px-4 rounded-full border border-red-500 hover:bg-red-400 transition duration-150 ease-in-out">
                    Logout
                </a>
            </div>
        </div>

        <!-- MODIFIED: Added h-0 to this container -->
        <div class="flex flex-grow h-0">
            <div class="w-64 bg-gray-200 p-4 flex-shrink-0 flex flex-col justify-between">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg font-bold transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 00-1 1v3a1 1 0 001 1h4a1 1 0 001-1v-3a1 1 0 00-1-1h-4z" /></svg>
                        <span>Beranda</span>
                    </a>
                    <a href="./profil.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                        <span>Profil</span>
                    </a>
                    <a href="./jadwal.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition duration-150">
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

            <div class="flex-grow p-8 overflow-y-auto">
                <h1 class="text-3xl font-bold text-gray-800">Selamat Datang, <?= htmlspecialchars($studentData['name'] ?? 'Guest') ?>!</h1>
                <div class="text-gray-600 mt-1 pb-4 border-b">Ini adalah ringkasan akademik Anda.</div>
                
                <?php if ($activeSession): ?>
                    <div class="mt-6 p-6 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl shadow-lg">
                        <div class="flex justify-between items-center">
                            <h3 class="text-2xl font-bold">Sesi Aktif Saat Ini</h3>
                            <span class="live-indicator bg-red-500 px-3 py-1 text-xs font-bold rounded-full">LIVE</span>
                        </div>
                        <div class="mt-4">
                            <p class="text-lg font-semibold"><?= htmlspecialchars($activeSession['subject']) ?></p>
                            <p class="text-sm opacity-80"><?= htmlspecialchars($activeSession['time']) ?></p>
                        </div>
                        <a href="./absen.php" class="mt-4 inline-block bg-white text-blue-600 font-bold py-2 px-4 rounded-lg hover:bg-gray-200 transition-colors">
                            Lihat Absensi
                        </a>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                    <div class="bg-white p-6 rounded-xl shadow-md border-l-4 border-blue-500">
                        <h3 class="font-semibold text-gray-600">Kehadiran</h3>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?= htmlspecialchars($attendancePercentage) ?></p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md border-l-4 border-green-500">
                        <h3 class="font-semibold text-gray-600">IPK Saat Ini</h3>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?= htmlspecialchars($gpa) ?></p>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md border-l-4 border-purple-500">
                        <h3 class="font-semibold text-gray-600">Jadwal Hari Ini</h3>
                        <p class="text-3xl font-bold text-gray-800 mt-2"><?= htmlspecialchars($todaySchedule['count']) ?> Sesi</p>
                    </div>
                </div>

                <div class="mt-6">
                    <h3 class="text-xl font-bold text-gray-800">Jadwal Hari Ini (<?= htmlspecialchars($todaySchedule['day'] ?? 'Unknown') ?>)</h3>
                    <ul class="space-y-3 mt-4 pb-4 border-b">
                        <?php if (empty($todaySchedule['items'])): ?>
                            <li class="p-3 text-gray-500">Tidak ada jadwal hari ini.</li>
                        <?php else: ?>
                            <?php foreach ($todaySchedule['items'] as $item): ?>
                                <li class="flex justify-between items-center p-3 bg-white rounded-lg shadow-sm">
                                    <span class="font-semibold text-gray-700"><?= htmlspecialchars($item['subject']) ?></span>
                                    <span class="text-sm text-gray-500"><?= htmlspecialchars($item['time']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="mt-6">
                    <h3 class="text-xl font-bold text-gray-800">Pengumuman Terbaru</h3>
                    <div class="p-4 bg-white border border-blue-200 rounded-lg shadow-sm mt-4">
                        <p class="font-bold text-blue-800"><?= htmlspecialchars($latestAnnouncement['title'] ?? 'No new announcements') ?></p>
                        <p class="text-sm text-blue-600 mt-1"><?= htmlspecialchars($latestAnnouncement['date'] ?? 'N/A') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
