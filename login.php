<?php
session_start();
include 'db_config.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nisn_nip_user = $_POST['nisn_nip'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($nisn_nip_user) || empty($password)) {
        $error = "Username, NISN/NIP, dan Password tidak boleh kosong.";
    } else {
        try {
            // 1. Check for Student
            $stmt = $pdo->prepare("SELECT id, name, nisn, password FROM students WHERE nisn = :identifier");
            $stmt->bindParam(':identifier', $nisn_nip_user);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $role = 'student';

            // 2. Check for Teacher if not a Student
            if (!$user) {
                $stmt = $pdo->prepare("SELECT id, name, nip, password FROM teachers WHERE nip = :identifier");
                $stmt->bindParam(':identifier', $nisn_nip_user);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $role = 'teacher';
            }

            // 3. Check for Admin if not a Student or Teacher
            if (!$user) {
                $stmt = $pdo->prepare("SELECT id, name, username, password FROM admins WHERE username = :identifier");
                $stmt->bindParam(':identifier', $nisn_nip_user);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                $role = 'admin';
            }

            // Verify password and redirect
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $role;

                if ($role === 'student') {
                    $_SESSION['nisn'] = $user['nisn'];
                    header("Location: dashboard.php");
                } elseif ($role === 'teacher') {
                    $_SESSION['nip'] = $user['nip'];
                    header("Location: guru_dashboard.php");
                } elseif ($role === 'admin') {
                    $_SESSION['username'] = $user['username'];
                    header("Location: admin/dashboard.php");
                }
                exit();
            } else {
                $error = "Kombinasi User/NISN/NIP dan Password salah.";
            }
        } catch (PDOException $e) {
            error_log("Caught PDOException: " . $e->getMessage());
            $error = "Terjadi kesalahan pada server. Silakan coba lagi nanti.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="./tailwind-components/output.css">
    <style>
        .password-container { position: relative; }
        .password-container input { padding-right: 40px; }
        .password-toggle { position: absolute; top: 50%; right: 12px; transform: translateY(-50%); cursor: pointer; border: none; background: transparent; padding: 0; display: flex; align-items: center; }
        .password-toggle img { width: 20px; height: 20px; color: #6b7280; }
        .password-toggle:hover img { color: #4b5563; }
    </style>
</head>
<body class="bg-gray-300 flex items-center justify-center h-screen p-4">
    <div class="w-full max-w-md bg-white rounded-xl shadow-lg p-8 md:p-10">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Selamat Datang!</h1>
            <p class="text-gray-500 mt-2">Mohon masukkan User/NISN/NIP Anda</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form class="space-y-6" action="login.php" method="post">
            <div>
                <label for="nisn_nip" class="block text-sm font-medium text-gray-700">Username / NISN / NIP</label>
                <div class="mt-1">
                    <input type="text" id="nisn_nip" name="nisn_nip" autocomplete="on" required
                    class="appearance-none block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                </div>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <div class="mt-1 password-container">
                    <input type="password" id="password" name="password" autocomplete="current-password" required
                    class="appearance-none block w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                    <button type="button" id="password-toggle" onclick="togglePasswordVisibility()" class="password-toggle">
                        <img id="toggle-icon" src="./img/eye-open.svg" alt="Toggle password visibility" class="h-5 w-5">
                    </button>
                </div>
            </div>

            <div>
                <button type="submit" 
                class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-md font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                Log In
                </button>
            </div>
        </form>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggle-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.src = './img/eye-closed.svg';
            } else {
                passwordInput.type = 'password';
                toggleIcon.src = './img/eye-open.svg';
            }
        }
    </script>
</body>
</html>
