<?php
session_start();
include 'db_config.php';

// Security check: ensure a student is logged in
if (!isset($_SESSION['nisn'])) {
    header("Location: login.php");
    exit();
}

$loggedInNisn = $_SESSION['nisn'];
$errorMessage = '';
$studentProfile = null;

// Handle form submission for updating the profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from form
    $birth_place = $_POST['birth_place'] ?? '';
    $birth_date = $_POST['birth_date'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $religion = $_POST['religion'] ?? '';
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    try {
        if (!empty($password)) {
            // If a new password is provided, update it along with other data
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "UPDATE students SET birth_place = :birth_place, birth_date = :birth_date, gender = :gender, 
                religion = :religion, address = :address, phone = :phone, email = :email, password = :password 
                WHERE nisn = :nisn"
            );
            $stmt->bindParam(':password', $hashedPassword);
        } else {
            // Otherwise, update without changing the password
            $stmt = $pdo->prepare(
                "UPDATE students SET birth_place = :birth_place, birth_date = :birth_date, gender = :gender, 
                religion = :religion, address = :address, phone = :phone, email = :email 
                WHERE nisn = :nisn"
            );
        }

        // Bind parameters and execute
        $stmt->bindParam(':birth_place', $birth_place);
        $stmt->bindParam(':birth_date', $birth_date);
        $stmt->bindParam(':gender', $gender);
        $stmt->bindParam(':religion', $religion);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':nisn', $loggedInNisn);
        $stmt->execute();

        $_SESSION['flash_message'] = "Profil Anda berhasil diperbarui.";
        header("Location: profil.php");
        exit();

    } catch (PDOException $e) {
        error_log("Student Edit Profile Error: " . $e->getMessage());
        $errorMessage = "Gagal memperbarui profil. Terjadi kesalahan pada server.";
    }
}

// Fetch the existing student data to pre-fill the form
try {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE nisn = :nisn");
    $stmt->bindParam(':nisn', $loggedInNisn);
    $stmt->execute();
    $studentProfile = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$studentProfile) {
        die("Profil siswa tidak ditemukan.");
    }
} catch (PDOException $e) {
    die("Gagal memuat data profil.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Portal Siswa</title>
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
                    <a href="./profil.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold transition duration-150">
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
            <div class="flex-grow p-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Profil</h1>
                <?php if ($errorMessage): ?>
                    <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"><?= htmlspecialchars($errorMessage) ?></div>
                <?php endif; ?>
                <div class="bg-white p-8 rounded-xl shadow-md">
                    <form action="edit_profil.php" method="POST" class="space-y-6">
                        <!-- Read-only fields -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-500">Nama Lengkap</label>
                                <p class="mt-1 p-2 bg-gray-100 rounded-lg"><?= htmlspecialchars($studentProfile['name']) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-500">NISN</label>
                                <p class="mt-1 p-2 bg-gray-100 rounded-lg"><?= htmlspecialchars($studentProfile['nisn']) ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-500">Kelas</label>
                                <p class="mt-1 p-2 bg-gray-100 rounded-lg"><?= htmlspecialchars($studentProfile['class']) ?></p>
                            </div>
                        </div>
                        
                        <!-- Editable fields -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="birth_place" class="block text-sm font-medium text-gray-700">Tempat Lahir</label>
                                <input type="text" name="birth_place" value="<?= htmlspecialchars($studentProfile['birth_place']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                            <div>
                                <label for="birth_date" class="block text-sm font-medium text-gray-700">Tanggal Lahir</label>
                                <input type="date" name="birth_date" value="<?= htmlspecialchars($studentProfile['birth_date']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="gender" class="block text-sm font-medium text-gray-700">Jenis Kelamin</label>
                                <select name="gender" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                                    <option value="Laki-laki" <?= ($studentProfile['gender'] == 'Laki-laki') ? 'selected' : '' ?>>Laki-laki</option>
                                    <option value="Perempuan" <?= ($studentProfile['gender'] == 'Perempuan') ? 'selected' : '' ?>>Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <label for="religion" class="block text-sm font-medium text-gray-700">Agama</label>
                                <input type="text" name="religion" value="<?= htmlspecialchars($studentProfile['religion']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                        </div>
                         <div>
                            <label for="address" class="block text-sm font-medium text-gray-700">Alamat</label>
                            <textarea name="address" rows="3" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg"><?= htmlspecialchars($studentProfile['address']) ?></textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700">No. Telepon</label>
                                <input type="text" name="phone" value="<?= htmlspecialchars($studentProfile['phone']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($studentProfile['email']) ?>" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                            </div>
                        </div>
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">Password Baru</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak ingin diubah" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        <div class="flex justify-end space-x-4 pt-4 border-t">
                            <a href="profil.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-lg hover:bg-gray-300 transition">Batal</a>
                            <button type="submit" class="bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
