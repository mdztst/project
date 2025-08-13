<?php
session_start();
include '../db_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$schedule_id = $_GET['id'] ?? null;
if (!$schedule_id) {
    header("Location: manage_schedules.php");
    exit();
}

$errorMessage = '';
$schedule = null;
$teachers = [];
$students = [];
$selected_student_ids = [];

// Fetch data for the form
try {
    $teachers = $pdo->query("SELECT id, name FROM teachers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $students = $pdo->query("SELECT id, name, class FROM students ORDER BY class, name ASC")->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = :id");
    $stmt->execute([':id' => $schedule_id]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$schedule) {
        header("Location: manage_schedules.php");
        exit();
    }

    $stmt = $pdo->prepare("SELECT student_id FROM student_schedules WHERE schedule_id = :schedule_id");
    $stmt->execute([':schedule_id' => $schedule_id]);
    $selected_student_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Gagal memuat data: " . $e->getMessage());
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
            $pdo->beginTransaction();

            // Update schedules table
            $stmt = $pdo->prepare("UPDATE schedules SET subject = :subject, teacher_id = :teacher_id, day = :day, time = :time WHERE id = :id");
            $stmt->execute([
                ':subject' => $subject,
                ':teacher_id' => $teacher_id,
                ':day' => $day,
                ':time' => $time,
                ':id' => $schedule_id
            ]);

            // Sync student_schedules table (delete old, insert new)
            $stmt_delete = $pdo->prepare("DELETE FROM student_schedules WHERE schedule_id = :schedule_id");
            $stmt_delete->execute([':schedule_id' => $schedule_id]);

            $stmt_insert = $pdo->prepare("INSERT INTO student_schedules (student_id, schedule_id) VALUES (:student_id, :schedule_id)");
            foreach ($student_ids as $student_id) {
                $stmt_insert->execute([':student_id' => $student_id, ':schedule_id' => $schedule_id]);
            }

            $pdo->commit();

            $_SESSION['flash_message'] = "Jadwal berhasil diperbarui.";
            header("Location: manage_schedules.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errorMessage = "Gagal memperbarui jadwal.";
            error_log("Admin Edit Schedule Error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jadwal - Admin Panel</title>
    <link rel="stylesheet" href="../tailwind-components/output.css">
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
                <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Jadwal</h1>
                <?php if ($errorMessage): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>
                <div class="bg-white p-8 rounded-xl shadow-md">
                    <form action="edit_schedule.php?id=<?= htmlspecialchars($schedule_id) ?>" method="POST" class="space-y-6">
                        <div>
                            <label for="subject" class="block text-sm font-medium text-gray-700">Mata Pelajaran</label>
                            <input type="text" name="subject" value="<?= htmlspecialchars($schedule['subject']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="teacher_id" class="block text-sm font-medium text-gray-700">Guru</label>
                            <select name="teacher_id" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= $teacher['id'] ?>" <?= ($teacher['id'] == $schedule['teacher_id']) ? 'selected' : '' ?>><?= htmlspecialchars($teacher['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <label for="day" class="block text-sm font-medium text-gray-700">Hari</label>
                                <select name="day" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                                    <option value="Senin" <?= ($schedule['day'] == 'Senin') ? 'selected' : '' ?>>Senin</option>
                                    <option value="Selasa" <?= ($schedule['day'] == 'Selasa') ? 'selected' : '' ?>>Selasa</option>
                                    <option value="Rabu" <?= ($schedule['day'] == 'Rabu') ? 'selected' : '' ?>>Rabu</option>
                                    <option value="Kamis" <?= ($schedule['day'] == 'Kamis') ? 'selected' : '' ?>>Kamis</option>
                                    <option value="Jumat" <?= ($schedule['day'] == 'Jumat') ? 'selected' : '' ?>>Jumat</option>
                                </select>
                            </div>
                            <div>
                                <label for="time" class="block text-sm font-medium text-gray-700">Waktu</label>
                                <input type="text" name="time" value="<?= htmlspecialchars($schedule['time']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                        </div>
                        <div>
                            <label for="student_ids" class="block text-sm font-medium text-gray-700">Siswa</label>
                            <select name="student_ids[]" id="student_ids" multiple="multiple" required class="mt-1 block w-full">
                                <?php foreach ($students as $student): ?>
                                    <option value="<?= $student['id'] ?>" <?= in_array($student['id'], $selected_student_ids) ? 'selected' : '' ?>><?= htmlspecialchars($student['name'] . ' (' . $student['class'] . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex justify-end space-x-4">
                            <a href="manage_schedules.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition">Batal</a>
                            <button type="submit" class="bg-blue-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-600 transition">Update Jadwal</button>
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
