<?php
// =================================================================
// PART 1: THE "BRAIN" - ALL PHP LOGIC GOES HERE
// =================================================================
session_start();
include 'db_config.php';

// 1. Check if the user is logged in
if (!isset($_SESSION['nisn'])) {
    header("Location: login.php");
    exit();
}

// 2. Prepare the variable that the HTML will need.
$studentProfile = [
    'name' => 'Student Not Found', 'nisn' => 'N/A', 'class' => 'N/A',
    'birth_place' => 'N/A', 'birth_date' => 'N/A', 'gender' => 'N/A',
    'religion' => 'N/A', 'address' => 'N/A', 'phone' => 'N/A', 'email' => 'N/A'
];

// 3. Perform the database operation
try {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE nisn = :nisn");
    $stmt->bindParam(':nisn', $_SESSION['nisn']);
    $stmt->execute();
    
    $profileDataFromDb = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($profileDataFromDb) {
        $studentProfile = $profileDataFromDb;
    }
} catch (PDOException $e) {
    error_log("Profile Page Error: " . $e->getMessage());
    // Gracefully fail by showing the default placeholder data
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Siswa</title>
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
            <div class="flex-grow p-6">
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg" role="alert">
                        <?= htmlspecialchars($_SESSION['flash_message']) ?>
                    </div>
                    <?php unset($_SESSION['flash_message']); ?>
                <?php endif; ?>
                <div class="space-y-6">
                    <div class="flex justify-between items-center">
                        <h1 class="text-3xl font-bold text-gray-800">Profil Siswa</h1>
                        <a href="edit_profil.php" class="bg-blue-600 text-white font-bold py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                            Edit Profil
                        </a>
                    </div>
                    <div class="bg-white p-8 rounded-xl shadow-md flex items-center gap-8">
                        <img src="./img/background.jpg" alt="Profil Siswa" class="w-32 h-32 rounded-full object-cover border-4 border-gray-200">
                        <div>
                            <h2 class="text-4xl font-bold text-gray-800"><?= htmlspecialchars($studentProfile['name']) ?></h2>
                            <p class="text-xl text-gray-500 mt-1">NISN: <?= htmlspecialchars($studentProfile['nisn']) ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <div class="bg-white p-6 rounded-xl shadow-md">
                            <h3 class="text-xl font-bold text-gray-800 mb-4 pb-4 border-b">Data Pribadi</h3>
                            <div class="space-y-4">
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Kelas</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['class']) ?></span></div>
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Tempat Lahir</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['birth_place']) ?></span></div>
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Tanggal Lahir</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['birth_date']) ?></span></div>
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Jenis Kelamin</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['gender']) ?></span></div>
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Agama</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['religion']) ?></span></div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-xl shadow-md">
                            <h3 class="text-xl font-bold text-gray-800 mb-4 pb-4 border-b">Informasi Kontak</h3>
                            <div class="space-y-4">
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Alamat</span><span class="text-gray-800 text-right"><?= htmlspecialchars($studentProfile['address']) ?></span></div>
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">No. Telepon</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['phone']) ?></span></div>
                                <div class="flex justify-between"><span class="font-semibold text-gray-600">Email</span><span class="text-gray-800"><?= htmlspecialchars($studentProfile['email']) ?></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
