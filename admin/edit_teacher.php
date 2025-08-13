<?php
session_start();
include '../db_config.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$teacherId = $_GET['id'] ?? null;
if (!$teacherId) {
    header("Location: manage_teachers.php");
    exit();
}

$errorMessage = '';
$teacher = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $nip = $_POST['nip'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($name) || empty($nip)) {
        $errorMessage = "Nama dan NIP wajib diisi.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM teachers WHERE nip = :nip AND id != :id");
            $stmt->execute([':nip' => $nip, ':id' => $teacherId]);
            if ($stmt->fetch()) {
                $errorMessage = "NIP sudah digunakan oleh guru lain.";
            } else {
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE teachers SET name = :name, nip = :nip, email = :email, password = :password WHERE id = :id");
                    $stmt->bindParam(':password', $hashedPassword);
                } else {
                    $stmt = $pdo->prepare("UPDATE teachers SET name = :name, nip = :nip, email = :email WHERE id = :id");
                }
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':nip', $nip);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':id', $teacherId);
                $stmt->execute();

                $_SESSION['flash_message'] = "Data guru berhasil diperbarui.";
                header("Location: manage_teachers.php");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Admin Edit Teacher Error: " . $e->getMessage());
            $errorMessage = "Gagal memperbarui data guru.";
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = :id");
    $stmt->bindParam(':id', $teacherId);
    $stmt->execute();
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$teacher) {
        header("Location: manage_teachers.php");
        exit();
    }
} catch (PDOException $e) {
    die("Gagal memuat data guru.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Guru - Admin Panel</title>
    <link rel="stylesheet" href="../tailwind-components/output.css">
</head>
<body class="bg-gray-100">
    <div class="flex flex-col h-screen">
        <div class="bg-black text-white h-20 flex items-center shadow-lg"><div class="container mx-auto px-4"><h1 class="text-3xl font-bold uppercase">Admin Panel</h1></div></div>
        <div class="flex flex-grow">
            <div class="w-64 bg-gray-200 p-4">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg font-bold"><span>Dashboard</span></a>
                    <a href="./manage_students.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg mt-3 font-bold"><span>Kelola Siswa</span></a>
                    <a href="./manage_teachers.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold"><span>Kelola Guru</span></a>
                </nav>
            </div>
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Guru: <?= htmlspecialchars($teacher['name']) ?></h1>
                <?php if ($errorMessage): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>
                <div class="bg-white p-8 rounded-xl shadow-md">
                    <form action="edit_teacher.php?id=<?= htmlspecialchars($teacher['id']) ?>" method="POST" class="space-y-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">Nama Lengkap</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($teacher['name']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="nip" class="block text-sm font-medium text-gray-700">NIP</label>
                            <input type="text" name="nip" value="<?= htmlspecialchars($teacher['nip']) ?>" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($teacher['email']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">Password Baru</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak ingin diubah" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div class="flex justify-end space-x-4">
                            <a href="manage_teachers.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition">Batal</a>
                            <button type="submit" class="bg-blue-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-600 transition">Update Guru</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
