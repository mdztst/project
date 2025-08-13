<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['nip'])) {
    header("Location: login.php");
    exit();
}

$scheduleId = $_GET['schedule_id'] ?? null;
$activeSessionId = $_GET['active_session_id'] ?? null;

if (!$scheduleId || !$activeSessionId) {
    die("Error: Informasi kelas tidak lengkap.");
}

try {
    $stmt = $pdo->prepare("SELECT subject FROM schedules WHERE id = :id");
    $stmt->bindParam(':id', $scheduleId);
    $stmt->execute();
    $classInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$classInfo) {
        die("Error: Kelas tidak ditemukan.");
    }
} catch (PDOException $e) {
    error_log("Caught PDOException: " . $e->getMessage());
    die("A server error occurred. Please contact support.");
}

try {
    $sql = "SELECT s.id, s.name, a.status
            FROM students s
            JOIN student_schedules ss ON s.id = ss.student_id
            LEFT JOIN attendance a ON s.id = a.student_id AND a.schedule_id = :schedule_id AND a.date = CURDATE()
            WHERE ss.schedule_id = :schedule_id
            ORDER BY s.name ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':schedule_id', $scheduleId);
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Absensi Kelas: <?= htmlspecialchars($classInfo['subject']) ?></title>
    <link rel="stylesheet" href="./tailwind-components/output.css">
    <style>
        .active-status { font-weight: bold; }
        .status-hadir { color: #10b981; }
        .status-sakit { color: #f59e0b; }
        .status-izin { color: #3b82f6; }
        .status-alpha { color: #ef4444; }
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
                <a href="logout.php" class="bg-red-500 text-white font-bold py-2 px-4 rounded-full border border-red-500 hover:bg-red-400 transition duration-150 ease-in-out">
                    Logout
                </a>
            </div>
        </div>
        <div class="flex flex-grow">
            <div class="w-64 bg-gray-200 p-4 flex flex-col justify-between">
                <div>
                    <a href="./guru_dashboard.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 00-1 1v3a1 1 0 001 1h4a1 1 0 001-1v-3a1 1 0 00-1-1h-4z" /></svg>
                        <span>Beranda</span>
                    </a>
                    <a href="./guru_kelas_empty.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M12 16h.01" /></svg>
                        <span>Kelas Saya</span>
                    </a>
                    <a href="./guru_dashboard.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M12 16h.01" /></svg>
                        <span>Absensi Siswa</span>
                    </a>
                </div>
                <div>
                    <a href="#" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg font-bold hover:bg-blue-400 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.26a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Bantuan</span>
                    </a>
                </div>
            </div>

            <div class="flex-grow p-8">
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative" role="alert">
                        <span class="block sm:inline"><?= $_SESSION['flash_message']; ?></span>
                    </div>
                    <?php unset($_SESSION['flash_message']); ?>
                <?php endif; ?>

                <h1 class="text-3xl font-bold text-gray-800">Absensi Kelas: <?= htmlspecialchars($classInfo['subject']) ?></h1>
                
                <div class="mt-6 bg-white rounded-xl shadow-md overflow-hidden">
                    <form action="absen_update.php" method="POST">
                        <input type="hidden" name="schedule_id" value="<?= htmlspecialchars($scheduleId) ?>">
                        <input type="hidden" name="active_session_id" value="<?= htmlspecialchars($activeSessionId) ?>">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="p-4 text-left text-sm font-semibold text-gray-600">Nama Siswa</th>
                                    <th class="p-4 text-left text-sm font-semibold text-gray-600">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                    <tr>
                                        <td colspan="2" class="p-4 text-center text-gray-500">Tidak ada siswa di kelas ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $student): ?>
                                        <tr class="border-b last:border-b-0">
                                            <td class="p-4"><?= htmlspecialchars($student['name']) ?></td>
                                            <td class="p-4">
                                                <select name="status[<?= htmlspecialchars($student['id']) ?>]" class="p-2 border rounded-md">
                                                    <option value="Hadir" <?= ($student['status'] === 'Hadir') ? 'selected' : '' ?>>Hadir</option>
                                                    <option value="Sakit" <?= ($student['status'] === 'Sakit') ? 'selected' : '' ?>>Sakit</option>
                                                    <option value="Izin" <?= ($student['status'] === 'Izin') ? 'selected' : '' ?>>Izin</option>
                                                    <option value="Alpha" <?= ($student['status'] === 'Alpha' || $student['status'] === null) ? 'selected' : '' ?>>Alpha</option>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <div class="p-4 bg-gray-50 text-right">
                            <button type="submit" class="bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>