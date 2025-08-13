<?php
session_start();
include 'db_config.php';

// Check if the user is logged in
if (!isset($_SESSION['nisn'])) {
    header("Location: login.php");
    exit();
}

$loggedInNisn = $_SESSION['nisn'];

try {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE nisn = :nisn");
    $stmt->bindParam(':nisn', $loggedInNisn);
    $stmt->execute();
    $studentId = $stmt->fetchColumn();
    if (!$studentId) {
        die("Student not found.");
    }
} catch (PDOException $e) {
    error_log("Absen Page (Get Student ID) Error: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

$activeSession = null;
try {
    $stmt = $pdo->prepare("
        SELECT s.subject, s.time, acts.id AS active_session_id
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
    error_log("Absen Page (Get Active Session) Error: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

$attendanceRecords = [];
try {
    // CORRECTED SQL: Joins with teachers table via teacher_id to get the name
    $sql = "SELECT s.subject, t.name AS teacher,
            SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS present,
            SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS sick,
            SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS permission,
            SUM(CASE WHEN a.status = 'Alpha' THEN 1 ELSE 0 END) AS absent,
            COUNT(a.id) AS total
            FROM attendance a
            JOIN schedules s ON a.schedule_id = s.id
            JOIN teachers t ON s.teacher_id = t.id
            WHERE a.student_id = :student_id
            GROUP BY s.subject, t.name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':student_id', $studentId);
    $stmt->execute();
    $attendanceRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Absen Page (Get Attendance) Error: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi</title>
    <link rel="stylesheet" href="./tailwind-components/output.css">
    <style>
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
        }
        .live-indicator { animation: pulse 1.5s infinite; }
        .bg-black-75 { background-color: rgba(0, 0, 0, 0.75); }
        #qr-modal-toggle:checked ~ .modal-backdrop { opacity: 1; pointer-events: auto; }
        #qr-modal-toggle:checked ~ .modal-container { opacity: 1; transform: scale(1); pointer-events: auto; }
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
                    <a href="./dashboard.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg font-bold hover:bg-blue-400 transition duration-150">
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
                    <a href="./absen.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold transition duration-150">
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
                <h1 class="text-3xl font-bold text-gray-800">Absensi Kehadiran</h1>
                
                <?php if ($activeSession): ?>
                    <div class="mt-6 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl shadow-lg p-6">
                        <div class="flex justify-between items-center">
                            <h3 class="text-2xl font-bold">Sesi Aktif Saat Ini</h3>
                            <span class="live-indicator bg-red-500 px-3 py-1 text-xs font-bold rounded-full">LIVE</span>
                        </div>
                        <div class="mt-4">
                            <p class="text-lg font-semibold"><?= htmlspecialchars($activeSession['subject']) ?></p>
                            <p class="text-sm opacity-80"><?= htmlspecialchars($activeSession['time']) ?></p>
                        </div>
                        <div class="mt-6 flex justify-center">
                            <label for="qr-modal-toggle" class="cursor-pointer bg-white text-blue-600 font-bold py-3 px-6 rounded-lg transition-transform hover:scale-105 flex items-center justify-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                Scan QR Kehadiran
                            </label>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mt-6 p-6 text-gray-500 text-center">
                        Tidak ada sesi aktif saat ini.
                    </div>
                <?php endif; ?>

                <h2 class="text-2xl font-bold text-gray-800 mt-8 mb-4">Rekap Absensi</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php if (empty($attendanceRecords)): ?>
                        <div class="bg-white p-6 rounded-xl shadow-md col-span-full text-center text-gray-500">
                            Tidak ada data absensi yang ditemukan.
                        </div>
                    <?php else: ?>
                        <?php foreach ($attendanceRecords as $record): ?>
                            <div class="bg-white p-6 rounded-xl shadow-md">
                                <h3 class="text-lg font-bold"><?= htmlspecialchars($record['subject']) ?></h3>
                                <p class="text-sm text-gray-500 mb-4"><?= htmlspecialchars($record['teacher']) ?></p>
                                <div class="grid grid-cols-4 gap-2 text-center mb-4">
                                    <div class="bg-green-100 text-green-800 p-2 rounded-lg"><div class="font-bold"><?= htmlspecialchars($record['present']) ?></div><div class="text-xs">Hadir</div></div>
                                    <div class="bg-yellow-100 text-yellow-800 p-2 rounded-lg"><div class="font-bold"><?= htmlspecialchars($record['sick']) ?></div><div class="text-xs">Sakit</div></div>
                                    <div class="bg-blue-100 text-blue-800 p-2 rounded-lg"><div class="font-bold"><?= htmlspecialchars($record['permission']) ?></div><div class="text-xs">Izin</div></div>
                                    <div class="bg-red-100 text-red-800 p-2 rounded-lg"><div class="font-bold"><?= htmlspecialchars($record['absent']) ?></div><div class="text-xs">Alpha</div></div>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <?php $widthPercentage = ($record['total'] > 0) ? ($record['present'] / $record['total'] * 100) : 0; ?>
                                    <div class="bg-green-500 h-2.5 rounded-full" style="width: <?= htmlspecialchars($widthPercentage) ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <input type="checkbox" id="qr-modal-toggle" class="hidden peer">

    <label for="qr-modal-toggle" class="modal-backdrop fixed inset-0 z-40 bg-black-75 transition-opacity duration-300 opacity-0 pointer-events-none peer-checked:opacity-100 peer-checked:pointer-events-auto"></label>

    <div class="modal-container fixed inset-0 flex items-center justify-center z-50 transition-all duration-300 scale-95 opacity-0 pointer-events-none peer-checked:opacity-100 peer-checked:pointer-events-auto peer-checked:scale-100">
        <div class="bg-white p-8 rounded-lg shadow-xl w-96 max-w-full relative">
            <h3 class="text-2xl font-bold text-gray-800 mb-4">Scan QR Kehadiran</h3>
            
            <?php
                // Dynamically create the base URL for the QR code
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
                $host = $_SERVER['HTTP_HOST'];
                $path = dirname($_SERVER['PHP_SELF']);
                $baseURL = "{$protocol}://{$host}{$path}";
            ?>

            <div class="flex justify-center mb-6">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=<?= urlencode($baseURL . "/absen_handler.php?active_session_id=" . ($activeSession['active_session_id'] ?? '')) ?>" alt="QR Code" class="w-64 h-64 border-2 border-gray-200 rounded-lg">
            </div>

            <label for="qr-modal-toggle" class="cursor-pointer w-full bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 rounded-lg transition-colors block text-center">
                Tutup
            </label>
        </div>
    </div>
</body>
</html>
