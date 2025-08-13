<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['nip'])) {
    header("Location: login.php");
    exit();
}

$teacherNip = $_SESSION['nip'];

try {
    $stmt = $pdo->prepare("SELECT id, name FROM teachers WHERE nip = :nip");
    $stmt->bindParam(':nip', $teacherNip);
    $stmt->execute();
    $teacherData = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$teacherData) {
        die("Teacher not found.");
    }
} catch (PDOException $e) {
    error_log("Guru Dashboard (Get Teacher Data) Error: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

$daysOfWeek = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];
$currentDayEnglish = date('l'); 
$currentDayIndonesian = $daysOfWeek[$currentDayEnglish];

$teacherSchedules = [];
try {
    // CORRECTED SQL: Filters by teacher_id instead of the old teacher name column
    $sql = "SELECT s.id, s.subject, s.time, s.day, acts.id AS active_session_id
            FROM schedules s
            LEFT JOIN active_sessions acts ON s.id = acts.schedule_id AND acts.is_active = 1
            WHERE s.teacher_id = :teacher_id 
            AND (s.day = :day OR acts.is_active = 1)
            ORDER BY s.day, s.time ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':teacher_id', $teacherData['id']);
    $stmt->bindParam(':day', $currentDayIndonesian);
    $stmt->execute();
    $teacherSchedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Guru Dashboard (Get Schedules) Error: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

$activeSchedule = null;
foreach ($teacherSchedules as $schedule) {
    if ($schedule['active_session_id']) {
        $activeSchedule = $schedule;
        break;
    }
}

$absensiSiswaLink = "./guru_kelas_empty.php";
$absensiSiswaClass = "bg-gray-400 cursor-not-allowed";

if ($activeSchedule) {
    $absensiSiswaLink = "./guru_kelas.php?schedule_id=" . htmlspecialchars($activeSchedule['id']) . "&active_session_id=" . htmlspecialchars($activeSchedule['active_session_id']);
    $absensiSiswaClass = "bg-blue-500 hover:bg-blue-400";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru</title>
    <link rel="stylesheet" href="./tailwind-components/output.css">
    <style>
        .class-card { display: flex; justify-content: space-between; align-items: center; background-color: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); }
        .class-info h3 { font-size: 1.25rem; font-weight: bold; }
        .class-info p { color: #6b7280; margin-top: 4px; }
        .start-button { background-color: #10b981; color: #fff; font-weight: bold; padding: 8px 16px; border: none; border-radius: 8px; transition: background-color 0.2s; cursor: pointer; }
        .start-button:hover { background-color: #059669; }
        .message { text-align: center; padding: 24px; color: #6b7280; }
        .day-indicator { font-size: 0.8rem; font-weight: bold; color: #ef4444; }
    </style>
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
                    <a href="./guru_dashboard.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg font-bold">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 00-1 1v3a1 1 0 001 1h4a1 1 0 001-1v-3a1 1 0 00-1-1h-4z" /></svg>
                        <span>Beranda</span>
                    </a>
                    <a href="./guru_kelas_empty.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M12 16h.01" /></svg>
                        <span>Kelas Saya</span>
                    </a>
                    <a href="<?= htmlspecialchars($absensiSiswaLink) ?>" class="flex items-center space-x-3 text-white p-3 rounded-lg mt-3 font-bold transition <?= htmlspecialchars($absensiSiswaClass) ?>">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M12 16h.01" /></svg>
                        <span>Absensi Siswa</span>
                    </a>
                </nav>
                <div>
                    <a href="#" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg font-bold hover:bg-blue-400 transition">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.26a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Bantuan</span>
                    </a>
                </div>
            </div>
            <div class="flex-grow p-8">
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg" role="alert">
                        <?= $_SESSION['flash_message']; ?>
                    </div>
                    <?php unset($_SESSION['flash_message']); ?>
                <?php endif; ?>
                <h1 class="text-3xl font-bold text-gray-800">Daftar Kelas (<?= htmlspecialchars($currentDayIndonesian) ?>)</h1>
                <?php if (empty($teacherSchedules)): ?>
                    <div class="message">Tidak ada jadwal kelas untuk hari ini.</div>
                <?php else: ?>
                    <div class="mt-6 space-y-4">
                        <?php foreach ($teacherSchedules as $schedule): ?>
                            <div class="class-card">
                                <div class="class-info">
                                    <h3><?= htmlspecialchars($schedule['subject']) ?></h3>
                                    <p>
                                        <?= htmlspecialchars($schedule['time']) ?>
                                        <?php if ($schedule['day'] !== $currentDayIndonesian): ?>
                                            <span class="day-indicator ml-2">(<?= htmlspecialchars($schedule['day']) ?>)</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <?php if ($schedule['active_session_id']): ?>
                                    <div class="flex space-x-2">
                                        <a href="guru_kelas.php?schedule_id=<?= htmlspecialchars($schedule['id']) ?>&active_session_id=<?= htmlspecialchars($schedule['active_session_id']) ?>" class="start-button bg-blue-600 hover:bg-blue-700">Lihat Absensi</a>
                                        <form action="stop_absen.php" method="POST">
                                            <input type="hidden" name="active_session_id" value="<?= htmlspecialchars($schedule['active_session_id']) ?>">
                                            <button type="submit" class="start-button bg-red-600 hover:bg-red-700">Akhiri Sesi</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <form action="start_absen.php" method="POST">
                                        <input type="hidden" name="schedule_id" value="<?= htmlspecialchars($schedule['id']) ?>">
                                        <button type="submit" class="start-button">Mulai Absensi</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
