<?php
require_once '../config/config.php';
require_once '../config/function.php';
$conn = $GLOBALS['conn'] ?? null; // ????
redirectIfLoggedIn();

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $sql = "SELECT id_user, nama_lengkap, username, password, role FROM users WHERE username = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id_user'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            setFlash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
            header('Location: ../pages/dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Perpustakaan Sederhana</title>
    <link rel="stylesheet" href="../resource/Style/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar" aria-label="Navigasi Utama">
                <a href="../Main/index.php" class="brand">Perpustakaan Digital</a>
                <ul class="nav-links">
                    <li><a href="../Main/index.php">Katalog Buku</a></li>
                    <li><a href="login.php" class="active">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <section class="auth-wrapper">
                <div class="auth-card">
                    <h1>Login Petugas / Admin</h1>
                    <p class="page-subtitle">Masuk untuk mengelola buku, kategori, anggota, dan peminjaman.</p>

                    <?= renderFlash(); ?>

                    <?php if (isset($_GET['logout'])) : ?>
                        <div class="alert alert-success" role="alert">Anda telah berhasil logout.</div>
                    <?php endif; ?>

                    <?php if ($error !== '') : ?>
                        <div class="alert alert-error" role="alert"><?= e($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?= e($username); ?>" required autofocus>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk</button>
                    </form>

                    <p class="auth-footer">
                        Belum punya akun? <a href="register.php">Daftar di sini</a>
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
