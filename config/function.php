<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        setFlash('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        header('Location: ../Auth/login.php');
        exit;
    }
}

function redirectIfLoggedIn()
{
    if (isLoggedIn()) {
        header('Location: ../pages/dashboard.php');
        exit;
    }
}

function setFlash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function renderFlash()
{
    if (!isset($_SESSION['flash'])) {
        return '';
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $typeClass = ($flash['type'] === 'success') ? 'alert-success' : 'alert-error';
    return '<div class="alert ' . $typeClass . '" role="alert">' . e($flash['message']) . '</div>';
}

function uploadSampul($file)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['status' => true, 'filename' => null, 'message' => ''];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'filename' => null, 'message' => 'Terjadi kesalahan saat mengunggah file.'];
    }

    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['status' => false, 'filename' => null, 'message' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['status' => false, 'filename' => null, 'message' => 'Format file harus JPG, JPEG, PNG, atau WEBP.'];
    }

    // Validasi isi file benar pada gambar
    $imageInfo = @getimagesize($file['tmp_name']);
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
    if ($imageInfo === false || !in_array($imageInfo['mime'], $allowedMime, true)) {
        return ['status' => false, 'filename' => null, 'message' => 'File yang diunggah bukan gambar yang valid.'];
    }

    $uploadDir = dirname(__DIR__) . '/resource/image/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFilename = uniqid('sampul_', true) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newFilename)) {
        return ['status' => false, 'filename' => null, 'message' => 'Gagal menyimpan file gambar ke server.'];
    }

    return ['status' => true, 'filename' => $newFilename, 'message' => ''];
}

function hapusFileSampul($filename)
{
    if (empty($filename)) {
        return;
    }

    $safeName = basename($filename);
    $filePath = dirname(__DIR__) . '/resource/image/' . $safeName;
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}
function formatRupiah($angka)
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

function formatTanggal($tanggal)
{
    if (empty($tanggal)) {
        return '-';
    }
    $time = strtotime($tanggal);
    return $time ? date('d-m-Y', $time) : e($tanggal);
}

function renderAdminHeader($pageTitle, $activeMenu = '')
{
    $menus = [
        'dashboard'  => ['label' => 'Data Buku', 'href' => 'dashboard.php'],
        'kategori'   => ['label' => 'Kategori', 'href' => 'kategori.php'],
        'anggota'    => ['label' => 'Anggota', 'href' => 'anggota.php'],
        'peminjaman' => ['label' => 'Peminjaman', 'href' => 'peminjaman.php'],
    ];

    $namaUser = e($_SESSION['nama_lengkap'] ?? 'Petugas');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle); ?> - Aplikasi Perpustakaan Sederhana</title>
    <link rel="stylesheet" href="../resource/Style/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar" aria-label="Navigasi Pengelola">
                <a href="dashboard.php" class="brand">Panel Perpustakaan</a>
                <ul class="nav-links">
                    <li><a href="../Main/index.php">Katalog Publik</a></li>
                    <?php foreach ($menus as $key => $item) : ?>
                        <li>
                            <a href="<?= e($item['href']); ?>" class="<?= ($activeMenu === $key) ? 'active' : ''; ?>">
                                <?= e($item['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                    <li class="nav-user">Halo, <?= $namaUser; ?></li>
                    <li><a href="../Auth/logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?= renderFlash(); ?>
    <?php
}

function renderAdminFooter()
{
    ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y'); ?> Aplikasi Perpustakaan Sederhana &mdash; Pemrograman Web Dasar</p>
        </div>
    </footer>
</body>
</html>
    <?php
}
