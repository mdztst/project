<?php
session_start();
include '../db_config.php';

// Security check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$studentId = $_GET['id'] ?? null;
if (!$studentId) {
    header("Location: manage_students.php");
    exit();
}

$errorMessage = '';
$student = null;

// Handle form submission for updating a student
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $nisn = $_POST['nisn'] ?? '';
    $class = $_POST['class'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($nisn) || empty($class)) {
        $errorMessage = "Nama, NISN, dan Kelas wajib diisi.";
    } else {
        try {
            // Check if NISN is being changed to one that already exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE nisn = :nisn AND id != :id");
            $stmt->execute([':nisn' => $nisn, ':id' => $studentId]);
            if ($stmt->fetch()) {
                $errorMessage = "NISN sudah digunakan oleh siswa lain.";
            } else {
                if (!empty($password)) {
                    // If a new password is provided, update it
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE students SET name = :name, nisn = :nisn, class = :class, email = :email, password = :password WHERE id = :id");
                    $stmt->bindParam(':password', $hashedPassword);
                } else {
                    // Otherwise, update without changing the password
                    $stmt = $pdo->prepare("UPDATE students SET name = :name, nisn = :nisn, class = :class, email = :email WHERE id = :id");
                }
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':nisn', $nisn);
                $stmt->bindParam(':class', $class);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':id', $studentId);
                $stmt->execute();

                $_SESSION['flash_message'] = "Data siswa berhasil diperbarui.";
                header("Location: manage_students.php");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Admin Edit Student Error: " . $e->getMessage());
            $errorMessage = "Gagal memperbarui data siswa.";
        }
    }
}

// Fetch the existing student data to pre-fill the form
try {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
    $stmt->bindParam(':id', $studentId);
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        header("Location: manage_students.php");
        exit();
    }
} catch (PDOException $e) {
    die("Gagal memuat data siswa.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Siswa - Admin Panel</title>
    <link rel="stylesheet" href="../tailwind-components/output.css">
</head>
<body class="bg-gray-100">
    <div class="flex flex-col h-screen">
        <div class="bg-black text-white h-20 flex items-center shadow-lg"><div class="container mx-auto px-4"><h1 class="text-3xl font-bold uppercase">Admin Panel</h1></div></div>
        <div class="flex flex-grow">
            <div class="w-64 bg-gray-200 p-4">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg font-bold"><span>Dashboard</span></a>
                    <a href="./manage_students.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold"><span>Kelola Siswa</span></a>
                </nav>
            </div>
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Siswa: <?= htmlspecialchars($student['name']) ?></h1>
                <?php if ($errorMessage): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>
                <div class="bg-white p-8 rounded-xl shadow-md">
                    <form action="edit_student.php?id=<?= htmlspecialchars($student['id']) ?>" method="POST" class="space-y-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($student['name']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="nisn" class="block text-sm font-medium text-gray-700">NISN</label>
                            <input type="text" name="nisn" value="<?= htmlspecialchars($student['nisn']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="class" class="block text-sm font-medium text-gray-700">Kelas</label>
                            <input type="text" name="class" value="<?= htmlspecialchars($student['class']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($student['email']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">Password Baru</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak ingin diubah" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div class="flex justify-end space-x-4">
                            <a href="manage_students.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition">Batal</a>
                            <button type="submit" class="bg-blue-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-600 transition">Update Siswa</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
