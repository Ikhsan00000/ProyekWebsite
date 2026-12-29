<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
redirectIfLoggedIn();

$error = '';
$namaLengkap = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($namaLengkap === '' || $username === '' || $email === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek apakah username atau email sudah terdaftar
        $cekStmt = mysqli_prepare($conn, "SELECT id_user FROM users WHERE username = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($cekStmt, 'ss', $username, $email);
        mysqli_stmt_execute($cekStmt);
        mysqli_stmt_store_result($cekStmt);

        if (mysqli_stmt_num_rows($cekStmt) > 0) {
            $error = 'Username atau email sudah digunakan.';
            mysqli_stmt_close($cekStmt);
        } else {
            mysqli_stmt_close($cekStmt);

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = 'petugas';

            $insertStmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($insertStmt, 'sssss', $namaLengkap, $username, $email, $hashedPassword, $role);

            if (mysqli_stmt_execute($insertStmt)) {
                mysqli_stmt_close($insertStmt);
                setFlash('success', 'Registrasi berhasil! Silakan login dengan akun Anda.');
                header('Location: login.php');
                exit;
            } else {
                $error = 'Registrasi gagal, silakan coba lagi.';
                mysqli_stmt_close($insertStmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Aplikasi Perpustakaan Sederhana</title>
    <link rel="stylesheet" href="../resource/Style/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar" aria-label="Navigasi Utama">
                <a href="../Main/index.php" class="brand">Perpustakaan Digital</a>
                <ul class="nav-links">
                    <li><a href="../Main/index.php">Katalog Buku</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php" class="active">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <section class="auth-wrapper">
                <div class="auth-card">
                    <h1>Registrasi Akun</h1>
                    <p class="page-subtitle">Buat akun petugas baru untuk mengelola perpustakaan.</p>

                    <?php if ($error !== '') : ?>
                        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($namaLengkap); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?= e($username); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?= e($email); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" minlength="6" required>
                            <small class="form-hint">Minimal 6 karakter.</small>
                        </div>

                        <div class="form-group">
                            <label for="konfirmasi_password">Konfirmasi Password</label>
                            <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="6" required>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Daftar</button>
                    </form>

                    <p class="auth-footer">
                        Sudah punya akun? <a href="login.php">Login di sini</a>
                    </p>
                </div>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y'); ?> Aplikasi Perpustakaan Sederhana &mdash; Pemrograman Web Dasar</p>
        </div>
    </footer>
</body>
</html>
