<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['nip'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelas Saya</title>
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
                    <a href="./guru_kelas_empty.php" class="flex items-center space-x-3 bg-blue-900 text-white p-3 rounded-lg mt-3 font-bold transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M12 16h.01" /></svg>
                        <span>Kelas Saya</span>
                    </a>
                    <a href="./guru_dashboard.php" class="flex items-center space-x-3 bg-blue-500 text-white p-3 rounded-lg mt-3 font-bold hover:bg-blue-400 transition duration-150">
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
                <h1 class="text-3xl font-bold text-gray-800">Kelas Saya</h1>
                <p class="mt-4 text-gray-600">Halaman ini akan menampilkan daftar semua kelas yang Anda ajar.</p>
            </div>
        </div>
    </div>
</body>
</html>