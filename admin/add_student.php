<?php
session_start();
include '../db_config.php';

// Security check: ensure user is an admin
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errorMessage = '';
$successMessage = '';

// Handle form submission for adding a new student
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $nisn = $_POST['nisn'] ?? '';
    $class = $_POST['class'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Basic validation
    if (empty($name) || empty($nisn) || empty($class) || empty($password)) {
        $errorMessage = "Semua field yang ditandai * wajib diisi.";
    } else {
        try {
            // Check if NISN already exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE nisn = :nisn");
            $stmt->bindParam(':nisn', $nisn);
            $stmt->execute();
            if ($stmt->fetch()) {
                $errorMessage = "NISN sudah terdaftar.";
            } else {
                // Hash the password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Insert new student into the database
                $stmt = $pdo->prepare("INSERT INTO students (name, nisn, class, email, password) VALUES (:name, :nisn, :class, :email, :password)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':nisn', $nisn);
                $stmt->bindParam(':class', $class);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashedPassword);
                $stmt->execute();

                $_SESSION['flash_message'] = "Siswa baru bernama '$name' berhasil ditambahkan.";
                header("Location: manage_students.php");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Admin Add Student Error: " . $e->getMessage());
            $errorMessage = "Gagal menambahkan siswa. Terjadi kesalahan pada server.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Siswa Baru - Admin Panel</title>
    <link rel="stylesheet" href="../tailwind-components/output.css">
</head>
<body class="bg-gray-100">
    <div class="flex flex-col h-screen">
        <!-- Header -->
        <div class="bg-black text-white h-20 flex items-center shadow-lg">
            <div class="container mx-auto px-4">
                <h1 class="text-3xl font-bold uppercase">Admin Panel</h1>
            </div>
        </div>

        <div class="flex flex-grow">
            <!-- Sidebar -->
            <div class="w-64 bg-gray-200 p-4">
                <nav>
                    <a href="./dashboard.php" class="flex items-center space-x-3 text-gray-800 hover:bg-gray-300 p-3 rounded-lg font-bold">
                        <span>Dashboard</span>
                    </a>
                    <a href="./manage_students.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold">
                        <span>Kelola Siswa</span>
                    </a>
                    <!-- Add other links as needed -->
                </nav>
            </div>

            <!-- Main Content -->
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-6">Tambah Siswa Baru</h1>

                <?php if ($errorMessage): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg" role="alert">
                        <?= htmlspecialchars($errorMessage) ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white p-8 rounded-xl shadow-md">
                    <form action="add_student.php" method="POST" class="space-y-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700">Nama Lengkap *</label>
                            <input type="text" id="name" name="name" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="nisn" class="block text-sm font-medium text-gray-700">NISN *</label>
                            <input type="text" id="nisn" name="nisn" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="class" class="block text-sm font-medium text-gray-700">Kelas *</label>
                            <input type="text" id="class" name="class" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                            <input type="email" id="email" name="email" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">Password Awal *</label>
                            <input type="password" id="password" name="password" required class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="flex justify-end space-x-4">
                            <a href="manage_students.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition">Batal</a>
                            <button type="submit" class="bg-green-500 text-white font-bold py-2 px-4 rounded-lg hover:bg-green-600 transition">Simpan Siswa</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
