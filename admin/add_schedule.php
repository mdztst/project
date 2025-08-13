<?php
session_start();
include '../db_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errorMessage = '';
$teachers = [];
$students = [];

// Fetch teachers and students for the form dropdowns
try {
    $teachers = $pdo->query("SELECT id, name FROM teachers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $students = $pdo->query("SELECT id, name, class FROM students ORDER BY class, name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorMessage = "Gagal memuat data guru atau siswa.";
    error_log("Admin Add Schedule (Load) Error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = $_POST['subject'] ?? '';
    $teacher_id = $_POST['teacher_id'] ?? '';
    $day = $_POST['day'] ?? '';
    $time = $_POST['time'] ?? '';
    $student_ids = $_POST['student_ids'] ?? [];

    if (empty($subject) || empty($teacher_id) || empty($day) || empty($time) || empty($student_ids)) {
        $errorMessage = "Semua field wajib diisi.";
    } else {
        try {
            // Insert into schedules table
            $stmt = $pdo->prepare("INSERT INTO schedules (subject, teacher_id, day, time) VALUES (:subject, :teacher_id, :day, :time)");
            $stmt->execute([
                ':subject' => $subject,
                ':teacher_id' => $teacher_id,
                ':day' => $day,
                ':time' => $time
            ]);
            $schedule_id = $pdo->lastInsertId();

            // Insert into student_schedules junction table
            $stmt_junction = $pdo->prepare("INSERT INTO student_schedules (student_id, schedule_id) VALUES (:student_id, :schedule_id)");
            foreach ($student_ids as $student_id) {
                $stmt_junction->execute([':student_id' => $student_id, ':schedule_id' => $schedule_id]);
            }

            $_SESSION['flash_message'] = "Jadwal baru berhasil ditambahkan.";
            header("Location: manage_schedules.php");
            exit();
        } catch (PDOException $e) {
            $errorMessage = "Gagal menyimpan jadwal.";
            error_log("Admin Add Schedule (Save) Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Jadwal Baru - Admin Panel</title>
    <link rel="stylesheet" href="../tailwind-components/output.css">
    <!-- For multi-select styling -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body class="bg-gray-100">
    <div class="flex flex-col min-h-screen">
        <div class="bg-black text-white h-20 flex items-center shadow-lg"><div class="container mx-auto px-4"><h1 class="text-3xl font-bold uppercase">Admin Panel</h1></div></div>
        <div class="flex flex-grow">
            <div class="w-64 bg-gray-200 p-4">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg font-bold"><span>Dashboard</span></a>
                    <a href="./manage_students.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg mt-3 font-bold"><span>Kelola Siswa</span></a>
                    <a href="./manage_teachers.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg mt-3 font-bold"><span>Kelola Guru</span></a>
                    <a href="./manage_schedules.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold"><span>Kelola Jadwal</span></a>
                </nav>
            </div>
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-6">Tambah Jadwal Baru</h1>
                <?php if ($errorMessage): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>
                <div class="bg-white p-8 rounded-xl shadow-md">
                    <form action="add_schedule.php" method="POST" class="space-y-6">
                        <div>
                            <label for="subject" class="block text-sm font-medium text-gray-700">Mata Pelajaran</label>
                            <input type="text" name="subject" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="teacher_id" class="block text-sm font-medium text-gray-700">Guru</label>
                            <select name="teacher_id" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                                <option value="">Pilih Guru</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= $teacher['id'] ?>"><?= htmlspecialchars($teacher['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <label for="day" class="block text-sm font-medium text-gray-700">Hari</label>
                                <select name="day" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                                    <option value="Senin">Senin</option>
                                    <option value="Selasa">Selasa</option>
                                    <option value="Rabu">Rabu</option>
                                    <option value="Kamis">Kamis</option>
                                    <option value="Jumat">Jumat</option>
                                </select>
                            </div>
                            <div>
                                <label for="time" class="block text-sm font-medium text-gray-700">Waktu (contoh: 07:30 - 09:00)</label>
                                <input type="text" name="time" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                        </div>
                        <div>
                            <label for="student_ids" class="block text-sm font-medium text-gray-700">Siswa</label>
                            <select name="student_ids[]" id="student_ids" multiple="multiple" required class="mt-1 block w-full">
                                <?php foreach ($students as $student): ?>
                                    <option value="<?= $student['id'] ?>"><?= htmlspecialchars($student['name'] . ' (' . $student['class'] . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex justify-end space-x-4">
                            <a href="manage_schedules.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition">Batal</a>
                            <button type="submit" class="bg-green-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-600 transition">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#student_ids').select2({
                placeholder: "Pilih siswa",
                allowClear: true
            });
        });
    </script>
</body>
</html>
